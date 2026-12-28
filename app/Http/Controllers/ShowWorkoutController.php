<?php

namespace App\Http\Controllers;

use App\Http\Resources\WorkoutResource;
use App\Models\Workout;

class ShowWorkoutController extends Controller
{
    /**
     * Return one of the user's workouts. Access is checked by WorkoutPolicy on the route.
     */
    public function __invoke(Workout $workout): WorkoutResource
    {
        return WorkoutResource::make($workout->load('workoutExercises.exercise'));
    }
}
