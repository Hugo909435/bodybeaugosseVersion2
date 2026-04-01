<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\HabitDefinition>
 */
class HabitDefinitionFactory extends Factory
{
    private static array $examples = [
        ['name' => 'Méditation 10 min',       'category' => 'mental',  'points_value' => 2],
        ['name' => 'Marche 30 min',            'category' => 'activité','points_value' => 2],
        ['name' => 'Pas de sucre ajouté',      'category' => 'nutrition','points_value' => 3],
        ['name' => 'Lecture 20 min',           'category' => 'mental',  'points_value' => 1],
        ['name' => 'Écrans off avant 22h',     'category' => 'sommeil', 'points_value' => 2],
        ['name' => 'Protéines à chaque repas', 'category' => 'nutrition','points_value' => 2],
    ];

    public function definition(): array
    {
        $example = fake()->randomElement(self::$examples);

        return [
            'user_id'      => User::factory(),
            'name'         => $example['name'],
            'category'     => $example['category'],
            'points_value' => $example['points_value'],
            'is_active'    => true,
        ];
    }
}
