<?php

namespace Database\Factories;

use App\Models\WorkoutSessionSet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkoutSessionSet>
 */
class WorkoutSessionSetFactory extends Factory
{
    protected $model = WorkoutSessionSet::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'position' => 1,
            'set_number' => 1,
            'planned_reps' => 10,
            'actual_reps' => null,
            'weight' => null,
            'completed_at' => null,
        ];
    }
}
