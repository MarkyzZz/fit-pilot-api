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

class CancelWorkoutSessionTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function guest_cannot_cancel_a_session(): void
    {
        $session = WorkoutSession::factory()->for(User::factory())->create();

        $this->postJson(route('workout-sessions.cancel', $session))->assertUnauthorized();
    }

    #[Test]
    public function it_returns_the_cancelled_session_structure(): void
    {
        $session = WorkoutSession::factory()->for(User::factory())->create();
        WorkoutSessionSet::factory()->for($session)->for(Exercise::factory())->create();

        $this->actingAs($session->user)
            ->postJson(route('workout-sessions.cancel', $session))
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
    public function owner_can_cancel_their_session(): void
    {
        $session = WorkoutSession::factory()->for(User::factory())->create();

        $this->actingAs($session->user)
            ->postJson(route('workout-sessions.cancel', $session))
            ->assertOk()
            ->assertJsonPath('data.id', $session->id)
            ->assertJsonPath('data.status', WorkoutSessionStatus::Cancelled->value);

        $session->refresh();
        $this->assertSame(WorkoutSessionStatus::Cancelled, $session->status);
        $this->assertNotNull($session->finished_at);
    }

    #[Test]
    public function a_completed_session_cannot_be_cancelled(): void
    {
        $session = WorkoutSession::factory()->for(User::factory())->completed()->create();

        $this->actingAs($session->user)
            ->postJson(route('workout-sessions.cancel', $session))
            ->assertConflict();
    }

    #[Test]
    public function other_users_cannot_cancel_the_session(): void
    {
        $session = WorkoutSession::factory()->for(User::factory())->create();

        $this->actingAs(User::factory()->create())
            ->postJson(route('workout-sessions.cancel', $session))
            ->assertForbidden();

        $this->assertSame(WorkoutSessionStatus::InProgress, $session->refresh()->status);
    }
}
