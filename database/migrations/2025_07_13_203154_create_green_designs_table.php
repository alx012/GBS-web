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
        Schema::create('green_designs', function (Blueprint $table) {
            $table->id();
            $table->integer('plan_id')->nullable()->comment('計畫ID');
            $table->string('planting_location')->nullable()->comment('植栽位置');
            $table->string('planting_type')->nullable()->comment('植栽種類');
            $table->decimal('planting_area_sqm')->nullable()->comment('植栽面積(平方公尺)');
            $table->decimal('native_bird_butterfly_plant_ratio')->nullable()->comment('原生或誘鳥誘蝶植物比例(%)');
            $table->decimal('indicator_score', 20, 10)->nullable()->comment('指標得分');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('green_designs');
    }
};
