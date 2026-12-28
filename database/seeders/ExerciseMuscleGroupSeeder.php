<?php

namespace Database\Seeders;

use App\Models\Exercise;
use Illuminate\Database\Seeder;

class ExerciseMuscleGroupSeeder extends Seeder
{
    /**
     * Link every exercise to its muscle groups. Safe to run again: sync replaces the existing links.
     */
    public function run(): void
    {
        Exercise::query()->lazy()->each(static fn (Exercise $exercise) => $exercise->syncMuscleGroups());
    }
}
