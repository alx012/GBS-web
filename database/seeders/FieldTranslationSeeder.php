<?php

namespace Database\Seeders;

use App\Models\FieldTranslation;
use Illuminate\Database\Seeder;

class FieldTranslationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $translations = [
            ['table_name' => 'costs', 'field_name' => 'envelope_design_plan', 'chinese_name' => '外殼設計方案', 'is_numeric' => true],
            ['table_name' => 'costs', 'field_name' => 'air_conditioning_design_plan', 'chinese_name' => '空調設計方案', 'is_numeric' => true],
            ['table_name' => 'costs', 'field_name' => 'lighting_design_plan', 'chinese_name' => '照明設計方案', 'is_numeric' => true],
            ['table_name' => 'costs', 'field_name' => 'co2_reduction_plan', 'chinese_name' => 'CO2減量方案', 'is_numeric' => true],
            ['table_name' => 'costs', 'field_name' => 'waste_reduction_plan', 'chinese_name' => '廢棄物減量方案', 'is_numeric' => true],
            ['table_name' => 'costs', 'field_name' => 'indoor_environment_design_plan', 'chinese_name' => '室內環境設計方案', 'is_numeric' => true],
            ['table_name' => 'costs', 'field_name' => 'biodiversity_plan', 'chinese_name' => '生物多樣性方案', 'is_numeric' => true],
            ['table_name' => 'costs', 'field_name' => 'green_design_plan', 'chinese_name' => '綠化量設計方案', 'is_numeric' => true],
            ['table_name' => 'costs', 'field_name' => 'site_water_retention_design_plan', 'chinese_name' => '基地保水設計方案', 'is_numeric' => true],
            ['table_name' => 'costs', 'field_name' => 'water_resource_saving_plan', 'chinese_name' => '水資源節省方案', 'is_numeric' => true],
            ['table_name' => 'costs', 'field_name' => 'sewage_waste_improvement_plan', 'chinese_name' => '污水垃圾改善方案', 'is_numeric' => true],
            ['table_name' => 'costs', 'field_name' => 'total_cost', 'chinese_name' => '總成本', 'is_numeric' => true],
            ['table_name' => 'costs', 'field_name' => 'unit_cost_per_ping', 'chinese_name' => '單位成本（元/坪）', 'is_numeric' => true],
            ['table_name' => 'costs', 'field_name' => 'unit_cost_per_sqm', 'chinese_name' => '單位成本（元/平方公尺）', 'is_numeric' => true],

            ['table_name' => 'envelopes', 'field_name' => 'roof_material', 'chinese_name' => '屋頂材質', 'is_numeric' => false],
            ['table_name' => 'envelopes', 'field_name' => 'wall_material', 'chinese_name' => '外牆材質', 'is_numeric' => false],
            ['table_name' => 'envelopes', 'field_name' => 'window_ratio', 'chinese_name' => '開窗率（%）', 'is_numeric' => true],
            ['table_name' => 'envelopes', 'field_name' => 'glass_heat_transfer_rate', 'chinese_name' => '玻璃熱傳遞率', 'is_numeric' => true],
            ['table_name' => 'envelopes', 'field_name' => 'glass_shading_transmittance', 'chinese_name' => '玻璃外遮陽x日射透過率', 'is_numeric' => true],
            ['table_name' => 'envelopes', 'field_name' => 'total_facade_window_area', 'chinese_name' => '總立面開窗面積', 'is_numeric' => true],
            ['table_name' => 'envelopes', 'field_name' => 'total_facade_wall_area', 'chinese_name' => '總立面實牆面積', 'is_numeric' => true],
            ['table_name' => 'envelopes', 'field_name' => 'indicator_score', 'chinese_name' => '指標得分', 'is_numeric' => true],

            ['table_name' => 'air_conditionings', 'field_name' => 'air_conditioning_host', 'chinese_name' => '空調主機', 'is_numeric' => false],
            ['table_name' => 'air_conditionings', 'field_name' => 'max_ac_capacity_usrt', 'chinese_name' => '最大空調容量（USRT）', 'is_numeric' => true],
            ['table_name' => 'air_conditionings', 'field_name' => 'host_efficiency_coefficient', 'chinese_name' => '主機效率係數', 'is_numeric' => true],
            ['table_name' => 'air_conditionings', 'field_name' => 'heat_source_system_power_ratio_prs', 'chinese_name' => '熱源系統功率比PRs', 'is_numeric' => true],
            ['table_name' => 'air_conditionings', 'field_name' => 'air_supply_system_power_ratio_prf', 'chinese_name' => '送風系統功率比PRf', 'is_numeric' => true],
            ['table_name' => 'air_conditionings', 'field_name' => 'water_supply_system_power_ratio_prp', 'chinese_name' => '送水系統功率比PRp', 'is_numeric' => true],
            ['table_name' => 'air_conditionings', 'field_name' => 'chilled_water_host_control_system', 'chinese_name' => '冰水主機台數控制系統', 'is_numeric' => false],
            ['table_name' => 'air_conditionings', 'field_name' => 'ice_storage_ac_system', 'chinese_name' => '儲冰空調系統', 'is_numeric' => false],
            ['table_name' => 'air_conditionings', 'field_name' => 'absorption_heat_pump_refrigerator', 'chinese_name' => '吸收式或熱泵式冷凍機', 'is_numeric' => false],
            ['table_name' => 'air_conditionings', 'field_name' => 'variable_refrigerant_volume_vrv', 'chinese_name' => '變冷媒量熱源VRV', 'is_numeric' => false],
            ['table_name' => 'air_conditionings', 'field_name' => 'variable_frequency_host', 'chinese_name' => '變頻主機', 'is_numeric' => false],
            ['table_name' => 'air_conditionings', 'field_name' => 'co2_concentration_outside_air_control', 'chinese_name' => 'CO2濃度外氣量控制系統', 'is_numeric' => false],
            ['table_name' => 'air_conditionings', 'field_name' => 'total_heat_exchanger_system', 'chinese_name' => '全熱交換器系統', 'is_numeric' => false],
            ['table_name' => 'air_conditionings', 'field_name' => 'outside_air_cooling_system', 'chinese_name' => '外氣冷房系統', 'is_numeric' => false],
            ['table_name' => 'air_conditionings', 'field_name' => 'ac_fan_combined_system', 'chinese_name' => '空調風扇並用系統', 'is_numeric' => false],
            ['table_name' => 'air_conditionings', 'field_name' => 'air_supply_system_energy_saving_tech', 'chinese_name' => '送風系統節能技術', 'is_numeric' => false],
            ['table_name' => 'air_conditionings', 'field_name' => 'primary_chilled_water_variable_frequency', 'chinese_name' => '送水系統-一次冰水變頻系統', 'is_numeric' => false],
            ['table_name' => 'air_conditionings', 'field_name' => 'variable_frequency_stepless_speed', 'chinese_name' => '送水系統-變頻無段變速', 'is_numeric' => false],
            ['table_name' => 'air_conditionings', 'field_name' => 'chilled_water_pump_control', 'chinese_name' => '送水系統-冰水泵台數控制', 'is_numeric' => false],
            ['table_name' => 'air_conditionings', 'field_name' => 'renewable_energy_saving_ratio', 'chinese_name' => '再生能源節能比例(%)', 'is_numeric' => true],
            ['table_name' => 'air_conditionings', 'field_name' => 'building_energy_management_efficiency_beta2', 'chinese_name' => '建築能源管理系統效率(Beta2)', 'is_numeric' => false],
            ['table_name' => 'air_conditionings', 'field_name' => 'indicator_score', 'chinese_name' => '指標得分', 'is_numeric' => true],

            ['table_name' => 'lightings', 'field_name' => 'lighting_system', 'chinese_name' => '燈具系統', 'is_numeric' => false],
            ['table_name' => 'lightings', 'field_name' => 'lighting_efficiency_coefficient_ier', 'chinese_name' => '燈具效率係數(IER)', 'is_numeric' => true],
            ['table_name' => 'lightings', 'field_name' => 'lighting_power_coefficient_idr', 'chinese_name' => '照明功率係數(IDR)', 'is_numeric' => true],
            ['table_name' => 'lightings', 'field_name' => 'renewable_energy_saving_ratio', 'chinese_name' => '再生能源節能比例(%)', 'is_numeric' => true],
            ['table_name' => 'lightings', 'field_name' => 'building_energy_management_efficiency_beta2', 'chinese_name' => '建築能源管理系統效率(Beta2)', 'is_numeric' => false],
            ['table_name' => 'lightings', 'field_name' => 'indicator_score', 'chinese_name' => '指標得分', 'is_numeric' => true],

            ['table_name' => 'co2_reductions', 'field_name' => 'construction_form', 'chinese_name' => '構造形式', 'is_numeric' => false],
            ['table_name' => 'co2_reductions', 'field_name' => 'partition_wall_form', 'chinese_name' => '隔間牆形式', 'is_numeric' => false],
            ['table_name' => 'co2_reductions', 'field_name' => 'exterior_wall_form', 'chinese_name' => '外牆形式', 'is_numeric' => false],
            ['table_name' => 'co2_reductions', 'field_name' => 'precast_integrated_bathroom', 'chinese_name' => '預鑄整體衛浴', 'is_numeric' => false],
            ['table_name' => 'co2_reductions', 'field_name' => 'seismic_upgrade_design', 'chinese_name' => '耐震力升級設計', 'is_numeric' => false],
            ['table_name' => 'co2_reductions', 'field_name' => 'rc_beam_column_cover_increase', 'chinese_name' => 'RC梁柱保護層增加量', 'is_numeric' => false],
            ['table_name' => 'co2_reductions', 'field_name' => 'rc_slab_cover_increase', 'chinese_name' => 'RC樓版保護層增加量', 'is_numeric' => false],
            ['table_name' => 'co2_reductions', 'field_name' => 'roof_waterproof_layer', 'chinese_name' => '屋頂防水層', 'is_numeric' => false],
            ['table_name' => 'co2_reductions', 'field_name' => 'ac_equipment_piping', 'chinese_name' => '空調設備管路', 'is_numeric' => false],
            ['table_name' => 'co2_reductions', 'field_name' => 'plumbing_sanitary_piping', 'chinese_name' => '給排水衛生設備管路', 'is_numeric' => false],
            ['table_name' => 'co2_reductions', 'field_name' => 'electrical_communication_wiring', 'chinese_name' => '電器通信線路', 'is_numeric' => false],
            ['table_name' => 'co2_reductions', 'field_name' => 'recycled_building_material_coefficient', 'chinese_name' => '再生建材使用係數', 'is_numeric' => true],
            ['table_name' => 'co2_reductions', 'field_name' => 'indicator_score', 'chinese_name' => '指標得分', 'is_numeric' => true],

            ['table_name' => 'waste_reductions', 'field_name' => 'construction_form', 'chinese_name' => '構造形式', 'is_numeric' => false],
            ['table_name' => 'waste_reductions', 'field_name' => 'system_formwork', 'chinese_name' => '系統模版', 'is_numeric' => false],
            ['table_name' => 'waste_reductions', 'field_name' => 'precast_exterior_wall', 'chinese_name' => '預鑄外牆', 'is_numeric' => false],
            ['table_name' => 'waste_reductions', 'field_name' => 'precast_beam_column', 'chinese_name' => '預鑄梁柱', 'is_numeric' => false],
            ['table_name' => 'waste_reductions', 'field_name' => 'precast_slab', 'chinese_name' => '預鑄樓版', 'is_numeric' => false],
            ['table_name' => 'waste_reductions', 'field_name' => 'precast_bathroom', 'chinese_name' => '預鑄浴廁', 'is_numeric' => false],
            ['table_name' => 'waste_reductions', 'field_name' => 'dry_partition', 'chinese_name' => '乾式隔間', 'is_numeric' => false],
            ['table_name' => 'waste_reductions', 'field_name' => 'particulate_pollutant_control_efficiency', 'chinese_name' => '粒狀污染物防制效率', 'is_numeric' => false],
            ['table_name' => 'waste_reductions', 'field_name' => 'recycled_building_material_usage_rate', 'chinese_name' => '再生建材使用率', 'is_numeric' => true],
            ['table_name' => 'waste_reductions', 'field_name' => 'indicator_score', 'chinese_name' => '指標得分', 'is_numeric' => true],

            ['table_name' => 'indoor_environments', 'field_name' => 'exterior_wall_thickness', 'chinese_name' => '外牆厚度', 'is_numeric' => false],
            ['table_name' => 'indoor_environments', 'field_name' => 'window_thickness', 'chinese_name' => '窗厚度', 'is_numeric' => false],
            ['table_name' => 'indoor_environments', 'field_name' => 'slab_thickness', 'chinese_name' => '樓版厚度', 'is_numeric' => false],
            ['table_name' => 'indoor_environments', 'field_name' => 'visible_light_transmittance', 'chinese_name' => '可見光透光率', 'is_numeric' => false],
            ['table_name' => 'indoor_environments', 'field_name' => 'artificial_lighting_condition', 'chinese_name' => '人工照明狀況', 'is_numeric' => false],
            ['table_name' => 'indoor_environments', 'field_name' => 'building_decoration_amount', 'chinese_name' => '建築裝修量', 'is_numeric' => false],
            ['table_name' => 'indoor_environments', 'field_name' => 'green_building_material_usage_rate', 'chinese_name' => '綠建材使用率', 'is_numeric' => false],
            ['table_name' => 'indoor_environments', 'field_name' => 'ecological_building_material_items', 'chinese_name' => '生態建材項目', 'is_numeric' => false],
            ['table_name' => 'indoor_environments', 'field_name' => 'indicator_score', 'chinese_name' => '指標得分', 'is_numeric' => true],

            ['table_name' => 'green_designs', 'field_name' => 'planting_location', 'chinese_name' => '植栽位置', 'is_numeric' => false],
            ['table_name' => 'green_designs', 'field_name' => 'planting_type', 'chinese_name' => '植栽種類', 'is_numeric' => false],
            ['table_name' => 'green_designs', 'field_name' => 'planting_area_sqm', 'chinese_name' => '植栽面積(平方公尺)', 'is_numeric' => true],
            ['table_name' => 'green_designs', 'field_name' => 'native_bird_butterfly_plant_ratio', 'chinese_name' => '原生或誘鳥誘蝶植物比例(%)', 'is_numeric' => true],
            ['table_name' => 'green_designs', 'field_name' => 'indicator_score', 'chinese_name' => '指標得分', 'is_numeric' => true],

            ['table_name' => 'site_water_retentions', 'field_name' => 'water_retention_design_method', 'chinese_name' => '保水設計方法', 'is_numeric' => false],
            ['table_name' => 'site_water_retentions', 'field_name' => 'design_variable_1', 'chinese_name' => '設計變數1', 'is_numeric' => false],
            ['table_name' => 'site_water_retentions', 'field_name' => 'design_value_1', 'chinese_name' => '設計值1', 'is_numeric' => true],
            ['table_name' => 'site_water_retentions', 'field_name' => 'design_variable_2', 'chinese_name' => '設計變數2', 'is_numeric' => false],
            ['table_name' => 'site_water_retentions', 'field_name' => 'design_value_2', 'chinese_name' => '設計值2', 'is_numeric' => true],
            ['table_name' => 'site_water_retentions', 'field_name' => 'indicator_score', 'chinese_name' => '指標得分', 'is_numeric' => true],

            ['table_name' => 'water_resources', 'field_name' => 'no_urinal_installation', 'chinese_name' => '項目1:無設置大便器', 'is_numeric' => true],
            ['table_name' => 'water_resources', 'field_name' => 'non_water_saving_toilet_rate', 'chinese_name' => '項目2:無省水標章的馬桶之採用率(%)', 'is_numeric' => true],
            ['table_name' => 'water_resources', 'field_name' => 'one_stage_water_saving_toilet_rate', 'chinese_name' => '項目3:具省水標章的一段式馬桶或單段式省水型沖水閥式便器之採用率(%)', 'is_numeric' => true],
            ['table_name' => 'water_resources', 'field_name' => 'two_stage_water_saving_toilet_9l_rate', 'chinese_name' => '項目4:具省水標章的兩段式馬桶(大號9公升/小號4.5公升以下)或兩段式省水型沖水閥式便器之採用率(%)', 'is_numeric' => true],
            ['table_name' => 'water_resources', 'field_name' => 'two_stage_water_saving_toilet_6l_rate', 'chinese_name' => '項目5:具省水標章的兩段式馬桶(大號6公升/小號3公升以下)之採用率(%)', 'is_numeric' => true],
            ['table_name' => 'water_resources', 'field_name' => 'no_small_urinal_installation', 'chinese_name' => '項目6:無設置小便器', 'is_numeric' => true],
            ['table_name' => 'water_resources', 'field_name' => 'non_auto_sensing_urinal_rate', 'chinese_name' => '項目7:無自動感應沖便器且無節水沖洗設計之小便器採用率(%)', 'is_numeric' => true],
            ['table_name' => 'water_resources', 'field_name' => 'auto_sensing_urinal_rate', 'chinese_name' => '項目8:自動感應沖便器或有節水沖洗設計之小便器採用率(%)', 'is_numeric' => true],
            ['table_name' => 'water_resources', 'field_name' => 'no_faucet_installation', 'chinese_name' => '項目9:無設置水拴或全部為免評估之水拴', 'is_numeric' => true],
            ['table_name' => 'water_resources', 'field_name' => 'non_water_saving_faucet_rate', 'chinese_name' => '項目10:水拴無省水標章且無裝置省水閥、節流器、起泡器等省水配件或器材者之採用率(%)', 'is_numeric' => true],
            ['table_name' => 'water_resources', 'field_name' => 'water_saving_faucet_rate', 'chinese_name' => '項目11:水拴具省水標章或裝置省水閥、節流器、起泡器等省水配件或器材之採用率(%)', 'is_numeric' => true],
            ['table_name' => 'water_resources', 'field_name' => 'auto_sensing_faucet_rate', 'chinese_name' => '項目12:自動感應水拴或自閉式水拴之採用率(%)', 'is_numeric' => true],
            ['table_name' => 'water_resources', 'field_name' => 'bathtub_shower_equipment', 'chinese_name' => '項目13:浴缸或淋浴設備', 'is_numeric' => false],
            ['table_name' => 'water_resources', 'field_name' => 'private_massage_bathtub_rate', 'chinese_name' => '項目14:私人用按摩浴缸或豪華型SPA淋浴設備之浴室單元比例', 'is_numeric' => false],
            ['table_name' => 'water_resources', 'field_name' => 'has_water_facility_over_100sqm', 'chinese_name' => '具有大耗水項目─ 親水設施面積達100平方公尺以上', 'is_numeric' => false],
            ['table_name' => 'water_resources', 'field_name' => 'has_private_massage_bathtub', 'chinese_name' => '具有大耗水項目─ 具有私人用按摩浴缸或豪華型SPA淋浴設備1處以上', 'is_numeric' => false],
            ['table_name' => 'water_resources', 'field_name' => 'is_large_scale_development', 'chinese_name' => '具有大耗水項目─ 屬於大規模開發案例', 'is_numeric' => false],
            ['table_name' => 'water_resources', 'field_name' => 'water_consumption_compensation_measures', 'chinese_name' => '具有大耗水項目之彌補措施', 'is_numeric' => false],
            ['table_name' => 'water_resources', 'field_name' => 'rainwater_storage_volume', 'chinese_name' => '雨水貯集措施體積(立方公尺)', 'is_numeric' => true],
            ['table_name' => 'water_resources', 'field_name' => 'score', 'chinese_name' => '得分', 'is_numeric' => true],

            ['table_name' => 'sewage_wastes', 'field_name' => 'measure_1_local_garbage_system', 'chinese_name' => '措施1：當地政府設有垃圾不落地等清運系統，無須設置專用垃圾集中場及密閉式垃圾箱者', 'is_numeric' => false],
            ['table_name' => 'sewage_wastes', 'field_name' => 'measure_2_food_waste_recycling_facility', 'chinese_name' => '措施2：設有廚餘收集處理再利用設施並於基地內確實執行資源化再利用者（必須有發酵、乾燥處理相關計畫書及設備說明，限已完工建築申請）', 'is_numeric' => false],
            ['table_name' => 'sewage_wastes', 'field_name' => 'measure_3_food_waste_collection_facility', 'chinese_name' => '措施3：設有廚餘集中收集設施並定期委外清運處理，但無當地資源化再利用者', 'is_numeric' => false],
            ['table_name' => 'sewage_wastes', 'field_name' => 'measure_4_leaf_composting_system', 'chinese_name' => '措施4：設有落葉堆肥處理再利用系統者（必須有絞碎、翻堆、發酵處理相關計畫書及設備說明，限已完工建築申請）', 'is_numeric' => false],
            ['table_name' => 'sewage_wastes', 'field_name' => 'measure_5_garbage_preprocessing_facility', 'chinese_name' => '措施5：設置冷藏、冷凍或壓縮等垃圾前置處理設施者', 'is_numeric' => false],
            ['table_name' => 'sewage_wastes', 'field_name' => 'measure_6_adequate_garbage_collection_area', 'chinese_name' => '措施6：設有空間充足且運出動線說明合理之專用垃圾集中場（運出路徑必須有明確之圖示）', 'is_numeric' => false],
            ['table_name' => 'sewage_wastes', 'field_name' => 'measure_7_landscaped_garbage_area', 'chinese_name' => '措施7：專用垃圾集中場有綠化、美化或景觀化的設計處理者', 'is_numeric' => false],
            ['table_name' => 'sewage_wastes', 'field_name' => 'measure_8_waste_classification_system', 'chinese_name' => '措施8：設置具體執行資源垃圾分類回收系統並有確實執行成效者', 'is_numeric' => false],
            ['table_name' => 'sewage_wastes', 'field_name' => 'measure_9_enclosed_garbage_containers', 'chinese_name' => '措施9：設置防止動物咬食且衛生可靠的密閉式垃圾箱者', 'is_numeric' => false],
            ['table_name' => 'sewage_wastes', 'field_name' => 'measure_10_regular_cleaning_maintenance', 'chinese_name' => '措施10：垃圾集中場有定期清洗及衛生消毒且現場長期維持良好者（限已完工建築申請）', 'is_numeric' => false],
            ['table_name' => 'sewage_wastes', 'field_name' => 'measure_11_incense_burning_facility', 'chinese_name' => '措施11：集合住宅大樓設有公共燒香燒金銀紙的空間及固定專用焚燒設備者', 'is_numeric' => false],
            ['table_name' => 'sewage_wastes', 'field_name' => 'score', 'chinese_name' => '得分', 'is_numeric' => true],
        ];

        foreach ($translations as $translation) {
            FieldTranslation::create($translation);
        }
    }
}
