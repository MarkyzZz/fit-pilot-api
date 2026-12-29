<?php

namespace Feature;

use App\Models\Exercise;
use App\Models\User;
use App\Models\Workout;
use App\Models\WorkoutExercise;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UpdateWorkoutTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function guest_cannot_update_a_workout(): void
    {
        $workout = Workout::factory()->for(User::factory())->create();

        $this->putJson(route('workouts.update', $workout), [])->assertUnauthorized();
    }

    #[Test]
    public function it_returns_the_updated_workout_structure(): void
    {
        $workout = Workout::factory()->for(User::factory())->create();

        $this->actingAs($workout->user)
            ->putJson(route('workouts.update', $workout), $this->validPayload(Exercise::factory()->create()))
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
    public function it_replaces_the_name_notes_and_exercises_in_the_new_order(): void
    {
        $workout = Workout::factory()->for(User::factory())->create(['name' => 'Old name', 'notes' => null]);
        [$kept, $removed, $added] = Exercise::factory()->count(3)->create();
        WorkoutExercise::factory()->for($workout)->for($kept)->create(['position' => 1]);
        WorkoutExercise::factory()->for($workout)->for($removed)->create(['position' => 2]);

        $this->actingAs($workout->user)
            ->putJson(route('workouts.update', $workout), [
                'name' => 'Push day',
                'notes' => 'Warm up first',
                'exercises' => [
                    ['exercise_id' => $added->id, 'sets' => 5, 'reps' => 5, 'rest_seconds' => 120],
                    ['exercise_id' => $kept->id, 'sets' => 4, 'reps' => 8, 'rest_seconds' => null],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.id', $workout->id)
            ->assertJsonPath('data.name', 'Push day')
            ->assertJsonPath('data.notes', 'Warm up first')
            ->assertJsonCount(2, 'data.exercises')
            ->assertJsonPath('data.exercises.0.exercise.id', $added->id)
            ->assertJsonPath('data.exercises.0.position', 1)
            ->assertJsonPath('data.exercises.0.restSeconds', 120)
            ->assertJsonPath('data.exercises.1.exercise.id', $kept->id)
            ->assertJsonPath('data.exercises.1.position', 2)
            ->assertJsonPath('data.exercises.1.sets', 4)
            ->assertJsonPath('data.exercises.1.restSeconds', null);

        $this->assertDatabaseHas('workouts', ['id' => $workout->id, 'name' => 'Push day', 'notes' => 'Warm up first']);
        $this->assertDatabaseCount('workout_exercises', 2);
        $this->assertDatabaseMissing('workout_exercises', ['exercise_id' => $removed->id]);
    }

    #[Test]
    public function other_users_cannot_update_the_workout(): void
    {
        $workout = Workout::factory()->for(User::factory())->create(['name' => 'Old name']);

        $this->actingAs(User::factory()->create())
            ->putJson(route('workouts.update', $workout), $this->validPayload(Exercise::factory()->create()))
            ->assertForbidden();

        $this->assertDatabaseHas('workouts', ['id' => $workout->id, 'name' => 'Old name']);
    }

    #[Test]
    public function missing_workout_returns_not_found(): void
    {
        $this->actingAs(User::factory()->create())
            ->putJson(route('workouts.update', 999), $this->validPayload(Exercise::factory()->create()))
            ->assertNotFound();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[Test]
    #[DataProviderExternal(StoreWorkoutTest::class, 'invalidPayloads')]
    public function it_rejects_invalid_input_and_keeps_the_workout_unchanged(array $overrides, string $field): void
    {
        $workout = Workout::factory()->for(User::factory())->create(['name' => 'Old name']);
        $workoutExercise = WorkoutExercise::factory()->for($workout)->for(Exercise::factory())->create();
        $payload = $this->validPayload(Exercise::factory()->create());

        foreach ($overrides as $key => $value) {
            Arr::set($payload, $key, $value);
        }

        $this->actingAs($workout->user)
            ->putJson(route('workouts.update', $workout), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertDatabaseHas('workouts', ['id' => $workout->id, 'name' => 'Old name']);
        $this->assertModelExists($workoutExercise);
    }

    /**
     * @return array<string, mixed>
     */
    private function validPayload(Exercise $exercise): array
    {
        return [
            'name' => 'Push day',
            'notes' => null,
            'exercises' => [
                ['exercise_id' => $exercise->id, 'sets' => 3, 'reps' => 10, 'rest_seconds' => 60],
            ],
        ];
    }
}
