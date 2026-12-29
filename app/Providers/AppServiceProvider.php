<?php

namespace App\Providers;

use App\Repositories\Exercise\ExerciseRepository;
use App\Repositories\Exercise\ExerciseRepositoryInterface;
use App\Repositories\MuscleGroup\MuscleGroupRepository;
use App\Repositories\MuscleGroup\MuscleGroupRepositoryInterface;
use App\Repositories\Workout\WorkoutRepository;
use App\Repositories\Workout\WorkoutRepositoryInterface;
use App\Repositories\WorkoutSession\WorkoutSessionRepository;
use App\Repositories\WorkoutSession\WorkoutSessionRepositoryInterface;
use Illuminate\Support\ServiceProvider;
use Laravel\Telescope\TelescopeServiceProvider as LaravelsTelescopeProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        ExerciseRepositoryInterface::class => ExerciseRepository::class,
        MuscleGroupRepositoryInterface::class => MuscleGroupRepository::class,
        WorkoutRepositoryInterface::class => WorkoutRepository::class,
        WorkoutSessionRepositoryInterface::class => WorkoutSessionRepository::class,
    ];

    public function register(): void
    {
        if ($this->app->environment('local') && class_exists(LaravelsTelescopeProvider::class)) {
            $this->app->register(LaravelsTelescopeProvider::class);
            $this->app->register(TelescopeServiceProvider::class);
        }
    }

    public function boot(): void {}
}
