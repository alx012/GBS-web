<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Building>
 */
class BuildingFactory extends Factory
{
    public function definition(): array
    {
        $angle = $this->faker->optional(0.8)->numberBetween(0, 360);

        return [
            'user_id' => User::factory(),
            'name' => $this->faker->optional(0.9)->company().'大樓',
            'address' => $this->faker->optional(0.85)->address(),
            'angle' => $angle,
        ];
    }
}
