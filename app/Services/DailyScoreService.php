<?php

namespace App\Services;

use App\Models\DailyLog;
use App\Models\DailyScore;
use App\Models\HabitDefinition;
use App\Models\HabitLog;
use App\Models\RecoveryLog;
use App\Models\User;
use App\Models\WorkoutLog;
use Carbon\Carbon;

/**
 * Service central du score journalier.
 *
 * Formule :
 *   global_score = Σ (subscore_i × weight_i) / Σ weight_i_non_null
 *   → toujours ramené à 100, même si certains sous-scores sont indisponibles.
 *
 * Les pondérations et seuils sont dans config/score.php.
 */
class DailyScoreService
{
    // ─── Point d'entrée public ────────────────────────────────────────────────

    /**
     * Calcule, persiste et retourne le DailyScore pour un utilisateur et une date donnés.
     * Idempotent : appels répétés mettent à jour la ligne existante.
     */
    public function calculateForDate(User $user, Carbon|string $date): DailyScore
    {
        $dateStr = $date instanceof Carbon ? $date->toDateString() : $date;

        // Chargement unique des données nécessaires
        $log       = DailyLog::where('user_id', $user->id)->where('date', $dateStr)->first();
        $recovery  = RecoveryLog::where('user_id', $user->id)->where('date', $dateStr)->first();
        $scoreType = $this->determineScoreType($user, $dateStr, $log);

        // Calcul des sous-scores
        $trainingResult  = $this->calculateTrainingScore($user, $dateStr, $scoreType);
        $nutritionResult = $this->calculateNutritionScore($log);
        $recoveryResult  = $this->calculateRecoveryScore($recovery, $log);
        $activityResult  = $this->calculateActivityScore($log);
        $habitResult     = $this->calculateHabitScore($user, $dateStr);

        $subScores = [
            'training'  => $trainingResult['score'],
            'nutrition' => $nutritionResult['score'],
            'recovery'  => $recoveryResult['score'],
            'activity'  => $activityResult['score'],
            'habit'     => $habitResult['score'],
        ];

        $globalScore = $this->computeGlobalScore($scoreType, $subScores);
        $summary     = $this->generateSummary($scoreType, $globalScore, $subScores);

        $meta = $this->buildMeta($scoreType, $subScores, [
            'training'  => $trainingResult['detail'],
            'nutrition' => $nutritionResult['detail'],
            'recovery'  => $recoveryResult['detail'],
            'activity'  => $activityResult['detail'],
            'habit'     => $habitResult['detail'],
        ]);

        return DailyScore::updateOrCreate(
            ['user_id' => $user->id, 'date' => $dateStr],
            [
                'score_type'      => $scoreType,
                'global_score'    => $globalScore,
                'training_score'  => $subScores['training'],
                'nutrition_score' => $subScores['nutrition'],
                'recovery_score'  => $subScores['recovery'],
                'activity_score'  => $subScores['activity'],
                'habit_score'     => $subScores['habit'],
                'summary'         => $summary,
                'meta_json'       => $meta,
            ]
        );
    }

    // ─── Détermination du type de journée ─────────────────────────────────────

    /**
     * Retourne 'training_day' ou 'rest_day'.
     *
     * Priorité :
     *   1. DailyLog.training_day si explicitement renseigné.
     *   2. Présence d'un WorkoutLog démarré dans la journée.
     *   3. Défaut : rest_day.
     */
    public function determineScoreType(User $user, string $date, ?DailyLog $log): string
    {
        // Priorité 1 : flag explicite dans DailyLog
        if ($log && $log->training_day !== null) {
            return $log->training_day ? 'training_day' : 'rest_day';
        }

        // Priorité 2 : séance détectée via WorkoutLog existant
        $hasWorkout = WorkoutLog::where('user_id', $user->id)
            ->whereDate('started_at', $date)
            ->exists();

        return $hasWorkout ? 'training_day' : 'rest_day';
    }

    // ─── Sous-scores ──────────────────────────────────────────────────────────

