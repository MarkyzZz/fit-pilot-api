<?php

namespace Feature;

use App\Enums\WorkoutSessionStatus;
use App\Models\Exercise;
use App\Models\User;
use App\Models\WorkoutSession;
use App\Models\WorkoutSessionSet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ActiveWorkoutSessionTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function guest_cannot_get_the_active_session(): void
    {
        $this->getJson(route('workout-sessions.active'))->assertUnauthorized();
    }

    #[Test]
    public function it_returns_the_active_session_structure(): void
    {
        $session = WorkoutSession::factory()->for(User::factory())->create();
        WorkoutSessionSet::factory()->for($session)->for(Exercise::factory())->create();

        $this->actingAs($session->user)
            ->getJson(route('workout-sessions.active'))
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
    public function it_returns_the_in_progress_session_with_its_logged_sets(): void
    {
        $user = User::factory()->create();
        WorkoutSession::factory()->for($user)->completed()->create();
        $session = WorkoutSession::factory()->for($user)->create(['name' => 'Pull day']);
        WorkoutSessionSet::factory()->for($session)->for(Exercise::factory())->create([
            'actual_reps' => 6,
            'weight' => 40,
            'completed_at' => now(),
        ]);

        $this->actingAs($user)
            ->getJson(route('workout-sessions.active'))
            ->assertOk()
            ->assertJsonPath('data.id', $session->id)
            ->assertJsonPath('data.name', 'Pull day')
            ->assertJsonPath('data.status', WorkoutSessionStatus::InProgress->value)
            ->assertJsonPath('data.startedAt', $session->started_at->toJSON())
            ->assertJsonPath('data.exercises.0.sets.0.actualReps', 6);
    }

    #[Test]
    public function it_returns_null_when_there_is_no_session_in_progress(): void
    {
        $user = User::factory()->create();
        WorkoutSession::factory()->for($user)->completed()->create();
        WorkoutSession::factory()->for($user)->cancelled()->create();

        $this->actingAs($user)
            ->getJson(route('workout-sessions.active'))
            ->assertOk()
            ->assertExactJson(['data' => null]);
    }

    #[Test]
    public function it_does_not_return_other_users_sessions(): void
    {
        WorkoutSession::factory()->for(User::factory())->create();

        $this->actingAs(User::factory()->create())
            ->getJson(route('workout-sessions.active'))
            ->assertOk()
            ->assertExactJson(['data' => null]);
    }
}
