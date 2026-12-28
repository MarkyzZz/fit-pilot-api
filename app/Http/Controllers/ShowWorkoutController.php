<?php

namespace App\Http\Controllers;

use App\Http\Resources\WorkoutResource;
use App\Models\Workout;
use App\Repositories\Workout\WorkoutRepositoryInterface;

class ShowWorkoutController extends Controller
{
    public function __construct(private readonly WorkoutRepositoryInterface $workouts) {}

    public function __invoke(Workout $workout): WorkoutResource
    {
        return WorkoutResource::make($this->workouts->withExercises($workout));
    }
}
