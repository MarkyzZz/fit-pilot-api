<?php

namespace App\Repositories\Exercise;

use App\Enums\MuscleRole;
use App\Enums\PerPage;
use App\Models\Exercise;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ExerciseRepository implements ExerciseRepositoryInterface
{
    public function recommendations(array $muscleGroupSlugs, PerPage $perPage): LengthAwarePaginator
    {
        $selected = static fn (Builder|BelongsToMany $query) => $query->whereIn('muscle_groups.slug', $muscleGroupSlugs);

        return Exercise::query()
            ->whereHas('muscleGroups', $selected)
            ->with(['muscleGroups' => $selected])
            ->withCount([
                'muscleGroups as primary_match_count' => static fn (Builder $query) => $selected($query)
                    ->where('exercise_muscle_group.role', MuscleRole::Primary->value),
                'muscleGroups as match_count' => $selected,
            ])
            ->orderByDesc('primary_match_count')
            ->orderByDesc('match_count')
            ->orderBy('name')
            ->paginate($perPage->value)
            ->withQueryString();
    }
}
