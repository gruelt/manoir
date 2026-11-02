<?php

namespace App\Game\Board;

/**
 * Vérifie qu'un plateau est jouable. Renvoie la liste des problèmes (vide = valide).
 *
 * Règles :
 *  - au moins 6 lieux, codes non vides et uniques (garanti par Board), zones valides ;
 *  - exactement une sortie principale, une sortie cachée et une radio ;
 *  - la radio n'est pas une sortie ;
 *  - au moins un lieu à objets dans chaque zone ;
 *  - liaisons : lieux existants, pas de boucle sur soi, pas de doublon, type connu ;
 *  - chaque passage secret (I et II) relie exactement une paire de lieux, ou n'existe pas ;
 *  - tous les lieux sont reliés entre eux SANS passer par les passages secrets.
 */
final class BoardValidator
{
    public const ZONES = ['red', 'blue', 'green'];

    public const MIN_LOCATIONS = 6;

    /** @return list<string> */
    public function validate(Board $board): array
    {
        $errors = [];
        $codes = $board->codes();

        if (count($codes) < self::MIN_LOCATIONS) {
            $errors[] = sprintf('Le plateau doit avoir au moins %d lieux (actuellement %d).', self::MIN_LOCATIONS, count($codes));
        }

        foreach ($codes as $code) {
            if (trim($code) === '') {
                $errors[] = 'Un lieu n\'a pas de code.';
            }

            $zone = $board->location($code)['zone'];
            if (! in_array($zone, self::ZONES, true)) {
                $errors[] = "Lieu {$code} : zone « {$zone} » inconnue (red, blue ou green).";
            }

            $exit = $board->location($code)['exit'];
            if ($exit !== null && ! in_array($exit, ['main', 'hidden'], true)) {
                $errors[] = "Lieu {$code} : type de sortie « {$exit} » inconnu.";
            }
        }

        $errors = [...$errors, ...$this->checkSpecialLocations($board)];
        $errors = [...$errors, ...$this->checkItemLocations($board)];
        $errors = [...$errors, ...$this->checkLinks($board)];

        $errors = [...$errors, ...$this->checkConnectivity($board)];

        return array_values(array_unique($errors));
    }

    /** @return list<string> */
    private function checkSpecialLocations(Board $board): array
    {
        $errors = [];

        $expect = [
            'sortie principale' => $board->codesWhere(fn ($l) => $l['exit'] === 'main'),
            'sortie cachée' => $board->codesWhere(fn ($l) => $l['exit'] === 'hidden'),
            'radio' => $board->codesWhere(fn ($l) => $l['radio']),
        ];

        foreach ($expect as $label => $found) {
            if (count($found) !== 1) {
                $errors[] = sprintf('Il faut exactement une %s (trouvé : %s).', $label, $found === [] ? 'aucune' : implode(', ', $found));
            }
        }

        foreach ($board->codesWhere(fn ($l) => $l['radio'] && $l['exit'] !== null) as $code) {
            $errors[] = "Lieu {$code} : la radio ne peut pas être une sortie.";
        }

        return $errors;
    }

    /** @return list<string> */
    private function checkItemLocations(Board $board): array
    {
        $errors = [];

        foreach (self::ZONES as $zone) {
            if ($board->codesWhere(fn ($l) => $l['zone'] === $zone && $l['item']) === []) {
                $errors[] = "La zone {$zone} n'a aucun lieu à objets.";
            }
        }

        return $errors;
    }

    /** @return list<string> */
    private function checkLinks(Board $board): array
    {
        $errors = [];
        $seen = [];
        $secrets = [Board::SECRET_1 => 0, Board::SECRET_2 => 0];

        foreach ($board->links() as $link) {
            ['from' => $a, 'to' => $b, 'type' => $type] = $link;

            if (! $board->has($a) || ! $board->has($b)) {
                $errors[] = "Liaison {$a} – {$b} : lieu inconnu.";

                continue;
            }

            if ($a === $b) {
                $errors[] = "Liaison {$a} – {$b} : un lieu ne peut pas être relié à lui-même.";

                continue;
            }

            if (! in_array($type, Board::LINK_TYPES, true)) {
                $errors[] = "Liaison {$a} – {$b} : type « {$type} » inconnu.";
            }

            $key = Board::doorKey($a, $b);
            if (isset($seen[$key])) {
                $errors[] = "Liaison {$a} – {$b} en double.";
            }
            $seen[$key] = true;

            if (isset($secrets[$type])) {
                $secrets[$type]++;
            }
        }

        foreach ($secrets as $type => $count) {
            if ($count > 1) {
                $label = $type === Board::SECRET_1 ? 'I' : 'II';
                $errors[] = "Le passage secret {$label} doit relier une seule paire de lieux ({$count} trouvées).";
            }
        }

        return $errors;
    }

    /** @return list<string> */
    private function checkConnectivity(Board $board): array
    {
        $codes = $board->codes();

        if ($codes === []) {
            return [];
        }

        $errors = [];

        foreach ($codes as $code) {
            if ($board->neighbors($code, secretPassages: true) === []) {
                $errors[] = "Lieu {$code} : aucune liaison.";
            }
        }

        $reachable = $board->reachableFrom($codes[0], secretPassages: false);
        $missing = array_values(array_diff($codes, $reachable));

        if ($missing !== []) {
            sort($missing);
            $errors[] = sprintf(
                'Plateau coupé en morceaux sans les passages secrets : %s injoignable(s) depuis %s.',
                implode(', ', $missing),
                $codes[0],
            );
        }

        return $errors;
    }
}
