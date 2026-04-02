<?php

namespace App\Http\Controllers;

use App\Models\DailyScore;
use App\Models\WorkoutLog;
use App\Models\WorkoutLogExercise;
use App\Models\WorkoutSession;
use App\Models\Exercise;
use App\Models\DailyLog;
use App\Services\DailyScoreService;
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

        $log->load(['exercises.exercise', 'session']);
        $exercisesLookup = Exercise::orderBy('name')->get(['id', 'name'])->map(fn($e) => [
            'id'   => $e->id,
            'name' => $e->name,
        ]);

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

        $user = Auth::user();

        // Muscles par exercise_id pour la body map
        $musclesByExercise = $log->exercises->mapWithKeys(fn ($ex) => [
            $ex->exercise_id => $ex->exercise?->muscles ?? [],
        ]);

        return Inertia::render('WorkoutLog/Active', [
            'log'              => $log,
            'user'             => $user,
            'prs'              => $prs,
            'coachHints'       => $user->coach_enabled ? $this->computeCoachHints($log) : [],
            'musclesByExercise'=> $musclesByExercise,
            'exercisesLookup'  => $exercisesLookup,
        ]);
    }

    private function computeCoachHints(WorkoutLog $log): array
    {
        $hints       = [];
        $exerciseIds = $log->exercises->pluck('exercise_id')->unique()->toArray();

        if (empty($exerciseIds)) return $hints;

        // Charge l'historique de tous les exercices en une seule requête
        $allHistory = WorkoutLogExercise::whereHas('log', fn ($q) =>
            $q->where('user_id', $log->user_id)->whereNotNull('finished_at')
        )
        ->whereIn('exercise_id', $exerciseIds)
        ->orderByDesc(
            WorkoutLog::select('started_at')
                ->whereColumn('workout_logs.id', 'workout_log_exercises.workout_log_id')
                ->limit(1)
        )
        ->get()
        ->groupBy('exercise_id');

        foreach ($log->exercises as $ex) {
            $history = $allHistory->get($ex->exercise_id, collect());

            $recent = $history->filter(fn ($e) =>
                collect($e->sets)
                    ->filter(fn ($s) => ($s['done'] ?? false) && (float)($s['weight'] ?? 0) > 0)
                    ->isNotEmpty()
            )->take(3);

            if ($recent->count() < 3) continue;

            $maxWeights = $recent->map(fn ($e) =>
                collect($e->sets)
                    ->filter(fn ($s) => ($s['done'] ?? false))
                    ->max(fn ($s) => (float)($s['weight'] ?? 0)) ?? 0
            );

            if ($maxWeights->min() > 0 && $maxWeights->max() == $maxWeights->min()) {
                $hints[$ex->exercise_id] = ['weight' => $maxWeights->first()];
            }
        }

        return $hints;
    }

    public function finish(Request $r, WorkoutLog $log)
    {
        if ($log->user_id !== Auth::id()) {
            abort(403);
        }

        $maxOrder = $log->exercises()->max('order') ?? 0;

        foreach ($r->exercises ?? [] as $ex) {
            if (!empty($ex['id'])) {
                $log->exercises()->where('id', $ex['id'])->update([
                    'exercise_id'   => $ex['exercise_id'] ?? null,
                    'exercise_name' => $ex['exercise_name'],
                    'sets'          => $ex['sets'] ?? [],
                ]);
            } else {
                $maxOrder++;
                WorkoutLogExercise::create([
                    'workout_log_id' => $log->id,
                    'exercise_id'    => $ex['exercise_id'] ?? null,
                    'exercise_name'  => $ex['exercise_name'] ?? 'Exo libre',
                    'order'          => $maxOrder,
                    'sets'           => $ex['sets'] ?? [],
                    'alternatives'   => [],
                ]);
            }
        }

        $rpe = $r->integer('rpe') ?: null;
        $log->update(['finished_at' => now(), 'rpe' => $rpe]);

        // Marquer la journée comme jour d'entraînement et recalculer le score
        $date = $log->started_at->toDateString();
        $dailyLog = DailyLog::firstOrCreate(
            ['user_id' => $log->user_id, 'date' => $date],
            ['training_day' => true]
        );
        $dailyLog->updateQuietly(['training_day' => true]);

        app(DailyScoreService::class)->calculateForDate(Auth::user(), $date);

        return redirect("/workout-logs/{$log->id}/summary");
    }

    public function destroy(WorkoutLog $log, DailyScoreService $scoreService)
    {
        if ($log->user_id !== Auth::id()) {
            abort(403);
        }

        $date = $log->started_at?->toDateString() ?? now()->toDateString();
        $user = Auth::user();

        $log->delete();

        // Recalculer le score du jour pour corriger les stats
        $scoreService->calculateForDate($user, $date);

        return redirect('/')->with('status', 'Séance supprimée.');
    }

    public function summary(WorkoutLog $log)
    {
        if ($log->user_id !== Auth::id()) abort(403);
        if (!$log->finished_at) return redirect("/workout-logs/{$log->id}");

        $log->load(['exercises.exercise', 'session']);

        // ── Durée ────────────────────────────────────────────
        $diffSeconds       = $log->started_at->diffInSeconds($log->finished_at);
        $durationMinutes   = (int) round($diffSeconds / 60);
        $durationFormatted = $durationMinutes >= 60
            ? sprintf('%dh%02d', intdiv($durationMinutes, 60), $durationMinutes % 60)
            : "{$durationMinutes} min";

        // ── Volume + séries ───────────────────────────────────
        $totalVolume   = 0;
        $completedSets = 0;
        foreach ($log->exercises as $ex) {
            foreach ($ex->sets ?? [] as $s) {
                if (!($s['done'] ?? false)) continue;
                $completedSets++;
                $totalVolume += (float)($s['weight'] ?? 0) * (int)($s['reps'] ?? 0);
            }
        }

        // ── Muscles ───────────────────────────────────────────
        $muscles = collect($log->exercises)
            ->flatMap(fn ($ex) => $ex->exercise?->muscles ?? [])
            ->unique()->filter()->values()->all();

        $musclesByExercise = $log->exercises->mapWithKeys(fn ($ex) => [
            $ex->exercise_id => $ex->exercise?->muscles ?? [],
        ]);

        // ── PRs ───────────────────────────────────────────────
        $exerciseIds  = $log->exercises->pluck('exercise_id')->unique()->filter()->values()->toArray();

        $previousBests = WorkoutLogExercise::whereIn('exercise_id', $exerciseIds)
            ->whereHas('log', fn ($q) =>
                $q->where('user_id', Auth::id())
                  ->whereNotNull('finished_at')
                  ->where('id', '!=', $log->id)
            )
            ->get()
            ->groupBy('exercise_id')
            ->map(fn ($group) =>
                $group->flatMap(fn ($ex) =>
                    collect($ex->sets)
                        ->filter(fn ($s) => ($s['done'] ?? false) && ($s['weight'] ?? '') !== '')
                        ->map(fn ($s) => (float) $s['weight'])
                )->max() ?? 0
            );

        $personalRecords = [];
        foreach ($log->exercises as $ex) {
            $newBest = collect($ex->sets)
                ->filter(fn ($s) => ($s['done'] ?? false) && ($s['weight'] ?? '') !== '')
                ->max(fn ($s) => (float) $s['weight']) ?? 0;

            if ($newBest <= 0) continue;
            $prevBest = $previousBests->get($ex->exercise_id) ?? 0;
            if ($newBest > $prevBest) {
                $personalRecords[] = [
                    'exercise_name' => $ex->exercise_name,
                    'new_weight'    => $newBest,
                    'old_weight'    => $prevBest,
                ];
            }
        }

        // ── Score entraînement du jour ────────────────────────
        $dailyScore = DailyScore::where('user_id', Auth::id())
            ->where('date', $log->started_at->toDateString())
            ->first();

        $trainingScore = null;
        if ($dailyScore && $dailyScore->training_score !== null) {
            $meta = $dailyScore->meta_json ?? [];
            $trainingScore = [
                'score'  => $dailyScore->training_score,
                'detail' => $meta['details']['training'] ?? null,
            ];
        }

        return Inertia::render('WorkoutLog/Summary', [
            'log'               => $log,
            'user'              => Auth::user(),
            'durationMinutes'   => $durationMinutes,
            'durationFormatted' => $durationFormatted,
            'totalVolume'       => round($totalVolume, 1),
            'completedSets'     => $completedSets,
            'muscles'           => $muscles,
            'musclesByExercise' => $musclesByExercise,
            'personalRecords'   => $personalRecords,
            'trainingScore'     => $trainingScore,
        ]);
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
