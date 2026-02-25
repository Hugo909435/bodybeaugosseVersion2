<?php

namespace App\Http\Controllers;

use App\Models\BodyWeight;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BodyWeightController extends Controller
{
    public function store(Request $r)
    {
        $r->validate(['weight' => 'required|numeric|min:20|max:300']);

        BodyWeight::updateOrCreate(
            ['user_id' => Auth::id(), 'recorded_on' => now()->toDateString()],
            ['weight'  => $r->weight]
        );

        return back();
    }

    public function destroy(BodyWeight $bodyWeight)
    {
        if ($bodyWeight->user_id !== Auth::id()) abort(403);
        $bodyWeight->delete();
        return back();
    }
}
