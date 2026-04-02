<?php

namespace App\Services;

use App\Models\DailyLog;
use App\Models\DailyScore;
use App\Models\HabitDefinition;
use App\Models\HabitLog;
use App\Models\RecoveryLog;
use App\Models\User;
use App\Models\WorkoutLog;
use App\Models\WorkoutLogExercise;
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
        // Compte les repas plaisir de la semaine (lundi → dimanche)
        $weekStart      = Carbon::parse($dateStr)->startOfWeek()->toDateString();
        $weekEnd        = Carbon::parse($dateStr)->endOfWeek()->toDateString();
        $weekCheatCount = DailyLog::where('user_id', $user->id)
            ->where('cheat_meal', true)
            ->whereBetween('date', [$weekStart, $weekEnd])
            ->count();

        $trainingResult  = $this->calculateTrainingScore($user, $dateStr, $scoreType);
        $nutritionResult = $this->calculateNutritionScore($log, $weekCheatCount);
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
        $meta = $this->buildMeta($scoreType, $subScores, [
            'training'  => $trainingResult['detail'],
            'nutrition' => $nutritionResult['detail'],
            'recovery'  => $recoveryResult['detail'],
            'activity'  => $activityResult['detail'],
            'habit'     => $habitResult['detail'],
        ]);

        $summary     = $this->generateSummary($scoreType, $globalScore, $subScores, $meta);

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
     * Nouveau calcul détaillé (exécution, volume, intensité, progression, qualité).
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

        $log = WorkoutLog::where('user_id', $user->id)
            ->whereDate('started_at', $date)
            ->orderByDesc('started_at')
            ->with(['exercises', 'session.sessionExercises'])
            ->first();

        if (! $log) {
            return [
                'score'  => 0,
                'detail' => ['reason' => 'Aucune séance trouvée pour ce jour'],
            ];
        }

        $detail = $this->buildTrainingDetail($log);

        // Agrégation pondérée (poids total = 30, puis normalisation /100 pour le global)
        $scorePoints = $detail['execution'] + $detail['volume'] + $detail['intensity'] + $detail['progression'] + $detail['quality'];
        $maxPoints   = array_sum(config('score.training_detail.weights'));
        $score       = ($maxPoints > 0) ? ($scorePoints / $maxPoints) * 100 : 0;

        return [
            'score'  => (int) round($score),
            'detail' => $detail,
        ];
    }

    private function buildTrainingDetail(WorkoutLog $log): array
    {
        $cfg     = config('score.training_detail');
        $weights = $cfg['weights'];

        $executionScore   = $this->calculateTrainingExecutionScore($log, $weights['execution']);
        $volumeScore      = $this->calculateTrainingVolumeScore($log, $weights['volume'], $cfg['volume_thresholds']);
        $intensityScore   = $this->calculateTrainingIntensityScore($log, $weights['intensity']);
        $progressionScore = $this->calculateTrainingProgressionScore($log, $weights['progression'], $cfg['progression_thresholds']);
        $qualityScore     = $this->calculateTrainingQualityScore($weights['quality'], $executionScore, $volumeScore, $intensityScore, $progressionScore, $weights);

        $stats    = $this->extractSetsStats($log);
        $volStats = $this->extractVolumeStats($log);

        return [
            'workout_log_id' => $log->id,
            'started_at'     => $log->started_at?->toDateTimeString(),
            'finished_at'    => $log->finished_at?->toDateTimeString(),
            'rpe'            => $log->rpe,
            'execution'      => $executionScore,
            'volume'         => $volumeScore,
            'intensity'      => $intensityScore,
            'progression'    => $progressionScore,
            'quality'        => $qualityScore,
            'sets'           => $stats,
            'volume_stats'   => $volStats,
            'labels' => [
                'execution'   => $this->labelRatio($executionScore, $weights['execution']),
                'volume'      => $this->labelRatio($volumeScore, $weights['volume']),
                'intensity'   => $this->labelIntensity($log->rpe),
                'progression' => $this->labelRatio($progressionScore, $weights['progression']),
                'quality'     => $this->labelRatio($qualityScore, $weights['quality']),
            ],
            'strengths'    => $this->trainingStrengths($executionScore, $volumeScore, $intensityScore, $progressionScore, $qualityScore, $weights),
            'weaknesses'   => $this->trainingWeaknesses($executionScore, $volumeScore, $intensityScore, $progressionScore, $qualityScore, $weights),
            'summary_text' => $this->trainingSummaryText($executionScore, $volumeScore, $intensityScore, $progressionScore, $qualityScore, $weights),
        ];
    }

    private function calculateTrainingExecutionScore(WorkoutLog $log, int $weight): int
    {
        // Score basé sur complétion de la séance
        $finished = $log->finished_at !== null;
        $stats    = $this->extractSetsStats($log);
        $setsRatio = $stats['planned_sets'] > 0 ? $stats['done_sets'] / $stats['planned_sets'] : 0;
        $exoRatio  = $stats['planned_exercises'] > 0 ? $stats['done_exercises'] / $stats['planned_exercises'] : 0;
        $doneRatio = min($setsRatio, $exoRatio);

        // barème : linéaire + bonus si quasi complet
        $base = (int) round($doneRatio * $weight);
        if ($finished && $doneRatio >= 0.9) {
            $base = min($weight, $base + 1);
        }
        return min($weight, max(0, $base));
    }

    private function calculateTrainingVolumeScore(WorkoutLog $log, int $weight, array $thresholds): int
    {
        // Volume réel = poids × reps de cette séance
        $currentVolume = $this->extractVolumeStats($log)['total_volume'];

        // Pas de charge enregistrée (bodyweight uniquement) → score neutre
        if ($currentVolume <= 0) return (int) round($weight * 0.6);

        // Moyenne du volume des 3 dernières séances du même type
        $prevLogs = WorkoutLog::where('user_id', $log->user_id)
            ->where('session_id', $log->session_id)
            ->whereNotNull('finished_at')
            ->where('id', '!=', $log->id)
            ->orderByDesc('finished_at')
            ->limit(3)
            ->get();

        if ($prevLogs->isEmpty()) {
            // Première séance de ce type → score neutre
            return (int) round($weight * 0.6);
        }

        $avgVolume = $prevLogs->avg(fn ($l) => $this->extractVolumeStats($l)['total_volume']);
        if ($avgVolume <= 0) return (int) round($weight * 0.6);

        $ratio = $currentVolume / $avgVolume;
        return $this->mapRatioToScore($ratio, $thresholds, $weight / 5);
    }

    private function calculateTrainingIntensityScore(WorkoutLog $log, int $weight): int
    {
        // Effort basé sur le RPE saisi par l'utilisateur (1-10)
        // Si non renseigné : défaut à 40 % (effort modéré supposé)
        $rpe = $log->rpe;
        if ($rpe === null) {
            return (int) round($weight * 0.4);
        }
        $thresholds = config('score.training_detail.rpe_thresholds');
        return $this->mapRatioToScore((float) $rpe, $thresholds, $weight / 5);
    }

    private function calculateTrainingProgressionScore(WorkoutLog $log, int $weight, array $thresholds): int
    {
        // Comparer volume total à la dernière séance finie du même plan (session_id)
        $currentVolume = $this->extractVolumeStats($log)['total_volume'];
        if ($currentVolume <= 0) return 0;

        $prev = WorkoutLog::where('user_id', $log->user_id)
            ->where('session_id', $log->session_id)
            ->whereNotNull('finished_at')
            ->where('id', '!=', $log->id)
            ->orderByDesc('finished_at')
            ->first();

        if (! $prev) {
            // première séance : considérer comme maintien correct
            return (int) round($weight * 0.6);
        }

        $prevVolume = $this->extractVolumeStats($prev)['total_volume'] ?: 1;
        $ratio      = $currentVolume / $prevVolume;
        return $this->mapRatioToScore($ratio, $thresholds, $weight / 5);
    }

    private function calculateTrainingQualityScore(int $weight, int $execution, int $volume, int $intensity, int $progression, array $weights): int
    {
        if ($weight <= 0) return 0;

        // Normalisation correcte : chaque composante divisée par son propre max
        $normExec  = $weights['execution']   > 0 ? $execution   / $weights['execution']   : 0;
        $normVol   = $weights['volume']      > 0 ? $volume      / $weights['volume']      : 0;
        $normInt   = $weights['intensity']   > 0 ? $intensity   / $weights['intensity']   : 0;
        $normProg  = $weights['progression'] > 0 ? $progression / $weights['progression'] : 0;

        $score = ($normExec * 0.35 + $normVol * 0.20 + $normInt * 0.25 + $normProg * 0.20) * $weight;
        return (int) round(max(0, min($weight, $score)));
    }

    // ─── Helpers d'interprétation training ───────────────────────────────────

    private function labelRatio(int $score, int $max): string
    {
        if ($max <= 0) return 'N/A';
        $r = $score / $max;
        if ($r >= 0.90) return 'Excellent';
        if ($r >= 0.70) return 'Bien';
        if ($r >= 0.50) return 'Correct';
        if ($r >= 0.30) return 'Insuffisant';
        return 'Faible';
    }

    private function labelIntensity(?int $rpe): string
    {
        if ($rpe === null) return 'Non renseigné';
        if ($rpe >= 9)    return 'Maximum';
        if ($rpe >= 7)    return 'Élevé';
        if ($rpe >= 5)    return 'Modéré';
        if ($rpe >= 3)    return 'Faible';
        return 'Très léger';
    }

    private function trainingStrengths(int $exec, int $vol, int $int, int $prog, int $qual, array $w): array
    {
        $out = [];
        $items = [
            [$exec, $w['execution'],   'Séance complétée'],
            [$vol,  $w['volume'],      'Charge de travail au niveau'],
            [$int,  $w['intensity'],   'Effort élevé'],
            [$prog, $w['progression'], 'Progression détectée'],
            [$qual, $w['quality'],     'Bonne discipline'],
        ];
        foreach ($items as [$score, $max, $label]) {
            if ($max > 0 && ($score / $max) >= 0.7) {
                $out[] = $label;
            }
        }
        return array_slice($out, 0, 3);
    }

    private function trainingWeaknesses(int $exec, int $vol, int $int, int $prog, int $qual, array $w): array
    {
        $out = [];
        $items = [
            [$exec, $w['execution'],   'Séance incomplète'],
            [$vol,  $w['volume'],      'Volume insuffisant'],
            [$int,  $w['intensity'],   'Effort insuffisant'],
            [$prog, $w['progression'], 'Progression limitée'],
            [$qual, $w['quality'],     'Discipline à améliorer'],
        ];
        foreach ($items as [$score, $max, $label]) {
            if ($max > 0 && ($score / $max) < 0.5) {
                $out[] = $label;
            }
        }
        return array_slice($out, 0, 3);
    }

    private function trainingSummaryText(int $exec, int $vol, int $int, int $prog, int $qual, array $w): string
    {
        $max   = array_sum($w);
        $total = $exec + $vol + $int + $prog + $qual;
        $r     = $max > 0 ? $total / $max : 0;

        $incomplète   = $w['execution']   > 0 && ($exec / $w['execution'])   < 0.7;
        $effortFaible = $w['intensity']   > 0 && ($int  / $w['intensity'])   < 0.5;
        $bonneProgr   = $w['progression'] > 0 && ($prog / $w['progression']) >= 0.8;
        $volFaible    = $w['volume']      > 0 && ($vol  / $w['volume'])      < 0.5;

        if ($r >= 0.85) return 'Très bonne séance, continue sur cette lancée !';
        if ($r >= 0.70) {
            if ($effortFaible) return 'Bonne séance, mais intensifie un peu plus l\'effort.';
            if ($bonneProgr)   return 'Bonne séance avec une belle progression.';
            return 'Bonne séance globalement.';
        }
        if ($r >= 0.50) {
            if ($incomplète)   return 'Séance partielle — essaie de finir la prochaine fois.';
            if ($effortFaible) return 'Séance correcte, mais l\'effort était insuffisant.';
            if ($volFaible)    return 'Séance correcte, mais le volume était trop faible.';
            return 'Séance correcte, il y a encore de la marge.';
        }
        if ($incomplète) return 'Séance incomplète — reviens avec plus d\'énergie.';
        return 'Séance difficile, mais tu as bougé. C\'est ce qui compte.';
    }

    private function extractSetsStats(WorkoutLog $log): array
    {
        $planned = 0;
        $done    = 0;
        $doneExercises    = 0;
        $plannedExercises = optional($log->session)->sessionExercises?->count() ?? 0;
        $plannedExercises = max($plannedExercises, count($log->exercises));

        foreach ($log->exercises as $ex) {
            $sets = $ex->sets ?? [];
            $planned += count($sets);
            $hasDoneForEx = false;
            foreach ($sets as $s) {
                $isDone = filter_var($s['done'] ?? false, FILTER_VALIDATE_BOOLEAN);
                if ($isDone) {
                    $done++;
                    $hasDoneForEx = true;
                }
            }
            if ($hasDoneForEx) {
                $doneExercises++;
            }
        }

        // fallback au plan de session pour ne pas sous-estimer si aucune série n'est loggée
        $plannedFromSession = optional($log->session)->sessionExercises?->sum('sets') ?? null;
        if ($plannedFromSession) {
            $planned = max($planned, (int) $plannedFromSession);
        }

        return [
            'planned_sets' => $planned,
            'done_sets'    => $done,
            'planned_exercises' => max(1, $plannedExercises),
            'done_exercises'    => $doneExercises,
        ];
    }

    private function extractVolumeStats(WorkoutLog $log): array
    {
        $total = 0.0;
        foreach ($log->exercises as $ex) {
            foreach ($ex->sets ?? [] as $s) {
                if (!filter_var($s['done'] ?? false, FILTER_VALIDATE_BOOLEAN)) continue;
                $total += (float) ($s['weight'] ?? 0) * (int) ($s['reps'] ?? 0);
            }
        }
        return ['total_volume' => $total];
    }

    private function mapRatioToScore(float $ratio, array $thresholds, float $unit = 1.0): int
    {
        foreach ($thresholds as $t) {
            if ($ratio >= $t['min']) {
                return (int) round($t['score'] * $unit);
            }
        }
        return 0;
    }
    /**
     * Score nutrition (0-100), ou null si aucun objectif calorique défini.
     * Basé sur la proximité de chaque macro à sa cible.
     * Bonus hydratation possible (+5 pts max).
     *
     * @return array{score: int|null, detail: array}
     */
    public function calculateNutritionScore(?DailyLog $log, int $weekCheatCount = 0): array
    {
        // ── Repas plaisir ────────────────────────────────────────────────────
        if ($log && $log->cheat_meal) {
            $cfg   = config('score.cheat_meal');
            $score = match (true) {
                $weekCheatCount <= 1 => $cfg['first_score'],
                $weekCheatCount == 2 => $cfg['second_score'],
                default              => $cfg['third_plus_score'],
            };
            return [
                'score'  => $score,
                'detail' => [
                    'cheat_meal'       => true,
                    'week_cheat_count' => $weekCheatCount,
                    'reason'           => "Repas plaisir ({$weekCheatCount}e de la semaine)",
                ],
            ];
        }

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
            'water'    => ['actual' => $log->actual_water_ml, 'target' => $log->water_target_ml],
            'carbs'    => ['actual' => $log->actual_carbs,    'target' => $log->carbs_target],
            'fat'      => ['actual' => $log->actual_fat,      'target' => $log->fat_target],
        ];

        $weightedSum  = 0.0;
        $totalWeight  = 0.0;

        foreach ($macros as $key => $macro) {
            $actual = $macro['actual'];
            $target = $macro['target'];
            // Toujours calculer calories (obligatoire). Ignorer les autres si pas de cible.
            if ($key !== 'calories' && (! $target || $target <= 0)) {
                continue;
            }

            if ($key === 'protein' && isset($cfg['protein_breakpoints'])) {
                // Protéines : barème strict par paliers (pas de pénalité si au-dessus)
                $ratio = ($target > 0) ? ((float) ($actual ?? 0)) / (float) $target : 1.0;
                $score = $this->breakpointScore($ratio, $cfg['protein_breakpoints']);
            } elseif ($key === 'calories') {
                // Calories : pénalités asymétriques détaillées
                // Surplus (delta > 0): <=150 -> 70 ; 150-250 -> 30 ; 250-350 -> 0 ; >350 -> 0
                // Déficit (delta < 0):  <=150 -> 100 ; 150-300 -> 85 ; 300-500 -> 70 ; >500 -> 60
                $delta = ($actual ?? 0) - ($target ?? 0); // positif = surplus
                if ($delta >= 0) {
                    $score = match (true) {
                        $delta <= 150 => 70,
                        $delta <= 250 => 30,
                        $delta <= 350 => 0,
                        default       => 0,
                    };
                } else { // déficit
                    $abs = abs($delta);
                    $score = match (true) {
                        $abs <= 150 => 100,
                        $abs <= 300 => 85,
                        $abs <= 500 => 70,
                        default     => 60,
                    };
                }
                $score = (int) round(max(0, min(100, $score)));
            } else {
                $score = $this->proximityScore(
                    (float) ($actual ?? 0),
                    (float) ($target ?? 0),
                    $tolPct,
                    $zeroPct
                );
            }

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

        // ── Score final (plus de bonus séparé pour l'eau : intégré dans les poids) ──
        $finalScore = $rawScore;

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

        $actual = (float) $recovery->sleep_minutes;
        $ratio  = $target > 0 ? $actual / $target : 1.0;
        $score  = $this->breakpointScore($ratio, $cfg['score_breakpoints']);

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
    public function generateSummary(string $scoreType, int $globalScore, array $subScores, array $meta = []): string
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

        // Ajout d'un court focus training si présent
        if (isset($meta['details']['training'])) {
            $td = $meta['details']['training'];
            if (($td['execution'] ?? 0) >= 9 && ($td['progression'] ?? 0) >= 4) {
                $parts[] = 'Bonne séance : exécution solide et progression constatée.';
            } elseif (($td['execution'] ?? 0) >= 7 && ($td['intensity'] ?? 0) < 3) {
                $parts[] = 'Séance faite, intensité perfectible.';
            } elseif (($td['execution'] ?? 0) < 5) {
                $parts[] = 'Séance partielle, volume insuffisant.';
            }
        }

        return implode(' ', $parts);
    }

    // ─── Helpers privés ───────────────────────────────────────────────────────

    /**
     * Score interpolé à partir de paliers [ratio, score] triés du plus grand au plus petit.
     *
     * - ratio ≥ premier palier → score du premier palier (généralement 100)
     * - ratio ≤ dernier palier → score du dernier palier (généralement 0)
     * - Entre deux paliers     → interpolation linéaire
     *
     * Exemple : [[1.0, 100], [0.875, 85], [0.75, 0]]
     *   ratio=0.90 → entre 1.0 et 0.875 → interpolé entre 100 et 85
     */
    private function breakpointScore(float $ratio, array $breakpoints): int
    {
        if (empty($breakpoints)) {
            return 0;
        }

        // Au-dessus ou égal au premier palier → score max
        if ($ratio >= $breakpoints[0][0]) {
            return $breakpoints[0][1];
        }

        // En-dessous ou égal au dernier palier → score min
        $last = $breakpoints[count($breakpoints) - 1];
        if ($ratio <= $last[0]) {
            return $last[1];
        }

        // Trouver le segment encadrant et interpoler linéairement
        for ($i = 0; $i < count($breakpoints) - 1; $i++) {
            [$highRatio, $highScore] = $breakpoints[$i];
            [$lowRatio,  $lowScore]  = $breakpoints[$i + 1];

            if ($ratio <= $highRatio && $ratio >= $lowRatio) {
                $range    = $highRatio - $lowRatio;
                if ($range <= 0) {
                    return $lowScore;
                }
                $progress = ($ratio - $lowRatio) / $range;
                return (int) round($lowScore + $progress * ($highScore - $lowScore));
            }
        }

        return 0;
    }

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