    /**
     * Score entraînement (0-100).
     * Sur rest_day → null (poids = 0, exclu du calcul global).
     * Réutilise uniquement WorkoutLog existant, sans recoder le module.
     *
     * @return array{score: int|null, detail: array}
     */
    public function calculateTrainingScore(User $user, string $date, string $scoreType): array
    {
        if ($scoreType === 'rest_day') {
            return [
                'score'  => null,
                'detail' => ['reason' => 'Jour de repos, dimension exclue du calcul'],
            ];
        }

        $cfg        = config('score.training');
        $workoutLog = WorkoutLog::where('user_id', $user->id)
            ->whereDate('started_at', $date)
            ->orderByDesc('started_at')
            ->first();

        if (! $workoutLog) {
            return [
                'score'  => $cfg['missed'],
                'detail' => ['reason' => 'Jour d\'entraînement prévu, aucune séance démarrée'],
            ];
        }

        $finished = $workoutLog->finished_at !== null;
        $score    = $finished ? $cfg['finished'] : $cfg['started'];

        return [
            'score'  => $score,
            'detail' => [
                'workout_log_id' => $workoutLog->id,
                'started_at'     => $workoutLog->started_at?->toDateTimeString(),
                'finished_at'    => $workoutLog->finished_at?->toDateTimeString(),
                'finished'       => $finished,
                'reason'         => $finished ? 'Séance terminée' : 'Séance en cours (non terminée)',
            ],
        ];
    }

    /**
     * Score nutrition (0-100), ou null si aucun objectif calorique défini.
     * Basé sur la proximité de chaque macro à sa cible.
     * Bonus hydratation possible (+5 pts max).
     *
     * @return array{score: int|null, detail: array}
     */
    public function calculateNutritionScore(?DailyLog $log): array
    {
        if (! $log || ! $log->calories_target || $log->calories_target <= 0) {
            return [
                'score'  => null,
                'detail' => ['reason' => 'Aucun objectif calorique défini'],
            ];
        }

        $cfg       = config('score.nutrition');
        $tolPct    = $cfg['tolerance_pct'];
        $zeroPct   = $cfg['zero_pct'];
        $mWeights  = $cfg['macro_weights'];
        $detail    = [];

        // ── Calcul des scores par macro ──────────────────────────
        $macros = [
            'calories' => ['actual' => $log->actual_calories, 'target' => $log->calories_target],
            'protein'  => ['actual' => $log->actual_protein,  'target' => $log->protein_target],
            'carbs'    => ['actual' => $log->actual_carbs,    'target' => $log->carbs_target],
            'fat'      => ['actual' => $log->actual_fat,      'target' => $log->fat_target],
        ];

        $weightedSum  = 0.0;
        $totalWeight  = 0.0;

        foreach ($macros as $key => [$actual, $target]) {
            // Toujours calculer calories (obligatoire). Ignorer les autres si pas de cible.
            if ($key !== 'calories' && (! $target || $target <= 0)) {
                continue;
            }

            $score = $this->proximityScore(
                (float) ($actual ?? 0),
                (float) ($target ?? 0),
                $tolPct,
                $zeroPct
            );

            $detail[$key] = [
                'actual'    => $actual,
                'target'    => $target,
                'score'     => $score,
                'deviation' => $target > 0 ? round(abs(($actual ?? 0) - $target) / $target * 100, 1) . '%' : 'n/a',
            ];

            $w            = $mWeights[$key];
            $weightedSum += $score * $w;
            $totalWeight += $w;
        }

        $rawScore = $totalWeight > 0 ? (int) round($weightedSum / $totalWeight) : 0;

        // ── Bonus eau ────────────────────────────────────────────
        $waterBonus = 0;
        if ($log->water_target_ml > 0 && $log->actual_water_ml > 0) {
            $waterPct   = min(1.0, $log->actual_water_ml / $log->water_target_ml);
            $waterBonus = (int) round($waterPct * $cfg['water_bonus']);
            $detail['water'] = [
                'actual'  => $log->actual_water_ml,
                'target'  => $log->water_target_ml,
                'bonus'   => $waterBonus,
            ];
        }

        $finalScore = min(100, $rawScore + $waterBonus);

        return [
            'score'  => $finalScore,
            'detail' => $detail,
        ];
    }

