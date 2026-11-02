<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\RoleUser;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([RoleSeeder::class, MapSeeder::class, ContentSeeder::class]);

        $admin = User::factory()->create([
            'name' => 'Admin',
            'email' => 'admin@manoir.test',
        ]);

        // Rôle admin global (game_id NULL).
        RoleUser::query()->create([
            'user_id' => $admin->id,
            'role_id' => Role::query()->where('name', Role::ADMIN)->value('id'),
            'game_id' => null,
        ]);

        // Éditeur du catalogue (sans accès aux rôles).
        $editor = User::factory()->create([
            'name' => 'Éditeur',
            'email' => 'editeur@manoir.test',
        ]);
        RoleUser::query()->create([
            'user_id' => $editor->id,
            'role_id' => Role::query()->where('name', Role::CONTENT_MANAGE)->value('id'),
            'game_id' => null,
        ]);

        User::factory()->create([
            'name' => 'Joueur',
            'email' => 'joueur@manoir.test',
        ]);
    }
}
