<?php

namespace App\Http\Controllers;

use App\Models\WithingsAccount;
use App\Services\WithingsService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

/**
 * Reçoit les notifications Withings (webhook).
 *
 * Withings envoie un POST dès qu'une nouvelle mesure est disponible.
 * Payload (form-encoded) : userid, startdate, enddate, appli
 *
 * Sécurité :
 *   - Le secret est inclus dans l'URL enregistrée chez Withings (?secret=...)
 *   - On vérifie que userid correspond à un compte connecté dans notre DB
 *   - On ne fait jamais confiance au payload pour les données — on appelle
 *     l'API Withings nous-mêmes avec les tokens stockés
 *
 * Cette route est exclue du CSRF (cf. VerifyCsrfToken).
 * Elle ne nécessite pas de session (pas de middleware 'auth').
 */
class WithingsWebhookController extends Controller
{
    public function __construct(private WithingsService $withingsService) {}

    public function handle(Request $request): Response
    {
        // ── 1. Vérification du secret ─────────────────────────────────────────

        $secret = config('withings.webhook_secret');

        if (! $secret || ! hash_equals((string) $secret, (string) $request->query('secret', ''))) {
            Log::warning('Withings webhook: secret invalide', [
                'ip' => $request->ip(),
            ]);
            // On répond 200 pour éviter que Withings désactive l'abonnement
            return response('', 200);
        }

        // ── 2. Identification du compte ───────────────────────────────────────

        $withingsUserId = $request->input('userid');

        if (! $withingsUserId) {
            return response('', 200);
        }

        $account = WithingsAccount::with('user')
            ->where('withings_user_id', $withingsUserId)
            ->first();

        if (! $account || ! $account->user) {
            // Utilisateur inconnu ou déconnecté — on ignore silencieusement
            return response('', 200);
        }

        // ── 3. Synchronisation ────────────────────────────────────────────────

        // On utilise startdate de la notification pour ne récupérer que
        // les nouvelles mesures (évite de re-fetcher tout l'historique).
        $startDate = $request->input('startdate');
        $since     = $startDate
            ? Carbon::createFromTimestamp((int) $startDate)->subMinutes(5)
            : null;

        try {
            $result = $this->withingsService->syncMeasures($account->user, $since);

            Log::info('Withings webhook: sync déclenchée', [
                'user_id' => $account->user_id,
                'synced'  => $result['synced'],
            ]);
        } catch (\Exception $e) {
            Log::error('Withings webhook: sync échouée', [
                'user_id' => $account->user_id,
                'error'   => $e->getMessage(),
            ]);
        }

        // Withings attend toujours un 200, même en cas d'erreur interne
        return response('', 200);
    }
}
