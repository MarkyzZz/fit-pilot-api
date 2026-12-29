<?php

namespace Feature;

use App\Models\Exercise;
use App\Models\User;
use App\Models\Workout;
use App\Models\WorkoutExercise;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DeleteWorkoutTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function guest_cannot_delete_a_workout(): void
    {
        $workout = Workout::factory()->for(User::factory())->create();

        $this->deleteJson(route('workouts.destroy', $workout))->assertUnauthorized();

        $this->assertModelExists($workout);
    }

    #[Test]
    public function owner_can_delete_their_workout(): void
    {
        $workout = Workout::factory()->for(User::factory())->create();
        $workoutExercise = WorkoutExercise::factory()->for($workout)->for(Exercise::factory())->create();

        $this->actingAs($workout->user)
            ->deleteJson(route('workouts.destroy', $workout))
            ->assertNoContent();

        $this->assertModelMissing($workout);
        $this->assertModelMissing($workoutExercise);
    }

    #[Test]
    public function other_users_cannot_delete_the_workout(): void
    {
        $workout = Workout::factory()->for(User::factory())->create();

        $this->actingAs(User::factory()->create())
            ->deleteJson(route('workouts.destroy', $workout))
            ->assertForbidden();

        $this->assertModelExists($workout);
    }

    #[Test]
    public function missing_workout_returns_not_found(): void
    {
        $this->actingAs(User::factory()->create())
            ->deleteJson(route('workouts.destroy', 999))
            ->assertNotFound();
    }

    #[Test]
    public function deleted_workout_is_no_longer_listed(): void
    {
        $user = User::factory()->create();
        $deletedWorkout = Workout::factory()->for($user)->create();
        $keptWorkout = Workout::factory()->for($user)->create();

        $this->actingAs($user)->deleteJson(route('workouts.destroy', $deletedWorkout))->assertNoContent();

        $this->actingAs($user)
            ->getJson(route('workouts.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $keptWorkout->id);
    }
}
