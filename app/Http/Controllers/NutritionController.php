<?php

namespace App\Http\Controllers;

use App\Models\DailyLog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class NutritionController extends Controller
{
    public function today()
    {
        return $this->show(now()->toDateString());
    }

    public function show(string $date)
    {
        if (! $this->isValidDate($date)) {
            return redirect('/nutrition/' . now()->toDateString());
        }

        $user = Auth::user();
        $log  = DailyLog::where('user_id', $user->id)->where('date', $date)->first();

        if (! $log) {
            $last = DailyLog::where('user_id', $user->id)
                ->where('date', '<', $date)
                ->orderByDesc('date')
                ->first();

            $log = DailyLog::create([
                'user_id'         => $user->id,
                'date'            => $date,
                'calories_target' => $last?->calories_target,
                'protein_target'  => $last?->protein_target,
                'carbs_target'    => $last?->carbs_target,
                'fat_target'      => $last?->fat_target,
                'water_target_ml' => $last?->water_target_ml,
            ]);
        }

        $mealsQuery = $log->meals()
            ->orderByRaw("CASE WHEN eaten_at IS NULL THEN 1 ELSE 0 END")
            ->orderBy('eaten_at')
            ->orderBy('id');

        $meals = $mealsQuery->get()
            ->map(fn($m) => [
                'id'             => $m->id,
                'name'           => $m->name,
                'eaten_at'       => $m->eaten_at ? substr($m->eaten_at, 0, 5) : null,
                'total_calories' => (int)   ($m->total_calories ?? 0),
                'total_protein'  => (float) ($m->total_protein  ?? 0),
                'total_carbs'    => (float) ($m->total_carbs    ?? 0),
                'total_fat'      => (float) ($m->total_fat      ?? 0),
                'notes'          => $m->notes,
            ]);

        if ($meals->count() > 0 && ($log->actual_calories === null || $log->actual_protein === null)) {
            $log->syncNutritionFromMeals();
            $log->refresh();
        }

        // Nombre de repas plaisir cette semaine (pour afficher l'état dans la vue)
        $weekStart      = \Carbon\Carbon::parse($date)->startOfWeek()->toDateString();
        $weekEnd        = \Carbon\Carbon::parse($date)->endOfWeek()->toDateString();
        $weekCheatCount = DailyLog::where('user_id', $user->id)
            ->where('cheat_meal', true)
            ->whereBetween('date', [$weekStart, $weekEnd])
            ->count();

        return Inertia::render('Nutrition/Index', [
            'date'  => $date,
            'log'   => [
                'id'              => $log->id,
                'calories_target' => $log->calories_target,
                'protein_target'  => $log->protein_target  !== null ? (float) $log->protein_target  : null,
                'carbs_target'    => $log->carbs_target    !== null ? (float) $log->carbs_target    : null,
                'fat_target'      => $log->fat_target      !== null ? (float) $log->fat_target      : null,
                'actual_calories' => (int)   ($log->actual_calories ?? 0),
                'actual_protein'  => (float) ($log->actual_protein  ?? 0),
                'actual_water_ml' => (int)   ($log->actual_water_ml ?? 0),
                'water_target_ml' => $log->water_target_ml ? (int) $log->water_target_ml : null,
                'cheat_meal'      => (bool)  $log->cheat_meal,
            ],
            'week_cheat_count' => $weekCheatCount,
            'meals' => $meals,
            'user'  => $user,
        ]);
    }

    public function toggleCheatMeal(string $date)
    {
        if (! $this->isValidDate($date)) {
            return redirect('/nutrition/' . now()->toDateString());
        }

        $log = DailyLog::firstOrCreate(['user_id' => Auth::id(), 'date' => $date]);
        $log->update(['cheat_meal' => ! $log->cheat_meal]);

        return redirect("/nutrition/{$date}");
    }

    public function updateWater(Request $request, string $date)
    {
        if (! $this->isValidDate($date)) {
            return redirect('/nutrition/' . now()->toDateString());
        }

        $validated = $request->validate([
            'actual_water_ml' => ['required', 'integer', 'min:0', 'max:9999'],
        ]);

        $log = DailyLog::firstOrCreate(['user_id' => Auth::id(), 'date' => $date]);
        $log->update(['actual_water_ml' => $validated['actual_water_ml']]);

        return redirect("/nutrition/{$date}");
    }

    public function updateTargets(Request $request, string $date)
    {
        if (! $this->isValidDate($date)) {
            return redirect('/nutrition/' . now()->toDateString());
        }

        $validated = $request->validate([
            'calories_target' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'protein_target'  => ['nullable', 'numeric', 'min:0', 'max:999'],
            'carbs_target'    => ['nullable', 'numeric', 'min:0', 'max:999'],
            'fat_target'      => ['nullable', 'numeric', 'min:0', 'max:999'],
            'water_target_ml' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $log = DailyLog::firstOrCreate(['user_id' => Auth::id(), 'date' => $date]);
        $log->update($validated);

        return redirect("/nutrition/{$date}");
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
