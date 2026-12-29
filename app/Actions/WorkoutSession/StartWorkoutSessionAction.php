<?php

namespace App\Actions\WorkoutSession;

use App\Enums\WorkoutSessionStatus;
use App\Models\User;
use App\Models\Workout;
use App\Models\WorkoutExercise;
use App\Models\WorkoutSession;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class StartWorkoutSessionAction
{
    public function handle(User $user, Workout $workout): WorkoutSession
    {
        try {
            return $this->start($user, $workout);
        } catch (UniqueConstraintViolationException $exception) {
            throw new ConflictHttpException('You already have a workout session in progress.', $exception);
        }
    }

    private function start(User $user, Workout $workout): WorkoutSession
    {
        return DB::transaction(static function () use ($user, $workout): WorkoutSession {
            $session = $user->workoutSessions()->create([
                'workout_id' => $workout->id,
                'name' => $workout->name,
                'status' => WorkoutSessionStatus::InProgress,
                'started_at' => now(),
            ]);

            $session->sets()->createMany($workout->workoutExercises
                ->flatMap(static fn (WorkoutExercise $workoutExercise) => collect(range(1, $workoutExercise->sets))
                    ->map(static fn (int $setNumber): array => [
                        'exercise_id' => $workoutExercise->exercise_id,
                        'position' => $workoutExercise->position,
                        'set_number' => $setNumber,
                        'planned_reps' => $workoutExercise->reps,
                    ]))
                ->all());

            return $session;
        });
    }
}
