# Body Beaugosse — Architecture & Documentation

**Stack** : Laravel 10 · Inertia.js v2 · Vue 3 · SQLite
**Thème** : Dark (`#0D0D0D` bg · `#00C97A` accent · `#FF4444` danger)
**Fonts** : Bebas Neue (chiffres/titres) · DM Sans (corps)

---

## Modules

### 1. Nutrition (`/nutrition/{date}`)
**Controller** : `NutritionController`
**Modèles** : `Meal`, `MealItem`, `NutritionLog` (agrégats jour)
**Vue** : `Pages/Nutrition/Index.vue`

- Repas du jour avec items (calories, protéines, glucides, lipides)
- Objectifs depuis `users.goals` (JSON)
- Agrégats calculés via `NutritionAggregationService` → stockés dans `nutrition_logs`
- Observer `MealObserver` déclenche la recalculation à chaque save/delete de `Meal` ou `MealItem`

### 2. Corps & Sommeil (`/body/{date}`)
**Controller** : `BodyController`
**Modèles** : `BodyMetric`, `BodyWeight`, `RecoveryLog`, `DailyLog`
**Vue** : `Pages/Body/Index.vue`

- Poids (`body_weights`) + métriques (`body_metrics` : masse grasse, masse musculaire)
- Sommeil/récupération (`recovery_logs` : durée, qualité, notes)
- Flag `DailyLog.training_day` (bool) pour indiquer si c'est un jour d'entraînement
- Observer `RecoveryLogObserver` déclenche la recalculation du score si un log existe

### 3. Habitudes (`/habits/{date}`)
**Controller** : `HabitController`
**Modèles** : `Habit`, `HabitLog`
**Vue** : `Pages/Habits/Index.vue`

- Habitudes définies par l'utilisateur avec points (1–5)
- Cochage quotidien via `HabitLog`
- Score = `points_earned / points_possible × 100`

### 4. Entraînement (`/workout-sessions`, `/workout-logs`)
**Controllers** : `WorkoutSessionController`, `WorkoutLogController`, `ExerciseController`
**Modèles** : `WorkoutSession`, `WorkoutSessionExercise`, `WorkoutLog`, `WorkoutLogExercise`, `Exercise`
**Vues** : `Pages/WorkoutSessions/`, `Pages/WorkoutLog/`

- Sessions définies (exercices + séries + reps + alternatives)
- Séance active : pré-remplie avec la dernière performance par exercice
- PRs détectés à la fin de séance (comparaison historique)
- Coach hints : alerte si poids identique sur 3 séances consécutives
- Planning hebdomadaire (`planning_entries`)

### 5. Statistiques (`/stats`)
**Controller** : `StatsController`
**Vue** : `Pages/Stats.vue`

- Historique des séances, volume, fréquence
- Comparaison muscle groups, évolution du poids

### 6. Amis (`/friends`)
**Controller** : `FriendController`
**Modèles** : `Friendship`, `User`
**Vue** : `Pages/Friends.vue`

- Demandes d'amitié par email
- Vue des séances de la semaine précédente de chaque ami
- PRs de la semaine par ami

### 7. Suppléments (`/supplements`)
**Controller** : `SupplementController`
**Modèles** : `Supplement`, `SupplementLog`

- Liste de suppléments personnalisée
- Toggle prise quotidienne

### 8. Dashboard (`/overview`)
**Controller** : `OverviewController`
**Vue** : `Pages/Overview/Index.vue`

- Score du jour avec 5 sous-scores
- Résumé de tous les modules pour aujourd'hui
- 3 graphiques de tendance (score · poids · sommeil)
- Alerte de faiblesse : sous-score le plus bas avec message actionnable

---

## Score Journalier

### Service : `DailyScoreService`

Point d'entrée : `calculateForDate(User $user, string|Carbon $date): DailyScore`

#### Types de journée

| Type | Déterminé par |
|------|---------------|
| `training_day` | `DailyLog.training_day = true` **ou** `WorkoutLog` terminé ce jour |
| `rest_day` | Aucun des deux ci-dessus |

#### Sous-scores (0–100 chacun)

| Dimension | Source | null si |
|-----------|--------|---------|
| `training` | WorkoutLog (100/60/0) | jour de repos |
| `nutrition` | NutritionLog (calories requis, macros optionnels) | pas de repas |
| `recovery` | RecoveryLog (proximité cible sommeil) | pas de log |
| `activity` | DailyLog.steps_count (vs objectif) | pas d'objectif défini |
| `habit` | HabitLog (points earned/possible) | pas d'habitudes définies |

#### Formule score global

```
score_global = Σ(score_i × weight_i) / Σ(weight_i pour score_i non-null)
```

