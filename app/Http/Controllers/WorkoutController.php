<?php

namespace App\Http\Controllers;

use App\Actions\Workout\CreateWorkoutAction;
use App\Actions\Workout\DeleteWorkoutAction;
use App\Enums\PerPage;
use App\Http\Requests\ListWorkoutsRequest;
use App\Http\Requests\StoreWorkoutRequest;
use App\Http\Resources\WorkoutResource;
use App\Models\Workout;
use App\Repositories\Workout\WorkoutRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class WorkoutController extends Controller
{
    public function __construct(private readonly WorkoutRepositoryInterface $workouts) {}

    public function index(ListWorkoutsRequest $request): AnonymousResourceCollection
    {
        return WorkoutResource::collection($this->workouts->paginateForUser(
            $request->user(),
            $request->enum('per_page', PerPage::class) ?? PerPage::default(),
        ));
    }

    public function store(StoreWorkoutRequest $request, CreateWorkoutAction $createWorkout): JsonResponse
    {
        $workout = $createWorkout->handle($request->user(), $request->toData());

        return WorkoutResource::make($this->workouts->withExercises($workout))
            ->response()
            ->setStatusCode(JsonResponse::HTTP_CREATED);
    }

    public function show(Workout $workout): WorkoutResource
    {
        return WorkoutResource::make($this->workouts->withExercises($workout));
    }

    public function destroy(Workout $workout, DeleteWorkoutAction $deleteWorkout): Response
    {
        $deleteWorkout->handle($workout);

        return response()->noContent();
    }
}
