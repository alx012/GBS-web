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
        Schema::create('sewage_wastes', function (Blueprint $table) {
            $table->id();
            $table->integer('plan_id')->nullable()->comment('計畫ID');

            // 垃圾處理措施
            $table->string('measure_1_local_garbage_system')->nullable()->comment('措施1：當地政府設有垃圾不落地等清運系統，無須設置專用垃圾集中場及密閉式垃圾箱者');
            $table->string('measure_2_food_waste_recycling_facility')->nullable()->comment('措施2：設有廚餘收集處理再利用設施並於基地內確實執行資源化再利用者（必須有發酵、乾燥處理相關計畫書及設備說明，限已完工建築申請）');
            $table->string('measure_3_food_waste_collection_facility')->nullable()->comment('措施3：設有廚餘集中收集設施並定期委外清運處理，但無當地資源化再利用者');
            $table->string('measure_4_leaf_composting_system')->nullable()->comment('措施4：設有落葉堆肥處理再利用系統者（必須有絞碎、翻堆、發酵處理相關計畫書及設備說明，限已完工建築申請）');
            $table->string('measure_5_garbage_preprocessing_facility')->nullable()->comment('措施5：設置冷藏、冷凍或壓縮等垃圾前置處理設施者');
            $table->string('measure_6_adequate_garbage_collection_area')->nullable()->comment('措施6：設有空間充足且運出動線說明合理之專用垃圾集中場（運出路徑必須有明確之圖示）');
            $table->string('measure_7_landscaped_garbage_area')->nullable()->comment('措施7：專用垃圾集中場有綠化、美化或景觀化的設計處理者');
            $table->string('measure_8_waste_classification_system')->nullable()->comment('措施8：設置具體執行資源垃圾分類回收系統並有確實執行成效者');
            $table->string('measure_9_enclosed_garbage_containers')->nullable()->comment('措施9：設置防止動物咬食且衛生可靠的密閉式垃圾箱者');
            $table->string('measure_10_regular_cleaning_maintenance')->nullable()->comment('措施10：垃圾集中場有定期清洗及衛生消毒且現場長期維持良好者（限已完工建築申請）');
            $table->string('measure_11_incense_burning_facility')->nullable()->comment('措施11：集合住宅大樓設有公共燒香燒金銀紙的空間及固定專用焚燒設備者');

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
        Schema::dropIfExists('sewage_wastes');
    }
};
