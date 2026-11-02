<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('game_players', function (Blueprint $table) {
            // Personnage incarné par emplacement : {"S1": "odile", "S3": "hugo"}
            $table->json('characters')->nullable()->after('survivor_slots');
        });
    }

    public function down(): void
    {
        Schema::table('game_players', fn (Blueprint $table) => $table->dropColumn('characters'));
    }
};
