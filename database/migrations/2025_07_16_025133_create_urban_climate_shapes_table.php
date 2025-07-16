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
        Schema::create('urban_climate_shapes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('urban_climate_id')->constrained()->onDelete('cascade');
            $table->decimal('height')->nullable();
            $table->decimal('area')->nullable();
            $table->boolean('is_target')->default(false);
            $table->json('coordinates')->nullable();
            $table->string('type')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('urban_climate_shapes');
    }
};
