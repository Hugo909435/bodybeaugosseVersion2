<?php

namespace App\Services;

use App\Models\DailyLog;
use App\Models\RecoveryLog;
use App\Models\User;
use App\Models\Meal;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class NutritionAggregationService
{
    // ─── Nutrition ────────────────────────────────────────────────────────────

    /**
     * Recalcule actual_calories, actual_protein, actual_carbs, actual_fat
     * dans le DailyLog en sommant tous ses repas.
     *
     * Appelé automatiquement par MealObserver après chaque created/updated/deleted.
     */
    public function syncNutritionFromMeals(DailyLog $log): void
    {
        $totals = Meal::where('daily_log_id', $log->id)
            ->selectRaw('
                COALESCE(SUM(total_calories), 0) as calories,
                COALESCE(SUM(total_protein),  0) as protein,
                COALESCE(SUM(total_carbs),    0) as carbs,
                COALESCE(SUM(total_fat),      0) as fat
            ')
            ->first();

        $log->updateQuietly([
            'actual_calories' => (int)   ($totals->calories ?? 0),
            'actual_protein'  => (float) ($totals->protein  ?? 0),
            'actual_carbs'    => (float) ($totals->carbs    ?? 0),
            'actual_fat'      => (float) ($totals->fat      ?? 0),
        ]);
    }

    // ─── Sommeil ──────────────────────────────────────────────────────────────

    /**
     * Synchronise actual_sleep_minutes dans le DailyLog depuis le RecoveryLog
     * de la même date. Passe à null si aucun RecoveryLog n'existe.
     *
     * Appelé automatiquement par RecoveryLogObserver après chaque saved/deleted.
     */
    public function syncSleepFromRecovery(DailyLog $log): void
    {
        $recovery = RecoveryLog::where('user_id', $log->user_id)
            ->where('date', $log->date->toDateString())
            ->value('sleep_minutes');

        $log->updateQuietly(['actual_sleep_minutes' => $recovery]);
    }

    // ─── Recalcul complet d'une journée ──────────────────────────────────────

    /**
     * Recalcule tous les agrégats automatiques pour un utilisateur à une date donnée.
     * Ne crée PAS de DailyLog si aucun n'existe : retourne null dans ce cas.
     * Utiliser firstOrCreate en amont si l'on veut garantir l'existence du log.
     */
    public function recalculateDay(User $user, Carbon $date): ?DailyLog
    {
        $log = DailyLog::where('user_id', $user->id)
            ->where('date', $date->toDateString())
            ->first();

        if (! $log) {
            return null;
        }

        $this->syncNutritionFromMeals($log);
        $this->syncSleepFromRecovery($log);

        return $log->fresh();
    }

    // ─── Recalcul d'un historique (artisan command) ───────────────────────────

    /**
     * Recalcule tous les DailyLogs existants dans une plage de dates pour un utilisateur.
     * Les DailyLogs sans repas ni RecoveryLog sont aussi traités (remise à zéro propre).
     *
     * Retourne le nombre de jours recalculés.
     */
    public function recalculateRange(User $user, Carbon $from, Carbon $to): int
    {
        $logs = DailyLog::where('user_id', $user->id)
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->get();

        $count = 0;

        foreach ($logs as $log) {
            try {
                $this->syncNutritionFromMeals($log);
                $this->syncSleepFromRecovery($log);
                $count++;
            } catch (\Throwable $e) {
                Log::error('NutritionAggregationService: échec recalcul', [
                    'user_id' => $user->id,
                    'date'    => $log->date->toDateString(),
                    'error'   => $e->getMessage(),
                ]);
            }
        }

        return $count;
    }
}
