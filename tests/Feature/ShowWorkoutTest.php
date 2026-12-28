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
    public function it_returns_the_workout_structure(): void
    {
        $workout = Workout::factory()->for(User::factory())->create();
        WorkoutExercise::factory()->for($workout)->for(Exercise::factory())->create();

        $this->actingAs($workout->user)
            ->getJson(route('workouts.show', $workout))
            ->assertOk()
            ->assertJsonStructure(['data' => [
                'id',
                'name',
                'notes',
                'muscleGroups',
                'secondaryMuscleGroups',
                'createdAt',
                'updatedAt',
                'exercises' => ['*' => [
                    'id',
                    'position',
                    'sets',
                    'reps',
                    'restSeconds',
                    'exercise' => [
                        'id',
                        'name',
                        'force',
                        'level',
                        'mechanic',
                        'equipment',
                        'category',
                        'primaryMuscles',
                        'secondaryMuscles',
                        'instructions',
                    ],
                ]],
            ]]);
    }

    #[Test]
    public function owner_can_view_their_workout(): void
    {
        $workout = Workout::factory()->for(User::factory())->create(['name' => 'Leg day', 'notes' => 'Go heavy']);
        $exercise = Exercise::factory()->create();
        WorkoutExercise::factory()->for($workout)->for($exercise)->create([
            'position' => 1,
            'sets' => 4,
            'reps' => 8,
            'rest_seconds' => 90,
        ]);

        $this->actingAs($workout->user)
            ->getJson(route('workouts.show', $workout))
            ->assertOk()
            ->assertJsonPath('data.id', $workout->id)
            ->assertJsonPath('data.name', 'Leg day')
            ->assertJsonPath('data.notes', 'Go heavy')
            ->assertJsonCount(1, 'data.exercises')
            ->assertJsonPath('data.exercises.0.position', 1)
            ->assertJsonPath('data.exercises.0.sets', 4)
            ->assertJsonPath('data.exercises.0.reps', 8)
            ->assertJsonPath('data.exercises.0.restSeconds', 90)
            ->assertJsonPath('data.exercises.0.exercise.id', $exercise->id)
            ->assertJsonPath('data.exercises.0.exercise.name', $exercise->name);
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
