<?php

namespace App\Http\Controllers;

use App\Http\Resources\WorkoutResource;
use App\Models\Workout;
use App\Repositories\Workout\WorkoutRepositoryInterface;

class ShowWorkoutController extends Controller
{
    public function __construct(private readonly WorkoutRepositoryInterface $workouts) {}

    /**
     * Return one of the user's workouts. Access is checked by WorkoutPolicy on the route.
     */
    public function __invoke(Workout $workout): WorkoutResource
    {
        return WorkoutResource::make($this->workouts->withExercises($workout));
    }
}
