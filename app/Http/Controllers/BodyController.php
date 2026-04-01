<?php

namespace App\Http\Controllers;

use App\Models\BodyMetric;
use App\Models\RecoveryLog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class BodyController extends Controller
{
    public function today()
    {
        return $this->show(now()->toDateString());
    }

    public function show(string $date)
    {
        if (! $this->isValidDate($date)) {
            return redirect('/body/' . now()->toDateString());
        }

        $userId = Auth::id();
        $from   = Carbon::parse($date)->subDays(6)->toDateString();

        $metric   = BodyMetric::where('user_id', $userId)->where('date', $date)->first();
        $recovery = RecoveryLog::where('user_id', $userId)->where('date', $date)->first();

        // Données de la veille pour les deltas
        $yesterday    = Carbon::parse($date)->subDay()->toDateString();
        $prevMetric   = BodyMetric::where('user_id', $userId)->where('date', $yesterday)->first();
        $prevRecovery = RecoveryLog::where('user_id', $userId)->where('date', $yesterday)->first();

        // Tendances 7 jours
        $metricTrend = BodyMetric::where('user_id', $userId)
            ->whereBetween('date', [$from, $date])
            ->orderBy('date')
            ->get();

        $recoveryTrend = RecoveryLog::where('user_id', $userId)
            ->whereBetween('date', [$from, $date])
            ->orderBy('date')
            ->get();

        // Moyennes glissantes
        $avgWeight = $metricTrend->whereNotNull('weight_kg')->avg('weight_kg');
        $avgSleep  = $recoveryTrend->whereNotNull('sleep_minutes')->avg('sleep_minutes');

        return Inertia::render('Body/Index', [
            'date'     => $date,
            'metric'   => $metric ? $this->formatMetric($metric) : null,
            'recovery' => $recovery ? $this->formatRecovery($recovery) : null,
            'prev'     => [
                'weight_kg'           => $prevMetric?->weight_kg           !== null ? (float) $prevMetric->weight_kg           : null,
                'body_fat_percentage' => $prevMetric?->body_fat_percentage !== null ? (float) $prevMetric->body_fat_percentage : null,
                'muscle_percentage'   => $prevMetric?->muscle_percentage   !== null ? (float) $prevMetric->muscle_percentage   : null,
                'sleep_minutes'       => $prevRecovery?->sleep_minutes,
            ],
            'trends' => [
                'metrics' => $metricTrend->map(fn($m) => [
                    'date'      => $m->date->format('Y-m-d'),
                    'weight_kg' => $m->weight_kg           !== null ? (float) $m->weight_kg           : null,
                    'body_fat'  => $m->body_fat_percentage !== null ? (float) $m->body_fat_percentage : null,
                    'muscle'    => $m->muscle_percentage   !== null ? (float) $m->muscle_percentage   : null,
                ]),
                'recovery' => $recoveryTrend->map(fn($r) => [
                    'date'          => $r->date->format('Y-m-d'),
                    'sleep_minutes' => $r->sleep_minutes,
                ]),
                'avg_weight' => $avgWeight ? round((float) $avgWeight, 1) : null,
                'avg_sleep'  => $avgSleep  ? (int) round($avgSleep)       : null,
            ],
            'user' => Auth::user(),
        ]);
    }

    public function upsertMetric(Request $request, string $date)
    {
        if (! $this->isValidDate($date)) {
            return redirect('/body/' . now()->toDateString());
        }

        $validated = $request->validate([
            'weight_kg'           => ['nullable', 'numeric', 'min:20', 'max:300'],
            'body_fat_percentage' => ['nullable', 'numeric', 'min:0',  'max:100'],
            'muscle_percentage'   => ['nullable', 'numeric', 'min:0',  'max:100'],
        ]);

        BodyMetric::updateOrCreate(
            ['user_id' => Auth::id(), 'date' => $date],
            [
                'weight_kg'           => isset($validated['weight_kg'])           && $validated['weight_kg']           !== '' ? $validated['weight_kg']           : null,
                'body_fat_percentage' => isset($validated['body_fat_percentage']) && $validated['body_fat_percentage'] !== '' ? $validated['body_fat_percentage'] : null,
                'muscle_percentage'   => isset($validated['muscle_percentage'])   && $validated['muscle_percentage']   !== '' ? $validated['muscle_percentage']   : null,
            ]
        );

        return redirect("/body/{$date}");
    }

    public function destroyMetric(string $date)
    {
        BodyMetric::where('user_id', Auth::id())->where('date', $date)->delete();

        return redirect("/body/{$date}");
    }

    public function upsertRecovery(Request $request, string $date)
    {
        if (! $this->isValidDate($date)) {
            return redirect('/body/' . now()->toDateString());
        }

        $validated = $request->validate([
            'sleep_hours'   => ['nullable', 'integer', 'min:0', 'max:23'],
            'sleep_minutes' => ['nullable', 'integer', 'min:0', 'max:59'],
        ]);

        $h = (int) ($validated['sleep_hours']   ?? 0);
        $m = (int) ($validated['sleep_minutes'] ?? 0);
        $totalMinutes = $h * 60 + $m;

        if ($totalMinutes <= 0) {
            return redirect("/body/{$date}");
        }

        // RecoveryLogObserver::saved() est déclenché automatiquement
        // → met à jour DailyLog.actual_sleep_minutes via NutritionAggregationService
        RecoveryLog::updateOrCreate(
            ['user_id' => Auth::id(), 'date' => $date],
            ['sleep_minutes' => $totalMinutes]
        );

        return redirect("/body/{$date}");
    }

    public function destroyRecovery(string $date)
    {
        // RecoveryLogObserver::deleted() remet DailyLog.actual_sleep_minutes à null
        RecoveryLog::where('user_id', Auth::id())->where('date', $date)->delete();

        return redirect("/body/{$date}");
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    private function formatMetric(BodyMetric $m): array
    {
        return [
            'weight_kg'           => $m->weight_kg           !== null ? (float) $m->weight_kg           : null,
            'body_fat_percentage' => $m->body_fat_percentage !== null ? (float) $m->body_fat_percentage : null,
            'muscle_percentage'   => $m->muscle_percentage   !== null ? (float) $m->muscle_percentage   : null,
        ];
    }

    private function formatRecovery(RecoveryLog $r): array
    {
        return [
            'sleep_minutes' => $r->sleep_minutes,
        ];
    }

    private function isValidDate(string $date): bool
    {
        try {
            $parsed = Carbon::createFromFormat('Y-m-d', $date);
            return $parsed && $parsed->format('Y-m-d') === $date;
        } catch (\Exception) {
            return false;
        }
    }
}
