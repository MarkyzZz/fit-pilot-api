<?php

namespace App\Actions\WorkoutSession;

use App\Data\WorkoutSession\WorkoutSessionSetData;
use App\Models\WorkoutSessionSet;

class UpdateWorkoutSessionSetAction
{
    public function handle(WorkoutSessionSet $set, WorkoutSessionSetData $data): WorkoutSessionSet
    {
        $set->update([
            'actual_reps' => $data->actualReps,
            'weight' => $data->weight,
            'completed_at' => $data->completed ? ($set->completed_at ?? now()) : null,
        ]);

        return $set;
    }
}
