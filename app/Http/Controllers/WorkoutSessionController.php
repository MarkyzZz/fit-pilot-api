<?php

namespace App\Http\Controllers;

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

    public function show(WorkoutSession $workoutSession): WorkoutSessionResource
    {
        return WorkoutSessionResource::make($this->sessions->withSets($workoutSession));
    }

    public function finish(WorkoutSession $workoutSession): WorkoutSessionResource
    {
        return $this->close($workoutSession, WorkoutSessionStatus::Completed);
    }

    public function cancel(WorkoutSession $workoutSession): WorkoutSessionResource
    {
        return $this->close($workoutSession, WorkoutSessionStatus::Cancelled);
    }

    private function close(WorkoutSession $workoutSession, WorkoutSessionStatus $status): WorkoutSessionResource
    {
        $workoutSession->update([
            'status' => $status,
            'finished_at' => now(),
        ]);

        return WorkoutSessionResource::make($this->sessions->withSets($workoutSession));
    }
}
