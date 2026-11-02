<?php

namespace Database\Seeders;

use App\Models\Card;
use App\Models\KillerCharacter;
use App\Models\SurvivorCharacter;
use Illuminate\Database\Seeder;

/**
 * Importe le contenu original du jeu (database/data/content.php) dans le catalogue.
 * Idempotent : met à jour par code, ne supprime rien (les ajouts faits dans l'admin restent).
 */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $content = require database_path('data/content.php');

        foreach ($content['killers'] as $k) {
            $killer = KillerCharacter::query()->updateOrCreate(['code' => $k['code']], [
                'name' => $k['name'],
                'description' => $k['description'],
                'base_strength' => $k['base_strength'],
                'stealth_steps' => $k['stealth_steps'],
                'levels' => $k['levels'],
                'active' => true,
            ]);

            foreach ($k['cards'] as [$code, $name, $text, $effect, $speed, $cost, $params, $copies, $level]) {
                Card::query()->updateOrCreate(['code' => $code], [
                    'name' => $name,
                    'description' => $text,
                    'deck' => 'skill',
                    'effect_code' => $effect,
                    'speed' => $speed,
                    'cost' => $cost,
                    'params' => $params ?: null,
                    'copies' => $copies,
                    'unlock_level' => $level,
                    'killer_character_id' => $killer->id,
                    'noisy' => false,
                    'permanent' => false,
                    'active' => true,
                ]);
            }
        }

        foreach ($content['items'] as $deck => $items) {
            foreach ($items as [$code, $name, $text, $effect, $noisy, $permanent, $params, $copies]) {
                Card::query()->updateOrCreate(['code' => $code], [
                    'name' => $name,
                    'description' => $text,
                    'deck' => $deck,
                    'effect_code' => $effect,
                    'speed' => null,
                    'cost' => 0,
                    'params' => $params ?: null,
                    'copies' => $copies,
                    'unlock_level' => null,
                    'killer_character_id' => null,
                    'noisy' => $noisy,
                    'permanent' => $permanent,
                    'active' => true,
                ]);
            }
        }

        foreach ($content['survivors'] as $s) {
            SurvivorCharacter::query()->updateOrCreate(['code' => $s['code']], [
                'name' => $s['name'],
                'description' => $s['description'],
                'ability_code' => $s['ability_code'],
                'ability_description' => $s['ability_description'],
                'inventory_size' => $s['ability_code'] === 'deep_pockets' ? null : 3,
                'starting_items' => $s['starting_items'],
                'active' => true,
            ]);
        }

        $this->command?->info(sprintf(
            'Contenu importé : %d tueurs, %d survivants, %d cartes.',
            count($content['killers']),
            count($content['survivors']),
            Card::query()->count(),
        ));
    }
}
