<?php

namespace Feature;

use App\Actions\Exercise\SyncExerciseMuscleGroupsAction;
use App\Enums\PerPage;
use App\Models\Exercise;
use App\Models\User;
use Database\Seeders\MuscleGroupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    #[Test]
    public function muscle_groups_are_required_and_must_exist(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson(route('exercises.recommendations'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('muscle_groups');

        $this->actingAs($user)
            ->getJson(route('exercises.recommendations', ['muscle_groups' => ['obliques']]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('muscle_groups.0');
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

    #[Test]
    public function per_page_must_be_an_allowed_page_size(): void
    {
        $this->actingAs(User::factory()->create())
            ->getJson(route('exercises.recommendations', ['muscle_groups' => ['chest'], 'per_page' => 2]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('per_page');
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
