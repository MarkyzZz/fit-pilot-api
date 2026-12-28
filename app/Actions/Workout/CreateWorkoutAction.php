<?php

namespace App\Actions\Workout;

use App\Data\Workout\CreateWorkoutData;
use App\Data\Workout\CreateWorkoutExerciseData;
use App\Models\User;
use App\Models\Workout;
use Illuminate\Support\Facades\DB;

class CreateWorkoutAction
{
    public function handle(User $user, CreateWorkoutData $data): Workout
    {
        return DB::transaction(static function () use ($user, $data): Workout {
            $workout = $user->workouts()->create([
                'name' => $data->name,
                'notes' => $data->notes,
            ]);

            $workout->workoutExercises()->createMany(
                collect($data->exercises)
                    ->values()
                    ->map(static fn (CreateWorkoutExerciseData $exercise, int $index): array => [
                        ...$exercise->toArray(),
                        'position' => $index + 1,
                    ])
                    ->all(),
            );

            return $workout;
        });
    }
}
