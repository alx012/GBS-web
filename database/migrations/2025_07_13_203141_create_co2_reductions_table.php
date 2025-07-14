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
        Schema::create('co2_reductions', function (Blueprint $table) {
            $table->id();
            $table->integer('plan_id')->nullable()->comment('計畫ID');
            $table->string('construction_form')->nullable()->comment('構造形式');
            $table->string('partition_wall_form')->nullable()->comment('隔間牆形式');
            $table->string('exterior_wall_form')->nullable()->comment('外牆形式');
            $table->string('precast_integrated_bathroom')->nullable()->comment('預鑄整體衛浴');
            $table->string('seismic_upgrade_design')->nullable()->comment('耐震力升級設計');
            $table->string('rc_beam_column_cover_increase')->nullable()->comment('RC梁柱保護層增加量');
            $table->string('rc_slab_cover_increase')->nullable()->comment('RC樓版保護層增加量');
            $table->string('roof_waterproof_layer')->nullable()->comment('屋頂防水層');
            $table->string('ac_equipment_piping')->nullable()->comment('空調設備管路');
            $table->string('plumbing_sanitary_piping')->nullable()->comment('給排水衛生設備管路');
            $table->string('electrical_communication_wiring')->nullable()->comment('電器通信線路');
            $table->decimal('recycled_building_material_coefficient')->nullable()->comment('再生建材使用係數');
            $table->decimal('indicator_score', 20, 10)->nullable()->comment('指標得分');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('co2_reductions');
    }
};
