<?php

namespace Feature;

use App\Models\Exercise;
use App\Models\User;
use App\Models\WorkoutSession;
use App\Models\WorkoutSessionSet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PauseWorkoutSessionTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function guest_cannot_pause_a_session(): void
    {
        $session = WorkoutSession::factory()->for(User::factory())->create();

        $this->postJson(route('workout-sessions.pause', $session))->assertUnauthorized();
    }

    #[Test]
    public function it_returns_the_paused_session_structure(): void
    {
        $session = WorkoutSession::factory()->for(User::factory())->create();
        WorkoutSessionSet::factory()->for($session)->for(Exercise::factory())->create();

        $this->actingAs($session->user)
            ->postJson(route('workout-sessions.pause', $session))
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
    public function owner_can_pause_their_session(): void
    {
        $this->freezeSecond();
        $session = WorkoutSession::factory()->for(User::factory())->create(['paused_seconds' => 45]);

        $this->actingAs($session->user)
            ->postJson(route('workout-sessions.pause', $session))
            ->assertOk()
            ->assertJsonPath('data.id', $session->id)
            ->assertJsonPath('data.pausedAt', now()->toJSON())
            ->assertJsonPath('data.pausedSeconds', 45);
    }

    #[Test]
    public function a_paused_session_cannot_be_paused_again(): void
    {
        $session = WorkoutSession::factory()->for(User::factory())->paused()->create();

        $this->actingAs($session->user)
            ->postJson(route('workout-sessions.pause', $session))
            ->assertConflict();
    }

    #[Test]
    public function a_finished_session_cannot_be_paused(): void
    {
        $session = WorkoutSession::factory()->for(User::factory())->completed()->create();

        $this->actingAs($session->user)
            ->postJson(route('workout-sessions.pause', $session))
            ->assertConflict();
    }

    #[Test]
    public function other_users_cannot_pause_the_session(): void
    {
        $session = WorkoutSession::factory()->for(User::factory())->create();

        $this->actingAs(User::factory()->create())
            ->postJson(route('workout-sessions.pause', $session))
            ->assertForbidden();

        $this->assertNull($session->refresh()->paused_at);
    }
}
