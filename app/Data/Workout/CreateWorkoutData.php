<?php

namespace App\Data\Workout;

readonly class CreateWorkoutData
{
    /**
     * @param  list<CreateWorkoutExerciseData>  $exercises
     */
    public function __construct(
        public string $name,
        public ?string $notes,
        public array $exercises,
    ) {}
}
