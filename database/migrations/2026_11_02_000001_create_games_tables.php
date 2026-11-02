<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('games', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('active')->default(true);
            $table->string('join_code', 8)->unique();
            $table->string('status', 10)->default('lobby');          // lobby | playing | finished
            $table->foreignId('map_id')->constrained()->restrictOnDelete();
            $table->foreignId('killer_character_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('host_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('seed', 64);
            $table->json('state')->nullable();                        // GameState::toArray()
            $table->unsignedInteger('version')->default(0);           // +1 à chaque commande acceptée
            $table->json('config')->nullable();                       // GameConfig::toArray()
            $table->unsignedSmallInteger('turn_timer_seconds')->nullable(); // null = sans limite
            $table->timestamp('turn_deadline_at')->nullable();
            $table->string('winner_side', 10)->nullable();
            $table->string('win_reason', 50)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'turn_deadline_at']);
        });

        Schema::create('game_players', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('side', 10)->nullable();                   // killer | survivors | null (pas encore choisi)
            $table->json('survivor_slots')->nullable();               // ["S1", "S3"]
            $table->boolean('ready')->default(false);
            $table->timestamps();

            $table->unique(['game_id', 'user_id']);
        });

        Schema::create('game_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('sequence');
            $table->unsignedInteger('version');                       // version de la partie produite par la commande
            $table->string('type', 60);
            $table->string('visibility', 10);                         // public | killer | survivors
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('payload');
            $table->timestamp('created_at')->nullable();

            $table->unique(['game_id', 'sequence']);
        });

        // Clé étrangère annoncée à l'étape 1. SQLite ne sait pas l'ajouter après coup :
        // le nettoyage est alors assuré par Game::deleting().
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('role_user', function (Blueprint $table) {
                $table->foreign('game_id')->references('id')->on('games')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('role_user', fn (Blueprint $table) => $table->dropForeign(['game_id']));
        }

        Schema::dropIfExists('game_events');
        Schema::dropIfExists('game_players');
        Schema::dropIfExists('games');
    }
};
