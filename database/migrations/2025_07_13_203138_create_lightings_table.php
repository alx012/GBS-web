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
        Schema::create('lightings', function (Blueprint $table) {
            $table->id();
            $table->integer('plan_id')->nullable()->comment('計畫ID');
            $table->string('lighting_system')->nullable()->comment('燈具系統');
            $table->decimal('lighting_efficiency_coefficient_ier')->nullable()->comment('燈具效率係數(IER)');
            $table->decimal('lighting_power_coefficient_idr')->nullable()->comment('照明功率係數(IDR)');
            $table->decimal('renewable_energy_saving_ratio')->nullable()->comment('再生能源節能比例(%)');
            $table->string('building_energy_management_efficiency_beta2')->nullable()->comment('建築能源管理系統效率(Beta2)');
            $table->decimal('indicator_score', 20, 10)->nullable()->comment('指標得分');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lightings');
    }
};
