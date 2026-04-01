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
            'name'           => ['required', 'string', 'max:100'],
            'eaten_at'       => ['nullable', 'date_format:H:i'],
            'total_calories' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'total_protein'  => ['nullable', 'numeric', 'min:0', 'max:999'],
            'total_carbs'    => ['nullable', 'numeric', 'min:0', 'max:999'],
            'total_fat'      => ['nullable', 'numeric', 'min:0', 'max:999'],
            'notes'          => ['nullable', 'string', 'max:500'],
        ]);

        $log = DailyLog::firstOrCreate(
            ['user_id' => Auth::id(), 'date' => $validated['date']]
        );

        Meal::create([
            'user_id'        => Auth::id(),
            'daily_log_id'   => $log->id,
            'name'           => $validated['name'],
            'eaten_at'       => $validated['eaten_at'] ?? null,
            'total_calories' => $validated['total_calories'] ?? 0,
            'total_protein'  => $validated['total_protein']  ?? 0,
            'total_carbs'    => $validated['total_carbs']    ?? 0,
            'total_fat'      => $validated['total_fat']      ?? 0,
            'notes'          => $validated['notes']          ?? null,
        ]);

        // MealObserver a déjà recalculé les totaux du DailyLog

        return redirect("/nutrition/{$validated['date']}");
    }

    public function update(Request $request, Meal $meal)
    {
        abort_if($meal->user_id !== Auth::id(), 403);

        $validated = $request->validate([
            'name'           => ['required', 'string', 'max:100'],
            'eaten_at'       => ['nullable', 'date_format:H:i'],
            'total_calories' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'total_protein'  => ['nullable', 'numeric', 'min:0', 'max:999'],
            'total_carbs'    => ['nullable', 'numeric', 'min:0', 'max:999'],
            'total_fat'      => ['nullable', 'numeric', 'min:0', 'max:999'],
            'notes'          => ['nullable', 'string', 'max:500'],
        ]);

        $date = $meal->dailyLog->date->format('Y-m-d');

        $meal->update([
            'name'           => $validated['name'],
            'eaten_at'       => $validated['eaten_at'] ?? null,
            'total_calories' => $validated['total_calories'] ?? 0,
            'total_protein'  => $validated['total_protein']  ?? 0,
            'total_carbs'    => $validated['total_carbs']    ?? 0,
            'total_fat'      => $validated['total_fat']      ?? 0,
            'notes'          => $validated['notes']          ?? null,
        ]);

        return redirect("/nutrition/{$date}");
    }

    public function destroy(Meal $meal)
    {
        abort_if($meal->user_id !== Auth::id(), 403);

        $date = $meal->dailyLog->date->format('Y-m-d');
        $meal->delete();

        return redirect("/nutrition/{$date}");
    }

    public function duplicate(Meal $meal)
    {
        abort_if($meal->user_id !== Auth::id(), 403);

        $date = $meal->dailyLog->date->format('Y-m-d');

        Meal::create([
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

        return redirect("/nutrition/{$date}");
    }
}
