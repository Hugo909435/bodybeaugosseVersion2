<?php

namespace App\Http\Controllers;

use App\Models\WorkoutLog;
use App\Models\WorkoutLogExercise;
use App\Models\WorkoutSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class WorkoutLogController extends Controller
{
    public function store(Request $r)
    {
        $r->validate(['session_id' => 'required|integer']);

        $session = WorkoutSession::where('id', $r->session_id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $log = WorkoutLog::create([
            'user_id'    => Auth::id(),
            'session_id' => $session->id,
            'started_at' => now(),
        ]);

        $session->load(['sessionExercises' => function ($q) {
            $q->with('exercise')->orderBy('order');
        }]);

        // Collecter TOUS les IDs : exercice principal + toutes les alternatives
        $exerciseIds = collect();
        foreach ($session->sessionExercises as $se) {
            $exerciseIds->push($se->exercise_id);
            foreach ($se->alternatives ?? [] as $alt) {
                if (!empty($alt['exercise_id'])) {
                    $exerciseIds->push($alt['exercise_id']);
                }
            }
        }
        $exerciseIds = $exerciseIds->unique()->values()->toArray();

        $lastPerfs = WorkoutLogExercise::whereIn('exercise_id', $exerciseIds)
            ->whereHas('log', function ($q) {
                $q->where('user_id', Auth::id())->whereNotNull('finished_at');
            })
            ->orderByDesc('id')
            ->get()
            ->groupBy('exercise_id')
            ->map(fn ($group) =>
                // Priorité : dernière session où au moins une série a été faite avec un poids
                $group->first(fn ($ex) =>
                    collect($ex->sets)->contains(fn ($s) =>
                        ($s['done'] ?? false) && ($s['weight'] ?? '') !== ''
                    )
                ) ?? $group->first() // sinon : dernière session (même vide)
            );

        foreach ($session->sessionExercises as $se) {
            $setCount = max(1, (int) $se->sets);

            // Séries de l'exercice principal
            $lastSets = $lastPerfs->get($se->exercise_id)?->sets ?? [];
            $sets = [];
            for ($i = 1; $i <= $setCount; $i++) {
                $prev   = $lastSets[$i - 1] ?? null;
                $sets[] = [
                    'set'    => $i,
                    'weight' => ($prev && ($prev['done'] ?? false)) ? ($prev['weight'] ?? '') : '',
                    'reps'   => (string) ($se->reps ?? ''),
                    'done'   => false,
                ];
            }

            // Séries pré-remplies pour chaque alternative (dernière perf de cet exercice)
            $altsWithSets = [];
            foreach ($se->alternatives ?? [] as $alt) {
                $altId       = $alt['exercise_id'] ?? null;
                $altLastSets = $altId ? ($lastPerfs->get($altId)?->sets ?? []) : [];
                $altSets     = [];
                for ($i = 1; $i <= $setCount; $i++) {
                    $prev      = $altLastSets[$i - 1] ?? null;
                    $altSets[] = [
                        'set'    => $i,
                        'weight' => ($prev && ($prev['done'] ?? false)) ? ($prev['weight'] ?? '') : '',
                        'reps'   => (string) ($se->reps ?? ''),
                        'done'   => false,
                    ];
                }
                $altsWithSets[] = [
                    'exercise_id' => $altId,
                    'name'        => $alt['name'] ?? '',
                    'sets'        => $altSets,
                ];
            }

            WorkoutLogExercise::create([
                'workout_log_id' => $log->id,
                'exercise_id'    => $se->exercise_id,
                'exercise_name'  => $se->exercise->name ?? '',
                'order'          => $se->order,
                'sets'           => $sets,
                'alternatives'   => $altsWithSets,
            ]);
        }

        return redirect("/workout-logs/{$log->id}");
    }

    public function show(WorkoutLog $log)
    {
        if ($log->user_id !== Auth::id()) {
            abort(403);
        }

        $log->load(['exercises', 'session']);

        // PRs actuels pour chaque exercice de cette séance
        $exerciseIds = $log->exercises->pluck('exercise_id')->unique()->toArray();
        $prs = WorkoutLogExercise::whereIn('exercise_id', $exerciseIds)
            ->whereHas('log', fn($q) => $q->where('user_id', Auth::id())->whereNotNull('finished_at'))
            ->get()
            ->groupBy('exercise_id')
            ->map(fn($group) =>
                $group->flatMap(fn($ex) =>
                    collect($ex->sets)
                        ->filter(fn($s) => ($s['done'] ?? false) && ($s['weight'] ?? '') !== '')
                        ->map(fn($s) => (float)$s['weight'])
                )->max() ?? 0
            );

        return Inertia::render('WorkoutLog/Active', [
            'log'  => $log,
            'user' => Auth::user(),
            'prs'  => $prs, // [exercise_id => max_weight]
        ]);
    }

    public function finish(Request $r, WorkoutLog $log)
    {
        if ($log->user_id !== Auth::id()) {
            abort(403);
        }

        foreach ($r->exercises ?? [] as $ex) {
            $log->exercises()->where('id', $ex['id'])->update([
                'exercise_id'   => $ex['exercise_id'] ?? null,
                'exercise_name' => $ex['exercise_name'],
                'sets'          => json_encode($ex['sets']),
            ]);
        }

        $elapsed = max(0, (int) $r->elapsed_seconds);
        $log->update(['finished_at' => $log->started_at->copy()->addSeconds($elapsed)]);

        return redirect('/');
    }

    public function exerciseHistory(Request $r, int $exerciseId)
    {
        $history = WorkoutLogExercise::where('exercise_id', $exerciseId)
            ->whereHas('log', function ($q) {
                $q->where('user_id', Auth::id())
                  ->whereNotNull('finished_at');
            })
            ->with(['log' => function ($q) {
                $q->select('id', 'started_at', 'session_id')
                  ->with('session:id,name');
            }])
            ->orderByDesc(
                WorkoutLog::select('started_at')
                    ->whereColumn('workout_logs.id', 'workout_log_exercises.workout_log_id')
                    ->limit(1)
            )
            ->limit(10)
            ->get();

        return response()->json($history);
    }
}
