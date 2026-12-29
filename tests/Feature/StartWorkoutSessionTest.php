<?php

namespace Feature;

use App\Enums\WorkoutSessionStatus;
use App\Models\Exercise;
use App\Models\User;
use App\Models\Workout;
use App\Models\WorkoutExercise;
use App\Models\WorkoutSession;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class StartWorkoutSessionTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function guest_cannot_start_a_session(): void
    {
        $workout = Workout::factory()->for(User::factory())->create();

        $this->postJson(route('workouts.sessions.store', $workout))->assertUnauthorized();
    }

    #[Test]
    public function it_returns_the_started_session_structure(): void
    {
        $workout = Workout::factory()->for(User::factory())->create();
        WorkoutExercise::factory()->for($workout)->for(Exercise::factory())->create();

        $this->actingAs($workout->user)
            ->postJson(route('workouts.sessions.store', $workout))
            ->assertCreated()
            ->assertJsonStructure(['data' => [
                'id',
                'workoutId',
                'name',
                'status',
                'startedAt',
                'finishedAt',
                'pausedAt',
                'pausedSeconds',
                'createdAt',
                'updatedAt',
                'exercises' => ['*' => [
                    'position',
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
                    'sets' => ['*' => [
                        'id',
                        'setNumber',
                        'plannedReps',
                        'actualReps',
                        'weight',
                        'completedAt',
                    ]],
                ]],
            ]]);
    }

    #[Test]
    public function it_copies_the_planned_sets_from_the_workout(): void
    {
        $workout = Workout::factory()->for(User::factory())->create(['name' => 'Leg day']);
        $squat = Exercise::factory()->create();
        $lunge = Exercise::factory()->create();
        WorkoutExercise::factory()->for($workout)->for($lunge)->create(['position' => 2, 'sets' => 2, 'reps' => 12]);
        WorkoutExercise::factory()->for($workout)->for($squat)->create(['position' => 1, 'sets' => 3, 'reps' => 5]);

        $this->actingAs($workout->user)
            ->postJson(route('workouts.sessions.store', $workout))
            ->assertCreated()
            ->assertJsonPath('data.workoutId', $workout->id)
            ->assertJsonPath('data.name', 'Leg day')
            ->assertJsonPath('data.status', WorkoutSessionStatus::InProgress->value)
            ->assertJsonPath('data.finishedAt', null)
            ->assertJsonCount(2, 'data.exercises')
            ->assertJsonPath('data.exercises.0.position', 1)
            ->assertJsonPath('data.exercises.0.exercise.id', $squat->id)
            ->assertJsonCount(3, 'data.exercises.0.sets')
            ->assertJsonPath('data.exercises.0.sets.2.setNumber', 3)
            ->assertJsonPath('data.exercises.0.sets.2.plannedReps', 5)
            ->assertJsonPath('data.exercises.0.sets.2.actualReps', null)
            ->assertJsonPath('data.exercises.1.position', 2)
            ->assertJsonPath('data.exercises.1.exercise.id', $lunge->id)
            ->assertJsonCount(2, 'data.exercises.1.sets')
            ->assertJsonPath('data.exercises.1.sets.0.plannedReps', 12);

        $this->assertDatabaseCount('workout_session_sets', 5);
    }

    #[Test]
    public function user_cannot_start_a_second_session_while_one_is_in_progress(): void
    {
        $workout = Workout::factory()->for(User::factory())->create();
        WorkoutSession::factory()->for($workout->user)->create();

        $this->actingAs($workout->user)
            ->postJson(route('workouts.sessions.store', $workout))
            ->assertConflict();

        $this->assertDatabaseCount('workout_sessions', 1);
    }

    #[Test]
    public function database_allows_only_one_in_progress_session_per_user(): void
    {
        $user = User::factory()->create();
        WorkoutSession::factory()->for($user)->create();

        $this->expectException(UniqueConstraintViolationException::class);

        WorkoutSession::factory()->for($user)->create();
    }

    #[Test]
    public function user_can_start_a_session_after_finishing_the_previous_one(): void
    {
        $workout = Workout::factory()->for(User::factory())->create();
        WorkoutSession::factory()->for($workout->user)->completed()->create();
        WorkoutSession::factory()->for($workout->user)->cancelled()->create();

        $this->actingAs($workout->user)
            ->postJson(route('workouts.sessions.store', $workout))
            ->assertCreated();
    }

    #[Test]
    public function other_users_cannot_start_a_session_from_the_workout(): void
    {
        $workout = Workout::factory()->for(User::factory())->create();

        $this->actingAs(User::factory()->create())
            ->postJson(route('workouts.sessions.store', $workout))
            ->assertForbidden();

        $this->assertDatabaseEmpty('workout_sessions');
    }
}
