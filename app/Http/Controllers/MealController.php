<?php

namespace App\Http\Controllers;

use App\Models\DailyLog;
use App\Models\Meal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MealController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'date'           => ['required', 'date_format:Y-m-d'],
            'total_calories' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'total_protein'  => ['nullable', 'numeric', 'min:0', 'max:999'],
        ]);

        $log = DailyLog::firstOrCreate(
            ['user_id' => Auth::id(), 'date' => $validated['date']]
        );

        $meal = Meal::create([
            'user_id'        => Auth::id(),
            'daily_log_id'   => $log->id,
            'name'           => 'Repas',
            'total_calories' => $validated['total_calories'] ?? 0,
            'total_protein'  => $validated['total_protein']  ?? 0,
            'total_carbs'    => 0,
            'total_fat'      => 0,
        ]);

        // Forcer la resynchro au cas où l'observer ne se déclenche pas (SSE/queue désactivée)
        $log->syncNutritionFromMeals();

        return redirect("/nutrition/{$validated['date']}");
    }

    public function update(Request $request, Meal $meal)
    {
        abort_if($meal->user_id !== Auth::id(), 403);

        $validated = $request->validate([
            'total_calories' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'total_protein'  => ['nullable', 'numeric', 'min:0', 'max:999'],
        ]);

        $date = $meal->dailyLog->date->format('Y-m-d');

        $meal->update([
            'total_calories' => $validated['total_calories'] ?? 0,
            'total_protein'  => $validated['total_protein']  ?? 0,
        ]);

        $meal->dailyLog?->syncNutritionFromMeals();

        return redirect("/nutrition/{$date}");
    }

    public function destroy(Meal $meal)
    {
        abort_if($meal->user_id !== Auth::id(), 403);

        $date = $meal->dailyLog->date->format('Y-m-d');
        $meal->delete();

        $meal->dailyLog?->syncNutritionFromMeals();

        return redirect("/nutrition/{$date}");
    }

    public function duplicate(Meal $meal)
    {
        abort_if($meal->user_id !== Auth::id(), 403);

        $date = $meal->dailyLog->date->format('Y-m-d');

        $newMeal = Meal::create([
            'user_id'        => $meal->user_id,
            'daily_log_id'   => $meal->daily_log_id,
            'name'           => $meal->name . ' (copie)',
            'eaten_at'       => $meal->eaten_at,
            'total_calories' => $meal->total_calories,
            'total_protein'  => $meal->total_protein,
            'total_carbs'    => $meal->total_carbs,
            'total_fat'      => $meal->total_fat,
            'notes'          => $meal->notes,
        ]);

        $meal->dailyLog?->syncNutritionFromMeals();

        return redirect("/nutrition/{$date}");
    }
}