    /**
     * Score récupération (0-100), ou null si aucun log de sommeil.
     * Basé sur la proximité du sommeil réel à l'objectif.
     *
     * @return array{score: int|null, detail: array}
     */
    public function calculateRecoveryScore(?RecoveryLog $recovery, ?DailyLog $log): array
    {
        if (! $recovery || $recovery->sleep_minutes === null) {
            return [
                'score'  => null,
                'detail' => ['reason' => 'Aucun log de sommeil pour cette date'],
            ];
        }

        $cfg     = config('score.recovery');
        $target  = ($log && $log->sleep_target_minutes && $log->sleep_target_minutes > 0)
            ? (float) $log->sleep_target_minutes
            : (float) $cfg['sleep_default_minutes'];

        $actual  = (float) $recovery->sleep_minutes;
        $score   = $this->proximityScore($actual, $target, $cfg['tolerance_pct'], $cfg['zero_pct']);

        return [
            'score'  => $score,
            'detail' => [
                'sleep_minutes'  => $actual,
                'sleep_h'        => round($actual / 60, 2),
                'target_minutes' => $target,
                'target_h'       => round($target / 60, 2),
                'deviation'      => round(abs($actual - $target) / $target * 100, 1) . '%',
            ],
        ];
    }

    /**
     * Score activité (0-100), ou null si pas de données de pas disponibles.
     * = min(100, actual_steps / target × 100).
     *
     * @return array{score: int|null, detail: array}
     */
    public function calculateActivityScore(?DailyLog $log): array
    {
        $cfg    = config('score.activity');
        $target = ($log && $log->steps_target && $log->steps_target > 0)
            ? (int) $log->steps_target
            : $cfg['steps_default'];

        if (! $target || $target <= 0) {
            return [
                'score'  => null,
                'detail' => ['reason' => 'Aucun objectif de pas défini'],
            ];
        }

        $actual = (int) ($log->actual_steps ?? 0);
        $score  = (int) round(min(100, $actual / $target * 100));

        return [
            'score'  => $score,
            'detail' => [
                'steps_actual' => $actual,
                'steps_target' => $target,
                'completion'   => round($actual / $target * 100, 1) . '%',
            ],
        ];
    }

    /**
     * Score habitudes (0-100), ou null si aucune habitude active.
     * = points_earned / points_possible × 100.
     *
     * @return array{score: int|null, detail: array}
     */
    public function calculateHabitScore(User $user, string $date): array
    {
        $habits = HabitDefinition::where('user_id', $user->id)
            ->where('is_active', true)
            ->get();

        if ($habits->isEmpty()) {
            return [
                'score'  => null,
                'detail' => ['reason' => 'Aucune habitude active'],
            ];
        }

        $possible = (int) $habits->sum('points_value');
        if ($possible <= 0) {
            return [
                'score'  => null,
                'detail' => ['reason' => 'Points possibles = 0'],
            ];
        }

        $loggedIds = HabitLog::where('user_id', $user->id)
            ->where('date', $date)
            ->pluck('habit_definition_id')
            ->toArray();

        $earned = (int) $habits
            ->filter(fn($h) => in_array($h->id, $loggedIds))
            ->sum('points_value');

        $score = (int) round($earned / $possible * 100);

        return [
            'score'  => $score,
            'detail' => [
                'habits_total'    => $habits->count(),
                'habits_done'     => count($loggedIds),
                'points_earned'   => $earned,
                'points_possible' => $possible,
                'completion'      => round($earned / $possible * 100, 1) . '%',
            ],
        ];
    }

    // ─── Score global ─────────────────────────────────────────────────────────

    /**
     * Calcule le score global (0-100) à partir des sous-scores et des poids du type de journée.
     *
     * Les sous-scores null (données absentes) sont exclus du calcul :
     * leur poids est redistribué proportionnellement aux autres dimensions disponibles.
     * Le résultat est toujours compris entre 0 et 100.
     */
    public function computeGlobalScore(string $scoreType, array $subScores): int
    {
        $weights = config("score.weights.{$scoreType}");

        $weightedSum   = 0.0;
        $totalWeight   = 0.0;

        foreach ($weights as $key => $weight) {
            // Dimension ignorée (ex : training sur rest_day)
            if ($weight <= 0) {
                continue;
            }

            $score = $subScores[$key] ?? null;

            // Null = données absentes → exclu, poids redistribué implicitement
            if ($score === null) {
                continue;
            }

            $weightedSum += $score * $weight;
            $totalWeight += $weight;
        }

        if ($totalWeight <= 0) {
            return 0;
        }

        return (int) round($weightedSum / $totalWeight);
    }

