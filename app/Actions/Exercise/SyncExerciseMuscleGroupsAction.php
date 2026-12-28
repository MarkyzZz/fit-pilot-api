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
        $roles = [];

        foreach ([MuscleRole::Secondary->value => $exercise->secondary_muscles, MuscleRole::Primary->value => $exercise->primary_muscles] as $role => $muscles) {
            foreach ($muscles as $muscle) {
                $slug = MuscleGroupSlug::fromDatasetMuscle($muscle);

                if ($slug !== null) {
                    $roles[$slug->value] = $role;
                }
            }
        }

        $groupIds = $this->muscleGroups->idsBySlug(array_keys($roles));

        DB::transaction(static fn () => $exercise->muscleGroups()->sync(
            $groupIds->mapWithKeys(static fn (int $id, string $slug): array => [$id => ['role' => $roles[$slug]]])->all(),
        ));
    }
}
