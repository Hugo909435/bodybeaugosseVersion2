<?php

namespace App\Observers;

use App\Models\Meal;
use App\Services\NutritionAggregationService;

/**
 * Déclenche la mise à jour des agrégats journaliers
 * à chaque modification d'un repas.
 *
 * Enregistré dans AppServiceProvider.
 */
class MealObserver
{
    public function __construct(private NutritionAggregationService $aggregation) {}

    public function created(Meal $meal): void
    {
        $this->resync($meal);
    }

    public function updated(Meal $meal): void
    {
        $this->resync($meal);
    }

    public function deleted(Meal $meal): void
    {
        // Le DailyLog peut être null si la suppression vient d'une cascade
        // (ex: DailyLog supprimé → meals supprimés en cascade).
        // Dans ce cas on ne fait rien : le DailyLog n'existe plus.
        $this->resync($meal);
    }

    private function resync(Meal $meal): void
    {
        $log = $meal->dailyLog;

        if (! $log) {
            return;
        }

        $this->aggregation->syncNutritionFromMeals($log);
    }
}
