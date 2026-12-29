<?php

namespace Feature;

use App\Models\Exercise;
use App\Models\User;
use App\Models\WorkoutSession;
use App\Models\WorkoutSessionSet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UpdateWorkoutSessionSetTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function guest_cannot_update_a_set(): void
    {
        $set = $this->createSet(WorkoutSession::factory()->for(User::factory())->create());

        $this->patchJson($this->url($set), $this->validPayload())->assertUnauthorized();
    }

    #[Test]
    public function it_returns_the_updated_set_structure(): void
    {
        $set = $this->createSet(WorkoutSession::factory()->for(User::factory())->create());

        $this->actingAs($set->workoutSession->user)
            ->patchJson($this->url($set), $this->validPayload())
            ->assertOk()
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
    public function owner_can_log_and_complete_a_set(): void
    {
        $set = $this->createSet(WorkoutSession::factory()->for(User::factory())->create());

        $this->actingAs($set->workoutSession->user)
            ->patchJson($this->url($set), ['actual_reps' => 8, 'weight' => 82.5, 'completed' => true])
            ->assertOk()
            ->assertJsonPath('data.id', $set->id)
            ->assertJsonPath('data.actualReps', 8)
            ->assertJsonPath('data.weight', 82.5);

        $set->refresh();
        $this->assertSame(8, $set->actual_reps);
        $this->assertSame(82.5, $set->weight);
        $this->assertNotNull($set->completed_at);
    }

    #[Test]
    public function completing_an_already_completed_set_keeps_its_completion_time(): void
    {
        $completedAt = Carbon::parse('2026-12-01 10:00:00');
        $set = $this->createSet(WorkoutSession::factory()->for(User::factory())->create(), ['completed_at' => $completedAt]);

        $this->actingAs($set->workoutSession->user)
            ->patchJson($this->url($set), ['actual_reps' => 10, 'weight' => 50, 'completed' => true])
            ->assertOk();

        $this->assertTrue($set->refresh()->completed_at->equalTo($completedAt));
    }

    #[Test]
    public function owner_can_mark_a_set_as_not_done(): void
    {
        $set = $this->createSet(WorkoutSession::factory()->for(User::factory())->create(), ['completed_at' => now()]);

        $this->actingAs($set->workoutSession->user)
            ->patchJson($this->url($set), ['actual_reps' => null, 'weight' => null, 'completed' => false])
            ->assertOk()
            ->assertJsonPath('data.completedAt', null)
            ->assertJsonPath('data.actualReps', null)
            ->assertJsonPath('data.weight', null);
    }

    #[Test]
    public function sets_of_a_paused_session_can_still_be_updated(): void
    {
        $set = $this->createSet(WorkoutSession::factory()->for(User::factory())->paused()->create());

        $this->actingAs($set->workoutSession->user)
            ->patchJson($this->url($set), $this->validPayload())
            ->assertOk();
    }

    #[Test]
    public function sets_of_a_finished_session_cannot_be_updated(): void
    {
        $set = $this->createSet(WorkoutSession::factory()->for(User::factory())->completed()->create());

        $this->actingAs($set->workoutSession->user)
            ->patchJson($this->url($set), $this->validPayload())
            ->assertConflict();

        $this->assertNull($set->refresh()->actual_reps);
    }

    #[Test]
    public function sets_of_a_cancelled_session_cannot_be_updated(): void
    {
        $set = $this->createSet(WorkoutSession::factory()->for(User::factory())->cancelled()->create());

        $this->actingAs($set->workoutSession->user)
            ->patchJson($this->url($set), $this->validPayload())
            ->assertConflict();
    }

    #[Test]
    public function other_users_cannot_update_the_set(): void
    {
        $set = $this->createSet(WorkoutSession::factory()->for(User::factory())->create());

        $this->actingAs(User::factory()->create())
            ->patchJson($this->url($set), $this->validPayload())
            ->assertForbidden();
    }

    #[Test]
    public function a_set_from_another_session_returns_not_found(): void
    {
        $session = WorkoutSession::factory()->for(User::factory())->create();
        $otherSet = $this->createSet(WorkoutSession::factory()->for($session->user)->completed()->create());

        $this->actingAs($session->user)
            ->patchJson(route('workout-sessions.sets.update', [$session, $otherSet]), $this->validPayload())
            ->assertNotFound();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    #[Test]
    #[DataProvider('invalidPayloads')]
    public function it_rejects_invalid_input(array $payload, string $field): void
    {
        $set = $this->createSet(WorkoutSession::factory()->for(User::factory())->create());

        $this->actingAs($set->workoutSession->user)
            ->patchJson($this->url($set), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidPayloads(): array
    {
        return [
            'missing actual reps' => [['weight' => 60, 'completed' => true], 'actual_reps'],
            'negative actual reps' => [['actual_reps' => -1, 'weight' => 60, 'completed' => true], 'actual_reps'],
            'actual reps above 100' => [['actual_reps' => 101, 'weight' => 60, 'completed' => true], 'actual_reps'],
            'missing weight' => [['actual_reps' => 10, 'completed' => true], 'weight'],
            'negative weight' => [['actual_reps' => 10, 'weight' => -0.5, 'completed' => true], 'weight'],
            'weight above 1000' => [['actual_reps' => 10, 'weight' => 1000.5, 'completed' => true], 'weight'],
            'weight with three decimals' => [['actual_reps' => 10, 'weight' => 10.125, 'completed' => true], 'weight'],
            'missing completed' => [['actual_reps' => 10, 'weight' => 60], 'completed'],
            'completed not boolean' => [['actual_reps' => 10, 'weight' => 60, 'completed' => 'yes'], 'completed'],
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createSet(WorkoutSession $session, array $attributes = []): WorkoutSessionSet
    {
        return WorkoutSessionSet::factory()->for($session)->for(Exercise::factory())->create($attributes);
    }

    private function url(WorkoutSessionSet $set): string
    {
        return route('workout-sessions.sets.update', [$set->workout_session_id, $set]);
    }

    /**
     * @return array{actual_reps: int, weight: float, completed: bool}
     */
    private function validPayload(): array
    {
        return ['actual_reps' => 10, 'weight' => 60.0, 'completed' => true];
    }
}
