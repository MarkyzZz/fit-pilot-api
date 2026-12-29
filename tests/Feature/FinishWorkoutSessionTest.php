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

class FinishWorkoutSessionTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function guest_cannot_finish_a_session(): void
    {
        $session = WorkoutSession::factory()->for(User::factory())->create();

        $this->postJson(route('workout-sessions.finish', $session))->assertUnauthorized();
    }

    #[Test]
    public function it_returns_the_completed_session_structure(): void
    {
        $session = WorkoutSession::factory()->for(User::factory())->create();
        WorkoutSessionSet::factory()->for($session)->for(Exercise::factory())->create();

        $this->actingAs($session->user)
            ->postJson(route('workout-sessions.finish', $session))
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
                'exercises' => ['*' => ['position', 'exercise', 'sets']],
            ]]);
    }

    #[Test]
    public function owner_can_finish_their_session(): void
    {
        $session = WorkoutSession::factory()->for(User::factory())->create();

        $this->actingAs($session->user)
            ->postJson(route('workout-sessions.finish', $session))
            ->assertOk()
            ->assertJsonPath('data.id', $session->id)
            ->assertJsonPath('data.status', WorkoutSessionStatus::Completed->value);

        $session->refresh();
        $this->assertSame(WorkoutSessionStatus::Completed, $session->status);
        $this->assertNotNull($session->finished_at);
    }

    #[Test]
    public function finishing_a_paused_session_adds_the_current_pause(): void
    {
        $this->freezeSecond();
        $session = WorkoutSession::factory()->for(User::factory())->create([
            'paused_at' => now()->subSeconds(30),
            'paused_seconds' => 60,
        ]);

        $this->actingAs($session->user)
            ->postJson(route('workout-sessions.finish', $session))
            ->assertOk()
            ->assertJsonPath('data.pausedAt', null)
            ->assertJsonPath('data.pausedSeconds', 90);
    }

    #[Test]
    public function a_cancelled_session_cannot_be_completed(): void
    {
        $session = WorkoutSession::factory()->for(User::factory())->cancelled()->create();

        $this->actingAs($session->user)
            ->postJson(route('workout-sessions.finish', $session))
            ->assertConflict();
    }

    #[Test]
    public function other_users_cannot_finish_the_session(): void
    {
        $session = WorkoutSession::factory()->for(User::factory())->create();

        $this->actingAs(User::factory()->create())
            ->postJson(route('workout-sessions.finish', $session))
            ->assertForbidden();

        $this->assertSame(WorkoutSessionStatus::InProgress, $session->refresh()->status);
    }
}
