<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Wall>
 */
class WallFactory extends Factory
{
    public function definition(): array
    {
        $angle = $this->faker->randomFloat(2, 0.0, 360.0);

        return [
            'height' => $this->faker->randomFloat(2, 2.0, 4.0),
            'length' => $this->faker->randomFloat(2, 1.0, 8.0),
            'area' => $this->faker->randomFloat(2, 5.0, 30.0),
            'angle' => $angle,
            'edge_coordinates' => [
                'start' => ['x' => 0, 'y' => 0, 'z' => 0],
                'end' => ['x' => $this->faker->randomFloat(2, 1.0, 8.0), 'y' => 0, 'z' => 0],
            ],
        ];
    }
}
