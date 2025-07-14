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
        Schema::create('air_conditionings', function (Blueprint $table) {
            $table->id();
            $table->integer('plan_id')->nullable()->comment('計畫ID');
            $table->string('air_conditioning_host')->nullable()->comment('空調主機');
            $table->decimal('max_ac_capacity_usrt')->nullable()->comment('最大空調容量（USRT）');
            $table->decimal('host_efficiency_coefficient')->nullable()->comment('主機效率係數');
            $table->decimal('heat_source_system_power_ratio_prs')->nullable()->comment('熱源系統功率比PRs');
            $table->decimal('air_supply_system_power_ratio_prf')->nullable()->comment('送風系統功率比PRf');
            $table->decimal('water_supply_system_power_ratio_prp')->nullable()->comment('送水系統功率比PRp');
            $table->string('chilled_water_host_control_system')->nullable()->comment('冰水主機台數控制系統');
            $table->string('ice_storage_ac_system')->nullable()->comment('儲冰空調系統');
            $table->string('absorption_heat_pump_refrigerator')->nullable()->comment('吸收式或熱泵式冷凍機');
            $table->string('variable_refrigerant_volume_vrv')->nullable()->comment('變冷媒量熱源VRV');
            $table->string('variable_frequency_host')->nullable()->comment('變頻主機');
            $table->string('co2_concentration_outside_air_control')->nullable()->comment('CO2濃度外氣量控制系統');
            $table->string('total_heat_exchanger_system')->nullable()->comment('全熱交換器系統');
            $table->string('outside_air_cooling_system')->nullable()->comment('外氣冷房系統');
            $table->string('ac_fan_combined_system')->nullable()->comment('空調風扇並用系統');
            $table->string('air_supply_system_energy_saving_tech')->nullable()->comment('送風系統節能技術');
            $table->string('primary_chilled_water_variable_frequency')->nullable()->comment('送水系統-一次冰水變頻系統');
            $table->string('variable_frequency_stepless_speed')->nullable()->comment('送水系統-變頻無段變速');
            $table->string('chilled_water_pump_control')->nullable()->comment('送水系統-冰水泵台數控制');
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
        Schema::dropIfExists('air_conditionings');
    }
};
