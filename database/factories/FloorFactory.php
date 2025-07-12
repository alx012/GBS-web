<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Floor>
 */
class FloorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'floor_number' => $this->faker->optional(0.9)->numberBetween(1, 20),
            'height' => $this->faker->optional(0.8)->randomFloat(2, 2.5, 4.0),
            'area' => $this->faker->optional(0.8)->randomFloat(2, 100, 1000),
            'coordinates' => $this->faker->optional(0.7)->passthrough($this->generateFloorCorners()),
        ];
    }

    private function generateFloorCorners(): array
    {
        // 產生樓層的4個角點坐標
        $baseX = $this->faker->randomFloat(6, -180, 180);
        $baseY = $this->faker->randomFloat(6, -90, 90);
        $baseZ = $this->faker->randomFloat(2, 0, 100);
        $width = $this->faker->randomFloat(2, 20, 50);
        $length = $this->faker->randomFloat(2, 20, 50);

        return [
            ['x' => $baseX, 'y' => $baseY, 'z' => $baseZ],
            ['x' => $baseX + $width, 'y' => $baseY, 'z' => $baseZ],
            ['x' => $baseX + $width, 'y' => $baseY + $length, 'z' => $baseZ],
            ['x' => $baseX, 'y' => $baseY + $length, 'z' => $baseZ],
        ];
    }
}
