<?php

namespace App\Http\Controllers;

use App\Models\WorkoutLog;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class StatsController extends Controller
{
    public function index()
    {
        $userId = Auth::id();

        $logs = WorkoutLog::where('user_id', $userId)
            ->whereNotNull('finished_at')
            ->with([
                'exercises' => fn($q) => $q->with('exercise:id,muscles'),
                'session:id,name,color',
            ])
            ->orderBy('started_at')
            ->get();

        if ($logs->isEmpty()) {
            return Inertia::render('Stats', [
                'user'  => Auth::user(),
                'empty' => true,
            ]);
        }

        // ── Volume par session ───────────────────────────────────
        $volumeBySession = $logs->map(fn($log) => [
            'date'     => $log->started_at->format('Y-m-d'),
            'name'     => $log->session?->name ?? '',
            'color'    => $log->session?->color ?? '#888',
            'volume'   => (int) $this->calcVolume($log->exercises),
            'duration' => (int) ((strtotime($log->getRawOriginal('finished_at')) - strtotime($log->getRawOriginal('started_at'))) / 60),
        ])->filter(fn($s) => $s['volume'] > 0)->values();

        // ── Sessions par semaine (12 dernières semaines) ─────────
        $now = now();
        $sessionsByWeek = collect(range(11, 0))->map(function ($ago) use ($logs, $now) {
            $start    = $now->copy()->subWeeks($ago)->startOfWeek();
            $end      = $start->copy()->endOfWeek();
            $weekLogs = $logs->filter(fn($l) => $l->started_at->between($start, $end));
            return [
                'label'  => $start->format('d/m'),
                'count'  => $weekLogs->count(),
                'volume' => (int) $weekLogs->sum(fn($l) => $this->calcVolume($l->exercises)),
            ];
        })->values();

        // ── Records personnels ───────────────────────────────────
        $prs = [];
        foreach ($logs as $log) {
            foreach ($log->exercises as $ex) {
                foreach ($ex->sets ?? [] as $s) {
                    if (!($s['done'] ?? false) || ($s['weight'] ?? '') === '') continue;
                    $w  = (float) $s['weight'];
                    $id = $ex->exercise_id;
                    if (!isset($prs[$id]) || $w > $prs[$id]['weight']) {
                        $prs[$id] = [
                            'exercise_id' => $id,
                            'name'        => $ex->exercise_name,
                            'weight'      => $w,
                            'reps'        => $s['reps'] ?? '',
                            'date'        => $log->started_at->format('Y-m-d'),
                        ];
                    }
                }
            }
        }
        usort($prs, fn($a, $b) => $b['weight'] <=> $a['weight']);

        // ── Top 5 exercices ──────────────────────────────────────
        $exStats = [];
        foreach ($logs as $log) {
            foreach ($log->exercises as $ex) {
                if (!collect($ex->sets)->contains(fn($s) => $s['done'] ?? false)) continue;
                $id = $ex->exercise_id;
                if (!isset($exStats[$id])) {
                    $exStats[$id] = ['name' => $ex->exercise_name, 'count' => 0, 'volume' => 0];
                }
                $exStats[$id]['count']++;
                $exStats[$id]['volume'] += (int) $this->calcVolume(collect([$ex]));
            }
        }
        usort($exStats, fn($a, $b) => $b['count'] <=> $a['count']);
        $top5 = array_slice(array_values($exStats), 0, 5);

        // ── Durée + totaux ───────────────────────────────────────
        // Utiliser les timestamps Unix (timezone-safe) pour éviter les décalages d'1h
        $avgDuration = (int) round(
            \DB::table('workout_logs')
                ->where('user_id', $userId)
                ->whereNotNull('finished_at')
                ->selectRaw('AVG(TIMESTAMPDIFF(MINUTE, started_at, finished_at)) as avg_min')
                ->value('avg_min') ?? 0
        );
        $totalSessions = $logs->count();

        // ── Distribution musculaire ──────────────────────────────
        $muscleVolume = [];
        foreach ($logs as $log) {
            foreach ($log->exercises as $ex) {
                $muscles = $ex->exercise?->muscles ?? [];
                $vol     = $this->calcVolume(collect([$ex]));
                if ($vol <= 0) continue;
                foreach ($muscles as $muscle) {
                    $muscleVolume[$muscle] = ($muscleVolume[$muscle] ?? 0) + $vol;
                }
            }
        }
        arsort($muscleVolume);
        $totalMuscleVol     = array_sum($muscleVolume);
        $muscleDistribution = collect($muscleVolume)->map(fn($vol, $muscle) => [
            'muscle'     => $muscle,
            'volume'     => (int) round($vol),
            'percentage' => $totalMuscleVol > 0 ? round($vol / $totalMuscleVol * 100, 1) : 0,
        ])->values();

        // ── Comparaison ce mois vs mois dernier ──────────────────
        $thisStart = $now->copy()->startOfMonth();
        $lastStart = $now->copy()->subMonth()->startOfMonth();
        $lastEnd   = $now->copy()->subMonth()->endOfMonth();
        $compData  = [];
        foreach ($logs as $log) {
            $isThis = $log->started_at->gte($thisStart);
            $isLast = $log->started_at->between($lastStart, $lastEnd);
            if (!$isThis && !$isLast) continue;
            foreach ($log->exercises as $ex) {
                $id = $ex->exercise_id;
                if (!isset($compData[$id])) {
                    $compData[$id] = ['exercise_id' => $id, 'name' => $ex->exercise_name, 'current' => 0, 'previous' => 0];
                }
                $vol = (int) $this->calcVolume(collect([$ex]));
                if ($isThis) $compData[$id]['current']  += $vol;
                if ($isLast) $compData[$id]['previous'] += $vol;
            }
        }
        usort($compData, fn($a, $b) => ($b['current'] + $b['previous']) <=> ($a['current'] + $a['previous']));

        return Inertia::render('Stats', [
            'user'               => Auth::user(),
            'empty'              => false,
            'sessionsByWeek'     => $sessionsByWeek,
            'personalRecords'    => array_values($prs),
            'topExercises'       => $top5,
            'avgDuration'        => $avgDuration,
            'totalSessions'      => $totalSessions,
            'muscleDistribution' => $muscleDistribution,
            'comparisonData'     => array_values($compData),
        ]);
    }

    private function calcVolume($exercises): float
    {
        return $exercises->sum(fn($ex) =>
            collect($ex->sets)->sum(fn($s) =>
                ($s['done'] ?? false)
                    ? (float)($s['weight'] ?? 0) * (int)($s['reps'] ?? 0)
                    : 0.0
            )
        );
    }
}
