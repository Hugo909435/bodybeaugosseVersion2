<?php

namespace App\Services;

use App\Models\BodyMetric;
use App\Models\User;
use App\Models\WithingsAccount;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Service central pour l'intégration Withings.
 *
 * Responsabilités :
 *   - Construire l'URL d'autorisation OAuth
 *   - Échanger le code contre des tokens
 *   - Rafraîchir les tokens expirés
 *   - Récupérer les mesures corporelles via l'API Withings
 *   - Mapper et persister les données dans body_metrics
 *
 * Types de mesures Withings utilisés :
 *   1  → Weight (kg)
 *   6  → Fat Ratio (%)            → body_fat_percentage
 *   76 → Muscle Mass (kg)         → dérivé en muscle_percentage = (masse / poids) * 100
 *        (calcul identique à celui affiché dans l'app Withings)
 *
 * Les valeurs Withings sont encodées : valeur_réelle = value * 10^unit
 */
class WithingsService
{
    // ─── OAuth ───────────────────────────────────────────────────────────────

    public function getAuthorizationUrl(string $state): string
    {
        return config('withings.auth_url') . '?' . http_build_query([
            'response_type' => 'code',
            'client_id'     => config('withings.client_id'),
            'redirect_uri'  => config('withings.redirect_uri'),
            'scope'         => config('withings.scopes'),
            'state'         => $state,
        ]);
    }

    /**
     * Échange le code d'autorisation contre des tokens.
     * Retourne le tableau `body` de la réponse Withings.
     *
     * @throws \RuntimeException si l'API Withings renvoie une erreur
     */
    public function exchangeCodeForTokens(string $code): array
    {
        $response = Http::asForm()->post(config('withings.token_url'), [
            'action'        => 'requesttoken',
            'grant_type'    => 'authorization_code',
            'client_id'     => config('withings.client_id'),
            'client_secret' => config('withings.client_secret'),
            'code'          => $code,
            'redirect_uri'  => config('withings.redirect_uri'),
        ]);

        $body = $response->json();

        if (($body['status'] ?? -1) !== 0) {
            throw new \RuntimeException(
                'Withings token exchange failed: ' . ($body['error'] ?? 'unknown error')
            );
        }

        return $body['body'];
    }

    /**
     * Rafraîchit les tokens d'un compte Withings et persiste les nouveaux.
     *
     * @throws \RuntimeException si le refresh échoue
     */
    public function refreshTokens(WithingsAccount $account): WithingsAccount
    {
        $response = Http::asForm()->post(config('withings.token_url'), [
            'action'        => 'refreshtoken',
            'grant_type'    => 'refresh_token',
            'client_id'     => config('withings.client_id'),
            'client_secret' => config('withings.client_secret'),
            'refresh_token' => $account->refresh_token,
        ]);

        $body = $response->json();

        if (($body['status'] ?? -1) !== 0) {
            throw new \RuntimeException(
                'Withings token refresh failed: ' . ($body['error'] ?? 'unknown error')
            );
        }

        $tokens = $body['body'];

        $account->update([
            'access_token'  => $tokens['access_token'],
            'refresh_token' => $tokens['refresh_token'],
            'expires_at'    => Carbon::now()->addSeconds($tokens['expires_in']),
        ]);

        return $account->refresh();
    }

    /**
     * S'assure que le token est valide, le rafraîchit si nécessaire.
     */
    public function ensureValidToken(WithingsAccount $account): WithingsAccount
    {
        if ($account->isTokenExpired()) {
            return $this->refreshTokens($account);
        }

        return $account;
    }

    // ─── API Withings ─────────────────────────────────────────────────────────

    /**
     * Récupère les groupes de mesures depuis l'API Withings.
     *
     * @param  Carbon|null  $since  Si fourni, ne récupère que les mesures après cette date
     * @return array  Liste brute des measuregrps Withings
     *
     * @throws \RuntimeException si l'API retourne une erreur
     */
    public function fetchMeasureGroups(WithingsAccount $account, ?Carbon $since = null): array
    {
        $account = $this->ensureValidToken($account);

        $params = [
            'action'    => 'getmeas',
            // Types : poids, fat ratio, muscle mass (fat mass weight non utilisé ici)
            'meastypes' => implode(',', [1, 6, 76]),
            'category'  => 1, // 1 = mesures réelles (pas les objectifs utilisateur)
        ];

        if ($since) {
            $params['startdate'] = $since->timestamp;
        }

        $response = Http::withToken($account->access_token)
            ->get(config('withings.api_url') . '/measure', $params);

        if (! $response->successful()) {
            throw new \RuntimeException(
                'Withings API HTTP error: ' . $response->status()
            );
        }

        $body = $response->json();

        if (($body['status'] ?? -1) !== 0) {
            throw new \RuntimeException(
                'Withings measure fetch failed: ' . ($body['error'] ?? 'unknown error')
            );
        }

        return $body['body']['measuregrps'] ?? [];
    }

    // ─── Webhooks (notifications Withings) ───────────────────────────────────

    /**
     * Abonne l'application aux notifications Withings pour un compte.
     * À appeler après la connexion OAuth.
     * Withings enverra un POST sur l'URL webhook à chaque nouvelle mesure.
     *
     * @throws \RuntimeException si l'abonnement échoue
     */
    public function subscribeWebhook(WithingsAccount $account): void
    {
        $account = $this->ensureValidToken($account);

        $response = Http::withToken($account->access_token)
            ->asForm()
            ->post(config('withings.api_url') . '/notify', [
                'action'      => 'subscribe',
                'callbackurl' => $this->webhookUrl(),
                'appli'       => 1, // 1 = mesures corporelles (poids, composition)
            ]);

        $body = $response->json();

        // status 294 = déjà abonné avec cette URL — pas une erreur
        if (! in_array($body['status'] ?? -1, [0, 294], true)) {
            throw new \RuntimeException(
                'Withings webhook subscription failed: ' . ($body['error'] ?? 'unknown error')
            );
        }
    }

    /**
     * Désabonne l'application des notifications Withings pour un compte.
     * À appeler avant la déconnexion du compte.
     * Silencieux si l'abonnement n'existe plus.
     */
    public function unsubscribeWebhook(WithingsAccount $account): void
    {
        try {
            $account = $this->ensureValidToken($account);
        } catch (\Exception) {
            // Token irrécupérable — on ne peut plus appeler l'API, on continue quand même
            return;
        }

        Http::withToken($account->access_token)
            ->asForm()
            ->post(config('withings.api_url') . '/notify', [
                'action'      => 'revoke',
                'callbackurl' => $this->webhookUrl(),
                'appli'       => 1,
            ]);
        // On ignore les erreurs : si le token est mort, Withings cessera
        // d'envoyer des notifications de toute façon.
    }

    /**
     * Construit l'URL webhook sécurisée (avec le secret en query param).
     * Cette URL est enregistrée chez Withings et vérifiée à chaque notification.
     */
    public function webhookUrl(): string
    {
        return url('/withings/webhook') . '?secret=' . config('withings.webhook_secret');
    }

    // ─── Synchronisation ─────────────────────────────────────────────────────

    /**
     * Synchronise les mesures Withings vers body_metrics pour un utilisateur.
     *
     * - Si $forceSince est fourni (ex: depuis un webhook), l'utilise directement
     * - Sinon récupère depuis last_sync_at (avec 2h de marge) ou tout l'historique
     * - Ignore les groupes sans poids (clé minimale requise)
     * - Évite les doublons via external_id (grpid Withings)
     * - Met à jour last_sync_at après chaque sync réussie
     *
     * @return array{synced: int, skipped: int}
     *
     * @throws \RuntimeException si aucun compte Withings n'est connecté
     */
    public function syncMeasures(User $user, ?Carbon $forceSince = null): array
    {
        $account = $user->withingsAccount;

        if (! $account) {
            throw new \RuntimeException('Aucun compte Withings connecté pour cet utilisateur.');
        }

        if ($forceSince !== null) {
            $since = $forceSince;
        } else {
            // Petite marge en arrière pour ne pas louper de mesures en bordure de plage
            $since = $account->last_sync_at
                ? $account->last_sync_at->copy()->subHours(2)
                : null;
        }

        $groups = $this->fetchMeasureGroups($account, $since);

        $synced  = 0;
        $skipped = 0;

        foreach ($groups as $group) {
            $date  = Carbon::createFromTimestamp($group['date'])->toDateString();
            $grpid = (string) ($group['grpid'] ?? '');

            $measures = $this->parseMeasureGroup($group['measures'] ?? []);

            // Le poids est la donnée minimale requise
            if (! isset($measures['weight_kg'])) {
                $skipped++;
                continue;
            }

            $this->upsertBodyMetric($user, $date, $measures, $grpid);
            $synced++;
        }

        $account->update(['last_sync_at' => now()]);

        Log::info('Withings sync completed', [
            'user_id' => $user->id,
            'synced'  => $synced,
            'skipped' => $skipped,
        ]);

        return ['synced' => $synced, 'skipped' => $skipped];
    }

    // ─── Helpers privés ───────────────────────────────────────────────────────

    /**
     * Décode et normalise les mesures d'un groupe Withings.
     *
     * Formule de décodage : valeur_réelle = value * 10^unit
     *
     * muscle_percentage est dérivé uniquement si Withings fournit
     * à la fois le poids (type 1) et la masse musculaire (type 76)
     * dans le même groupe — calcul identique à l'app Withings officielle.
     */
    private function parseMeasureGroup(array $measures): array
    {
        $result       = [];
        $weightKg     = null;
        $muscleMassKg = null;

        foreach ($measures as $m) {
            $realValue = $m['value'] * (10 ** $m['unit']);

            switch ($m['type']) {
                case 1:  // Weight (kg)
                    $weightKg             = round($realValue, 2);
                    $result['weight_kg']  = $weightKg;
                    break;

                case 6:  // Fat Ratio (%)
                    $result['body_fat_percentage'] = round($realValue, 1);
                    break;

                case 76: // Muscle Mass (kg) — pas de % direct chez Withings
                    $muscleMassKg = round($realValue, 3);
                    break;
            }
        }

        // Dérivation muscle_percentage seulement si les deux valeurs sont disponibles
        // et cohérentes dans le même groupe de mesures
        if ($muscleMassKg !== null && $weightKg !== null && $weightKg > 0) {
            $result['muscle_percentage'] = round(($muscleMassKg / $weightKg) * 100, 1);
        }

        return $result;
    }

    /**
     * Insère ou met à jour une entrée body_metrics pour une date donnée.
     *
     * Stratégie de conflit :
     *   - Si l'entrée existante a déjà ce grpid (external_id), on saute — déjà importé.
     *   - Sinon, on met à jour uniquement les champs fournis par Withings.
     *   - Les champs absents de la réponse Withings ne sont pas écrasés
     *     (ex. : fat% absent → on conserve la valeur existante, quelle que soit sa source).
     */
    private function upsertBodyMetric(User $user, string $date, array $measures, string $grpid): void
    {
        $existing = BodyMetric::where('user_id', $user->id)->where('date', $date)->first();

        // Déjà importé exactement ce groupe — rien à faire
        if ($existing && $existing->external_id === $grpid) {
            return;
        }

        // Ne mettre à jour que les champs réellement fournis par Withings
        $data = [];
        foreach (['weight_kg', 'body_fat_percentage', 'muscle_percentage'] as $field) {
            if (isset($measures[$field])) {
                $data[$field] = $measures[$field];
            }
        }

        $data['source']      = 'withings';
        $data['synced_at']   = now();
        $data['external_id'] = $grpid;

        BodyMetric::updateOrCreate(
            ['user_id' => $user->id, 'date' => $date],
            $data
        );
    }
}
