<?php

namespace App\Actions\WorkoutSession;

use App\Enums\WorkoutSessionStatus;
use App\Models\WorkoutSession;

class CloseWorkoutSessionAction
{
    public function __construct(private readonly ResumeWorkoutSessionAction $resumeWorkoutSession) {}

    public function handle(WorkoutSession $session, WorkoutSessionStatus $status): WorkoutSession
    {
        $session->update([
            'status' => $status,
            'finished_at' => now(),
            'paused_at' => null,
            'paused_seconds' => $this->resumeWorkoutSession->totalPausedSeconds($session),
        ]);

        return $session;
    }
}
