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
        Schema::create('water_resources', function (Blueprint $table) {
            $table->id();
            $table->integer('plan_id')->nullable()->comment('計畫ID');

            // 便器相關欄位
            $table->decimal('no_urinal_installation')->nullable()->comment('項目1:無設置大便器');
            $table->decimal('non_water_saving_toilet_rate')->nullable()->comment('項目2:無省水標章的馬桶之採用率(%)');
            $table->decimal('one_stage_water_saving_toilet_rate', 20, 10)->nullable()->comment('項目3:具省水標章的一段式馬桶或單段式省水型沖水閥式便器之採用率(%)');
            $table->decimal('two_stage_water_saving_toilet_9l_rate', 20, 10)->nullable()->comment('項目4:具省水標章的兩段式馬桶(大號9公升/小號4.5公升以下)或兩段式省水型沖水閥式便器之採用率(%)');
            $table->decimal('two_stage_water_saving_toilet_6l_rate', 20, 10)->nullable()->comment('項目5:具省水標章的兩段式馬桶(大號6公升/小號3公升以下)之採用率(%)');

            // 小便器相關欄位
            $table->decimal('no_small_urinal_installation')->nullable()->comment('項目6:無設置小便器');
            $table->decimal('non_auto_sensing_urinal_rate')->nullable()->comment('項目7:無自動感應沖便器且無節水沖洗設計之小便器採用率(%)');
            $table->decimal('auto_sensing_urinal_rate')->nullable()->comment('項目8:自動感應沖便器或有節水沖洗設計之小便器採用率(%)');

            // 水栓相關欄位
            $table->decimal('no_faucet_installation')->nullable()->comment('項目9:無設置水拴或全部為免評估之水拴');
            $table->decimal('non_water_saving_faucet_rate')->nullable()->comment('項目10:水拴無省水標章且無裝置省水閥、節流器、起泡器等省水配件或器材者之採用率(%)');
            $table->decimal('water_saving_faucet_rate')->nullable()->comment('項目11:水拴具省水標章或裝置省水閥、節流器、起泡器等省水配件或器材之採用率(%)');
            $table->decimal('auto_sensing_faucet_rate')->nullable()->comment('項目12:自動感應水拴或自閉式水拴之採用率(%)');

            // 浴缸或淋浴設備相關欄位
            $table->text('bathtub_shower_equipment')->nullable()->comment('項目13:浴缸或淋浴設備');
            $table->string('private_massage_bathtub_rate')->nullable()->comment('項目14:私人用按摩浴缸或豪華型SPA淋浴設備之浴室單元比例');

            // 大耗水項目相關欄位
            $table->string('has_water_facility_over_100sqm')->nullable()->comment('具有大耗水項目─ 親水設施面積達100平方公尺以上');
            $table->string('has_private_massage_bathtub')->nullable()->comment('具有大耗水項目─ 具有私人用按摩浴缸或豪華型SPA淋浴設備1處以上');
            $table->string('is_large_scale_development')->nullable()->comment('具有大耗水項目─ 屬於大規模開發案例');
            $table->string('water_consumption_compensation_measures')->nullable()->comment('具有大耗水項目之彌補措施');

            // 雨水貯集措施
            $table->decimal('rainwater_storage_volume', 20, 10)->nullable()->comment('雨水貯集措施體積(立方公尺)');

            // 得分
            $table->decimal('score', 20, 10)->nullable()->comment('得分');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('water_resources');
    }
};
