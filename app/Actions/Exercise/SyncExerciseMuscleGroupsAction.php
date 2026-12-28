<?php

namespace App\Actions\Exercise;

use App\Enums\MuscleGroupSlug;
use App\Enums\MuscleRole;
use App\Models\Exercise;
use App\Repositories\MuscleGroup\MuscleGroupRepositoryInterface;
use Illuminate\Support\Facades\DB;

class SyncExerciseMuscleGroupsAction
{
    public function __construct(private readonly MuscleGroupRepositoryInterface $muscleGroups) {}

    public function handle(Exercise $exercise): void
    {
        $roles = collect([
            MuscleRole::Secondary->value => $exercise->secondary_muscles,
            MuscleRole::Primary->value => $exercise->primary_muscles,
        ])->flatMap(static fn (array $muscles, string $role) => collect($muscles)
            ->map(static fn (string $muscle) => MuscleGroupSlug::fromDatasetMuscle($muscle))
            ->filter()
            ->mapWithKeys(static fn (MuscleGroupSlug $slug): array => [$slug->value => $role]));

        $groupIds = $this->muscleGroups->idsBySlug($roles->keys()->all());

        DB::transaction(static fn () => $exercise->muscleGroups()->sync(
            $groupIds->mapWithKeys(static fn (int $id, string $slug): array => [$id => ['role' => $roles[$slug]]])->all(),
        ));
    }
}
