<?php

namespace App\Http\Controllers;

use App\Actions\Workout\CreateWorkoutAction;
use App\Http\Requests\StoreWorkoutRequest;
use App\Http\Resources\WorkoutResource;
use App\Repositories\Workout\WorkoutRepositoryInterface;
use Illuminate\Http\JsonResponse;

class StoreWorkoutController extends Controller
{
    public function __construct(
        private readonly CreateWorkoutAction $createWorkout,
        private readonly WorkoutRepositoryInterface $workouts,
    ) {}

    /**
     * Create a workout with its exercises. Positions follow the order of the exercises array.
     */
    public function __invoke(StoreWorkoutRequest $request): JsonResponse
    {
        $workout = $this->createWorkout->handle($request->user(), $request->toData());

        return WorkoutResource::make($this->workouts->withExercises($workout))
            ->response()
            ->setStatusCode(JsonResponse::HTTP_CREATED);
    }
}
