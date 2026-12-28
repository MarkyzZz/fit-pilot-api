<?php

namespace Database\Seeders;

use App\Enums\MuscleGroupSlug;
use App\Models\MuscleGroup;
use Illuminate\Database\Seeder;

class MuscleGroupSeeder extends Seeder
{
    public function run(): void
    {
        foreach (MuscleGroupSlug::cases() as $slug) {
            MuscleGroup::updateOrCreate(
                ['slug' => $slug->value],
                ['name' => $slug->label(), 'body_side' => $slug->bodySide()],
            );
        }
    }
}
