<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('urban_climate_distances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('urban_climate_id')->constrained()->onDelete('cascade');
            $table->unsignedBigInteger('shape_from_id');
            $table->unsignedBigInteger('shape_to_id');
            $table->decimal('distance')->nullable();
            $table->timestamps();

            $table->index(['shape_from_id', 'shape_to_id']);
            $table->index('distance');

            $table->unique(['shape_from_id', 'shape_to_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('urban_climate_distances');
    }
};
