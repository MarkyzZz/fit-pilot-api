<?php

namespace App\Data\WorkoutSession;

readonly class WorkoutSessionSetData
{
    public function __construct(
        public ?int $actualReps,
        public ?float $weight,
        public bool $completed,
    ) {}
}
