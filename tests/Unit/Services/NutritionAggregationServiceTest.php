<?php

namespace Tests\Unit\Services;

use App\Models\DailyLog;
use App\Models\Meal;
use App\Models\RecoveryLog;
use App\Models\User;
use App\Services\NutritionAggregationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NutritionAggregationServiceTest extends TestCase
{
    use RefreshDatabase;

    private NutritionAggregationService $service;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new NutritionAggregationService();
        $this->user    = User::factory()->create();
    }

    // ─── syncNutritionFromMeals ───────────────────────────────────────────────

    public function test_syncs_nutrition_totals_from_meals(): void
    {
        $log = DailyLog::factory()->for($this->user)->create([
            'date'            => '2026-04-01',
            'actual_calories' => 0,
            'actual_protein'  => 0,
            'actual_carbs'    => 0,
            'actual_fat'      => 0,
        ]);

        Meal::factory()->create([
            'user_id'       => $this->user->id,
            'daily_log_id'  => $log->id,
            'total_calories'=> 500,
            'total_protein' => 40.0,
            'total_carbs'   => 60.0,
            'total_fat'     => 15.0,
        ]);

        Meal::factory()->create([
            'user_id'       => $this->user->id,
            'daily_log_id'  => $log->id,
            'total_calories'=> 700,
            'total_protein' => 55.0,
            'total_carbs'   => 80.0,
            'total_fat'     => 20.0,
        ]);

        $this->service->syncNutritionFromMeals($log);
        $log->refresh();

        $this->assertEquals(1200, $log->actual_calories);
        $this->assertEquals(95.0, $log->actual_protein);
        $this->assertEquals(140.0, $log->actual_carbs);
        $this->assertEquals(35.0, $log->actual_fat);
    }

    public function test_resets_nutrition_to_zero_when_no_meals(): void
    {
        $log = DailyLog::factory()->for($this->user)->create([
            'date'            => '2026-04-01',
            'actual_calories' => 1800,
            'actual_protein'  => 120.0,
        ]);

        // Aucun repas pour ce log
        $this->service->syncNutritionFromMeals($log);
        $log->refresh();

        $this->assertEquals(0, $log->actual_calories);
        $this->assertEquals(0.0, $log->actual_protein);
    }

    // ─── syncSleepFromRecovery ────────────────────────────────────────────────

    public function test_syncs_sleep_minutes_from_recovery_log(): void
    {
        $log = DailyLog::factory()->for($this->user)->create([
            'date'                 => '2026-04-01',
            'actual_sleep_minutes' => null,
        ]);

        RecoveryLog::create([
            'user_id'       => $this->user->id,
            'date'          => '2026-04-01',
            'sleep_minutes' => 450,
        ]);

        $this->service->syncSleepFromRecovery($log);
        $log->refresh();

        $this->assertEquals(450, $log->actual_sleep_minutes);
    }

    public function test_sets_sleep_to_null_when_no_recovery_log(): void
    {
        $log = DailyLog::factory()->for($this->user)->create([
            'date'                 => '2026-04-01',
            'actual_sleep_minutes' => 480,
        ]);

        // Pas de RecoveryLog pour cette date
        $this->service->syncSleepFromRecovery($log);
        $log->refresh();

        $this->assertNull($log->actual_sleep_minutes);
    }

    // ─── recalculateDay ───────────────────────────────────────────────────────

    public function test_recalculate_day_returns_null_when_no_daily_log(): void
    {
        $result = $this->service->recalculateDay($this->user, Carbon::parse('2026-04-01'));

        $this->assertNull($result);
    }

    public function test_recalculate_day_runs_all_syncs(): void
    {
        $log = DailyLog::factory()->for($this->user)->create(['date' => '2026-04-01']);

        Meal::factory()->create([
            'user_id'        => $this->user->id,
            'daily_log_id'   => $log->id,
            'total_calories' => 600,
            'total_protein'  => 50.0,
            'total_carbs'    => 70.0,
            'total_fat'      => 18.0,
        ]);

        RecoveryLog::create([
            'user_id'       => $this->user->id,
            'date'          => '2026-04-01',
            'sleep_minutes' => 420,
        ]);

        $result = $this->service->recalculateDay($this->user, Carbon::parse('2026-04-01'));

        $this->assertEquals(600, $result->actual_calories);
        $this->assertEquals(420, $result->actual_sleep_minutes);
    }

    // ─── Observer integration ─────────────────────────────────────────────────

    public function test_meal_observer_triggers_sync_on_create(): void
    {
        $log = DailyLog::factory()->for($this->user)->create([
            'date'            => '2026-04-01',
            'actual_calories' => 0,
        ]);

        // La création du repas doit déclencher MealObserver → syncNutritionFromMeals
        Meal::create([
            'user_id'        => $this->user->id,
            'daily_log_id'   => $log->id,
            'name'           => 'Déjeuner',
            'total_calories' => 800,
            'total_protein'  => 60.0,
            'total_carbs'    => 90.0,
            'total_fat'      => 25.0,
        ]);

        $log->refresh();

        $this->assertEquals(800, $log->actual_calories);
    }

    public function test_meal_observer_triggers_sync_on_delete(): void
    {
        $log = DailyLog::factory()->for($this->user)->create([
            'date'            => '2026-04-01',
            'actual_calories' => 0,
        ]);

        $meal = Meal::create([
            'user_id'        => $this->user->id,
            'daily_log_id'   => $log->id,
            'name'           => 'Dîner',
            'total_calories' => 700,
            'total_protein'  => 50.0,
            'total_carbs'    => 80.0,
            'total_fat'      => 20.0,
        ]);

        $log->refresh();
        $this->assertEquals(700, $log->actual_calories);

        $meal->delete();
        $log->refresh();

        $this->assertEquals(0, $log->actual_calories);
    }

    public function test_recovery_log_observer_triggers_sleep_sync_on_save(): void
    {
        $log = DailyLog::factory()->for($this->user)->create([
            'date'                 => '2026-04-01',
            'actual_sleep_minutes' => null,
        ]);

        // Création → RecoveryLogObserver::saved() déclenché
        RecoveryLog::create([
            'user_id'       => $this->user->id,
            'date'          => '2026-04-01',
            'sleep_minutes' => 390,
        ]);

        $log->refresh();

        $this->assertEquals(390, $log->actual_sleep_minutes);
    }

    // ─── recalculateRange ─────────────────────────────────────────────────────

    public function test_recalculate_range_processes_only_existing_daily_logs(): void
    {
        DailyLog::factory()->for($this->user)->create(['date' => '2026-03-29']);
        DailyLog::factory()->for($this->user)->create(['date' => '2026-03-30']);
        DailyLog::factory()->for($this->user)->create(['date' => '2026-04-05']); // hors plage

        $count = $this->service->recalculateRange(
            $this->user,
            Carbon::parse('2026-03-28'),
            Carbon::parse('2026-04-01')
        );

        $this->assertEquals(2, $count);
    }
}
