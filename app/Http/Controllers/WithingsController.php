<?php

namespace App\Http\Controllers;

use App\Models\WithingsAccount;
use App\Services\WithingsService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Inertia\Inertia;

class WithingsController extends Controller
{
    public function __construct(private WithingsService $withingsService) {}

    // ─── Page de gestion ──────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $account = Auth::user()->withingsAccount;

        return Inertia::render('Withings/Index', [
            'user'    => Auth::user(),
            'account' => $account ? [
                'connected'    => true,
                'last_sync_at' => $account->last_sync_at?->toIso8601String(),
            ] : [
                'connected' => false,
            ],
            'flash' => [
                'success' => $request->session()->get('success'),
                'error'   => $request->session()->get('error'),
            ],
        ]);
    }

    // ─── Lancement du flux OAuth ──────────────────────────────────────────────

    public function redirect()
    {
        $state = Str::random(32);
        session(['withings_oauth_state' => $state]);

        return redirect($this->withingsService->getAuthorizationUrl($state));
    }

    // ─── Callback OAuth ───────────────────────────────────────────────────────

    public function callback(Request $request)
    {
        // Vérification du state pour prévenir les attaques CSRF
        if (! $request->query('state') || $request->query('state') !== session('withings_oauth_state')) {
            return redirect('/withings')
                ->with('error', 'Paramètre state invalide. Veuillez réessayer.');
        }

        session()->forget('withings_oauth_state');

        // L'utilisateur a refusé l'accès sur Withings
        if ($request->has('error')) {
            return redirect('/withings')
                ->with('error', 'Connexion Withings annulée.');
        }

        $code = $request->query('code');

        if (! $code) {
            return redirect('/withings')
                ->with('error', 'Code OAuth manquant.');
        }

        try {
            $tokens = $this->withingsService->exchangeCodeForTokens($code);
        } catch (\Exception $e) {
            Log::error('Withings OAuth callback error', [
                'user_id' => Auth::id(),
                'error'   => $e->getMessage(),
            ]);

            return redirect('/withings')
                ->with('error', 'Erreur lors de la connexion Withings. Veuillez réessayer.');
        }

        // Enregistre ou met à jour le compte Withings (updateOrCreate = idempotent)
        $account = WithingsAccount::updateOrCreate(
            ['user_id' => Auth::id()],
            [
                'withings_user_id' => $tokens['userid']       ?? null,
                'access_token'     => $tokens['access_token'],
                'refresh_token'    => $tokens['refresh_token'],
                'expires_at'       => Carbon::now()->addSeconds($tokens['expires_in']),
                'scopes'           => $tokens['scope']        ?? config('withings.scopes'),
                'last_sync_at'     => null, // force une sync complète au premier lancement
            ]
        );

        // Abonnement webhook — Withings notifiera l'app à chaque nouvelle mesure
        try {
            $this->withingsService->subscribeWebhook($account);
        } catch (\Exception $e) {
            // L'abonnement webhook a échoué, mais la connexion OAuth est valide.
            // La sync manuelle reste disponible.
            Log::warning('Withings webhook subscription failed after OAuth', [
                'user_id' => Auth::id(),
                'error'   => $e->getMessage(),
            ]);
        }

        return redirect('/withings')
            ->with('success', 'Compte Withings connecté avec succès.');
    }

    // ─── Synchronisation manuelle ─────────────────────────────────────────────

    public function sync()
    {
        $user = Auth::user();

        try {
            $result = $this->withingsService->syncMeasures($user);
        } catch (\Exception $e) {
            Log::error('Withings sync error', [
                'user_id' => $user->id,
                'error'   => $e->getMessage(),
            ]);

            return redirect('/withings')
                ->with('error', 'Erreur lors de la synchronisation : ' . $e->getMessage());
        }

        $message = $result['synced'] > 0
            ? "{$result['synced']} mesure(s) synchronisée(s)."
            : 'Aucune nouvelle mesure à synchroniser.';

        return redirect('/withings')->with('success', $message);
    }

    // ─── Déconnexion ──────────────────────────────────────────────────────────

    public function disconnect()
    {
        $account = Auth::user()->withingsAccount;

        if ($account) {
            // Désabonnement webhook avant suppression du compte
            $this->withingsService->unsubscribeWebhook($account);
            $account->delete();
        }

        return redirect('/withings')
            ->with('success', 'Compte Withings déconnecté. Les données déjà importées sont conservées.');
    }
}
