<?php

namespace Tests\Unit;

use App\Enums\MuscleGroupSlug;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class MuscleGroupSlugTest extends TestCase
{
    #[Test]
    #[DataProvider('datasetMuscles')]
    public function it_maps_dataset_muscles_to_muscle_groups(string $muscle, ?MuscleGroupSlug $expected): void
    {
        $this->assertSame($expected, MuscleGroupSlug::fromDatasetMuscle($muscle));
    }

    /**
     * @return array<string, array{string, MuscleGroupSlug|null}>
     */
    public static function datasetMuscles(): array
    {
        return [
            'chest' => ['chest', MuscleGroupSlug::Chest],
            'lats' => ['lats', MuscleGroupSlug::Back],
            'middle back' => ['middle back', MuscleGroupSlug::Back],
            'lower back' => ['lower back', MuscleGroupSlug::Back],
            'traps' => ['traps', MuscleGroupSlug::Back],
            'shoulders' => ['shoulders', MuscleGroupSlug::Shoulders],
            'biceps' => ['biceps', MuscleGroupSlug::Biceps],
            'triceps' => ['triceps', MuscleGroupSlug::Triceps],
            'forearms' => ['forearms', MuscleGroupSlug::Forearms],
            'abdominals' => ['abdominals', MuscleGroupSlug::Abs],
            'quadriceps' => ['quadriceps', MuscleGroupSlug::Quads],
            'adductors' => ['adductors', MuscleGroupSlug::Quads],
            'abductors' => ['abductors', MuscleGroupSlug::Quads],
            'hamstrings' => ['hamstrings', MuscleGroupSlug::Hamstrings],
            'glutes' => ['glutes', MuscleGroupSlug::Glutes],
            'calves' => ['calves', MuscleGroupSlug::Calves],
            'neck has no group' => ['neck', null],
        ];
    }
}
