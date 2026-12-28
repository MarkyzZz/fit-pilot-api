<?php

namespace App\Data\Workout;

readonly class CreateWorkoutExerciseData
{
    public function __construct(
        public int $exerciseId,
        public int $sets,
        public int $reps,
        public ?int $restSeconds = null,
    ) {}

    /**
     * @param  array{exercise_id: int, sets: int, reps: int, rest_seconds?: int|null}  $exercise
     */
    public static function fromArray(array $exercise): self
    {
        return new self(
            exerciseId: $exercise['exercise_id'],
            sets: $exercise['sets'],
            reps: $exercise['reps'],
            restSeconds: $exercise['rest_seconds'] ?? null,
        );
    }

    /**
     * @return array{exercise_id: int, sets: int, reps: int, rest_seconds: int|null}
     */
    public function toArray(): array
    {
        return [
            'exercise_id' => $this->exerciseId,
            'sets' => $this->sets,
            'reps' => $this->reps,
            'rest_seconds' => $this->restSeconds,
        ];
    }
}
