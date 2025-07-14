<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

class LevelSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $filePath = resource_path('files/levels.xlsx');

        if (! file_exists($filePath)) {
            $this->command->error("Excel 檔案不存在: {$filePath}");

            return;
        }

        try {
            $spreadsheet = IOFactory::load($filePath);

            $costsPage = $spreadsheet->getSheet(0);
            $envelopesPage = $spreadsheet->getSheet(1);
            $airConditioningsPage = $spreadsheet->getSheet(2);
            $lightingsPage = $spreadsheet->getSheet(3);
            $co2ReductionsPage = $spreadsheet->getSheet(4);
            $wasteReductionsPage = $spreadsheet->getSheet(5);
            $indoorEnvironmentsPage = $spreadsheet->getSheet(6);
            $greenDesignsPage = $spreadsheet->getSheet(7);
            $siteWaterRetentionsPage = $spreadsheet->getSheet(8);
            $waterResourcesPage = $spreadsheet->getSheet(9);
            $sewageWastesPage = $spreadsheet->getSheet(10);

            // 處理 costs 表 (第1頁)
            $this->processCostsData($costsPage);

            // 處理 envelopes 表 (第2頁)
            $this->processEnvelopesData($envelopesPage);

            // 處理 air_conditionings 表 (第3頁)
            $this->processAirConditioningsData($airConditioningsPage);

            // 處理 lightings 表 (第4頁)
            $this->processLightingsData($lightingsPage);

            // 處理 co2_reductions 表 (第5頁)
            $this->processCo2ReductionsData($co2ReductionsPage);

            // 處理 waste_reductions 表 (第6頁)
            $this->processWasteReductionsData($wasteReductionsPage);

            // 處理 indoor_environments 表 (第7頁)
            $this->processIndoorEnvironmentsData($indoorEnvironmentsPage);

            // 處理 green_designs 表 (第8頁)
            $this->processGreenDesignsData($greenDesignsPage);

            // 處理 site_water_retentions 表 (第9頁)
            $this->processSiteWaterRetentionsData($siteWaterRetentionsPage);

            // 處理 water_resources 表 (第10頁)
            $this->processWaterResourcesData($waterResourcesPage);

            // 處理 sewage_wastes 表 (第11頁)
            $this->processSewageWastesData($sewageWastesPage);

            $this->command->info('Level 資料匯入完成！');
        } catch (\Exception $e) {
            $this->command->error('讀取 Excel 檔案時發生錯誤: '.$e->getMessage());
        }
    }

    /**
     * 安全地轉換數值格式
     */
    private function convertToNumeric($value)
    {
        if ($value === null || $value === '') {
            return null;
        }

        // 移除可能的空白字符
        $value = trim($value);

        // 如果是數值型別，直接返回
        if (is_numeric($value)) {
            return is_float($value) || strpos($value, '.') !== false ? (float) $value : (int) $value;
        }

        return null;
    }

    /**
     * 安全地轉換整數格式
     */
    private function convertToInteger($value)
    {
        if ($value === null || $value === '') {
            return null;
        }

        $value = trim($value);

        return is_numeric($value) ? (int) $value : null;
    }

    /**
     * 安全地轉換浮點數格式
     */
    private function convertToFloat($value)
    {
        if ($value === null || $value === '') {
            return null;
        }

        $value = trim($value);

        return is_numeric($value) ? (float) $value : null;
    }

    // 處理 costs 表數據
    private function processCostsData($sheet)
    {
        $highestRow = $sheet->getHighestRow();
        $data = [];
        $chunkSize = 50;

        for ($row = 1; $row <= $highestRow; $row++) {
            $rowData = [
                'plan_id' => $this->convertToInteger($sheet->getCell('A'.$row)->getValue()),
                'envelope_design_plan' => $this->convertToInteger($sheet->getCell('B'.$row)->getValue()),
                'air_conditioning_design_plan' => $this->convertToInteger($sheet->getCell('C'.$row)->getValue()),
                'lighting_design_plan' => $this->convertToInteger($sheet->getCell('D'.$row)->getValue()),
                'co2_reduction_plan' => $this->convertToInteger($sheet->getCell('E'.$row)->getValue()),
                'waste_reduction_plan' => $this->convertToInteger($sheet->getCell('F'.$row)->getValue()),
                'indoor_environment_design_plan' => $this->convertToInteger($sheet->getCell('G'.$row)->getValue()),
                'biodiversity_plan' => $this->convertToInteger($sheet->getCell('H'.$row)->getValue()),
                'green_design_plan' => $this->convertToInteger($sheet->getCell('I'.$row)->getValue()),
                'site_water_retention_design_plan' => $this->convertToInteger($sheet->getCell('J'.$row)->getValue()),
                'water_resource_saving_plan' => $this->convertToInteger($sheet->getCell('K'.$row)->getValue()),
                'sewage_waste_improvement_plan' => $this->convertToInteger($sheet->getCell('L'.$row)->getValue()),
                'total_cost' => $this->convertToFloat($sheet->getCell('M'.$row)->getValue()),
                'unit_cost_per_ping' => $this->convertToFloat($sheet->getCell('N'.$row)->getValue()),
                'unit_cost_per_sqm' => $this->convertToFloat($sheet->getCell('O'.$row)->getValue()),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $data[] = $rowData;

            if (count($data) >= $chunkSize || $row == $highestRow) {
                DB::table('costs')->insert($data);
                $data = []; // 清空陣列
            }
        }

        $this->command->info("Costs 表資料匯入完成！共 {$highestRow} 筆資料");
    }

    // 處理 envelopes 表數據
    private function processEnvelopesData($sheet)
    {
        $highestRow = $sheet->getHighestRow();
        $data = [];
        $chunkSize = 50;

        for ($row = 1; $row <= $highestRow; $row++) {
            $rowData = [
                'plan_id' => $this->convertToInteger($sheet->getCell('A'.$row)->getValue()),
                'roof_material' => $sheet->getCell('B'.$row)->getValue(),
                'wall_material' => $sheet->getCell('C'.$row)->getValue(),
                'window_ratio' => $this->convertToFloat($sheet->getCell('D'.$row)->getValue()),
                'glass_heat_transfer_rate' => $this->convertToFloat($sheet->getCell('E'.$row)->getValue()),
                'glass_shading_transmittance' => $this->convertToFloat($sheet->getCell('F'.$row)->getValue()),
                'total_facade_window_area' => $this->convertToFloat($sheet->getCell('G'.$row)->getValue()),
                'total_facade_wall_area' => $this->convertToFloat($sheet->getCell('H'.$row)->getValue()),
                'indicator_score' => $this->convertToFloat($sheet->getCell('I'.$row)->getValue()),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $data[] = $rowData;

            if (count($data) >= $chunkSize || $row == $highestRow) {
                DB::table('envelopes')->insert($data);
                $data = []; // 清空陣列
            }
        }

        $this->command->info("Envelopes 表資料匯入完成！共 {$highestRow} 筆資料");
    }

    // 處理 air_conditionings 表數據
    private function processAirConditioningsData($sheet)
    {
        $highestRow = $sheet->getHighestRow();
        $data = [];
        $chunkSize = 50;

        for ($row = 1; $row <= $highestRow; $row++) {
            $rowData = [
                'plan_id' => $this->convertToInteger($sheet->getCell('A'.$row)->getValue()),
                'air_conditioning_host' => $sheet->getCell('B'.$row)->getValue(),
                'max_ac_capacity_usrt' => $this->convertToFloat($sheet->getCell('C'.$row)->getValue()),
                'host_efficiency_coefficient' => $this->convertToFloat($sheet->getCell('D'.$row)->getValue()),
                'heat_source_system_power_ratio_prs' => $this->convertToFloat($sheet->getCell('E'.$row)->getValue()),
                'air_supply_system_power_ratio_prf' => $this->convertToFloat($sheet->getCell('F'.$row)->getValue()),
                'water_supply_system_power_ratio_prp' => $this->convertToFloat($sheet->getCell('G'.$row)->getValue()),
                'chilled_water_host_control_system' => $sheet->getCell('H'.$row)->getValue(),
                'ice_storage_ac_system' => $sheet->getCell('I'.$row)->getValue(),
                'absorption_heat_pump_refrigerator' => $sheet->getCell('J'.$row)->getValue(),
                'variable_refrigerant_volume_vrv' => $sheet->getCell('K'.$row)->getValue(),
                'variable_frequency_host' => $sheet->getCell('L'.$row)->getValue(),
                'co2_concentration_outside_air_control' => $sheet->getCell('M'.$row)->getValue(),
                'total_heat_exchanger_system' => $sheet->getCell('N'.$row)->getValue(),
                'outside_air_cooling_system' => $sheet->getCell('O'.$row)->getValue(),
                'ac_fan_combined_system' => $sheet->getCell('P'.$row)->getValue(),
                'air_supply_system_energy_saving_tech' => $sheet->getCell('Q'.$row)->getValue(),
                'primary_chilled_water_variable_frequency' => $sheet->getCell('R'.$row)->getValue(),
                'variable_frequency_stepless_speed' => $sheet->getCell('S'.$row)->getValue(),
                'chilled_water_pump_control' => $sheet->getCell('T'.$row)->getValue(),
                'renewable_energy_saving_ratio' => $this->convertToFloat($sheet->getCell('U'.$row)->getValue()),
                'building_energy_management_efficiency_beta2' => $sheet->getCell('V'.$row)->getValue(),
                'indicator_score' => $this->convertToFloat($sheet->getCell('W'.$row)->getValue()),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $data[] = $rowData;

            if (count($data) >= $chunkSize || $row == $highestRow) {
                DB::table('air_conditionings')->insert($data);
                $data = []; // 清空陣列
            }
        }

        $this->command->info("Air Conditionings 表資料匯入完成！共 {$highestRow} 筆資料");
    }

    // 處理 lightings 表數據
    private function processLightingsData($sheet)
    {
        $highestRow = $sheet->getHighestRow();
        $data = [];
        $chunkSize = 50;

        for ($row = 1; $row <= $highestRow; $row++) {
            $rowData = [
                'plan_id' => $this->convertToInteger($sheet->getCell('A'.$row)->getValue()),
                'lighting_system' => $sheet->getCell('B'.$row)->getValue(),
                'lighting_efficiency_coefficient_ier' => $this->convertToFloat($sheet->getCell('C'.$row)->getValue()),
                'lighting_power_coefficient_idr' => $this->convertToFloat($sheet->getCell('D'.$row)->getValue()),
                'renewable_energy_saving_ratio' => $this->convertToFloat($sheet->getCell('E'.$row)->getValue()),
                'building_energy_management_efficiency_beta2' => $sheet->getCell('F'.$row)->getValue(),
                'indicator_score' => $this->convertToFloat($sheet->getCell('G'.$row)->getValue()),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $data[] = $rowData;

            if (count($data) >= $chunkSize || $row == $highestRow) {
                DB::table('lightings')->insert($data);
                $data = []; // 清空陣列
            }
        }

        $this->command->info("Lightings 表資料匯入完成！共 {$highestRow} 筆資料");
    }

    // 處理 co2_reductions 表數據
    private function processCo2ReductionsData($sheet)
    {
        $highestRow = $sheet->getHighestRow();
        $data = [];
        $chunkSize = 50;

        for ($row = 1; $row <= $highestRow; $row++) {
            $rowData = [
                'plan_id' => $this->convertToInteger($sheet->getCell('A'.$row)->getValue()),
                'construction_form' => $sheet->getCell('B'.$row)->getValue(),
                'partition_wall_form' => $sheet->getCell('C'.$row)->getValue(),
                'exterior_wall_form' => $sheet->getCell('D'.$row)->getValue(),
                'precast_integrated_bathroom' => $sheet->getCell('E'.$row)->getValue(),
                'seismic_upgrade_design' => $sheet->getCell('F'.$row)->getValue(),
                'rc_beam_column_cover_increase' => $sheet->getCell('G'.$row)->getValue(),
                'rc_slab_cover_increase' => $sheet->getCell('H'.$row)->getValue(),
                'roof_waterproof_layer' => $sheet->getCell('I'.$row)->getValue(),
                'ac_equipment_piping' => $sheet->getCell('J'.$row)->getValue(),
                'plumbing_sanitary_piping' => $sheet->getCell('K'.$row)->getValue(),
                'electrical_communication_wiring' => $sheet->getCell('L'.$row)->getValue(),
                'recycled_building_material_coefficient' => $this->convertToFloat($sheet->getCell('M'.$row)->getValue()),
                'indicator_score' => $this->convertToFloat($sheet->getCell('N'.$row)->getValue()),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $data[] = $rowData;

            if (count($data) >= $chunkSize || $row == $highestRow) {
                DB::table('co2_reductions')->insert($data);
                $data = []; // 清空陣列
            }
        }

        $this->command->info("CO2 Reductions 表資料匯入完成！共 {$highestRow} 筆資料");
    }

    // 處理 waste_reductions 表數據
    private function processWasteReductionsData($sheet)
    {
        $highestRow = $sheet->getHighestRow();
        $data = [];
        $chunkSize = 50;

        for ($row = 1; $row <= $highestRow; $row++) {
            $rowData = [
                'plan_id' => $this->convertToInteger($sheet->getCell('A'.$row)->getValue()),
                'construction_form' => $sheet->getCell('B'.$row)->getValue(),
                'system_formwork' => $sheet->getCell('C'.$row)->getValue(),
                'precast_exterior_wall' => $sheet->getCell('D'.$row)->getValue(),
                'precast_beam_column' => $sheet->getCell('E'.$row)->getValue(),
                'precast_slab' => $sheet->getCell('F'.$row)->getValue(),
                'precast_bathroom' => $sheet->getCell('G'.$row)->getValue(),
                'dry_partition' => $sheet->getCell('H'.$row)->getValue(),
                'particulate_pollutant_control_efficiency' => $sheet->getCell('I'.$row)->getValue(),
                'recycled_building_material_usage_rate' => $this->convertToFloat($sheet->getCell('J'.$row)->getValue()),
                'indicator_score' => $this->convertToFloat($sheet->getCell('K'.$row)->getValue()),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $data[] = $rowData;

            if (count($data) >= $chunkSize || $row == $highestRow) {
                DB::table('waste_reductions')->insert($data);
                $data = []; // 清空陣列
            }
        }

        $this->command->info("Waste Reductions 表資料匯入完成！共 {$highestRow} 筆資料");
    }

    // 處理 indoor_environments 表數據
    private function processIndoorEnvironmentsData($sheet)
    {
        $highestRow = $sheet->getHighestRow();
        $data = [];
        $chunkSize = 50;

        for ($row = 1; $row <= $highestRow; $row++) {
            $rowData = [
                'plan_id' => $this->convertToInteger($sheet->getCell('A'.$row)->getValue()),
                'exterior_wall_thickness' => $sheet->getCell('B'.$row)->getValue(),
                'window_thickness' => $sheet->getCell('C'.$row)->getValue(),
                'slab_thickness' => $sheet->getCell('D'.$row)->getValue(),
                'visible_light_transmittance' => $sheet->getCell('E'.$row)->getValue(),
                'artificial_lighting_condition' => $sheet->getCell('F'.$row)->getValue(),
                'building_decoration_amount' => $sheet->getCell('G'.$row)->getValue(),
                'green_building_material_usage_rate' => $sheet->getCell('H'.$row)->getValue(),
                'ecological_building_material_items' => $sheet->getCell('I'.$row)->getValue(),
                'indicator_score' => $this->convertToFloat($sheet->getCell('J'.$row)->getValue()),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $data[] = $rowData;

            if (count($data) >= $chunkSize || $row == $highestRow) {
                DB::table('indoor_environments')->insert($data);
                $data = []; // 清空陣列
            }
        }

        $this->command->info("Indoor Environments 表資料匯入完成！共 {$highestRow} 筆資料");
    }

    // 處理 green_designs 表數據
    private function processGreenDesignsData($sheet)
    {
        $highestRow = $sheet->getHighestRow();
        $data = [];
        $chunkSize = 50;

        for ($row = 1; $row <= $highestRow; $row++) {
            $rowData = [
                'plan_id' => $sheet->getCell('A'.$row)->getValue(),
                'planting_location' => $sheet->getCell('B'.$row)->getValue(),
                'planting_type' => $sheet->getCell('C'.$row)->getValue(),
                'planting_area_sqm' => $this->convertToFloat($sheet->getCell('D'.$row)->getValue()),
                'native_bird_butterfly_plant_ratio' => $this->convertToFloat($sheet->getCell('E'.$row)->getValue()),
                'indicator_score' => $this->convertToFloat($sheet->getCell('F'.$row)->getValue()),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $data[] = $rowData;

            if (count($data) >= $chunkSize || $row == $highestRow) {
                DB::table('green_designs')->insert($data);
                $data = []; // 清空陣列
            }
        }

        $this->command->info("Green Designs 表資料匯入完成！共 {$highestRow} 筆資料");
    }

    // 處理 site_water_retentions 表數據
    private function processSiteWaterRetentionsData($sheet)
    {
        $highestRow = $sheet->getHighestRow();
        $data = [];
        $chunkSize = 50;

        for ($row = 1; $row <= $highestRow; $row++) {
            $rowData = [
                'plan_id' => $this->convertToInteger($sheet->getCell('A'.$row)->getValue()),
                'water_retention_design_method' => $sheet->getCell('B'.$row)->getValue(),
                'design_variable_1' => $sheet->getCell('C'.$row)->getValue(),
                'design_value_1' => $this->convertToFloat($sheet->getCell('D'.$row)->getValue()),
                'design_variable_2' => $sheet->getCell('E'.$row)->getValue(),
                'design_value_2' => $this->convertToFloat($sheet->getCell('F'.$row)->getValue()),
                'indicator_score' => $this->convertToFloat($sheet->getCell('G'.$row)->getValue()),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $data[] = $rowData;

            if (count($data) >= $chunkSize || $row == $highestRow) {
                DB::table('site_water_retentions')->insert($data);
                $data = []; // 清空陣列
            }
        }

        $this->command->info("Site Water Retentions 表資料匯入完成！共 {$highestRow} 筆資料");
    }

    // 處理 water_resources 表數據
    private function processWaterResourcesData($sheet)
    {
        $highestRow = $sheet->getHighestRow();
        $data = [];
        $chunkSize = 50;

        for ($row = 1; $row <= $highestRow; $row++) {
            $rowData = [
                'plan_id' => $this->convertToInteger($sheet->getCell('A'.$row)->getValue()),
                'no_urinal_installation' => $this->convertToFloat($sheet->getCell('B'.$row)->getValue()),
                'non_water_saving_toilet_rate' => $this->convertToFloat($sheet->getCell('C'.$row)->getValue()),
                'one_stage_water_saving_toilet_rate' => $this->convertToFloat($sheet->getCell('D'.$row)->getValue()),
                'two_stage_water_saving_toilet_9l_rate' => $this->convertToFloat($sheet->getCell('E'.$row)->getValue()),
                'two_stage_water_saving_toilet_6l_rate' => $this->convertToFloat($sheet->getCell('F'.$row)->getValue()),
                'no_small_urinal_installation' => $this->convertToFloat($sheet->getCell('G'.$row)->getValue()),
                'non_auto_sensing_urinal_rate' => $this->convertToFloat($sheet->getCell('H'.$row)->getValue()),
                'auto_sensing_urinal_rate' => $this->convertToFloat($sheet->getCell('I'.$row)->getValue()),
                'no_faucet_installation' => $this->convertToFloat($sheet->getCell('J'.$row)->getValue()),
                'non_water_saving_faucet_rate' => $this->convertToFloat($sheet->getCell('K'.$row)->getValue()),
                'water_saving_faucet_rate' => $this->convertToFloat($sheet->getCell('L'.$row)->getValue()),
                'auto_sensing_faucet_rate' => $this->convertToFloat($sheet->getCell('M'.$row)->getValue()),
                'bathtub_shower_equipment' => $sheet->getCell('N'.$row)->getValue(),
                'private_massage_bathtub_rate' => $sheet->getCell('O'.$row)->getValue(),
                'has_water_facility_over_100sqm' => $sheet->getCell('P'.$row)->getValue(),
                'has_private_massage_bathtub' => $sheet->getCell('Q'.$row)->getValue(),
                'is_large_scale_development' => $sheet->getCell('R'.$row)->getValue(),
                'water_consumption_compensation_measures' => $sheet->getCell('S'.$row)->getValue(),
                'rainwater_storage_volume' => $this->convertToFloat($sheet->getCell('T'.$row)->getValue()),
                'score' => $this->convertToFloat($sheet->getCell('U'.$row)->getValue()),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $data[] = $rowData;

            if (count($data) >= $chunkSize || $row == $highestRow) {
                DB::table('water_resources')->insert($data);
                $data = []; // 清空陣列
            }
        }

        $this->command->info("Water Resources 表資料匯入完成！共 {$highestRow} 筆資料");
    }

    // 處理 sewage_wastes 表數據
    private function processSewageWastesData($sheet)
    {
        $highestRow = $sheet->getHighestRow();
        $data = [];
        $chunkSize = 50;

        for ($row = 1; $row <= $highestRow; $row++) {
            $rowData = [
                'plan_id' => $this->convertToInteger($sheet->getCell('A'.$row)->getValue()),
                'measure_1_local_garbage_system' => $sheet->getCell('B'.$row)->getValue(),
                'measure_2_food_waste_recycling_facility' => $sheet->getCell('C'.$row)->getValue(),
                'measure_3_food_waste_collection_facility' => $sheet->getCell('D'.$row)->getValue(),
                'measure_4_leaf_composting_system' => $sheet->getCell('E'.$row)->getValue(),
                'measure_5_garbage_preprocessing_facility' => $sheet->getCell('F'.$row)->getValue(),
                'measure_6_adequate_garbage_collection_area' => $sheet->getCell('G'.$row)->getValue(),
                'measure_7_landscaped_garbage_area' => $sheet->getCell('H'.$row)->getValue(),
                'measure_8_waste_classification_system' => $sheet->getCell('I'.$row)->getValue(),
                'measure_9_enclosed_garbage_containers' => $sheet->getCell('J'.$row)->getValue(),
                'measure_10_regular_cleaning_maintenance' => $sheet->getCell('K'.$row)->getValue(),
                'measure_11_incense_burning_facility' => $sheet->getCell('L'.$row)->getValue(),
                'score' => $this->convertToFloat($sheet->getCell('M'.$row)->getValue()),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $data[] = $rowData;

            if (count($data) >= $chunkSize || $row == $highestRow) {
                DB::table('sewage_wastes')->insert($data);
                $data = []; // 清空陣列
            }
        }

        $this->command->info("Sewage Wastes 表資料匯入完成！共 {$highestRow} 筆資料");
    }
}
