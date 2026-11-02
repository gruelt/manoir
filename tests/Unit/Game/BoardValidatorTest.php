<?php

namespace Tests\Unit\Game;

use App\Game\Board\Board;
use App\Game\Board\BoardValidator;
use PHPUnit\Framework\TestCase;

class BoardValidatorTest extends TestCase
{
    /** @return array{0: array<string, array<string, mixed>>, 1: list<array{from: string, to: string, type: string}>} */
    private function manor(): array
    {
        $data = require __DIR__.'/../../../database/data/maps/hautes-brumes.php';
        $locations = [];
        foreach ($data['locations'] as $l) {
            $locations[$l['code']] = ['zone' => $l['zone'], 'item' => $l['is_item_location'], 'radio' => $l['is_radio'], 'exit' => $l['exit_type'], 'name' => $l['name']];
        }

        return [$locations, $data['links']];
    }

    public function test_the_manor_is_playable(): void
    {
        [$locations, $links] = $this->manor();
        $board = new Board($locations, $links);

        $this->assertSame([], (new BoardValidator)->validate($board));
        $this->assertCount(20, $board->codes());
        $this->assertCount(30, $board->links());
    }

    public function test_distances_and_secret_passages(): void
    {
        [$locations, $links] = $this->manor();
        $board = new Board($locations, $links);

        $this->assertSame(8, $board->distance('R1', 'G6'));
        $this->assertSame(1, $board->distance('R4', 'G3', secretPassages: true));
        $this->assertSame(6, $board->distance('R4', 'G3'));
        $this->assertSame(['B2', 'B4', 'B7', 'R5'], $board->neighbors('B1'));
    }

    public function test_blocked_doors_are_impassable(): void
    {
        [$locations, $links] = $this->manor();
        $board = new Board($locations, $links);

        $this->assertSame(['B2', 'B4', 'R5'], $board->neighbors('B1', blockedDoors: [Board::doorKey('B7', 'B1')]));
        // Un blocage ne concerne que les portes : un passage ouvert reste franchissable.
        $this->assertSame(['B2', 'B4', 'B7', 'R5'], $board->neighbors('B1', blockedDoors: [Board::doorKey('B1', 'B2')]));
    }

    public function test_missing_special_locations_are_reported(): void
    {
        [$locations, $links] = $this->manor();
        $locations['R1']['exit'] = null;
        $locations['B4']['radio'] = true;

        $errors = (new BoardValidator)->validate(new Board($locations, $links));

        $this->assertContains('Il faut exactement une sortie principale (trouvé : aucune).', $errors);
        $this->assertContains('Il faut exactement une radio (trouvé : B4, B5).', $errors);
    }

    public function test_connectivity_ignores_secret_passages(): void
    {
        [$locations, $links] = $this->manor();
        $links = array_values(array_filter($links, fn ($k) => ! in_array([$k['from'], $k['to']], [['B3', 'G7'], ['B4', 'G2'], ['B6', 'G1']], true)));

        $errors = (new BoardValidator)->validate(new Board($locations, $links));

        $this->assertNotEmpty(array_filter($errors, fn ($e) => str_contains($e, 'injoignable')));
    }

    public function test_invalid_links_are_reported(): void
    {
        [$locations, $links] = $this->manor();
        $links[] = ['from' => 'R1', 'to' => 'R1', 'type' => 'open'];
        $links[] = ['from' => 'R2', 'to' => 'R1', 'type' => 'open'];
        $links[] = ['from' => 'X9', 'to' => 'R1', 'type' => 'open'];
        $links[] = ['from' => 'B6', 'to' => 'G5', 'type' => 'secret_1'];

        $errors = (new BoardValidator)->validate(new Board($locations, $links));

        $this->assertContains('Liaison R1 – R1 : un lieu ne peut pas être relié à lui-même.', $errors);
        $this->assertContains('Liaison R2 – R1 en double.', $errors);
        $this->assertContains('Liaison X9 – R1 : lieu inconnu.', $errors);
        $this->assertContains('Le passage secret I doit relier une seule paire de lieux (2 trouvées).', $errors);
    }

    public function test_each_zone_needs_an_item_location(): void
    {
        [$locations, $links] = $this->manor();
        foreach ($locations as $code => $l) {
            if ($l['zone'] === 'green') {
                $locations[$code]['item'] = false;
            }
        }

        $this->assertContains("La zone green n'a aucun lieu à objets.", (new BoardValidator)->validate(new Board($locations, $links)));
    }
}
