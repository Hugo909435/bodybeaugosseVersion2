<?php

/*
|--------------------------------------------------------------------------
| Configuration du système de score journalier
|--------------------------------------------------------------------------
|
| Toutes les pondérations, tolérances et seuils sont centralisés ici.
| Pour modifier la logique du score, ne pas toucher au service :
| modifier uniquement ce fichier.
|
| Formule globale :
|   global_score = Σ (subscore_i × weight_i) / Σ weight_i (non-null)
|
| Les weights sont des points maximum (somme = 100 par type de journée).
| Un sous-score null (données manquantes) est exclu du calcul : son poids
| est redistribué proportionnellement aux autres sous-scores disponibles.
|
*/

return [

    // ─── Pondérations par type de journée ────────────────────────────────────
    //
    // Les valeurs sont les points MAX accordés par sous-score.
    // La somme doit toujours être 100 (training_day = 30+30+20+10+10).
    // training_day.training = 0 sur rest_day → dimension ignorée.
    //
    'weights' => [

        'training_day' => [
            'training'  => 20,
            'nutrition' => 30,
            'recovery'  => 15,
            'activity'  => 25,
            'habit'     => 10,
        ],

        'rest_day' => [
            'training'  => 0,   // jamais compté sur un jour de repos
            'nutrition' => 30,
            'recovery'  => 30,
            'activity'  => 20,
            'habit'     => 20,
        ],

    ],

    // ─── Sous-score : Entraînement ────────────────────────────────────────────
    //
    // Scores fixes selon l'état de la séance.
    // Modifiable ici sans toucher au service.
    //
'training' => [
    'finished'  => 100,  // séance terminée
    'started'   => 60,   // séance en cours (non terminée)
    'missed'    => 0,    // jour prévu mais séance non démarrée
    // rest_day → dimension exclue du calcul (weight = 0)
],

    // ─── Détails training (pondérations et seuils) ─────────────────────────
    //
    // Exécution (10) : sets faits / sets prévus — adhérence au plan prévu
    // Volume     (5)  : poids×reps session actuelle / moyenne 3 dernières sessions — charge de travail réelle
    // Effort     (5)  : RPE saisi par l'utilisateur (1-10) — difficulté ressentie
    // Progression(5)  : volume actuel / volume dernière session même type — tendance court terme
    // Discipline (5)  : synthèse globale de la qualité de la séance
    //
    // NB : Volume ≠ Progression
    //   Volume    = est-ce que la charge était dans ta norme habituelle ? (vs moyenne 3 sessions)
    //   Progression = est-ce que tu as fait mieux que la dernière fois ?  (vs session N-1)
    //
    'training_detail' => [
        'weights' => [
            'execution'   => 10, // Séance complétée  — sets faits / sets prévus
            'volume'      => 5,  // Charge de travail — poids×reps vs ta moyenne habituelle
            'intensity'   => 5,  // Effort (RPE)      — ressenti 1-10
            'progression' => 5,  // Progression       — volume vs dernière session
            'quality'     => 5,  // Discipline        — synthèse globale
        ],
        // Charge de travail : ratio volume_actuel / moyenne_volume_3_dernières_sessions → score /5
        // ratio ≥ 1.0 = charge habituelle ou supérieure → score max
        'volume_thresholds' => [
            ['min' => 0.90, 'score' => 5],
            ['min' => 0.70, 'score' => 4],
            ['min' => 0.50, 'score' => 3],
            ['min' => 0.30, 'score' => 2],
            ['min' => 0.10, 'score' => 1],
            ['min' => 0.00, 'score' => 0],
        ],
        // Effort : RPE ressenti (1-10) → score /5
        // RPE 9-10 = effort maximum, RPE 1-2 = très léger
        'rpe_thresholds' => [
            ['min' => 9, 'score' => 5],
            ['min' => 7, 'score' => 4],
            ['min' => 5, 'score' => 3],
            ['min' => 3, 'score' => 2],
            ['min' => 1, 'score' => 1],
            ['min' => 0, 'score' => 0],
        ],
        // Progression : ratio volume actuel / volume dernière séance du même type
        'progression_thresholds' => [
            ['min' => 1.05, 'score' => 5],
            ['min' => 0.98, 'score' => 4],
            ['min' => 0.90, 'score' => 3],
            ['min' => 0.80, 'score' => 2],
            ['min' => 0.10, 'score' => 1],
            ['min' => 0.00, 'score' => 0],
        ],
    ],

    // ─── Sous-score : Nutrition ───────────────────────────────────────────────
    //
    // macro_weights : poids de chaque macro dans le score nutrition (doit sommer à 1.0).
    //   Si un macro n'a pas de cible, son poids est redistribué aux autres disponibles.
    // tolerance_pct : écart relatif en-dessous duquel le score interne est 100.
    // zero_pct      : écart relatif au-delà duquel le score interne tombe à 0.
    // water_bonus   : points bonus ajoutés si objectif eau ≥ 100 % (désactivé ici car l'eau est comptée dans les poids).
    //
    'nutrition' => [
        'macro_weights' => [
            'calories' => 0.40,
            'protein'  => 0.40,
            'water'    => 0.20,
            'carbs'    => 0.00,
            'fat'      => 0.00,
        ],
        // Calories : tolérance symétrique (au dessus ou en dessous)
        'tolerance_pct' => 0.10,   // ±10 %  → score 100
        'zero_pct'      => 0.60,   // ±60 %  → score 0
        'water_bonus'   => 0,      // intégré via macro_weight water
        // Protéines : paliers stricts — pas de pénalité si au dessus de l'objectif
        // [ratio_objectif, score] triés du plus grand au plus petit
        'protein_breakpoints' => [
            [1.00, 100],  // ≥ objectif → 100
            [0.90,  50],  // -10 %      → 50
            [0.80,   0],  // -20 %      → 0
        ],
    ],

    // ─── Sous-score : Récupération ────────────────────────────────────────────
    //
    // sleep_default_minutes : objectif de sommeil utilisé si DailyLog.sleep_target_minutes absent.
    //
    // score_breakpoints : paliers [ratio_objectif, score] triés du plus grand au plus petit.
    //   ratio = sommeil_réel / objectif (ex: 7h/8h = 0.875)
    //   Dormir plus que l'objectif → ratio > 1.0 → toujours 100 (pas de pénalité).
    //   Interpolation linéaire entre chaque palier.
    //   En dessous du dernier palier → score du dernier palier (0).
    //
    'recovery' => [
        'sleep_default_minutes' => 480,
        'score_breakpoints'     => [
            [1.000, 100],  // ≥ 8h00 → 100
            [0.875,  85],  //   7h00 → 85
            [0.813,  60],  //   6h30 → 60
            [0.750,  30],  //   6h00 → 30
            [0.750,   0],  // < 6h00 → 0
        ],
    ],

    // ─── Sous-score : Activité ────────────────────────────────────────────────
    //
    // steps_default : objectif de pas utilisé si DailyLog.steps_target absent.
    //   null = si aucune donnée de pas disponible, le sous-score est null
    //          (exclu du calcul global, poids redistribué).
    //
    'activity' => [
        'steps_default' => null,   // null = pas d'objectif implicite
    ],

    // ─── Repas plaisir ───────────────────────────────────────────────────────
    //
    // Le repas plaisir bypasse le score nutrition normal.
    // Score fixe attribué selon le nombre de repas plaisir dans la semaine (lun → dim).
    //   1er repas plaisir → score = 100  (offert, pas de pénalité)
    //   2ème             → score = 50   (grosse pénalité)
    //   3ème et +        → score = 10   (très grosse pénalité)
    //
    'cheat_meal' => [
        'first_score'      => 100,
        'second_score'     => 50,
        'third_plus_score' => 10,
    ],

    // ─── Seuils pour le résumé automatique ───────────────────────────────────
    //
    // Utilisés dans generateSummary() pour choisir le ton du texte.
    // Également utilisés côté Vue pour coloriser l'affichage.
    //
    'summary' => [
        'excellent' => 85,   // ≥ 85 → "Très bonne journée"
        'good'      => 65,   // ≥ 65 → "Bonne journée"
        'average'   => 45,   // ≥ 45 → "Journée correcte"
                              // <  45 → "Journée difficile"
    ],

];
