<?php

namespace Database\Factories;

use App\Enums\MuscleGroupSlug;
use App\Models\MuscleGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MuscleGroup>
 */
class MuscleGroupFactory extends Factory
{
    protected $model = MuscleGroup::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $slug = fake()->unique()->randomElement(MuscleGroupSlug::cases());

        return [
            'slug' => $slug->value,
            'name' => $slug->label(),
            'body_side' => $slug->bodySide(),
        ];
    }
}
