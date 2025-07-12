<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Window>
 */
class WindowFactory extends Factory
{
    public function definition(): array
    {
        $angle = $this->faker->randomFloat(2, 0.0, 360.0);

        return [
            'height' => $this->faker->randomFloat(2, 0.5, 2.5),
            'length' => $this->faker->randomFloat(2, 0.5, 3.0),
            'area' => $this->faker->randomFloat(2, 0.5, 5.0),
            'angle' => $angle,
        ];
    }
}