    // ─── Résumé automatique ───────────────────────────────────────────────────

    /**
     * Génère une phrase de résumé lisible à partir des sous-scores.
     *
     * Exemples :
     *   "Très bonne journée. Séance et nutrition au top."
     *   "Journée correcte. Nutrition et habitudes au top. Sommeil encore à améliorer."
     */
    public function generateSummary(string $scoreType, int $globalScore, array $subScores): string
    {
        $thresholds = config('score.summary');

        // Ton global
        if ($globalScore >= $thresholds['excellent']) {
            $intro = 'Très bonne journée.';
        } elseif ($globalScore >= $thresholds['good']) {
            $intro = 'Bonne journée.';
        } elseif ($globalScore >= $thresholds['average']) {
            $intro = 'Journée correcte.';
        } else {
            $intro = 'Journée difficile.';
        }

        $labels = [
            'training'  => 'séance',
            'nutrition' => 'nutrition',
            'recovery'  => 'sommeil',
            'activity'  => 'activité',
            'habit'     => 'habitudes',
        ];

        $positives = [];
        $negatives = [];

        foreach ($subScores as $key => $score) {
            if ($score === null) {
                continue;
            }
            if ($score >= 80) {
                $positives[] = $labels[$key] ?? $key;
            } elseif ($score < 50) {
                $negatives[] = $labels[$key] ?? $key;
            }
        }

        $parts = [$intro];

        if (! empty($positives)) {
            $list    = $this->joinFr($positives);
            $parts[] = ucfirst($list) . ' au top.';
        }

        if (! empty($negatives)) {
            $list    = $this->joinFr($negatives);
            $parts[] = ucfirst($list) . ' encore à améliorer.';
        }

        if (empty($positives) && empty($negatives)) {
            $parts[] = 'Tous les axes sont intermédiaires.';
        }

        return implode(' ', $parts);
    }

    // ─── Helpers privés ───────────────────────────────────────────────────────

    /**
     * Score de proximité entre une valeur réelle et une cible.
     * - Si |écart relatif| ≤ tolerancePct  → 100
     * - Si |écart relatif| ≥ zeroPct        → 0
     * - Interpolation linéaire entre les deux bornes.
     */
    private function proximityScore(float $actual, float $target, float $tolerancePct, float $zeroPct): int
    {
        if ($target <= 0) {
            return 100; // pas de cible → pas pénalisé
        }

        $deviation = abs($actual - $target) / $target;

        if ($deviation <= $tolerancePct) {
            return 100;
        }

        if ($deviation >= $zeroPct) {
            return 0;
        }

        $range    = $zeroPct - $tolerancePct;
        $progress = ($deviation - $tolerancePct) / $range;

        return (int) round(100 * (1 - $progress));
    }

    /**
     * Construit le tableau meta_json pour audit.
     */
    private function buildMeta(string $scoreType, array $subScores, array $details): array
    {
        $weights = config("score.weights.{$scoreType}");

        $effectiveWeights = [];
        $totalWeight      = 0.0;

        foreach ($weights as $key => $w) {
            if ($w > 0 && $subScores[$key] !== null) {
                $effectiveWeights[$key] = $w;
                $totalWeight           += $w;
            }
        }

        $contributions = [];
        foreach ($effectiveWeights as $key => $w) {
            $contributions[$key] = [
                'subscore'     => $subScores[$key],
                'weight'       => $w,
                'effective_w'  => $totalWeight > 0 ? round($w / $totalWeight * 100, 1) : 0,
                'contribution' => $totalWeight > 0 ? round($subScores[$key] * $w / $totalWeight, 1) : 0,
            ];
        }

        return [
            'score_type'    => $scoreType,
            'weights_used'  => $effectiveWeights,
            'contributions' => $contributions,
            'details'       => $details,
        ];
    }

    /**
     * Jointure lisible en français : "a", "a et b", "a, b et c".
     */
    private function joinFr(array $items): string
    {
        $count = count($items);

        if ($count === 0) return '';
        if ($count === 1) return $items[0];
        if ($count === 2) return $items[0] . ' et ' . $items[1];

        $last = array_pop($items);

        return implode(', ', $items) . ' et ' . $last;
    }
}
