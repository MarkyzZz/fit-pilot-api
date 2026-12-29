<?php

namespace App\Actions\Workout;

use App\Data\Workout\WorkoutData;
use App\Models\Workout;
use Illuminate\Support\Facades\DB;

class UpdateWorkoutAction
{
    public function handle(Workout $workout, WorkoutData $data): Workout
    {
        return DB::transaction(static function () use ($workout, $data): Workout {
            $workout->update([
                'name' => $data->name,
                'notes' => $data->notes,
            ]);

            $workout->workoutExercises()->delete();
            $workout->workoutExercises()->createMany($data->positionedExercises());

            return $workout;
        });
    }
}
