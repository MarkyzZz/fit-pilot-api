<?php

namespace Feature;

use App\Actions\Exercise\SyncExerciseMuscleGroupsAction;
use App\Enums\PerPage;
use App\Models\Exercise;
use App\Models\User;
use App\Models\Workout;
use App\Models\WorkoutExercise;
use Database\Seeders\MuscleGroupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ListWorkoutsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MuscleGroupSeeder::class);
    }

    #[Test]
    public function guest_cannot_list_workouts(): void
    {
        $this->getJson(route('workouts.index'))->assertUnauthorized();
    }

    /**
     * @param  array<string, mixed>  $query
     */
    #[Test]
    #[DataProvider('invalidQueries')]
    public function it_rejects_invalid_input(array $query, string $field): void
    {
        $this->actingAs(User::factory()->create())
            ->getJson(route('workouts.index', $query))
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidQueries(): array
    {
        return [
            'page below one' => [['page' => 0], 'page'],
            'page not a number' => [['page' => 'first'], 'page'],
            'page size not allowed' => [['per_page' => 2], 'per_page'],
            'page size between allowed values' => [['per_page' => 13], 'per_page'],
        ];
    }

    #[Test]
    #[DataProvider('pageSizes')]
    public function it_accepts_every_allowed_page_size(PerPage $perPage): void
    {
        $this->actingAs(User::factory()->create())
            ->getJson(route('workouts.index', ['per_page' => $perPage->value]))
            ->assertOk()
            ->assertJsonPath('meta.per_page', $perPage->value);
    }

    /**
     * @return array<string, array{PerPage}>
     */
    public static function pageSizes(): array
    {
        return collect(PerPage::cases())
            ->mapWithKeys(static fn (PerPage $perPage): array => [(string) $perPage->value => [$perPage]])
            ->all();
    }

    #[Test]
    public function it_returns_the_workout_list_structure(): void
    {
        $user = User::factory()->create();
        $workout = Workout::factory()->for($user)->create();
        WorkoutExercise::factory()->for($workout)->for($this->exercise(['chest'], ['triceps']))->create();

        $this->actingAs($user)
            ->getJson(route('workouts.index'))
            ->assertOk()
            ->assertJsonStructure([
                'data' => ['*' => [
                    'id',
                    'name',
                    'notes',
                    'exerciseCount',
                    'muscleGroups',
                    'secondaryMuscleGroups',
                    'createdAt',
                    'updatedAt',
                ]],
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => ['current_page', 'from', 'last_page', 'links', 'path', 'per_page', 'to', 'total'],
            ])
            ->assertJsonMissingPath('data.0.exercises');
    }

    #[Test]
    public function it_returns_the_workout_values(): void
    {
        $user = User::factory()->create();
        $workout = Workout::factory()->for($user)->create(['name' => 'Push day', 'notes' => 'Go heavy']);
        WorkoutExercise::factory()->for($workout)->for($this->exercise(['chest'], ['triceps', 'shoulders']))->create();
        WorkoutExercise::factory()->for($workout)->for($this->exercise(['triceps'], []))->create(['position' => 2]);

        $this->actingAs($user)
            ->getJson(route('workouts.index'))
            ->assertOk()
            ->assertJsonPath('data.0.id', $workout->id)
            ->assertJsonPath('data.0.name', 'Push day')
            ->assertJsonPath('data.0.notes', 'Go heavy')
            ->assertJsonPath('data.0.exerciseCount', 2)
            ->assertJsonPath('data.0.muscleGroups', ['chest', 'triceps'])
            ->assertJsonPath('data.0.secondaryMuscleGroups', ['shoulders']);
    }

    #[Test]
    public function workout_without_exercises_has_no_muscle_groups(): void
    {
        $user = User::factory()->create();
        Workout::factory()->for($user)->create();

        $this->actingAs($user)
            ->getJson(route('workouts.index'))
            ->assertOk()
            ->assertJsonPath('data.0.exerciseCount', 0)
            ->assertJsonPath('data.0.muscleGroups', [])
            ->assertJsonPath('data.0.secondaryMuscleGroups', []);
    }

    #[Test]
    public function workouts_are_listed_newest_first(): void
    {
        $user = User::factory()->create();
        $older = Workout::factory()->for($user)->create(['created_at' => now()->subDays(3)]);
        $newest = Workout::factory()->for($user)->create(['created_at' => now()]);
        $middle = Workout::factory()->for($user)->create(['created_at' => now()->subDay()]);

        $this->actingAs($user)
            ->getJson(route('workouts.index'))
            ->assertOk()
            ->assertJsonPath('data.*.id', [$newest->id, $middle->id, $older->id]);
    }

    #[Test]
    public function users_only_see_their_own_workouts(): void
    {
        $user = User::factory()->create();
        $own = Workout::factory()->for($user)->create();
        Workout::factory()->for(User::factory())->create();

        $this->actingAs($user)
            ->getJson(route('workouts.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $own->id)
            ->assertJsonPath('meta.total', 1);
    }

    #[Test]
    public function results_are_paginated(): void
    {
        $user = User::factory()->create();
        Workout::factory()->count(26)->for($user)->create();

        $this->actingAs($user)
            ->getJson(route('workouts.index'))
            ->assertOk()
            ->assertJsonCount(PerPage::Twelve->value, 'data')
            ->assertJsonPath('meta.per_page', PerPage::Twelve->value)
            ->assertJsonPath('meta.last_page', 3);

        $this->actingAs($user)
            ->getJson(route('workouts.index', ['page' => 2, 'per_page' => PerPage::TwentyFive->value]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.total', 26);
    }

    #[Test]
    public function query_count_does_not_grow_with_the_number_of_workouts(): void
    {
        $user = User::factory()->create();
        $this->workoutWithExercises($user);
        $queriesForOneWorkout = $this->countListQueries($user);

        $this->workoutWithExercises($user);
        $this->workoutWithExercises($user);

        $this->assertSame($queriesForOneWorkout, $this->countListQueries($user));
    }

    private function workoutWithExercises(User $user): void
    {
        $workout = Workout::factory()->for($user)->create();
        WorkoutExercise::factory()->for($workout)->for($this->exercise(['chest'], ['triceps']))->create();
        WorkoutExercise::factory()->for($workout)->for($this->exercise(['quadriceps'], ['glutes']))->create(['position' => 2]);
    }

    private function countListQueries(User $user): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($user)->getJson(route('workouts.index'))->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }

    /**
     * @param  array<int, string>  $primaryMuscles
     * @param  array<int, string>  $secondaryMuscles
     */
    private function exercise(array $primaryMuscles, array $secondaryMuscles): Exercise
    {
        $exercise = Exercise::factory()->create([
            'primary_muscles' => $primaryMuscles,
            'secondary_muscles' => $secondaryMuscles,
        ]);
        app(SyncExerciseMuscleGroupsAction::class)->handle($exercise);

        return $exercise;
    }
}
