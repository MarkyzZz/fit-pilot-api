<?php

namespace App\Repositories\Workout;

use App\Models\Workout;

class WorkoutRepository implements WorkoutRepositoryInterface
{
    public function withExercises(Workout $workout): Workout
    {
        return $workout->load(['workoutExercises.exercise', 'exercises.muscleGroups']);
    }
}
