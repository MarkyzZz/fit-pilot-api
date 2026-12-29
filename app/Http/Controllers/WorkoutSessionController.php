<?php

namespace App\Http\Controllers;

use App\Actions\WorkoutSession\CloseWorkoutSessionAction;
use App\Actions\WorkoutSession\ResumeWorkoutSessionAction;
use App\Actions\WorkoutSession\StartWorkoutSessionAction;
use App\Enums\WorkoutSessionStatus;
use App\Http\Resources\WorkoutSessionResource;
use App\Models\Workout;
use App\Models\WorkoutSession;
use App\Repositories\WorkoutSession\WorkoutSessionRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WorkoutSessionController extends Controller
{
    public function __construct(private readonly WorkoutSessionRepositoryInterface $sessions) {}

    public function store(Request $request, Workout $workout, StartWorkoutSessionAction $startWorkoutSession): JsonResponse
    {
        $session = $startWorkoutSession->handle($request->user(), $workout);

        return WorkoutSessionResource::make($this->sessions->withSets($session))
            ->response()
            ->setStatusCode(JsonResponse::HTTP_CREATED);
    }

    public function active(Request $request): JsonResponse|WorkoutSessionResource
    {
        $session = $this->sessions->inProgressFor($request->user());

        return $session ? WorkoutSessionResource::make($session) : response()->json(['data' => null]);
    }

    public function show(WorkoutSession $workoutSession): WorkoutSessionResource
    {
        return WorkoutSessionResource::make($this->sessions->withSets($workoutSession));
    }

    public function pause(WorkoutSession $workoutSession): WorkoutSessionResource
    {
        $workoutSession->update(['paused_at' => now()]);

        return WorkoutSessionResource::make($this->sessions->withSets($workoutSession));
    }

    public function resume(
        WorkoutSession $workoutSession,
        ResumeWorkoutSessionAction $resumeWorkoutSession,
    ): WorkoutSessionResource {
        return WorkoutSessionResource::make($this->sessions->withSets($resumeWorkoutSession->handle($workoutSession)));
    }

    public function finish(
        WorkoutSession $workoutSession,
        CloseWorkoutSessionAction $closeWorkoutSession,
    ): WorkoutSessionResource {
        $closeWorkoutSession->handle($workoutSession, WorkoutSessionStatus::Completed);

        return WorkoutSessionResource::make($this->sessions->withSets($workoutSession));
    }

    public function cancel(
        WorkoutSession $workoutSession,
        CloseWorkoutSessionAction $closeWorkoutSession,
    ): WorkoutSessionResource {
        $closeWorkoutSession->handle($workoutSession, WorkoutSessionStatus::Cancelled);

        return WorkoutSessionResource::make($this->sessions->withSets($workoutSession));
    }
}
