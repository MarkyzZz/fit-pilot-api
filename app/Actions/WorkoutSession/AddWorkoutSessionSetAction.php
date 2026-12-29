<?php

namespace App\Actions\WorkoutSession;

use App\Models\WorkoutSession;
use App\Models\WorkoutSessionSet;
use App\Repositories\WorkoutSession\WorkoutSessionRepositoryInterface;

class AddWorkoutSessionSetAction
{
    public function __construct(private readonly WorkoutSessionRepositoryInterface $sessions) {}

    public function handle(WorkoutSession $session, int $position): WorkoutSessionSet
    {
        $lastSet = $this->sessions->lastSetAt($session, $position);

        return $session->sets()->create([
            'exercise_id' => $lastSet->exercise_id,
            'position' => $position,
            'set_number' => $lastSet->set_number + 1,
            'planned_reps' => $lastSet->planned_reps,
        ]);
    }
}
