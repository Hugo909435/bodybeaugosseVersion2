<?php

namespace App\Http\Controllers;

use App\Models\Exercise;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class ExerciseController extends Controller
{
    public function index()
    {
        $exercises = Exercise::availableFor(Auth::id())
            ->orderBy('category')
            ->orderBy('name')
            ->get()
            ->groupBy('category');

        return Inertia::render('Exercises/Index', [
            'exercisesByCategory' => $exercises,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:100',
            'muscles'  => 'required|array|min:1',
            'muscles.*'=> 'string|max:50',
            'category' => 'required|string|max:50',
        ]);

        Exercise::create([
            'user_id'   => Auth::id(),
            'name'      => $request->name,
            'muscles'   => $request->muscles,
            'category'  => $request->category,
            'is_global' => false,
        ]);

        return back();
    }

    public function update(Request $request, Exercise $exercise)
    {
        abort_if($exercise->is_global || $exercise->user_id !== Auth::id(), 403);

        $request->validate([
            'name'      => 'required|string|max:100',
            'muscles'   => 'required|array|min:1',
            'muscles.*' => 'string|max:50',
            'category'  => 'required|string|max:50',
        ]);

        $exercise->update([
            'name'     => $request->name,
            'muscles'  => $request->muscles,
            'category' => $request->category,
        ]);

        return back();
    }

    public function destroy(Exercise $exercise)
    {
        abort_if($exercise->is_global || $exercise->user_id !== Auth::id(), 403);
        $exercise->delete();

        return back();
    }
}
