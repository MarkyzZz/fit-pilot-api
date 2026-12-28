<?php

namespace Database\Seeders;

use App\Actions\Exercise\SyncExerciseMuscleGroupsAction;
use App\Models\Exercise;
use Illuminate\Database\Seeder;

class ExerciseMuscleGroupSeeder extends Seeder
{
    public function run(SyncExerciseMuscleGroupsAction $syncMuscleGroups): void
    {
        Exercise::query()->lazy()->each(static fn (Exercise $exercise) => $syncMuscleGroups->handle($exercise));
    }
}
