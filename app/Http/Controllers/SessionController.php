<?php

namespace App\Http\Controllers;

use App\Models\Exercise;
use App\Models\SessionExercise;
use App\Models\WorkoutSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class SessionController extends Controller
{
    public function index()
    {
        $sessions = WorkoutSession::where('user_id', Auth::id())
            ->with(['sessionExercises.exercise'])
            ->orderBy('order')
            ->get();

        return Inertia::render('Sessions/Index', [
            'sessions' => $sessions,
        ]);
    }

    public function create()
    {
        $exercises = Exercise::availableFor(Auth::id())
            ->orderBy('category')
            ->orderBy('name')
            ->get()
            ->groupBy('category');

        return Inertia::render('Sessions/Form', [
            'exercises' => $exercises,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'  => 'required|string|max:100',
            'color' => 'required|string|max:20',
        ]);

        $session = WorkoutSession::create([
            'user_id' => Auth::id(),
            'name'    => $request->name,
            'color'   => $request->color,
            'order'   => WorkoutSession::where('user_id', Auth::id())->count(),
        ]);

        $this->syncExercises($session, $request->exercises ?? []);

        return redirect('/');
    }

    public function edit(WorkoutSession $session)
    {
        $this->authorize('update', $session);

        $exercises = Exercise::availableFor(Auth::id())
            ->orderBy('category')
            ->orderBy('name')
            ->get()
            ->groupBy('category');

        $session->load('sessionExercises.exercise');

        return Inertia::render('Sessions/Form', [
            'session'   => $session,
            'exercises' => $exercises,
        ]);
    }

    public function update(Request $request, WorkoutSession $session)
    {
        $this->authorize('update', $session);

        $request->validate([
            'name'  => 'required|string|max:100',
            'color' => 'required|string|max:20',
        ]);

        $session->update([
            'name'  => $request->name,
            'color' => $request->color,
        ]);

        $this->syncExercises($session, $request->exercises ?? []);

        return redirect('/');
    }

    public function destroy(WorkoutSession $session)
    {
        $this->authorize('delete', $session);
        $session->delete();

        return redirect('/');
    }

    private function syncExercises(WorkoutSession $session, array $exercises): void
    {
        $session->sessionExercises()->delete();

        foreach ($exercises as $i => $ex) {
            SessionExercise::create([
                'session_id'   => $session->id,
                'exercise_id'  => $ex['exercise_id'],
                'sets'         => $ex['sets'] ?? '3',
                'reps'         => $ex['reps'] ?? '10',
                'position_tip' => $ex['position_tip'] ?? null,
                'tip'          => $ex['tip'] ?? null,
                'order'        => $i,
                'alternatives' => $ex['alternatives'] ?? [],
            ]);
        }
    }
}
