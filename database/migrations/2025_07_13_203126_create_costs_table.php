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
        Schema::create('costs', function (Blueprint $table) {
            $table->id();
            $table->integer('plan_id')->nullable()->comment('計畫ID');
            $table->integer('envelope_design_plan')->nullable()->comment('外殼設計方案');
            $table->integer('air_conditioning_design_plan')->nullable()->comment('空調設計方案');
            $table->integer('lighting_design_plan')->nullable()->comment('照明設計方案');
            $table->integer('co2_reduction_plan')->nullable()->comment('CO2減量方案');
            $table->integer('waste_reduction_plan')->nullable()->comment('廢棄物減量方案');
            $table->integer('indoor_environment_design_plan')->nullable()->comment('室內環境設計方案');
            $table->integer('biodiversity_plan')->nullable()->comment('生物多樣性方案');
            $table->integer('green_design_plan')->nullable()->comment('綠化量設計方案');
            $table->integer('site_water_retention_design_plan')->nullable()->comment('基地保水設計方案');
            $table->integer('water_resource_saving_plan')->nullable()->comment('水資源節省方案');
            $table->integer('sewage_waste_improvement_plan')->nullable()->comment('污水垃圾改善方案');
            $table->decimal('total_cost', 15, 4)->nullable()->comment('總成本');
            $table->decimal('unit_cost_per_ping', 15, 4)->nullable()->comment('單位成本（元/坪）');
            $table->decimal('unit_cost_per_sqm', 15, 4)->nullable()->comment('單位成本（元/平方公尺）');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('costs');
    }
};
