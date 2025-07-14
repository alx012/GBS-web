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
        Schema::create('field_translations', function (Blueprint $table) {
            $table->id();
            $table->string('table_name')->comment('表格名稱');
            $table->string('field_name')->comment('欄位名稱（英文）');
            $table->string('chinese_name')->comment('欄位中文名稱');
            $table->boolean('is_numeric')->default(false);
            $table->timestamps();

            // 建立複合索引以提升查詢效能
            $table->index(['table_name', 'field_name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('field_translations');
    }
};
