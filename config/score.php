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
            'training'  => 30,
            'nutrition' => 30,
            'recovery'  => 20,
            'activity'  => 10,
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

    // ─── Sous-score : Nutrition ───────────────────────────────────────────────
    //
    // macro_weights : poids de chaque macro dans le score nutrition (doit sommer à 1.0).
    //   Si un macro n'a pas de cible, son poids est redistribué aux autres disponibles.
    // tolerance_pct : écart relatif en-dessous duquel le score interne est 100.
    // zero_pct      : écart relatif au-delà duquel le score interne tombe à 0.
    // water_bonus   : points bonus ajoutés si objectif eau ≥ 100 % (max 5, score plafonné à 100).
    //
    'nutrition' => [
        'macro_weights' => [
            'calories' => 0.40,
            'protein'  => 0.40,
            'carbs'    => 0.10,
            'fat'      => 0.10,
        ],
        'tolerance_pct' => 0.10,   // ±10 %  → score 100
        'zero_pct'      => 0.60,   // ±60 %  → score 0
        'water_bonus'   => 5,      // max +5 pts si hydratation atteinte
    ],

    // ─── Sous-score : Récupération ────────────────────────────────────────────
    //
    // sleep_default_minutes : objectif de sommeil utilisé si DailyLog.sleep_target_minutes absent.
    // Même mécanique tolerance/zero que nutrition.
    //
    'recovery' => [
        'sleep_default_minutes' => 480,   // 8 h par défaut
        'tolerance_pct'         => 0.10,  // ±10 %  → score 100
        'zero_pct'              => 0.50,  // ±50 %  → score 0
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
