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
}
