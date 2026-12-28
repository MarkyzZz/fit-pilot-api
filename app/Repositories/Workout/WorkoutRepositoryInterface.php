<?php

namespace App\Repositories\Workout;

use App\Models\Workout;

interface WorkoutRepositoryInterface
{
    public function withExercises(Workout $workout): Workout;
}
