<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table pivot role_user.
 *
 * Colonne de scope game_id :
 *  - NULL      => le rôle s'applique globalement, à toutes les parties ;
 *  - un id     => le rôle ne vaut que pour cette partie.
 *
 * La clé étrangère vers games sera ajoutée par la migration qui crée
 * la table games (étape 4 de la roadmap).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('role_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('game_id')->nullable()->index();
            $table->timestamps();

            $table->index(['user_id', 'role_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_user');
    }
};
