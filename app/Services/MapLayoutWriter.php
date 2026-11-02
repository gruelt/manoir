<?php

namespace App\Services;

use App\Game\Board\Board;
use App\Models\Location;
use App\Models\LocationLink;
use App\Models\Map;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Lecture et écriture d'un plateau complet (lieux + liaisons).
 *
 * Utilisé par l'éditeur (sauvegarde), le seeder (fichiers database/data/maps/*.php)
 * et l'export. Les liaisons sont toujours exprimées par codes de lieux.
 */
final class MapLayoutWriter
{
    /** Construit le graphe depuis la base. */
    public static function boardFromMap(Map $map): Board
    {
        $locations = $map->locations()->get();
        $codeById = $locations->pluck('code', 'id');

        return new Board(
            $locations->mapWithKeys(fn (Location $l) => [$l->code => self::boardLocation($l->toArray())])->all(),
            $map->links()->get()->map(fn (LocationLink $k) => [
                'from' => (string) $codeById[$k->from_location_id],
                'to' => (string) $codeById[$k->to_location_id],
                'type' => $k->type,
            ])->all(),
        );
    }

    /**
     * Construit le graphe depuis le payload de l'éditeur ou d'un fichier de données.
     *
     * @param  list<array<string, mixed>>  $locations
     * @param  list<array{from: string, to: string, type: string}>  $links
     */
    public static function boardFromPayload(array $locations, array $links): Board
    {
        $byCode = [];
        foreach ($locations as $l) {
            $byCode[(string) $l['code']] = self::boardLocation($l);
        }

        return new Board($byCode, $links);
    }

    /**
     * Remplace les lieux et liaisons d'un plateau, dans une transaction.
     * Les lieux sont retrouvés par id (éditeur) ou à défaut par code (fichiers de données).
     *
     * @param  list<array<string, mixed>>  $locations
     * @param  list<array{from: string, to: string, type: string}>  $links
     */
    public static function write(Map $map, array $locations, array $links): void
    {
        DB::transaction(function () use ($map, $locations, $links) {
            $existing = $map->locations()->get();
            $originalCodes = $existing->pluck('code', 'id')->all(); // id => code avant modification
            $keptIds = [];
            $idByCode = [];

            // Libère temporairement les codes pour permettre les renommages croisés (A→B, B→A).
            foreach ($existing as $location) {
                $location->update(['code' => '~'.$location->id]);
            }

            foreach ($locations as $data) {
                $attributes = [
                    'code' => (string) $data['code'],
                    'name' => (string) $data['name'],
                    'description' => $data['description'] ?? null,
                    'zone' => (string) $data['zone'],
                    'is_item_location' => (bool) ($data['is_item_location'] ?? false),
                    'is_radio' => (bool) ($data['is_radio'] ?? false),
                    'exit_type' => $data['exit_type'] ?? null,
                    'x' => (int) ($data['x'] ?? 0),
                    'y' => (int) ($data['y'] ?? 0),
                    'active' => true,
                ];

                // Retrouve le lieu existant : par id (éditeur), sinon par son ancien code (fichiers de données).
                $id = isset($data['id']) && isset($originalCodes[(int) $data['id']])
                    ? (int) $data['id']
                    : array_search($attributes['code'], $originalCodes, true);
                $model = $id !== false ? $existing->firstWhere('id', $id) : null;

                if ($model && ! in_array($model->id, $keptIds, true)) {
                    $model->update($attributes);
                } else {
                    $model = $map->locations()->create($attributes);
                }

                $keptIds[] = $model->id;
                $idByCode[$attributes['code']] = $model->id;
            }

            // Supprime les lieux retirés (leurs liaisons partent en cascade) et toutes les liaisons.
            $map->locations()->whereNotIn('id', $keptIds)->delete();
            $map->links()->delete();

            foreach ($links as $link) {
                $from = $idByCode[$link['from']] ?? throw new InvalidArgumentException("Lieu inconnu : {$link['from']}");
                $to = $idByCode[$link['to']] ?? throw new InvalidArgumentException("Lieu inconnu : {$link['to']}");

                $map->links()->create([
                    'from_location_id' => min($from, $to),
                    'to_location_id' => max($from, $to),
                    'type' => $link['type'],
                ]);
            }

            $map->touch();
        });
    }

    /**
     * Importe un fichier de données (format de database/data/maps/*.php).
     *
     * @param  array{map: array<string, mixed>, locations: list<array<string, mixed>>, links: list<array{from: string, to: string, type: string}>}  $data
     */
    public static function import(array $data): Map
    {
        return DB::transaction(function () use ($data) {
            $map = Map::query()->updateOrCreate(
                ['code' => $data['map']['code']],
                [
                    'name' => $data['map']['name'],
                    'description' => $data['map']['description'] ?? null,
                    'width' => $data['map']['width'] ?? 1000,
                    'height' => $data['map']['height'] ?? 700,
                    'active' => false,
                ],
            );

            self::write($map, $data['locations'], $data['links']);

            $map->update(['active' => (bool) ($data['map']['active'] ?? false)]);

            return $map;
        });
    }

    /** Export au format fichier de données PHP, prêt à être versionné dans database/data/maps/. */
    public static function export(Map $map): string
    {
        $map->load(['locations', 'links']);
        $codeById = $map->locations->pluck('code', 'id');

        $data = [
            'map' => [
                'code' => $map->code,
                'name' => $map->name,
                'description' => $map->description,
                'width' => $map->width,
                'height' => $map->height,
                'active' => $map->active,
            ],
            'locations' => $map->locations->sortBy('code')->map(fn (Location $l) => [
                'code' => $l->code,
                'name' => $l->name,
                'zone' => $l->zone,
                'is_item_location' => $l->is_item_location,
                'is_radio' => $l->is_radio,
                'exit_type' => $l->exit_type,
                'x' => $l->x,
                'y' => $l->y,
            ])->values()->all(),
            'links' => $map->links->map(fn (LocationLink $k) => [
                'from' => $codeById[$k->from_location_id],
                'to' => $codeById[$k->to_location_id],
                'type' => $k->type,
            ])->sortBy(fn ($k) => $k['from'].$k['to'])->values()->all(),
        ];

        return "<?php\n\n// Plateau exporté depuis l'éditeur le ".now()->toDateTimeString()."\n// À placer dans database/data/maps/ puis : php artisan db:seed --class=MapSeeder\n\nreturn ".var_export($data, true).";\n";
    }

    /**
     * @param  array<string, mixed>  $l
     * @return array{zone: string, item: bool, radio: bool, exit: string|null, name: string}
     */
    private static function boardLocation(array $l): array
    {
        return [
            'zone' => (string) ($l['zone'] ?? ''),
            'item' => (bool) ($l['is_item_location'] ?? false),
            'radio' => (bool) ($l['is_radio'] ?? false),
            'exit' => ($l['exit_type'] ?? null) ?: null,
            'name' => (string) ($l['name'] ?? $l['code'] ?? ''),
        ];
    }
}
