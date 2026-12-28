<?php

namespace App\Http\Resources;

use App\Enums\MuscleGroupSlug;
use App\Enums\MuscleRole;
use App\Models\Exercise;
use App\Models\Workout;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * @mixin Workout
 */
class WorkoutResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'notes' => $this->notes,
            'exerciseCount' => $this->whenCounted('workoutExercises'),
            $this->mergeWhen($this->relationLoaded('exercises'), fn (): array => [
                'muscleGroups' => $this->muscleGroupSlugs(MuscleRole::Primary),
                'secondaryMuscleGroups' => $this->muscleGroupSlugs(MuscleRole::Secondary),
            ]),
            'exercises' => WorkoutExerciseResource::collection($this->whenLoaded('workoutExercises')),
            'createdAt' => $this->created_at,
            'updatedAt' => $this->updated_at,
        ];
    }

    /**
     * @return Collection<int, string>
     */
    private function muscleGroupSlugs(MuscleRole $role): Collection
    {
        $roles = $this->exercises
            ->flatMap(static fn (Exercise $exercise) => $exercise->muscleGroups)
            ->groupBy('slug')
            ->map(static fn (Collection $groups): string => $groups->contains('pivot.role', MuscleRole::Primary->value)
                ? MuscleRole::Primary->value
                : MuscleRole::Secondary->value);

        return collect(MuscleGroupSlug::cases())
            ->pluck('value')
            ->filter(static fn (string $slug): bool => $roles->get($slug) === $role->value)
            ->values();
    }
}
