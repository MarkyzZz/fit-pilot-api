<?php

namespace Feature;

use App\Models\Exercise;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class StoreWorkoutTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function guest_cannot_create_a_workout(): void
    {
        $this->postJson(route('workouts.store'), [])->assertUnauthorized();
    }

    #[Test]
    public function it_creates_a_workout_with_exercises_in_order(): void
    {
        $user = User::factory()->create();
        [$first, $second] = Exercise::factory()->count(2)->create();

        $this->actingAs($user)
            ->postJson(route('workouts.store'), [
                'name' => 'Push day',
                'exercises' => [
                    ['exercise_id' => $first->id, 'sets' => 3, 'reps' => 10, 'rest_seconds' => 60],
                    ['exercise_id' => $second->id, 'sets' => 5, 'reps' => 5, 'rest_seconds' => 120],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Push day')
            ->assertJsonPath('data.exercises.0.exercise.id', $first->id)
            ->assertJsonPath('data.exercises.1.position', 2)
            ->assertJsonPath('data.exercises.1.restSeconds', 120);

        $this->assertDatabaseHas('workouts', ['user_id' => $user->id, 'name' => 'Push day']);
        $this->assertDatabaseHas('workout_exercises', ['exercise_id' => $first->id, 'position' => 1, 'sets' => 3]);
        $this->assertDatabaseHas('workout_exercises', ['exercise_id' => $second->id, 'position' => 2, 'reps' => 5]);
    }

    #[Test]
    public function it_returns_field_errors_for_invalid_input(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('workouts.store'), [
                'name' => '',
                'exercises' => [
                    ['exercise_id' => 999, 'sets' => 0, 'reps' => 10],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'exercises.0.exercise_id', 'exercises.0.sets']);
    }

    #[Test]
    public function a_workout_needs_at_least_one_exercise(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('workouts.store'), ['name' => 'Empty', 'exercises' => []])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('exercises');
    }
}
