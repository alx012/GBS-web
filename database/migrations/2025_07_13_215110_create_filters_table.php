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
        Schema::create('filters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('level_id')->constrained('levels')->onDelete('cascade');
            $table->string('table_name')->comment('表格名稱');
            $table->string('table_title')->comment('表格標題');
            $table->string('field_name')->comment('欄位名稱');
            $table->string('field_title')->comment('欄位標題');
            $table->string('value_one')->comment('欄位值一');
            $table->string('value_two')->nullable()->comment('欄位值二');
            $table->boolean('is_numeric')->default(false)->comment('是否為數字');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('filters');
    }
};
