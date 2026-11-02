<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maps', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('active')->default(false); // activée seulement si le plateau est valide
            $table->string('code')->unique();
            $table->unsignedInteger('width')->default(1000);  // taille du canevas SVG
            $table->unsignedInteger('height')->default(700);
            $table->timestamps();
        });

        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('map_id')->constrained()->cascadeOnDelete();
            $table->string('code', 10);
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('active')->default(true);
            $table->string('zone', 10);                    // red | blue | green
            $table->boolean('is_item_location')->default(false);
            $table->boolean('is_radio')->default(false);
            $table->string('exit_type', 10)->nullable();   // main | hidden | null
            $table->integer('x')->default(0);
            $table->integer('y')->default(0);
            $table->timestamps();

            $table->unique(['map_id', 'code']);
        });

        // Table d'adjacence non orientée : on stocke toujours from_location_id < to_location_id.
        Schema::create('location_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('map_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_location_id')->constrained('locations')->cascadeOnDelete();
            $table->foreignId('to_location_id')->constrained('locations')->cascadeOnDelete();
            $table->string('type', 10)->default('open');   // open | door | secret_1 | secret_2
            $table->timestamps();

            $table->unique(['from_location_id', 'to_location_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('location_links');
        Schema::dropIfExists('locations');
        Schema::dropIfExists('maps');
    }
};
