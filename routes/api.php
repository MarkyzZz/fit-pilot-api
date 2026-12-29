<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResendVerificationController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\ExerciseRecommendationController;
use App\Http\Controllers\ExerciseSearchController;
use App\Http\Controllers\MuscleGroupController;
use App\Http\Controllers\WorkoutController;
use App\Http\Controllers\WorkoutSessionController;
use App\Http\Controllers\WorkoutSessionSetController;
use App\Models\WorkoutSession;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

Route::prefix('auth')->name('auth.')->group(function () {
    Route::post('login', LoginController::class)->name('login');
    Route::post('register', RegisterController::class)->name('register');
});

Route::get('/email/verify/{id}/{hash}', VerifyEmailController::class)
    ->middleware('signed')
    ->name('user.verify');

/*
|--------------------------------------------------------------------------
| Protected Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->group(function () {

    Route::prefix('auth')->name('auth.')->group(function () {
        Route::post('logout', LogoutController::class)->name('logout');
        Route::post('email/resend', ResendVerificationController::class)->middleware('throttle:3,5')->name('email.resend');
    });

    Route::get('whoami', AuthController::class)->name('whoami');

    /*
    |--------------------------------------------------------------------------
    | Exercises
    |--------------------------------------------------------------------------
    */
    Route::get('exercises', ExerciseSearchController::class)
        ->name('exercises.search');

    Route::get('exercises/recommendations', ExerciseRecommendationController::class)
        ->name('exercises.recommendations');

    /*
    |--------------------------------------------------------------------------
    | Muscle groups
    |--------------------------------------------------------------------------
    */
    Route::get('muscle-groups', MuscleGroupController::class)
        ->name('muscle-groups.index');

    /*
    |--------------------------------------------------------------------------
    | Workouts
    |--------------------------------------------------------------------------
    */
    Route::apiResource('workouts', WorkoutController::class)
        ->only(['index', 'store', 'show', 'update', 'destroy'])
        ->middlewareFor('show', 'can:view,workout')
        ->middlewareFor('update', 'can:update,workout')
        ->middlewareFor('destroy', 'can:delete,workout');

    /*
    |--------------------------------------------------------------------------
    | Workout sessions
    |--------------------------------------------------------------------------
    */
    Route::post('workouts/{workout}/sessions', [WorkoutSessionController::class, 'store'])
        ->middleware(['can:view,workout', 'can:create,'.WorkoutSession::class])
        ->name('workouts.sessions.store');

    Route::get('workout-sessions/active', [WorkoutSessionController::class, 'active'])
        ->name('workout-sessions.active');

    Route::prefix('workout-sessions/{workoutSession}')->name('workout-sessions.')->group(function () {
        Route::get('/', [WorkoutSessionController::class, 'show'])
            ->middleware('can:view,workoutSession')
            ->name('show');

        Route::post('pause', [WorkoutSessionController::class, 'pause'])
            ->middleware('can:pause,workoutSession')
            ->name('pause');
        Route::post('resume', [WorkoutSessionController::class, 'resume'])
            ->middleware('can:resume,workoutSession')
            ->name('resume');

        Route::middleware('can:update,workoutSession')->group(function () {
            Route::post('finish', [WorkoutSessionController::class, 'finish'])->name('finish');
            Route::post('cancel', [WorkoutSessionController::class, 'cancel'])->name('cancel');

            Route::post('sets', [WorkoutSessionSetController::class, 'store'])->name('sets.store');
            Route::patch('sets/{set}', [WorkoutSessionSetController::class, 'update'])
                ->scopeBindings()
                ->name('sets.update');
        });
    });

});
