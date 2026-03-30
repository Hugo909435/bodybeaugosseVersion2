<?php

namespace App\Http\Controllers;

use App\Models\BodyWeight;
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
            $bodyWeights = BodyWeight::where('user_id', $userId)->orderBy('recorded_on')
                ->get()->map(fn($bw) => ['id' => $bw->id, 'weight' => $bw->weight, 'recorded_on' => $bw->recorded_on->format('Y-m-d')])->values();
            return Inertia::render('Stats', [
                'user'        => Auth::user(),
                'empty'       => true,
                'bodyWeights' => $bodyWeights,
                'todayWeight' => BodyWeight::where('user_id', $userId)->where('recorded_on', now()->toDateString())->value('weight'),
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
        $durations = $logs
            ->filter(fn($l) => $l->finished_at !== null)
            ->map(fn($l) => $l->finished_at->diffInMinutes($l->started_at))
            ->filter(fn($d) => $d > 0);

        $avgDuration   = $durations->count() > 0 ? (int) round($durations->average()) : 0;
        $totalSessions = $logs->count();

        // ── Historique des séances ────────────────────────────────
        $sessionHistory = $logs->sortByDesc('started_at')->map(fn($log) => [
            'id'         => $log->id,
            'date'       => $log->started_at->format('Y-m-d'),
            'started_at' => $log->started_at->format('H:i'),
            'session'    => $log->session?->name ?? '—',
            'color'      => $log->session?->color ?? '#888',
            'duration'   => $log->finished_at ? $log->finished_at->diffInMinutes($log->started_at) : null,
            'exercises'  => $log->exercises->count(),
        ])->values();

        // ── Distribution musculaire (par séries faites) ─────────
        $muscleCount    = [];
        $muscleBySession = [];
        foreach ($logs as $log) {
            $sessionId   = $log->session_id ?? 0;
            $sessionName = $log->session?->name ?? '—';
            $color       = $log->session?->color ?? '#888';
            if (!isset($muscleBySession[$sessionId])) {
                $muscleBySession[$sessionId] = [
                    'session_id' => $sessionId,
                    'name'       => $sessionName,
                    'color'      => $color,
                    'muscles'    => [],
                ];
            }
            foreach ($log->exercises as $ex) {
                $muscles  = $ex->exercise?->muscles ?? [];
                if (empty($muscles)) continue;
                $doneSets = collect($ex->sets)->filter(fn($s) => $s['done'] ?? false)->count();
                if ($doneSets === 0) continue;
                foreach ($muscles as $muscle) {
                    $muscleCount[$muscle] = ($muscleCount[$muscle] ?? 0) + $doneSets;
                    $muscleBySession[$sessionId]['muscles'][$muscle] = ($muscleBySession[$sessionId]['muscles'][$muscle] ?? 0) + $doneSets;
                }
            }
        }
        arsort($muscleCount);
        $totalSets          = array_sum($muscleCount);
        $muscleDistribution = collect($muscleCount)->map(fn($count, $muscle) => [
            'muscle'     => $muscle,
            'volume'     => $count,
            'percentage' => $totalSets > 0 ? round($count / $totalSets * 100, 1) : 0,
        ])->values();

        $muscleBySession = collect($muscleBySession)->map(function ($s) {
            arsort($s['muscles']);
            $s['muscles'] = collect($s['muscles'])->map(fn($volume, $muscle) => [
                'muscle' => $muscle,
                'volume' => $volume,
            ])->values()->all();
            return $s;
        })->values();

        // ── Comparaison : semaine / mois / année ─────────────────
        // La période "précédente" couvre le même nombre de jours écoulés que la période actuelle
        // (ex : si on est mardi, on compare lun-mar cette semaine vs lun-mar la semaine dernière)
        $daysIntoWeek  = $now->diffInDays($now->copy()->startOfWeek());
        $daysIntoMonth = $now->day - 1;
        $daysIntoYear  = $now->dayOfYear - 1;

        $periods = [
            'week'  => [
                $now->copy()->startOfWeek(),
                $now->copy()->subWeek()->startOfWeek(),
                $now->copy()->subWeek()->startOfWeek()->addDays($daysIntoWeek)->endOfDay(),
            ],
            'month' => [
                $now->copy()->startOfMonth(),
                $now->copy()->subMonth()->startOfMonth(),
                $now->copy()->subMonth()->startOfMonth()->addDays($daysIntoMonth)->endOfDay(),
            ],
            'year'  => [
                $now->copy()->startOfYear(),
                $now->copy()->subYear()->startOfYear(),
                $now->copy()->subYear()->startOfYear()->addDays($daysIntoYear)->endOfDay(),
            ],
        ];
        $compData = [];
        foreach ($periods as $key => [$thisStart, $lastStart, $lastEnd]) {
            $rows = [];
            foreach ($logs as $log) {
                $isThis = $log->started_at->gte($thisStart);
                $isLast = $log->started_at->between($lastStart, $lastEnd);
                if (!$isThis && !$isLast) continue;
                foreach ($log->exercises as $ex) {
                    $id = $ex->exercise_id;
                    if (!isset($rows[$id])) {
                        $rows[$id] = ['exercise_id' => $id, 'name' => $ex->exercise_name, 'current' => 0, 'previous' => 0, 'muscles' => $ex->exercise?->muscles ?? []];
                    }
                    $vol = (int) $this->calcVolume(collect([$ex]));
                    if ($isThis) $rows[$id]['current']  += $vol;
                    if ($isLast) $rows[$id]['previous'] += $vol;
                }
            }
            usort($rows, fn($a, $b) => ($b['current'] + $b['previous']) <=> ($a['current'] + $a['previous']));
            $compData[$key] = array_values($rows);
        }

        // ── Suivi poids de corps ─────────────────────────────────
        $bodyWeights = BodyWeight::where('user_id', $userId)
            ->orderBy('recorded_on')
            ->get()
            ->map(fn($bw) => [
                'id'          => $bw->id,
                'weight'      => $bw->weight,
                'recorded_on' => $bw->recorded_on->format('Y-m-d'),
            ])
            ->values();

        $todayWeight = BodyWeight::where('user_id', $userId)
            ->where('recorded_on', now()->toDateString())
            ->value('weight');

        return Inertia::render('Stats', [
            'user'               => Auth::user(),
            'empty'              => false,
            'sessionsByWeek'     => $sessionsByWeek,
            'personalRecords'    => array_values($prs),
            'topExercises'       => $top5,
            'avgDuration'        => $avgDuration,
            'totalSessions'      => $totalSessions,
            'muscleDistribution' => $muscleDistribution,
            'muscleBySession'    => $muscleBySession,
            'comparisonData'     => $compData,
            'sessionHistory'     => $sessionHistory,
            'bodyWeights'        => $bodyWeights,
            'todayWeight'        => $todayWeight,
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
