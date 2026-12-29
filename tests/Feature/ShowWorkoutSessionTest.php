<?php

namespace Feature;

use App\Models\Exercise;
use App\Models\User;
use App\Models\WorkoutSession;
use App\Models\WorkoutSessionSet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ShowWorkoutSessionTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function guest_cannot_view_a_session(): void
    {
        $session = WorkoutSession::factory()->for(User::factory())->create();

        $this->getJson(route('workout-sessions.show', $session))->assertUnauthorized();
    }

    #[Test]
    public function it_returns_the_session_structure(): void
    {
        $session = WorkoutSession::factory()->for(User::factory())->create();
        WorkoutSessionSet::factory()->for($session)->for(Exercise::factory())->create();

        $this->actingAs($session->user)
            ->getJson(route('workout-sessions.show', $session))
            ->assertOk()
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
                    'exercise',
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
    public function owner_can_view_their_session_with_logged_sets(): void
    {
        $session = WorkoutSession::factory()->for(User::factory())->create(['name' => 'Push day']);
        $exercise = Exercise::factory()->create();
        WorkoutSessionSet::factory()->for($session)->for($exercise)->create([
            'set_number' => 2,
            'actual_reps' => 8,
            'weight' => 62.5,
            'completed_at' => now(),
        ]);
        WorkoutSessionSet::factory()->for($session)->for($exercise)->create(['set_number' => 1]);

        $this->actingAs($session->user)
            ->getJson(route('workout-sessions.show', $session))
            ->assertOk()
            ->assertJsonPath('data.id', $session->id)
            ->assertJsonPath('data.name', 'Push day')
            ->assertJsonCount(1, 'data.exercises')
            ->assertJsonPath('data.exercises.0.exercise.id', $exercise->id)
            ->assertJsonPath('data.exercises.0.sets.0.setNumber', 1)
            ->assertJsonPath('data.exercises.0.sets.0.completedAt', null)
            ->assertJsonPath('data.exercises.0.sets.1.setNumber', 2)
            ->assertJsonPath('data.exercises.0.sets.1.actualReps', 8)
            ->assertJsonPath('data.exercises.0.sets.1.weight', 62.5);
    }

    #[Test]
    public function other_users_cannot_view_the_session(): void
    {
        $session = WorkoutSession::factory()->for(User::factory())->create();

        $this->actingAs(User::factory()->create())
            ->getJson(route('workout-sessions.show', $session))
            ->assertForbidden();
    }

    #[Test]
    public function missing_session_returns_not_found(): void
    {
        $this->actingAs(User::factory()->create())
            ->getJson(route('workout-sessions.show', 999))
            ->assertNotFound();
    }
}
