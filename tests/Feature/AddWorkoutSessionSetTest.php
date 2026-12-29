<?php

namespace Feature;

use App\Models\Exercise;
use App\Models\User;
use App\Models\WorkoutSession;
use App\Models\WorkoutSessionSet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AddWorkoutSessionSetTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function guest_cannot_add_a_set(): void
    {
        $session = WorkoutSession::factory()->for(User::factory())->create();

        $this->postJson(route('workout-sessions.sets.store', $session), ['position' => 1])->assertUnauthorized();
    }

    #[Test]
    public function it_returns_the_added_set_structure(): void
    {
        $session = WorkoutSession::factory()->for(User::factory())->create();
        WorkoutSessionSet::factory()->for($session)->for(Exercise::factory())->create();

        $this->actingAs($session->user)
            ->postJson(route('workout-sessions.sets.store', $session), ['position' => 1])
            ->assertCreated()
            ->assertJsonStructure(['data' => [
                'id',
                'setNumber',
                'plannedReps',
                'actualReps',
                'weight',
                'completedAt',
            ]]);
    }

    #[Test]
    public function it_adds_the_next_set_to_the_exercise_at_the_given_position(): void
    {
        $session = WorkoutSession::factory()->for(User::factory())->create();
        $bench = Exercise::factory()->create();
        WorkoutSessionSet::factory()->for($session)->for($bench)->create(['position' => 1, 'set_number' => 1, 'planned_reps' => 10]);
        WorkoutSessionSet::factory()->for($session)->for($bench)->create(['position' => 1, 'set_number' => 2, 'planned_reps' => 8]);
        WorkoutSessionSet::factory()->for($session)->for(Exercise::factory())->create(['position' => 2, 'set_number' => 1]);

        $this->actingAs($session->user)
            ->postJson(route('workout-sessions.sets.store', $session), ['position' => 1])
            ->assertCreated()
            ->assertJsonPath('data.setNumber', 3)
            ->assertJsonPath('data.plannedReps', 8)
            ->assertJsonPath('data.actualReps', null)
            ->assertJsonPath('data.completedAt', null);

        $this->assertDatabaseHas('workout_session_sets', [
            'workout_session_id' => $session->id,
            'exercise_id' => $bench->id,
            'position' => 1,
            'set_number' => 3,
        ]);
    }

    #[Test]
    public function sets_cannot_be_added_to_a_finished_session(): void
    {
        $session = WorkoutSession::factory()->for(User::factory())->completed()->create();
        WorkoutSessionSet::factory()->for($session)->for(Exercise::factory())->create();

        $this->actingAs($session->user)
            ->postJson(route('workout-sessions.sets.store', $session), ['position' => 1])
            ->assertConflict();

        $this->assertDatabaseCount('workout_session_sets', 1);
    }

    #[Test]
    public function other_users_cannot_add_a_set(): void
    {
        $session = WorkoutSession::factory()->for(User::factory())->create();
        WorkoutSessionSet::factory()->for($session)->for(Exercise::factory())->create();

        $this->actingAs(User::factory()->create())
            ->postJson(route('workout-sessions.sets.store', $session), ['position' => 1])
            ->assertForbidden();
    }

    #[Test]
    public function position_must_belong_to_the_session(): void
    {
        $session = WorkoutSession::factory()->for(User::factory())->create();
        WorkoutSessionSet::factory()->for($session)->for(Exercise::factory())->create(['position' => 1]);
        $otherSession = WorkoutSession::factory()->for(User::factory())->create();
        WorkoutSessionSet::factory()->for($otherSession)->for(Exercise::factory())->create(['position' => 2]);

        $this->actingAs($session->user)
            ->postJson(route('workout-sessions.sets.store', $session), ['position' => 2])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('position');
    }

    #[Test]
    public function position_is_required(): void
    {
        $session = WorkoutSession::factory()->for(User::factory())->create();

        $this->actingAs($session->user)
            ->postJson(route('workout-sessions.sets.store', $session), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('position');
    }
}
