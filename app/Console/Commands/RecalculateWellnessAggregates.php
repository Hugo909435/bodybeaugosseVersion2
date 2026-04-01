<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\NutritionAggregationService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class RecalculateWellnessAggregates extends Command
{
    protected $signature = 'wellness:recalculate
        {date?          : Date cible au format YYYY-MM-DD (défaut : aujourd\'hui)}
        {--user=        : ID utilisateur (défaut : tous les utilisateurs)}
        {--from=        : Date de début pour un recalcul de plage (YYYY-MM-DD)}
        {--to=          : Date de fin pour un recalcul de plage (YYYY-MM-DD, défaut : aujourd\'hui)}';

    protected $description = 'Recalcule les agrégats wellness (nutrition, sommeil) pour un jour ou une plage de dates.';

    public function __construct(private NutritionAggregationService $aggregation)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $users = $this->resolveUsers();

        if ($users->isEmpty()) {
            $this->error('Aucun utilisateur trouvé.');
            return self::FAILURE;
        }

        // Mode plage : --from ou --to fourni
        if ($this->option('from') || $this->option('to')) {
            return $this->handleRange($users);
        }

        // Mode jour unique
        return $this->handleSingleDay($users);
    }

    // ─── Mode jour unique ─────────────────────────────────────────────────────

    private function handleSingleDay(\Illuminate\Support\Collection $users): int
    {
        $date = $this->argument('date')
            ? Carbon::parse($this->argument('date'))
            : Carbon::today();

        $this->info("Recalcul du {$date->format('d/m/Y')} ({$users->count()} utilisateur(s))...");

        foreach ($users as $user) {
            $log = $this->aggregation->recalculateDay($user, $date);

            if ($log) {
                $this->line(sprintf(
                    '  ✓ %-20s → %d kcal | prot: %sg | glu: %sg | lip: %sg | sommeil: %s',
                    $user->name,
                    $log->actual_calories ?? 0,
                    $log->actual_protein  ?? '—',
                    $log->actual_carbs    ?? '—',
                    $log->actual_fat      ?? '—',
                    $log->actual_sleep_minutes
                        ? intdiv($log->actual_sleep_minutes, 60) . 'h' . str_pad($log->actual_sleep_minutes % 60, 2, '0', STR_PAD_LEFT)
                        : '—',
                ));
            } else {
                $this->line("  - {$user->name} : aucun DailyLog pour cette date.");
            }
        }

        $this->newLine();
        $this->info('Terminé.');

        return self::SUCCESS;
    }

    // ─── Mode plage ───────────────────────────────────────────────────────────

    private function handleRange(\Illuminate\Support\Collection $users): int
    {
        $from = $this->option('from')
            ? Carbon::parse($this->option('from'))
            : Carbon::today()->startOfMonth();

        $to = $this->option('to')
            ? Carbon::parse($this->option('to'))
            : Carbon::today();

        if ($from->gt($to)) {
            $this->error('--from doit être antérieur ou égal à --to.');
            return self::FAILURE;
        }

        $this->info("Recalcul du {$from->format('d/m/Y')} au {$to->format('d/m/Y')} ({$users->count()} utilisateur(s))...");

        foreach ($users as $user) {
            $count = $this->aggregation->recalculateRange($user, $from, $to);
            $this->line("  ✓ {$user->name} : {$count} jour(s) recalculé(s)");
        }

        $this->newLine();
        $this->info('Terminé.');

        return self::SUCCESS;
    }

    // ─── Résolution des utilisateurs ──────────────────────────────────────────

    private function resolveUsers(): \Illuminate\Support\Collection
    {
        if ($userId = $this->option('user')) {
            $user = User::find($userId);

            if (! $user) {
                $this->error("Utilisateur #{$userId} introuvable.");
                return collect();
            }

            return collect([$user]);
        }

        return User::all();
    }
}
