<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('killer_characters', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('active')->default(true);
            $table->string('code')->unique();
            $table->unsignedTinyInteger('base_strength');
            $table->unsignedTinyInteger('stealth_steps')->nullable();
            $table->json('levels')->nullable(); // [{ "level": 2, "description": "..." }, ...]
            $table->timestamps();
        });

        Schema::create('survivor_characters', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('active')->default(true);
            $table->string('code')->unique();
            $table->string('ability_code')->nullable();          // hook PHP dans app/Game/Characters
            $table->text('ability_description')->nullable();
            $table->unsignedTinyInteger('inventory_size')->nullable(); // null = illimité
            $table->json('starting_items')->nullable();          // codes de cartes
            $table->timestamps();
        });

        Schema::create('cards', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();             // texte affiché sur la carte
            $table->boolean('active')->default(true);
            $table->string('code')->unique();
            $table->string('deck', 10);                          // skill | search | discover
            $table->string('speed', 10)->nullable();             // fast | slow | special | attack (cartes du Tueur)
            $table->unsignedTinyInteger('cost')->default(0);
            $table->boolean('noisy')->default(false);
            $table->boolean('permanent')->default(false);
            $table->unsignedTinyInteger('unlock_level')->nullable();
            $table->string('effect_code')->nullable();           // classe PHP dans app/Game/Effects
            $table->json('params')->nullable();
            $table->unsignedTinyInteger('copies')->default(1);
            $table->foreignId('killer_character_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['deck', 'killer_character_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cards');
        Schema::dropIfExists('survivor_characters');
        Schema::dropIfExists('killer_characters');
    }
};
