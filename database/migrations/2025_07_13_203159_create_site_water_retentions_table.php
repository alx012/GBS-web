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
        Schema::create('site_water_retentions', function (Blueprint $table) {
            $table->id();
            $table->integer('plan_id')->nullable()->comment('計畫ID');
            $table->string('water_retention_design_method')->nullable()->comment('保水設計方法');
            $table->string('design_variable_1')->nullable()->comment('設計變數1');
            $table->decimal('design_value_1')->nullable()->comment('設計值1');
            $table->string('design_variable_2')->nullable()->comment('設計變數2');
            $table->decimal('design_value_2')->nullable()->comment('設計值2');
            $table->decimal('indicator_score', 20, 10)->nullable()->comment('指標得分');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('site_water_retentions');
    }
};
