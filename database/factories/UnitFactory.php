<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Unit>
 */
class UnitFactory extends Factory
{
    public function definition(): array
    {
        $angle = $this->faker->numberBetween(0, 360);

        return [
            'unit_number' => $this->faker->randomNumber(3).'號',
            'area' => $this->faker->randomFloat(2, 50, 200),
            'coordinates' => $this->generateUnitCorners(),
            'height' => $this->faker->randomFloat(2, 2.5, 4.0),
            'angle' => $angle,
        ];
    }

    private function generateUnitCorners(): array
    {
        // 產生單位的4個角點坐標
        $baseX = $this->faker->randomFloat(6, -180, 180);
        $baseY = $this->faker->randomFloat(6, -90, 90);
        $baseZ = $this->faker->randomFloat(2, 0, 100);
        $width = $this->faker->randomFloat(2, 8, 20);
        $length = $this->faker->randomFloat(2, 8, 20);

        return [
            ['x' => $baseX, 'y' => $baseY, 'z' => $baseZ],
            ['x' => $baseX + $width, 'y' => $baseY, 'z' => $baseZ],
            ['x' => $baseX + $width, 'y' => $baseY + $length, 'z' => $baseZ],
            ['x' => $baseX, 'y' => $baseY + $length, 'z' => $baseZ],
        ];
    }
}
