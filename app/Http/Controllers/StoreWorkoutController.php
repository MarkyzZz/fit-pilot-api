<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWorkoutRequest;
use App\Http\Resources\WorkoutResource;
use App\Models\Workout;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class StoreWorkoutController extends Controller
{
    /**
     * Create a workout with its exercises. Positions follow the order of the exercises array.
     */
    public function __invoke(StoreWorkoutRequest $request): JsonResponse
    {
        $workout = DB::transaction(static function () use ($request): Workout {
            $workout = $request->user()->workouts()->create($request->safe()->only(['name', 'notes']));

            $workout->workoutExercises()->createMany(
                collect($request->validated('exercises'))
                    ->values()
                    ->map(static fn (array $exercise, int $index): array => [...$exercise, 'position' => $index + 1])
                    ->all(),
            );

            return $workout;
        });

        return WorkoutResource::make($workout->load('workoutExercises.exercise'))
            ->response()
            ->setStatusCode(JsonResponse::HTTP_CREATED);
    }
}
