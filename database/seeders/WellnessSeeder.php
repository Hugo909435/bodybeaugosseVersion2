<?php

namespace Database\Seeders;

use App\Models\BodyMetric;
use App\Models\DailyLog;
use App\Models\HabitDefinition;
use App\Models\HabitLog;
use App\Models\Meal;
use App\Models\RecoveryLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class WellnessSeeder extends Seeder
{
    /**
     * Seeder de développement — ne pas exécuter en production.
     * Crée 7 jours de données wellness pour le premier utilisateur trouvé.
     */
    public function run(): void
    {
        $user = User::first();

        if (! $user) {
            $this->command->warn('Aucun utilisateur trouvé. Créez un compte d\'abord.');
            return;
        }

        $habits = $this->seedHabits($user);
        $this->seedLastWeek($user, $habits);

        $this->command->info("Wellness seeder OK — 7 jours de données créés pour {$user->name}.");
    }

    private function seedHabits(User $user): \Illuminate\Support\Collection
    {
        $definitions = [
            ['name' => 'Méditation 10 min',       'category' => 'mental',   'points_value' => 2],
            ['name' => 'Marche ou cardio léger',   'category' => 'activité', 'points_value' => 2],
            ['name' => 'Pas de sucre ajouté',      'category' => 'nutrition','points_value' => 3],
            ['name' => 'Écrans off avant 22h',     'category' => 'sommeil',  'points_value' => 2],
            ['name' => 'Protéines à chaque repas', 'category' => 'nutrition','points_value' => 2],
        ];

        return collect($definitions)->map(fn ($def) =>
            HabitDefinition::firstOrCreate(
                ['user_id' => $user->id, 'name' => $def['name']],
                ['category' => $def['category'], 'points_value' => $def['points_value'], 'is_active' => true]
            )
        );
    }

    private function seedLastWeek(User $user, \Illuminate\Support\Collection $habits): void
    {
        foreach (range(6, 0) as $daysAgo) {
            $date = Carbon::today()->subDays($daysAgo)->toDateString();

            // DailyLog
            $log = DailyLog::firstOrCreate(
                ['user_id' => $user->id, 'date' => $date],
                [
                    'calories_target'      => 2200,
                    'protein_target'       => 160.0,
                    'carbs_target'         => 250.0,
                    'fat_target'           => 70.0,
                    'water_target_ml'      => 2500,
                    'steps_target'         => 8000,
                    'sleep_target_minutes' => 480,
                    'actual_water_ml'      => rand(1500, 3000),
                    'actual_steps'         => rand(4000, 12000),
                    'training_day'         => ($daysAgo % 2 === 0),
                ]
            );

            // Repas
            if (! $log->meals()->exists()) {
                $meals = [
                    ['name' => 'Petit-déjeuner', 'eaten_at' => '07:30', 'cal' => 450, 'p' => 30, 'c' => 55, 'f' => 12],
                    ['name' => 'Déjeuner',        'eaten_at' => '12:30', 'cal' => 700, 'p' => 50, 'c' => 80, 'f' => 20],
                    ['name' => 'Dîner',           'eaten_at' => '19:30', 'cal' => 650, 'p' => 45, 'c' => 70, 'f' => 18],
                ];

                foreach ($meals as $meal) {
                    Meal::create([
                        'user_id'       => $user->id,
                        'daily_log_id'  => $log->id,
                        'name'          => $meal['name'],
                        'eaten_at'      => $meal['eaten_at'],
                        'total_calories'=> $meal['cal'],
                        'total_protein' => $meal['p'],
                        'total_carbs'   => $meal['c'],
                        'total_fat'     => $meal['f'],
                    ]);
                }

                $log->syncNutritionFromMeals();
            }

            // RecoveryLog
            RecoveryLog::firstOrCreate(
                ['user_id' => $user->id, 'date' => $date],
                ['sleep_minutes' => rand(360, 510)]
            );

            // BodyMetric
            BodyMetric::firstOrCreate(
                ['user_id' => $user->id, 'date' => $date],
                [
                    'weight_kg'           => round(70 + (rand(-5, 5) / 10), 1),
                    'body_fat_percentage' => null,
                    'muscle_percentage'   => null,
                ]
            );

            // HabitLogs (60% de complétion simulée)
            foreach ($habits as $habit) {
                if (rand(0, 9) < 6) {
                    HabitLog::firstOrCreate([
                        'user_id'            => $user->id,
                        'habit_definition_id' => $habit->id,
                        'date'               => $date,
                    ], ['completed' => true]);
                }
            }
        }
    }
}
