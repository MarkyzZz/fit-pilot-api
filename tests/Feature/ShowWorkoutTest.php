<?php

namespace Feature;

use App\Models\Exercise;
use App\Models\User;
use App\Models\Workout;
use App\Models\WorkoutExercise;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ShowWorkoutTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function guest_cannot_view_a_workout(): void
    {
        $workout = Workout::factory()->for(User::factory())->create();

        $this->getJson(route('workouts.show', $workout))->assertUnauthorized();
    }

    #[Test]
    public function owner_can_view_their_workout(): void
    {
        $workout = Workout::factory()->for(User::factory())->create();
        WorkoutExercise::factory()->for($workout)->for(Exercise::factory())->create();

        $this->actingAs($workout->user)
            ->getJson(route('workouts.show', $workout))
            ->assertOk()
            ->assertJsonPath('data.id', $workout->id)
            ->assertJsonCount(1, 'data.exercises')
            ->assertJsonStructure(['data' => ['exercises' => ['*' => ['position', 'sets', 'reps', 'restSeconds', 'exercise' => ['id', 'name']]]]]);
    }

    #[Test]
    public function other_users_cannot_view_the_workout(): void
    {
        $workout = Workout::factory()->for(User::factory())->create();

        $this->actingAs(User::factory()->create())
            ->getJson(route('workouts.show', $workout))
            ->assertForbidden();
    }

    #[Test]
    public function missing_workout_returns_not_found(): void
    {
        $this->actingAs(User::factory()->create())
            ->getJson(route('workouts.show', 999))
            ->assertNotFound();
    }
}
