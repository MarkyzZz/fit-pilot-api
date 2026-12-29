<?php

namespace App\Repositories\WorkoutSession;

use App\Models\User;
use App\Models\WorkoutSession;
use App\Models\WorkoutSessionSet;

interface WorkoutSessionRepositoryInterface
{
    public function withSets(WorkoutSession $session): WorkoutSession;

    public function hasInProgressFor(User $user): bool;

    public function lastSetAt(WorkoutSession $session, int $position): WorkoutSessionSet;
}
