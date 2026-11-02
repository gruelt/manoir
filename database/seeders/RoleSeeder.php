<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            Role::ADMIN => 'Accès complet à l\'administration (à attribuer en global).',
            Role::CONTENT_MANAGE => 'Éditer le catalogue : plateaux, personnages, cartes.',
            Role::GAME_VIEW => 'Voir une partie (scopé par game_id, ou global pour les admins).',
            Role::GAME_PLAY => 'Envoyer des actions dans une partie (scopé par game_id).',
            Role::GAME_MANAGE => 'Hôte d\'une partie : lancer, exclure, annuler (scopé par game_id).',
        ];

        foreach ($roles as $name => $description) {
            Role::query()->updateOrCreate(
                ['name' => $name],
                ['description' => $description, 'active' => true],
            );
        }
    }
}
