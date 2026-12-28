<?php

namespace App\Http\Controllers;

use App\Enums\MuscleRole;
use App\Http\Requests\ExerciseRecommendationRequest;
use App\Http\Resources\ExerciseRecommendationResource;
use App\Models\Exercise;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ExerciseRecommendationController extends Controller
{
    private const int DEFAULT_PER_PAGE = 12;

    /**
     * Exercises that target at least one selected muscle group.
     * Ranked by selected groups hit as primary, then by all selected groups hit, then by name.
     */
    public function __invoke(ExerciseRecommendationRequest $request): AnonymousResourceCollection
    {
        $slugs = $request->validated('muscle_groups');
        $selected = static fn (Builder|BelongsToMany $query) => $query->whereIn('muscle_groups.slug', $slugs);

        $exercises = Exercise::query()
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
            ->paginate($request->validated('per_page', self::DEFAULT_PER_PAGE))
            ->withQueryString();

        return ExerciseRecommendationResource::collection($exercises);
    }
}
