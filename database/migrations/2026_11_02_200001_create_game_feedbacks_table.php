<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Avis des joueurs en fin de partie (bêta, équilibrage). Table technique : pas de name/description. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('game_feedbacks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('side', 10);                 // camp joué : killer | survivors
            $table->unsignedTinyInteger('rating');      // plaisir de jeu, 1 à 5
            $table->string('balance', 25);              // killer_too_strong | balanced | survivors_too_strong
            $table->text('comment')->nullable();
            $table->timestamps();

            $table->unique(['game_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_feedbacks');
    }
};
