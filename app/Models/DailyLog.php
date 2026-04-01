<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DailyLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'date',
        'calories_target',
        'protein_target',
        'carbs_target',
        'fat_target',
        'water_target_ml',
        'steps_target',
        'sleep_target_minutes',
        'actual_calories',
        'actual_protein',
        'actual_carbs',
        'actual_fat',
        'actual_water_ml',
        'actual_steps',
        'actual_sleep_minutes',
        'training_day',
        'notes',
    ];

    protected $casts = [
        'date'             => 'date',
        'protein_target'   => 'float',
        'carbs_target'     => 'float',
        'fat_target'       => 'float',
        'actual_protein'   => 'float',
        'actual_carbs'     => 'float',
        'actual_fat'       => 'float',
        'training_day'     => 'boolean',
    ];

    // ─── Relations ───────────────────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function meals(): HasMany
    {
        return $this->hasMany(Meal::class)->orderBy('eaten_at');
    }

    // ─── Méthode utilitaire ───────────────────────────────────────────────────

    /**
     * Recalcule actual_calories, actual_protein, actual_carbs, actual_fat
     * depuis la somme des repas de la journée.
     * À appeler après chaque ajout, modification ou suppression d'un repas.
     */
    public function syncNutritionFromMeals(): void
    {
        $totals = $this->meals()
            ->selectRaw('
                SUM(total_calories) as cal,
                SUM(total_protein)  as prot,
                SUM(total_carbs)    as carbs,
                SUM(total_fat)      as fat
            ')
            ->first();

        $this->update([
            'actual_calories' => (int) ($totals->cal   ?? 0),
            'actual_protein'  => (float) ($totals->prot  ?? 0),
            'actual_carbs'    => (float) ($totals->carbs ?? 0),
            'actual_fat'      => (float) ($totals->fat   ?? 0),
        ]);
    }
}
