<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\DailyScoreService;
use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * Recalcule les DailyScores pour une journée, une plage, ou tous les jours ayant un DailyLog.
 *
 * Exemples :
 *   php artisan score:recalculate                        → aujourd'hui, tous les users
 *   php artisan score:recalculate 2025-03-15             → jour précis
 *   php artisan score:recalculate --from=2025-01-01      → depuis le 1er janvier
 *   php artisan score:recalculate --from=2025-01-01 --to=2025-03-31
 *   php artisan score:recalculate --user=2               → un seul utilisateur
 */
class RecalculateDailyScores extends Command
{
    protected $signature = 'score:recalculate
        {date?       : Date cible YYYY-MM-DD (défaut : aujourd\'hui)}
        {--user=     : ID utilisateur (défaut : tous)}
        {--from=     : Date de début pour un recalcul de plage (YYYY-MM-DD)}
        {--to=       : Date de fin pour un recalcul de plage (YYYY-MM-DD, défaut : aujourd\'hui)}
        {--all       : Recalculer tous les jours ayant un DailyLog}';

    protected $description = 'Recalcule les scores journaliers (DailyScore) pour un jour, une plage ou l\'historique complet.';

    public function __construct(private DailyScoreService $scoreService)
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

        if ($this->option('all')) {
            return $this->handleAll($users);
        }

        if ($this->option('from') || $this->option('to')) {
            return $this->handleRange($users);
        }

        return $this->handleSingleDay($users);
    }

    // ─── Mode jour unique ─────────────────────────────────────────────────────

    private function handleSingleDay(\Illuminate\Support\Collection $users): int
    {
        $date = $this->argument('date')
            ? Carbon::parse($this->argument('date'))
            : Carbon::today();

        $this->info("Recalcul du {$date->format('d/m/Y')} ({$users->count()} utilisateur(s))...");
        $this->newLine();

        foreach ($users as $user) {
            $this->computeAndDisplay($user, $date);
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

        $days = $from->diffInDays($to) + 1;
        $this->info("Recalcul du {$from->format('d/m/Y')} au {$to->format('d/m/Y')} ({$days} jours, {$users->count()} utilisateur(s))...");
        $this->newLine();

        foreach ($users as $user) {
            $this->info("  → {$user->name}");
            $current = $from->copy();
            $count   = 0;

            while ($current->lte($to)) {
                $this->computeAndDisplay($user, $current->copy(), '    ');
                $current->addDay();
                $count++;
            }

            $this->line("    Total : {$count} jour(s) traité(s)");
            $this->newLine();
        }

        $this->info('Terminé.');

        return self::SUCCESS;
    }

    // ─── Mode historique complet ──────────────────────────────────────────────

    private function handleAll(\Illuminate\Support\Collection $users): int
    {
        $this->info("Recalcul de tout l'historique ({$users->count()} utilisateur(s))...");
        $this->newLine();

        foreach ($users as $user) {
            $dates = \App\Models\DailyLog::where('user_id', $user->id)
                ->orderBy('date')
                ->pluck('date');

            if ($dates->isEmpty()) {
                $this->line("  - {$user->name} : aucun DailyLog.");
                continue;
            }

            $this->info("  → {$user->name} ({$dates->count()} jours)");
            $count = 0;

            foreach ($dates as $date) {
                $d = $date instanceof Carbon ? $date : Carbon::parse($date);
                $this->computeAndDisplay($user, $d, '    ');
                $count++;
            }

            $this->line("    Total : {$count} jour(s) traité(s)");
            $this->newLine();
        }

        $this->info('Terminé.');

        return self::SUCCESS;
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    private function computeAndDisplay(User $user, Carbon $date, string $prefix = '  '): void
    {
        try {
            $score = $this->scoreService->calculateForDate($user, $date);

            $this->line(sprintf(
                '%s%s  global=%3d  train=%s  nutri=%s  recov=%s  activ=%s  habit=%s  [%s]',
                $prefix,
                $date->format('d/m/Y'),
                $score->global_score ?? 0,
                $this->fmtScore($score->training_score),
                $this->fmtScore($score->nutrition_score),
                $this->fmtScore($score->recovery_score),
                $this->fmtScore($score->activity_score),
                $this->fmtScore($score->habit_score),
                $score->score_type,
            ));
        } catch (\Throwable $e) {
            $this->line("{$prefix}{$date->format('d/m/Y')}  ✗ Erreur : {$e->getMessage()}");
        }
    }

    private function fmtScore(?int $score): string
    {
        return $score !== null ? str_pad((string) $score, 3, ' ', STR_PAD_LEFT) : '  —';
    }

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
