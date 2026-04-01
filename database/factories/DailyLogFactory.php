<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\DailyLog>
 */
class DailyLogFactory extends Factory
{
    public function definition(): array
    {
        $calories = fake()->numberBetween(1600, 2800);
        $protein  = fake()->randomFloat(1, 100, 200);
        $carbs    = fake()->randomFloat(1, 150, 350);
        $fat      = fake()->randomFloat(1, 40, 100);

        return [
            'user_id'              => User::factory(),
            'date'                 => fake()->dateTimeBetween('-30 days', 'now')->format('Y-m-d'),
            'calories_target'      => 2200,
            'protein_target'       => 160.0,
            'carbs_target'         => 250.0,
            'fat_target'           => 70.0,
            'water_target_ml'      => 2500,
            'steps_target'         => 8000,
            'sleep_target_minutes' => 480,
            'actual_calories'      => $calories,
            'actual_protein'       => $protein,
            'actual_carbs'         => $carbs,
            'actual_fat'           => $fat,
            'actual_water_ml'      => fake()->numberBetween(1000, 3500),
            'actual_steps'         => fake()->numberBetween(2000, 15000),
            'actual_sleep_minutes' => fake()->numberBetween(300, 540),
            'training_day'         => fake()->boolean(60),
            'notes'                => null,
        ];
    }
}
