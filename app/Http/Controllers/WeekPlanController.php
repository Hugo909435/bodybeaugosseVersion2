<?php

namespace App\Http\Controllers;

use App\Models\WeekPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WeekPlanController extends Controller
{
    public function update(Request $request)
    {
        $request->validate([
            'plan'          => 'required|array',
            'plan.*.day'    => 'required|integer|min:0|max:6',
            'plan.*.session_id' => 'nullable|exists:sessions,id',
        ]);

        foreach ($request->plan as $entry) {
            WeekPlan::updateOrCreate(
                ['user_id' => Auth::id(), 'day' => $entry['day']],
                ['session_id' => $entry['session_id']]
            );
        }

        return back();
    }
}
