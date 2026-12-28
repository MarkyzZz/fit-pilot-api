<?php

namespace App\Models;

use App\Enums\MuscleGroupSlug;
use App\Enums\MuscleRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'name',
    'force',
    'level',
    'mechanic',
    'equipment',
    'category',
    'primary_muscles',
    'secondary_muscles',
    'instructions',
])]
class Exercise extends Model
{
    use HasFactory;

    /**
     * @return BelongsToMany<MuscleGroup, $this>
     */
    public function muscleGroups(): BelongsToMany
    {
        return $this->belongsToMany(MuscleGroup::class)->withPivot('role')->withTimestamps();
    }

    /**
     * Link the exercise to the muscle groups its dataset muscles map to.
     * A group reached by a primary muscle stays primary, even if a secondary muscle maps to it too.
     */
    public function syncMuscleGroups(): void
    {
        $roles = [];

        foreach ([MuscleRole::Secondary->value => $this->secondary_muscles, MuscleRole::Primary->value => $this->primary_muscles] as $role => $muscles) {
            foreach ($muscles as $muscle) {
                $slug = MuscleGroupSlug::fromDatasetMuscle($muscle);

                if ($slug !== null) {
                    $roles[$slug->value] = $role;
                }
            }
        }

        $groupIds = MuscleGroup::query()->whereIn('slug', array_keys($roles))->pluck('id', 'slug');

        $this->muscleGroups()->sync(
            $groupIds->mapWithKeys(static fn (int $id, string $slug): array => [$id => ['role' => $roles[$slug]]])->all(),
        );
    }

    protected function casts(): array
    {
        return [
            'primary_muscles' => 'array',
            'secondary_muscles' => 'array',
            'instructions' => 'array',
        ];
    }
}
