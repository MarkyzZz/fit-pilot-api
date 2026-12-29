<?php

namespace Feature;

use App\Models\Exercise;
use App\Models\User;
use App\Models\WorkoutSession;
use App\Models\WorkoutSessionSet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ResumeWorkoutSessionTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function guest_cannot_resume_a_session(): void
    {
        $session = WorkoutSession::factory()->for(User::factory())->paused()->create();

        $this->postJson(route('workout-sessions.resume', $session))->assertUnauthorized();
    }

    #[Test]
    public function it_returns_the_resumed_session_structure(): void
    {
        $session = WorkoutSession::factory()->for(User::factory())->paused()->create();
        WorkoutSessionSet::factory()->for($session)->for(Exercise::factory())->create();

        $this->actingAs($session->user)
            ->postJson(route('workout-sessions.resume', $session))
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
    public function resuming_adds_the_pause_to_the_paused_time(): void
    {
        $this->freezeSecond();
        $session = WorkoutSession::factory()->for(User::factory())->create([
            'paused_at' => now()->subSeconds(120),
            'paused_seconds' => 30,
        ]);

        $this->actingAs($session->user)
            ->postJson(route('workout-sessions.resume', $session))
            ->assertOk()
            ->assertJsonPath('data.pausedAt', null)
            ->assertJsonPath('data.pausedSeconds', 150);
    }

    #[Test]
    public function a_running_session_cannot_be_resumed(): void
    {
        $session = WorkoutSession::factory()->for(User::factory())->create();

        $this->actingAs($session->user)
            ->postJson(route('workout-sessions.resume', $session))
            ->assertConflict();
    }

    #[Test]
    public function a_cancelled_session_cannot_be_resumed(): void
    {
        $session = WorkoutSession::factory()->for(User::factory())->cancelled()->create(['paused_at' => now()]);

        $this->actingAs($session->user)
            ->postJson(route('workout-sessions.resume', $session))
            ->assertConflict();
    }

    #[Test]
    public function other_users_cannot_resume_the_session(): void
    {
        $session = WorkoutSession::factory()->for(User::factory())->paused()->create();

        $this->actingAs(User::factory()->create())
            ->postJson(route('workout-sessions.resume', $session))
            ->assertForbidden();
    }
}
