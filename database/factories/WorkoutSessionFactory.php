<?php

namespace Database\Factories;

use App\Enums\WorkoutSessionStatus;
use App\Models\WorkoutSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkoutSession>
 */
class WorkoutSessionFactory extends Factory
{
    protected $model = WorkoutSession::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'status' => WorkoutSessionStatus::InProgress,
            'started_at' => now(),
            'finished_at' => null,
            'paused_at' => null,
            'paused_seconds' => 0,
        ];
    }

    public function paused(): static
    {
        return $this->state(fn (): array => [
            'paused_at' => now(),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (): array => [
            'status' => WorkoutSessionStatus::Completed,
            'finished_at' => now(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (): array => [
            'status' => WorkoutSessionStatus::Cancelled,
            'finished_at' => now(),
        ]);
    }
}