Les dimensions sans données (`null`) sont exclues et leur poids est redistribué implicitement.

#### Poids par type de journée (`config/score.php`)

| Dimension | training_day | rest_day |
|-----------|:---:|:---:|
| training  | 30 | 0 |
| nutrition | 30 | 30 |
| recovery  | 20 | 30 |
| activity  | 10 | 20 |
| habit     | 10 | 20 |

#### Score de proximité (nutrition & sommeil)

```
score = 100 si |écart| ≤ tolerance_pct × cible
score = 0   si |écart| ≥ zero_pct × cible
score = interpolation linéaire entre les deux bornes
```

Valeurs par défaut (`config/score.php`) :
- Nutrition : `tolerance_pct=0.10`, `zero_pct=0.60`
- Sommeil : `tolerance_pct=0.10`, `zero_pct=0.50`

---

## Agrégation Nutrition

### Service : `NutritionAggregationService`

Déclenché automatiquement par :
- `MealObserver` (save/delete Meal ou MealItem)
- `RecoveryLogObserver` (pour cohérence après modification)

Effectue un `updateOrCreate` sur `nutrition_logs` pour la date concernée.
Utilise `updateQuietly()` en interne pour éviter les boucles d'observers.

---

## Commandes Artisan

```bash
# Recalculer les agrégats nutrition
php artisan wellness:recalculate [date] [--user=ID] [--from=DATE] [--to=DATE] [--all]

# Recalculer les scores journaliers
php artisan score:recalculate [date] [--user=ID] [--from=DATE] [--to=DATE] [--all]
```

---

## Configuration

### `config/score.php`
Tous les poids, tolérances et seuils du système de score.
**Modifier ici** pour ajuster la pondération sans toucher au code.

### `users.goals` (JSON)
Objectifs nutritionnels de l'utilisateur :
```json
{
  "calories": 2000,
  "protein": 150,
  "carbs": 200,
  "fat": 70,
  "water_ml": 2500,
  "steps": 8000,
  "sleep_minutes": 480
}
```

---

## Conventions de code

- **Controllers** : thin, délèguent aux services
- **Services** : logique métier isolée (`DailyScoreService`, `NutritionAggregationService`)
- **Observers** : déclenchement automatique des recalculs
- **Inertia** : pas d'API séparée, tous les controllers retournent `Inertia::render()`
- **useForm()** : pour tous les formulaires Vue (gestion erreurs + état loading)
- **router.post/delete()** : pour actions sans formulaire (toggle, delete) avec `preserveScroll: true`

---

## Roadmap d'évolution

### Court terme
- **Scan alimentaire** : intégration Open Food Facts pour ajout rapide par code-barres
- **Objectifs dynamiques** : ajustement automatique des calories selon jour d'entraînement vs repos

### Moyen terme
- **Suggestions automatiques** : recommandations basées sur les tendances des sous-scores
- **Corrélations** : visualisation score↔poids, score↔sommeil, etc.
- **Planning nutritionnel** : repas templates pour les jours d'entraînement

### Long terme
- **API mobile** : endpoints JSON pour app mobile future
- **Export data** : CSV/PDF des données sur période personnalisée
- **Social** : partage de séances et challenges entre amis

---

## Structure des fichiers clés

```
app/
  Http/Controllers/
    OverviewController.php      # Dashboard /overview
    NutritionController.php     # /nutrition/{date}
    BodyController.php          # /body/{date}
    HabitController.php         # /habits/{date}
    WorkoutLogController.php    # /workout-logs
    WorkoutSessionController.php
    StatsController.php
    FriendController.php
    SupplementController.php
  Models/
    User.php, DailyLog.php, DailyScore.php
    Meal.php, MealItem.php, NutritionLog.php
    BodyMetric.php, BodyWeight.php, RecoveryLog.php
    Habit.php, HabitLog.php
    WorkoutSession.php, WorkoutSessionExercise.php
    WorkoutLog.php, WorkoutLogExercise.php, Exercise.php
    Friendship.php, Supplement.php, SupplementLog.php
  Services/
    DailyScoreService.php
    NutritionAggregationService.php
  Observers/
    MealObserver.php
    RecoveryLogObserver.php

config/
  score.php                     # Poids et tolérances du système de score

resources/js/
  Layouts/AppLayout.vue         # Navigation bottom tabs
  Pages/
    Overview/Index.vue          # Dashboard
    Nutrition/Index.vue
    Body/Index.vue
    Habits/Index.vue
    WorkoutLog/Active.vue
    WorkoutLog/Summary.vue
    WorkoutSessions/Index.vue
    Stats.vue
    Friends.vue
    Supplements.vue
```
