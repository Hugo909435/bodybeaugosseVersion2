<?php

namespace App\Observers;

use App\Models\DailyLog;
use App\Models\RecoveryLog;
use App\Services\NutritionAggregationService;

/**
 * Maintient DailyLog.actual_sleep_minutes synchronisé
 * avec RecoveryLog.sleep_minutes pour la même date.
 *
 * Enregistré dans AppServiceProvider.
 */
class RecoveryLogObserver
{
    public function __construct(private NutritionAggregationService $aggregation) {}

    /**
     * Couvre created + updated.
     */
    public function saved(RecoveryLog $recovery): void
    {
        $log = $this->findDailyLog($recovery);

        if (! $log) {
            return;
        }

        $this->aggregation->syncSleepFromRecovery($log);
    }

    public function deleted(RecoveryLog $recovery): void
    {
        $log = $this->findDailyLog($recovery);

        if (! $log) {
            return;
        }

        // Plus de RecoveryLog pour cette date → on remet à null
        $log->updateQuietly(['actual_sleep_minutes' => null]);
    }

    private function findDailyLog(RecoveryLog $recovery): ?DailyLog
    {
        return DailyLog::where('user_id', $recovery->user_id)
            ->where('date', $recovery->date->toDateString())
            ->first();
    }
}
