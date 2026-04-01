<?php

namespace App\Http\Controllers;

use App\Models\HabitDefinition;
use App\Models\HabitLog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class HabitController extends Controller
{
    // ─── Pages ───────────────────────────────────────────────────────────────

    public function today()
    {
        return $this->show(now()->toDateString());
    }

    public function show(string $date)
    {
        if (! $this->isValidDate($date)) {
            return redirect('/habits/' . now()->toDateString());
        }

        $userId = Auth::id();

        // Toutes les habitudes de l'utilisateur (actives + inactives)
        $habits = HabitDefinition::where('user_id', $userId)
            ->orderByDesc('is_active')
            ->orderBy('category')
            ->orderBy('name')
            ->get()
            ->map(fn($h) => [
                'id'           => $h->id,
                'name'         => $h->name,
                'category'     => $h->category,
                'points_value' => $h->points_value,
                'is_active'    => $h->is_active,
            ]);

        // IDs des habitudes cochées pour cette date (pour lookup rapide côté Vue)
        $logs = HabitLog::where('user_id', $userId)
            ->where('date', $date)
            ->pluck('habit_definition_id')
            ->values()
            ->all();

        return Inertia::render('Habits/Index', [
            'date'   => $date,
            'habits' => $habits,
            'logs'   => $logs,
            'user'   => Auth::user(),
        ]);
    }

    // ─── CRUD HabitDefinition ─────────────────────────────────────────────────

    public function store(Request $request)
    {
        $request->validate([
            'name'         => ['required', 'string', 'max:100'],
            'category'     => ['nullable', 'string', 'max:50'],
            'points_value' => ['required', 'integer', 'min:1', 'max:10'],
        ]);

        HabitDefinition::create([
            'user_id'      => Auth::id(),
            'name'         => trim($request->name),
            'category'     => $request->category ? trim($request->category) : null,
            'points_value' => $request->points_value,
            'is_active'    => true,
        ]);

        return back();
    }

    public function update(Request $request, HabitDefinition $habit)
    {
        abort_if($habit->user_id !== Auth::id(), 403);

        $request->validate([
            'name'         => ['required', 'string', 'max:100'],
            'category'     => ['nullable', 'string', 'max:50'],
            'points_value' => ['required', 'integer', 'min:1', 'max:10'],
        ]);

        $habit->update([
            'name'         => trim($request->name),
            'category'     => $request->category ? trim($request->category) : null,
            'points_value' => $request->points_value,
        ]);

        return back();
    }

    public function destroy(HabitDefinition $habit)
    {
        abort_if($habit->user_id !== Auth::id(), 403);

        // Cascade : les HabitLogs associés sont supprimés par FK cascadeOnDelete
        $habit->delete();

        return back();
    }

    public function toggleActive(HabitDefinition $habit)
    {
        abort_if($habit->user_id !== Auth::id(), 403);

        $habit->update(['is_active' => ! $habit->is_active]);

        return back();
    }

    // ─── HabitLog — toggle d'une habitude pour une date ──────────────────────

    public function toggleLog(Request $request, HabitDefinition $habit)
    {
        abort_if($habit->user_id !== Auth::id(), 403);

        $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
        ]);

        $existing = HabitLog::where('user_id', Auth::id())
            ->where('habit_definition_id', $habit->id)
            ->where('date', $request->date)
            ->first();

        if ($existing) {
            $existing->delete();
        } else {
            HabitLog::create([
                'user_id'             => Auth::id(),
                'habit_definition_id' => $habit->id,
                'date'                => $request->date,
                'completed'           => true,
            ]);
        }

        return back();
    }

    // ─── HabitLog — tout cocher / tout décocher ───────────────────────────────

    public function checkAll(Request $request)
    {
        $request->validate(['date' => ['required', 'date_format:Y-m-d']]);

        $habits = HabitDefinition::where('user_id', Auth::id())
            ->where('is_active', true)
            ->get();

        foreach ($habits as $habit) {
            HabitLog::firstOrCreate(
                [
                    'user_id'             => Auth::id(),
                    'habit_definition_id' => $habit->id,
                    'date'                => $request->date,
                ],
                ['completed' => true]
            );
        }

        return back();
    }

    public function uncheckAll(Request $request)
    {
        $request->validate(['date' => ['required', 'date_format:Y-m-d']]);

        HabitLog::where('user_id', Auth::id())
            ->where('date', $request->date)
            ->delete();

        return back();
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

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
