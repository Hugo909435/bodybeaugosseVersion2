<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class SettingsController extends Controller
{
    public function index()
    {
        $withingsAccount = Auth::user()->withingsAccount;

        return Inertia::render('Settings', [
            'user'    => Auth::user(),
            'withings' => [
                'connected'    => $withingsAccount !== null,
                'last_sync_at' => $withingsAccount?->last_sync_at?->toIso8601String(),
            ],
        ]);
    }

    public function update(Request $r)
    {
        $user = Auth::user();

        $allowed = ['coach_enabled', 'supplements_enabled'];
        $field   = $r->query('field', 'coach_enabled');

        if (!in_array($field, $allowed)) {
            abort(422);
        }

        $user->update([$field => !$user->{$field}]);

        return redirect('/settings');
    }
}
