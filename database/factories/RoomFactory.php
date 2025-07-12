<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Room>
 */
class RoomFactory extends Factory
{
    public function definition(): array
    {
        $angle = $this->faker->randomFloat(2, 0.0, 360.0);

        return [
            'room_number' => $this->faker->randomElement(['客廳', '主臥室', '次臥室', '廚房', '浴室', '書房', '儲藏室']),
            'height' => $this->faker->randomFloat(2, 2.4, 3.2),
            'area' => $this->faker->randomFloat(2, 4.0, 48.0),
            'angle' => $angle,
            'coordinates' => $this->generateRoomCorners(),
        ];
    }

    private function generateRoomCorners(): array
    {
        // 產生房間的4個角點坐標
        $baseX = $this->faker->randomFloat(6, -180, 180);
        $baseY = $this->faker->randomFloat(6, -90, 90);
        $baseZ = $this->faker->randomFloat(2, 0, 100);
        $width = $this->faker->randomFloat(2, 2, 8);
        $length = $this->faker->randomFloat(2, 2, 8);

        return [
            ['x' => $baseX, 'y' => $baseY, 'z' => $baseZ],
            ['x' => $baseX + $width, 'y' => $baseY, 'z' => $baseZ],
            ['x' => $baseX + $width, 'y' => $baseY + $length, 'z' => $baseZ],
            ['x' => $baseX, 'y' => $baseY + $length, 'z' => $baseZ],
        ];
    }
}
