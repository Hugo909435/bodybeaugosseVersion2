<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\WithingsController;
use App\Http\Controllers\WithingsWebhookController;
use App\Http\Controllers\BodyWeightController;
use App\Http\Controllers\FriendController;
use App\Http\Controllers\ExerciseController;
use App\Http\Controllers\BodyController;
use App\Http\Controllers\HabitController;
use App\Http\Controllers\MealController;
use App\Http\Controllers\NutritionController;
use App\Http\Controllers\OverviewController;
use App\Http\Controllers\PushController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SupplementController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\StatsController;
use App\Http\Controllers\WeekPlanController;
use App\Http\Controllers\WorkoutLogController;
use App\Models\Supplement;
use App\Models\SupplementLog;
use App\Models\WeekPlan;
use App\Models\WorkoutSession;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// ─── Dashboard ─────────────────────────────────────────────
Route::get('/', function () {
    $sessions = WorkoutSession::where('user_id', Auth::id())
        ->with(['sessionExercises.exercise'])
        ->orderBy('order')
        ->get();

    $weekPlan = WeekPlan::where('user_id', Auth::id())
        ->with('session')
        ->get()
        ->keyBy('day');

    $user = Auth::user();

    $supplements = [];
    if ($user->supplements_enabled) {
        $today = now()->toDateString();
        $supplements = Supplement::where('user_id', $user->id)
            ->orderBy('created_at')
            ->get()
            ->map(fn($s) => [
                'id'          => $s->id,
                'name'        => $s->name,
                'taken_today' => SupplementLog::where('supplement_id', $s->id)
                    ->where('taken_on', $today)
                    ->exists(),
            ])
            ->values()
            ->all();
    }

    return Inertia::render('Home', [
        'sessions'    => $sessions,
        'weekPlan'    => $weekPlan,
        'user'        => $user,
        'supplements' => $supplements,
    ]);
})->middleware('auth');

// ─── Planning ──────────────────────────────────────────────
Route::get('/planning', function () {
    $sessions = WorkoutSession::where('user_id', Auth::id())->orderBy('order')->get();
    $weekPlan = WeekPlan::where('user_id', Auth::id())->with('session')->get()->keyBy('day');
    return Inertia::render('Planning', [
        'sessions' => $sessions,
        'weekPlan' => $weekPlan,
        'user'     => Auth::user(),
    ]);
})->middleware('auth');

