<?php

namespace Feature;

use App\Actions\Exercise\SyncExerciseMuscleGroupsAction;
use App\Enums\PerPage;
use App\Models\Exercise;
use App\Models\User;
use Database\Seeders\MuscleGroupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ExerciseRecommendationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MuscleGroupSeeder::class);
    }

    #[Test]
    public function guest_cannot_get_recommendations(): void
    {
        $this->getJson(route('exercises.recommendations', ['muscle_groups' => ['chest']]))->assertUnauthorized();
    }

    /**
     * @param  array<string, mixed>  $query
     */
    #[Test]
    #[DataProvider('invalidQueries')]
    public function it_rejects_invalid_input(array $query, string $field): void
    {
        $this->actingAs(User::factory()->create())
            ->getJson(route('exercises.recommendations', $query))
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidQueries(): array
    {
        return [
            'missing muscle groups' => [[], 'muscle_groups'],
            'unknown muscle group' => [['muscle_groups' => ['obliques']], 'muscle_groups.0'],
            'duplicate muscle groups' => [['muscle_groups' => ['chest', 'chest']], 'muscle_groups.0'],
            'page size not allowed' => [['muscle_groups' => ['chest'], 'per_page' => 2], 'per_page'],
            'page size between allowed values' => [['muscle_groups' => ['chest'], 'per_page' => 13], 'per_page'],
        ];
    }

    #[Test]
    #[DataProvider('pageSizes')]
    public function it_accepts_every_allowed_page_size(PerPage $perPage): void
    {
        $this->actingAs(User::factory()->create())
            ->getJson(route('exercises.recommendations', ['muscle_groups' => ['chest'], 'per_page' => $perPage->value]))
            ->assertOk()
            ->assertJsonPath('meta.per_page', $perPage->value);
    }

    /**
     * @return array<string, array{PerPage}>
     */
    public static function pageSizes(): array
    {
        return collect(PerPage::cases())
            ->mapWithKeys(static fn (PerPage $perPage): array => [$perPage->name => [$perPage]])
            ->all();
    }

    #[Test]
    public function it_returns_the_recommendation_structure(): void
    {
        $this->exercise('Bench Press', ['chest'], ['triceps']);

        $this->actingAs(User::factory()->create())
            ->getJson(route('exercises.recommendations', ['muscle_groups' => ['chest']]))
            ->assertOk()
            ->assertJsonStructure([
                'data' => ['*' => [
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
                    'matchedMuscleGroups' => ['*' => ['slug', 'role']],
                    'isPrimaryMatch',
                ]],
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => ['current_page', 'from', 'last_page', 'links', 'path', 'per_page', 'to', 'total'],
            ]);
    }

    #[Test]
    public function it_returns_only_exercises_linked_to_a_selected_muscle_group(): void
    {
        $bench = $this->exercise('Bench Press', ['chest'], ['triceps']);
        $this->exercise('Squat', ['quadriceps'], ['glutes']);

        $this->actingAs(User::factory()->create())
            ->getJson(route('exercises.recommendations', ['muscle_groups' => ['chest']]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $bench->id)
            ->assertJsonPath('data.0.matchedMuscleGroups', [['slug' => 'chest', 'role' => 'primary']])
            ->assertJsonPath('data.0.isPrimaryMatch', true);
    }

    #[Test]
    public function primary_matches_are_ranked_before_secondary_matches(): void
    {
        $secondary = $this->exercise('A Bench Press', ['chest'], ['triceps']);
        $primary = $this->exercise('B Triceps Dip', ['triceps'], []);

        $this->actingAs(User::factory()->create())
            ->getJson(route('exercises.recommendations', ['muscle_groups' => ['triceps']]))
            ->assertOk()
            ->assertJsonPath('data.0.id', $primary->id)
            ->assertJsonPath('data.1.id', $secondary->id)
            ->assertJsonPath('data.1.isPrimaryMatch', false);
    }

    #[Test]
    public function finer_dataset_muscles_count_for_their_group(): void
    {
        $row = $this->exercise('Bent Over Row', ['middle back'], ['lats', 'biceps']);

        $this->actingAs(User::factory()->create())
            ->getJson(route('exercises.recommendations', ['muscle_groups' => ['back']]))
            ->assertOk()
            ->assertJsonPath('data.0.id', $row->id)
            ->assertJsonPath('data.0.matchedMuscleGroups', [['slug' => 'back', 'role' => 'primary']]);
    }

    #[Test]
    public function results_are_paginated(): void
    {
        foreach (range(1, 26) as $number) {
            $this->exercise("Push Up {$number}", ['chest'], []);
        }
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson(route('exercises.recommendations', ['muscle_groups' => ['chest']]))
            ->assertOk()
            ->assertJsonCount(PerPage::Twelve->value, 'data')
            ->assertJsonPath('meta.per_page', PerPage::Twelve->value)
            ->assertJsonPath('meta.last_page', 3);

        $this->actingAs($user)
            ->getJson(route('exercises.recommendations', ['muscle_groups' => ['chest'], 'per_page' => PerPage::TwentyFive->value]))
            ->assertOk()
            ->assertJsonCount(PerPage::TwentyFive->value, 'data')
            ->assertJsonPath('meta.total', 26)
            ->assertJsonPath('meta.last_page', 2);
    }

    /**
     * @param  array<int, string>  $primaryMuscles
     * @param  array<int, string>  $secondaryMuscles
     */
    private function exercise(string $name, array $primaryMuscles, array $secondaryMuscles): Exercise
    {
        $exercise = Exercise::factory()->create([
            'name' => $name,
            'primary_muscles' => $primaryMuscles,
            'secondary_muscles' => $secondaryMuscles,
        ]);
        app(SyncExerciseMuscleGroupsAction::class)->handle($exercise);

        return $exercise;
    }
}
