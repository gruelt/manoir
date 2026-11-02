<?php

namespace Database\Seeders;

use App\Game\Board\BoardValidator;
use App\Services\MapLayoutWriter;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Importe chaque fichier database/data/maps/*.php (plateaux versionnés dans le dépôt).
 * Un plateau marqué actif doit passer la validation du moteur.
 */
class MapSeeder extends Seeder
{
    public function run(): void
    {
        foreach (glob(database_path('data/maps/*.php')) ?: [] as $file) {
            $data = require $file;

            if (($data['map']['active'] ?? false) === true) {
                $errors = (new BoardValidator)->validate(
                    MapLayoutWriter::boardFromPayload($data['locations'], $data['links']),
                );

                if ($errors !== []) {
                    throw new RuntimeException(basename($file)." est invalide :\n- ".implode("\n- ", $errors));
                }
            }

            $map = MapLayoutWriter::import($data);

            $this->command?->info("Plateau {$map->code} importé (".count($data['locations']).' lieux, '.count($data['links']).' liaisons).');
        }
    }
}
