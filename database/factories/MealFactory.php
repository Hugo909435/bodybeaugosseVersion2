<?php

namespace Database\Factories;

use App\Models\DailyLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Meal>
 */
class MealFactory extends Factory
{
    private static array $names = [
        'Petit-déjeuner',
        'Déjeuner',
        'Collation',
        'Dîner',
        'Post-training shake',
    ];

    public function definition(): array
    {
        $calories = fake()->numberBetween(200, 900);
        $protein  = fake()->randomFloat(1, 10, 80);
        $carbs    = fake()->randomFloat(1, 20, 120);
        $fat      = fake()->randomFloat(1, 5, 40);

        return [
            'user_id'        => User::factory(),
            'daily_log_id'   => DailyLog::factory(),
            'name'           => fake()->randomElement(self::$names),
            'eaten_at'       => fake()->time('H:i'),
            'total_calories' => $calories,
            'total_protein'  => $protein,
            'total_carbs'    => $carbs,
            'total_fat'      => $fat,
            'notes'          => null,
        ];
    }
}
