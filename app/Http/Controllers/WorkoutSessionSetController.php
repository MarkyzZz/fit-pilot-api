<?php

namespace App\Http\Controllers;

use App\Actions\WorkoutSession\AddWorkoutSessionSetAction;
use App\Actions\WorkoutSession\UpdateWorkoutSessionSetAction;
use App\Http\Requests\AddWorkoutSessionSetRequest;
use App\Http\Requests\UpdateWorkoutSessionSetRequest;
use App\Http\Resources\WorkoutSessionSetResource;
use App\Models\WorkoutSession;
use App\Models\WorkoutSessionSet;
use Illuminate\Http\JsonResponse;

class WorkoutSessionSetController extends Controller
{
    public function store(
        AddWorkoutSessionSetRequest $request,
        WorkoutSession $workoutSession,
        AddWorkoutSessionSetAction $addWorkoutSessionSet,
    ): JsonResponse {
        $set = $addWorkoutSessionSet->handle($workoutSession, $request->integer('position'));

        return WorkoutSessionSetResource::make($set)
            ->response()
            ->setStatusCode(JsonResponse::HTTP_CREATED);
    }

    public function update(
        UpdateWorkoutSessionSetRequest $request,
        WorkoutSession $workoutSession,
        WorkoutSessionSet $set,
        UpdateWorkoutSessionSetAction $updateWorkoutSessionSet,
    ): WorkoutSessionSetResource {
        return WorkoutSessionSetResource::make($updateWorkoutSessionSet->handle($set, $request->toData()));
    }
}
