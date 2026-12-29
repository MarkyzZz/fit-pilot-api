<?php

namespace App\Actions\WorkoutSession;

use App\Models\WorkoutSession;

class ResumeWorkoutSessionAction
{
    public function handle(WorkoutSession $session): WorkoutSession
    {
        $session->update([
            'paused_at' => null,
            'paused_seconds' => $this->totalPausedSeconds($session),
        ]);

        return $session;
    }

    public function totalPausedSeconds(WorkoutSession $session): int
    {
        return $session->paused_seconds + (int) ($session->paused_at?->diffInSeconds(now()) ?? 0);
    }
}
