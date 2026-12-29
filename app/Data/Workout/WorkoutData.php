<?php

namespace App\Data\Workout;

readonly class WorkoutData
{
    /**
     * @param  list<WorkoutExerciseData>  $exercises
     */
    public function __construct(
        public string $name,
        public ?string $notes,
        public array $exercises,
    ) {}

    /**
     * @return list<array{exercise_id: int, sets: int, reps: int, rest_seconds: int|null, position: int}>
     */
    public function positionedExercises(): array
    {
        return collect($this->exercises)
            ->values()
            ->map(static fn (WorkoutExerciseData $exercise, int $index): array => [
                ...$exercise->toArray(),
                'position' => $index + 1,
            ])
            ->all();
    }
}
