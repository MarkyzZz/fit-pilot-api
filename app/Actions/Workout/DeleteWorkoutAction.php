<?php

namespace App\Actions\Workout;

use App\Models\Workout;

class DeleteWorkoutAction
{
    public function handle(Workout $workout): void
    {
        $workout->delete();
    }
}
