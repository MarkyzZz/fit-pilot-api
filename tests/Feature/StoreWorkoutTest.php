<?php

namespace Feature;

use App\Models\Exercise;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class StoreWorkoutTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function guest_cannot_create_a_workout(): void
    {
        $this->postJson(route('workouts.store'), [])->assertUnauthorized();
    }

    #[Test]
    public function it_returns_the_created_workout_structure(): void
    {
        $exercise = Exercise::factory()->create();

        $this->actingAs(User::factory()->create())
            ->postJson(route('workouts.store'), $this->validPayload($exercise))
            ->assertCreated()
            ->assertJsonStructure(['data' => [
                'id',
                'name',
                'notes',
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
    public function it_creates_a_workout_with_exercises_in_order(): void
    {
        $user = User::factory()->create();
        [$first, $second] = Exercise::factory()->count(2)->create();

        $this->actingAs($user)
            ->postJson(route('workouts.store'), [
                'name' => 'Push day',
                'notes' => 'Warm up first',
                'exercises' => [
                    ['exercise_id' => $first->id, 'sets' => 3, 'reps' => 10, 'rest_seconds' => 60],
                    ['exercise_id' => $second->id, 'sets' => 5, 'reps' => 5, 'rest_seconds' => 120],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Push day')
            ->assertJsonPath('data.notes', 'Warm up first')
            ->assertJsonPath('data.exercises.0.exercise.id', $first->id)
            ->assertJsonPath('data.exercises.0.position', 1)
            ->assertJsonPath('data.exercises.1.exercise.id', $second->id)
            ->assertJsonPath('data.exercises.1.position', 2)
            ->assertJsonPath('data.exercises.1.restSeconds', 120);

        $this->assertDatabaseHas('workouts', ['user_id' => $user->id, 'name' => 'Push day']);
        $this->assertDatabaseHas('workout_exercises', ['exercise_id' => $first->id, 'position' => 1, 'sets' => 3]);
        $this->assertDatabaseHas('workout_exercises', ['exercise_id' => $second->id, 'position' => 2, 'reps' => 5]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[Test]
    #[DataProvider('invalidPayloads')]
    public function it_rejects_invalid_input(array $overrides, string $field): void
    {
        $payload = $this->validPayload(Exercise::factory()->create());

        foreach ($overrides as $key => $value) {
            Arr::set($payload, $key, $value);
        }

        $this->actingAs(User::factory()->create())
            ->postJson(route('workouts.store'), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertDatabaseEmpty('workouts');
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidPayloads(): array
    {
        return [
            'missing name' => [['name' => null], 'name'],
            'name too long' => [['name' => str_repeat('a', 61)], 'name'],
            'notes too long' => [['notes' => str_repeat('a', 2001)], 'notes'],
            'no exercises' => [['exercises' => []], 'exercises'],
            'too many exercises' => [
                ['exercises' => Collection::times(51, static fn (): array => ['exercise_id' => 1, 'sets' => 3, 'reps' => 10])->all()],
                'exercises',
            ],
            'unknown exercise' => [['exercises.0.exercise_id' => 999], 'exercises.0.exercise_id'],
            'sets below 1' => [['exercises.0.sets' => 0], 'exercises.0.sets'],
            'sets above 20' => [['exercises.0.sets' => 21], 'exercises.0.sets'],
            'reps below 1' => [['exercises.0.reps' => 0], 'exercises.0.reps'],
            'reps above 100' => [['exercises.0.reps' => 101], 'exercises.0.reps'],
            'negative rest' => [['exercises.0.rest_seconds' => -1], 'exercises.0.rest_seconds'],
            'rest above 600' => [['exercises.0.rest_seconds' => 601], 'exercises.0.rest_seconds'],
        ];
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
