<?php

namespace App\Http\Controllers;

use App\Models\Supplement;
use App\Models\SupplementLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class SupplementController extends Controller
{
    public function index()
    {
        $today = now()->toDateString();

        // Charge les logs du jour en une seule requête (évite N+1)
        $supplements = Supplement::where('user_id', Auth::id())
            ->with(['logs' => fn($q) => $q->where('taken_on', $today)])
            ->orderBy('created_at')
            ->get()
            ->map(fn($s) => [
                'id'          => $s->id,
                'name'        => $s->name,
                'taken_today' => $s->logs->isNotEmpty(),
            ]);

        return Inertia::render('Supplements', [
            'user'        => Auth::user(),
            'supplements' => $supplements,
            'today'       => $today,
        ]);
    }

    public function store(Request $r)
    {
        $r->validate(['name' => 'required|string|max:100']);

        Supplement::create([
            'user_id' => Auth::id(),
            'name'    => trim($r->name),
        ]);

        return back();
    }

    public function destroy(Supplement $supplement)
    {
        if ($supplement->user_id !== Auth::id()) abort(403);
        $supplement->delete();
        return back();
    }

    public function toggle(Supplement $supplement)
    {
        if ($supplement->user_id !== Auth::id()) abort(403);

        $today = now()->toDateString();

        $log = SupplementLog::where('supplement_id', $supplement->id)
            ->where('taken_on', $today)
            ->first();

        if ($log) {
            $log->delete();
        } else {
            SupplementLog::create([
                'supplement_id' => $supplement->id,
                'user_id'       => Auth::id(),
                'taken_on'      => $today,
            ]);
        }

        return back();
    }
}
