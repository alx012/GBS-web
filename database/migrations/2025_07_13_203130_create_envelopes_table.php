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
        Schema::create('envelopes', function (Blueprint $table) {
            $table->id();
            $table->integer('plan_id')->nullable()->comment('計畫ID');
            $table->string('roof_material')->nullable()->comment('屋頂材質');
            $table->string('wall_material')->nullable()->comment('外牆材質');
            $table->decimal('window_ratio')->nullable()->comment('開窗率（%）');
            $table->decimal('glass_heat_transfer_rate')->nullable()->comment('玻璃熱傳遞率');
            $table->decimal('glass_shading_transmittance')->nullable()->comment('玻璃外遮陽x日射透過率');
            $table->decimal('total_facade_window_area')->nullable()->comment('總立面開窗面積');
            $table->decimal('total_facade_wall_area')->nullable()->comment('總立面實牆面積');
            $table->decimal('indicator_score', 20, 10)->nullable()->comment('指標得分');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('envelopes');
    }
};
