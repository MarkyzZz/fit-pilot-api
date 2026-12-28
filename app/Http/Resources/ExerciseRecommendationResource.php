<?php

namespace App\Http\Resources;

use App\Models\Exercise;
use App\Models\MuscleGroup;
use Illuminate\Http\Request;

/**
 * An exercise with the selected muscle groups it targets.
 *
 * @mixin Exercise
 */
class ExerciseRecommendationResource extends ExerciseSearchResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'matchedMuscleGroups' => $this->muscleGroups->map(static fn (MuscleGroup $muscleGroup): array => [
                'slug' => $muscleGroup->slug,
                'role' => $muscleGroup->pivot->role,
            ]),
            'isPrimaryMatch' => $this->primary_match_count > 0,
        ];
    }
}
