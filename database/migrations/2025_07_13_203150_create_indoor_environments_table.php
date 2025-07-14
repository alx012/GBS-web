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
        Schema::create('indoor_environments', function (Blueprint $table) {
            $table->id();
            $table->integer('plan_id')->nullable()->comment('計畫ID');
            $table->string('exterior_wall_thickness')->nullable()->comment('外牆厚度');
            $table->string('window_thickness')->nullable()->comment('窗厚度');
            $table->string('slab_thickness')->nullable()->comment('樓版厚度');
            $table->string('visible_light_transmittance')->nullable()->comment('可見光透光率');
            $table->string('artificial_lighting_condition')->nullable()->comment('人工照明狀況');
            $table->string('building_decoration_amount')->nullable()->comment('建築裝修量');
            $table->string('green_building_material_usage_rate')->nullable()->comment('綠建材使用率');
            $table->string('ecological_building_material_items')->nullable()->comment('生態建材項目');
            $table->decimal('indicator_score', 20, 10)->nullable()->comment('指標得分');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('indoor_environments');
    }
};
