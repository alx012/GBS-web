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
        Schema::create('waste_reductions', function (Blueprint $table) {
            $table->id();
            $table->integer('plan_id')->nullable()->comment('計畫ID');
            $table->string('construction_form')->nullable()->comment('構造形式');
            $table->string('system_formwork')->nullable()->comment('系統模版');
            $table->string('precast_exterior_wall')->nullable()->comment('預鑄外牆');
            $table->string('precast_beam_column')->nullable()->comment('預鑄梁柱');
            $table->string('precast_slab')->nullable()->comment('預鑄樓版');
            $table->string('precast_bathroom')->nullable()->comment('預鑄浴廁');
            $table->string('dry_partition')->nullable()->comment('乾式隔間');
            $table->string('particulate_pollutant_control_efficiency')->nullable()->comment('粒狀污染物防制效率');
            $table->decimal('recycled_building_material_usage_rate')->nullable()->comment('再生建材使用率');
            $table->decimal('indicator_score', 20, 10)->nullable()->comment('指標得分');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('waste_reductions');
    }
};