// ─── Sessions & Exercices & Planning ───────────────────────
Route::middleware('auth')->group(function () {
    Route::resource('sessions', SessionController::class)
         ->except(['index', 'show']);

    Route::get('/exercises', [ExerciseController::class, 'index'])->name('exercises.index');
    Route::post('/exercises', [ExerciseController::class, 'store'])->name('exercises.store');
    Route::put('/exercises/{exercise}', [ExerciseController::class, 'update'])->name('exercises.update');
    Route::delete('/exercises/{exercise}', [ExerciseController::class, 'destroy'])->name('exercises.destroy');

    Route::post('/week-plan', [WeekPlanController::class, 'update'])->name('week-plan.update');

    Route::get('/stats', [StatsController::class, 'index']);

    Route::get('/friends', [FriendController::class, 'index']);
    Route::post('/friends', [FriendController::class, 'store']);
    Route::post('/friends/{friendship}/accept', [FriendController::class, 'accept']);
    Route::delete('/friends/{friendship}', [FriendController::class, 'destroy']);

    Route::post('/body-weights', [BodyWeightController::class, 'store']);
    Route::delete('/body-weights/{bodyWeight}', [BodyWeightController::class, 'destroy']);

    Route::post('/supplements', [SupplementController::class, 'store']);
    Route::delete('/supplements/{supplement}', [SupplementController::class, 'destroy']);
    Route::post('/supplements/{supplement}/toggle', [SupplementController::class, 'toggle']);

    Route::post('/workout-logs', [WorkoutLogController::class, 'store']);
    Route::get('/workout-logs/{log}', [WorkoutLogController::class, 'show']);
    Route::patch('/workout-logs/{log}/finish', [WorkoutLogController::class, 'finish']);
    Route::get('/workout-logs/{log}/summary', [WorkoutLogController::class, 'summary']);
    Route::delete('/workout-logs/{log}', [WorkoutLogController::class, 'destroy']);
    Route::get('/exercises/{exerciseId}/history', [WorkoutLogController::class, 'exerciseHistory']);

    Route::get('/overview', [OverviewController::class, 'index']);

    Route::get('/settings', [SettingsController::class, 'index']);
    Route::post('/settings', [SettingsController::class, 'update']);

    Route::post('/push/rest-timer', [PushController::class, 'restTimer']);
    Route::post('/push/cancel',    [PushController::class, 'cancelTimer']);

    // ─── Nutrition ──────────────────────────────────────────
    Route::get('/nutrition',                         [NutritionController::class, 'today']);
    Route::get('/nutrition/{date}',                  [NutritionController::class, 'show']);
    Route::post('/nutrition/{date}/water',           [NutritionController::class, 'updateWater']);
    Route::post('/nutrition/{date}/targets',         [NutritionController::class, 'updateTargets']);
    Route::post('/nutrition/{date}/cheat-meal',        [NutritionController::class, 'toggleCheatMeal']);
    Route::post('/meals',                            [MealController::class, 'store']);
    Route::put('/meals/{meal}',                      [MealController::class, 'update']);
    Route::delete('/meals/{meal}',                   [MealController::class, 'destroy']);
    Route::post('/meals/{meal}/duplicate',           [MealController::class, 'duplicate']);

    // ─── Corps & Récupération ────────────────────────────────
    Route::get('/body',                              [BodyController::class, 'today']);
    Route::get('/body/{date}',                       [BodyController::class, 'show']);
    Route::post('/body/{date}/metric',               [BodyController::class, 'upsertMetric']);
    Route::delete('/body/{date}/metric',             [BodyController::class, 'destroyMetric']);
    Route::post('/body/{date}/recovery',             [BodyController::class, 'upsertRecovery']);
    Route::delete('/body/{date}/recovery',           [BodyController::class, 'destroyRecovery']);

    // ─── Withings ────────────────────────────────────────────
    Route::get('/withings',               [WithingsController::class, 'index']);
    Route::get('/withings/redirect',      [WithingsController::class, 'redirect']);
    Route::get('/withings/callback',      [WithingsController::class, 'callback']);
    Route::post('/withings/sync',         [WithingsController::class, 'sync']);
    Route::delete('/withings/disconnect', [WithingsController::class, 'disconnect']);

    // ─── Habitudes ───────────────────────────────────────────
    // Les routes fixes avant les routes paramétrées pour éviter les conflits
    Route::post('/habits/log/check-all',             [HabitController::class, 'checkAll']);
    Route::post('/habits/log/uncheck-all',           [HabitController::class, 'uncheckAll']);
    Route::get('/habits',                            [HabitController::class, 'today']);
    Route::get('/habits/{date}',                     [HabitController::class, 'show'])->where('date', '\d{4}-\d{2}-\d{2}');
    Route::post('/habits',                           [HabitController::class, 'store']);
    Route::put('/habits/{habit}',                    [HabitController::class, 'update']);
    Route::delete('/habits/{habit}',                 [HabitController::class, 'destroy']);
    Route::post('/habits/{habit}/active',            [HabitController::class, 'toggleActive']);
    Route::post('/habits/{habit}/log',               [HabitController::class, 'toggleLog']);
});

// ─── Withings Webhook ──────────────────────────────────────
// Pas de middleware 'auth' : Withings appelle cette route sans session.
// Sécurisé via le secret en query param vérifié dans le controller.
Route::post('/withings/webhook', [WithingsWebhookController::class, 'handle']);

// ─── Auth ──────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/register', [AuthController::class, 'register']);
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth');
