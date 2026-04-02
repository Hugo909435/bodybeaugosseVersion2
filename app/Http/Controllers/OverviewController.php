<?php

namespace App\Http\Controllers;

use App\Models\BodyMetric;
use App\Models\DailyLog;
use App\Models\DailyScore;
use App\Models\HabitDefinition;
use App\Models\HabitLog;
use App\Models\RecoveryLog;
use App\Models\WorkoutLog;
use App\Services\DailyScoreService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class OverviewController extends Controller
{
    public function __construct(private DailyScoreService $scoreService)
    {
    }

    public function index()
    {
        $user   = Auth::user();
        $userId = $user->id;
        $today  = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();

        // ── Score du jour (calcul + persistance) ─────────────────
        $score = $this->scoreService->calculateForDate($user, $today);

        // ── Données du jour (chargement unique) ──────────────────
        $log      = DailyLog::where('user_id', $userId)->where('date', $today)->first();
        $recovery = RecoveryLog::where('user_id', $userId)->where('date', $today)->first();

        // ── Score : moyennes et delta ─────────────────────────────
        $avg7  = DailyScore::where('user_id', $userId)
            ->whereBetween('date', [now()->subDays(6)->toDateString(), $today])
            ->whereNotNull('global_score')
            ->avg('global_score');

        $avg30 = DailyScore::where('user_id', $userId)
            ->whereBetween('date', [now()->subDays(29)->toDateString(), $today])
            ->whereNotNull('global_score')
            ->avg('global_score');

        $yesterdayScore = DailyScore::where('user_id', $userId)
            ->where('date', $yesterday)
            ->value('global_score');

        // ── Nutrition ────────────────────────────────────────────
        $nutrition = $log ? [
            'calories_actual' => $log->actual_calories ?? 0,
            'calories_target' => $log->calories_target,
            'protein_actual'  => $log->actual_protein  ?? 0,
            'protein_target'  => $log->protein_target,
            'carbs_actual'    => $log->actual_carbs    ?? 0,
            'carbs_target'    => $log->carbs_target,
            'fat_actual'      => $log->actual_fat      ?? 0,
            'fat_target'      => $log->fat_target,
            'water_actual'    => $log->actual_water_ml ?? 0,
            'water_target'    => $log->water_target_ml,
        ] : null;

        // ── Activité ─────────────────────────────────────────────
        $activity = $log ? [
            'steps_actual'  => $log->actual_steps ?? 0,
            'steps_target'  => $log->steps_target,
        ] : null;

        // ── Récupération / Sommeil ────────────────────────────────
        $sleepTarget = ($log && $log->sleep_target_minutes)
            ? $log->sleep_target_minutes
            : config('score.recovery.sleep_default_minutes', 480);

        $sleep = [
            'sleep_minutes' => $recovery?->sleep_minutes,
            'sleep_target'  => $sleepTarget,
        ];

        // ── Corps : dernière mesure connue ───────────────────────
        $lastMetric = BodyMetric::where('user_id', $userId)->orderByDesc('date')->first();
        $body = $lastMetric ? [
            'weight_kg'           => $lastMetric->weight_kg,
            'body_fat_percentage' => $lastMetric->body_fat_percentage,
            'muscle_percentage'   => $lastMetric->muscle_percentage,
            'date'                => $lastMetric->date->format('Y-m-d'),
            'is_today'            => $lastMetric->date->format('Y-m-d') === $today,
        ] : null;

        // ── Habitudes ────────────────────────────────────────────
        $activeHabits = HabitDefinition::where('user_id', $userId)->where('is_active', true)->get();
        $loggedIds    = HabitLog::where('user_id', $userId)->where('date', $today)
            ->pluck('habit_definition_id')->toArray();

        $habits = [
            'total'           => $activeHabits->count(),
            'done'            => count($loggedIds),
            'points_earned'   => (int) $activeHabits->filter(fn($h) => in_array($h->id, $loggedIds))->sum('points_value'),
            'points_possible' => (int) $activeHabits->sum('points_value'),
        ];

        // ── Entraînement ─────────────────────────────────────────
        $workoutToday = WorkoutLog::where('user_id', $userId)
            ->whereDate('started_at', $today)
            ->with('session:id,name,color')
            ->orderByDesc('started_at')
            ->first();

        $lastWorkout = WorkoutLog::where('user_id', $userId)
            ->whereNotNull('finished_at')
            ->with('session:id,name,color')
            ->orderByDesc('started_at')
            ->first();

        $weekStart   = now()->startOfWeek()->toDateString();
        $weekCount   = WorkoutLog::where('user_id', $userId)
            ->whereDate('started_at', '>=', $weekStart)
            ->whereNotNull('finished_at')
            ->count();

        $workout = [
            'today'      => $workoutToday ? [
                'id'          => $workoutToday->id,
                'session'     => $workoutToday->session?->name ?? '—',
                'color'       => $workoutToday->session?->color ?? '#888',
                'started_at'  => $workoutToday->started_at->format('H:i'),
                'finished_at' => $workoutToday->finished_at?->format('H:i'),
                'duration'    => $workoutToday->finished_at
                    ? $workoutToday->finished_at->diffInMinutes($workoutToday->started_at)
                    : null,
                'is_active'   => $workoutToday->finished_at === null,
            ] : null,
            'last'       => ($lastWorkout && $lastWorkout->started_at->toDateString() !== $today) ? [
                'id'       => $lastWorkout->id,
                'session'  => $lastWorkout->session?->name ?? '—',
                'color'    => $lastWorkout->session?->color ?? '#888',
                'date'     => $lastWorkout->started_at->format('d/m'),
                'duration' => $lastWorkout->finished_at?->diffInMinutes($lastWorkout->started_at),
            ] : null,
            'week_count' => $weekCount,
        ];

        // ── Point faible du jour ─────────────────────────────────
        $weakness = $this->detectWeakness($score, $today, $log, $recovery, $habits);

        // Préparer les messages par dimension pour l'UI (sélection manuelle)
        $weaknesses = [];
        foreach (['training', 'nutrition', 'recovery', 'activity', 'habit'] as $key) {
            $val = $score->{$key . '_score'};
            if ($val === null) {
                continue;
            }
            $weaknesses[$key] = [
                'key'     => $key,
                'label'   => [
                    'training'  => 'Entraînement',
                    'nutrition' => 'Nutrition',
                    'recovery'  => 'Sommeil',
                    'activity'  => 'Activité',
                    'habit'     => 'Habitudes',
                ][$key],
                'score'   => $val,
                'message' => $this->weaknessMessage($key, $log, $recovery, $habits),
                'href'    => [
                    'training'  => '/',
                    'nutrition' => "/nutrition/{$today}",
                    'recovery'  => "/body/{$today}",
                    'activity'  => "/body/{$today}",
                    'habit'     => "/habits/{$today}",
                ][$key],
            ];
        }

        // ── Tendances 7 jours (graphiques) ───────────────────────
        $from7 = now()->subDays(6)->toDateString();

        $trendScores = DailyScore::where('user_id', $userId)
            ->whereBetween('date', [$from7, $today])
            ->orderBy('date')
            ->get(['date', 'global_score'])
            ->map(fn($s) => ['date' => $s->date->format('Y-m-d'), 'v' => $s->global_score])
            ->values();

        $trendWeights = BodyMetric::where('user_id', $userId)
            ->whereBetween('date', [$from7, $today])
            ->orderBy('date')
            ->get(['date', 'weight_kg'])
            ->map(fn($m) => ['date' => $m->date->format('Y-m-d'), 'v' => $m->weight_kg])
            ->values();

        $trendSleep = RecoveryLog::where('user_id', $userId)
            ->whereBetween('date', [$from7, $today])
            ->orderBy('date')
            ->get(['date', 'sleep_minutes'])
            ->map(fn($r) => ['date' => $r->date->format('Y-m-d'), 'v' => $r->sleep_minutes])
            ->values();

        return Inertia::render('Overview/Index', [
            'user'    => $user,
            'today'   => $today,

            'score' => [
                'global'    => $score->global_score,
                'type'      => $score->score_type,
                'summary'   => $score->summary,
                'nutrition' => $score->nutrition_score,
                'recovery'  => $score->recovery_score,
                'habit'     => $score->habit_score,
                'training'  => $score->training_score,
                'activity'  => $score->activity_score,
                'yesterday' => $yesterdayScore,
                'avg7'      => $avg7 !== null ? (int) round($avg7) : null,
                'avg30'     => $avg30 !== null ? (int) round($avg30) : null,
            ],
            'meta'   => $score->meta_json,

            'nutrition' => $nutrition,
            'activity'  => $activity,
            'sleep'     => $sleep,
            'body'      => $body,
            'habits'    => $habits,
            'workout'   => $workout,
            'weakness'  => $weakness,
            'weaknesses'=> $weaknesses,

            'trends' => [
                'scores'  => $trendScores,
                'weights' => $trendWeights,
                'sleep'   => $trendSleep,
            ],
        ]);
    }

    // ─── Détection du point faible ────────────────────────────────────────────

    /**
     * Identifie le sous-score le plus faible et génère un message ciblé.
     * Retourne null si tous les scores disponibles sont >= 65.
     */
    private function detectWeakness(
        DailyScore $score,
        string     $today,
        ?DailyLog  $log,
        ?RecoveryLog $recovery,
        array      $habits
    ): ?array {
        $subScores = array_filter([
            'training'  => $score->training_score,
            'nutrition' => $score->nutrition_score,
            'recovery'  => $score->recovery_score,
            'activity'  => $score->activity_score,
            'habit'     => $score->habit_score,
        ], fn($v) => $v !== null);

        if (empty($subScores) || min($subScores) >= 65) {
            return null;
        }

        $minScore = min($subScores);
        $minKey   = array_key_first(array_filter($subScores, fn($v) => $v === $minScore));

        $hrefs = [
            'training'  => '/',
            'nutrition' => "/nutrition/{$today}",
            'recovery'  => "/body/{$today}",
            'activity'  => "/body/{$today}",
            'habit'     => "/habits/{$today}",
        ];

        $labels = [
            'training'  => 'Entraînement',
            'nutrition' => 'Nutrition',
            'recovery'  => 'Sommeil',
            'activity'  => 'Activité',
            'habit'     => 'Habitudes',
        ];

        return [
            'key'     => $minKey,
            'label'   => $labels[$minKey],
            'score'   => $minScore,
            'message' => $this->weaknessMessage($minKey, $log, $recovery, $habits),
            'href'    => $hrefs[$minKey],
        ];
    }

    private function weaknessMessage(
        string       $key,
        ?DailyLog    $log,
        ?RecoveryLog $recovery,
        array        $habits
    ): string {
        return match ($key) {
            'training' => (function () {
                $todayLog = WorkoutLog::where('user_id', Auth::id())
                    ->whereDate('started_at', now()->toDateString())
                    ->orderByDesc('started_at')
                    ->first();

                if (! $todayLog) {
                    return 'Aucune séance enregistrée aujourd’hui.';
                }

                if ($todayLog->finished_at === null) {
                    return 'Séance en cours ou non terminée.';
                }

                return 'Séance terminée mais volume/intensité faibles.';
            })(),

            'nutrition' => (function () use ($log) {
                if (! $log || ! $log->calories_target) {
                    return 'Aucun objectif défini — ajoute tes repas.';
                }
                $cal = [
                    'actual' => (int) ($log->actual_calories ?? 0),
                    'target' => (int) $log->calories_target,
                ];
                $prot = [
                    'actual' => (float) ($log->actual_protein ?? 0),
                    'target' => (float) ($log->protein_target ?? 0),
                ];

                $needCal  = $cal['target'] > 0 && $cal['actual'] < $cal['target'] - 50;
                $needProt = $prot['target'] > 0 && $prot['actual'] < $prot['target'] * 0.9;

                if ($needCal && $needProt) {
                    $restCal  = $cal['target'] - $cal['actual'];
                    $restProt = $prot['target'] - $prot['actual'];
                    return "Manque nutrition : encore {$restCal} kcal et " . round($restProt, 0) . " g de protéines.";
                }

                if ($needProt) {
                    $restProt = $prot['target'] - $prot['actual'];
                    return "Protéines basses : ajoute " . round($restProt, 0) . " g (".round($prot['actual'],0)." / ".round($prot['target'],0)." g).";
                }

                if ($needCal) {
                    $restCal  = $cal['target'] - $cal['actual'];
                    return "Il reste {$restCal} kcal à consommer ({$cal['actual']} / {$cal['target']} kcal).";
                }

                // Surplus calories
                $surplus = $cal['actual'] - $cal['target'];
                return "Objectif dépassé de {$surplus} kcal ({$cal['actual']} / {$cal['target']} kcal).";
            })(),

            'recovery' => (function () use ($recovery, $log) {
                if (! $recovery) {
                    return 'Aucun log de sommeil enregistré pour cette nuit.';
                }
                $h      = intdiv($recovery->sleep_minutes, 60);
                $m      = $recovery->sleep_minutes % 60;
                $target = ($log?->sleep_target_minutes) ?? config('score.recovery.sleep_default_minutes', 480);
                $th     = intdiv((int) $target, 60);
                $label  = $m > 0 ? "{$h}h" . str_pad($m, 2, '0', STR_PAD_LEFT) : "{$h}h";
                return "Sommeil : {$label} enregistré — objectif {$th}h.";
            })(),

            'activity' => (function () use ($log) {
                if (! $log || ! $log->steps_target) {
                    return 'Aucun objectif de pas défini.';
                }
                $actual  = (int) ($log->actual_steps ?? 0);
                $target  = (int) $log->steps_target;
                $pct     = $target > 0 ? (int) round($actual / $target * 100) : 0;
                $restant = max(0, $target - $actual);
                return number_format($actual, 0, ',', ' ') . " / " . number_format($target, 0, ',', ' ') . " pas ({$pct}%) — encore " . number_format($restant, 0, ',', ' ') . " à faire.";
            })(),

            'habit' => (function () use ($habits) {
                $done     = $habits['done'];
                $total    = $habits['total'];
                $missing  = $habits['points_possible'] - $habits['points_earned'];
                return "{$done}/{$total} habitudes cochées — {$missing} points encore disponibles.";
            })(),

            default => 'Point à améliorer aujourd\'hui.',
        };
    }
}
