<?php

namespace App\Policies;

use App\Enums\WorkoutSessionStatus;
use App\Models\User;
use App\Models\WorkoutSession;
use App\Repositories\WorkoutSession\WorkoutSessionRepositoryInterface;
use Illuminate\Auth\Access\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class WorkoutSessionPolicy
{
    public function __construct(private readonly WorkoutSessionRepositoryInterface $sessions) {}

    public function create(User $user): Response
    {
        return $this->sessions->hasInProgressFor($user)
            ? Response::denyWithStatus(HttpResponse::HTTP_CONFLICT, 'You already have a workout session in progress.')
            : Response::allow();
    }

    public function view(User $user, WorkoutSession $session): bool
    {
        return $session->user_id === $user->id;
    }

    public function update(User $user, WorkoutSession $session): Response
    {
        if ($session->user_id !== $user->id) {
            return Response::deny();
        }

        return $session->status === WorkoutSessionStatus::InProgress
            ? Response::allow()
            : Response::denyWithStatus(HttpResponse::HTTP_CONFLICT, 'This workout session is no longer in progress.');
    }

    public function pause(User $user, WorkoutSession $session): Response
    {
        $update = $this->update($user, $session);

        if ($update->denied() || $session->paused_at === null) {
            return $update;
        }

        return Response::denyWithStatus(HttpResponse::HTTP_CONFLICT, 'This workout session is already paused.');
    }

    public function resume(User $user, WorkoutSession $session): Response
    {
        $update = $this->update($user, $session);

        if ($update->denied() || $session->paused_at !== null) {
            return $update;
        }

        return Response::denyWithStatus(HttpResponse::HTTP_CONFLICT, 'This workout session is not paused.');
    }
}
