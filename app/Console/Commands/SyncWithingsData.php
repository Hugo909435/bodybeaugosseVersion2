<?php

namespace App\Console\Commands;

use App\Models\WithingsAccount;
use App\Services\WithingsService;
use Illuminate\Console\Command;

/**
 * Synchronise les mesures Withings pour un ou tous les utilisateurs connectés.
 *
 * Exemples :
 *   php artisan withings:sync          → synchronise tous les comptes connectés
 *   php artisan withings:sync --user=1 → synchronise uniquement l'utilisateur #1
 */
class SyncWithingsData extends Command
{
    protected $signature = 'withings:sync
        {--user= : ID utilisateur (omis = tous les comptes connectés)}';

    protected $description = 'Synchronise les mesures Withings vers BodyMetric.';

    public function handle(WithingsService $service): int
    {
        $userId   = $this->option('user');
        $query    = WithingsAccount::with('user');

        if ($userId) {
            $query->where('user_id', $userId);
        }

        $accounts = $query->get();

        if ($accounts->isEmpty()) {
            $this->info('Aucun compte Withings connecté.');
            return Command::SUCCESS;
        }

        foreach ($accounts as $account) {
            $user = $account->user;
            $this->line("Synchronisation pour {$user->name} (#{$user->id})…");

            try {
                $result = $service->syncMeasures($user);
                $this->info("  ✓ {$result['synced']} mesure(s) synchronisée(s), {$result['skipped']} ignorée(s).");
            } catch (\Exception $e) {
                $this->error("  ✗ Erreur : {$e->getMessage()}");
            }
        }

        return Command::SUCCESS;
    }
}
