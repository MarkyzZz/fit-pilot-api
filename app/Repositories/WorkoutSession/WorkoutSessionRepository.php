<?php

namespace App\Repositories\WorkoutSession;

use App\Enums\WorkoutSessionStatus;
use App\Models\User;
use App\Models\WorkoutSession;
use App\Models\WorkoutSessionSet;

class WorkoutSessionRepository implements WorkoutSessionRepositoryInterface
{
    public function withSets(WorkoutSession $session): WorkoutSession
    {
        return $session->load('sets.exercise');
    }

    public function hasInProgressFor(User $user): bool
    {
        return WorkoutSession::query()
            ->whereBelongsTo($user)
            ->where('status', WorkoutSessionStatus::InProgress)
            ->exists();
    }

    public function inProgressFor(User $user): ?WorkoutSession
    {
        return WorkoutSession::query()
            ->whereBelongsTo($user)
            ->where('status', WorkoutSessionStatus::InProgress)
            ->with('sets.exercise')
            ->first();
    }

    public function lastSetAt(WorkoutSession $session, int $position): WorkoutSessionSet
    {
        return $session->sets()
            ->reorder()
            ->where('position', $position)
            ->latest('set_number')
            ->firstOrFail();
    }
}
