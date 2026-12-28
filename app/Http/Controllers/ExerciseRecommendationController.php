<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExerciseRecommendationRequest;
use App\Http\Resources\ExerciseRecommendationResource;
use App\Repositories\Exercise\ExerciseRepositoryInterface;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ExerciseRecommendationController extends Controller
{
    private const int DEFAULT_PER_PAGE = 12;

    public function __construct(private readonly ExerciseRepositoryInterface $exercises) {}

    /**
     * Exercises that target at least one selected muscle group.
     * Ranked by selected groups hit as primary, then by all selected groups hit, then by name.
     */
    public function __invoke(ExerciseRecommendationRequest $request): AnonymousResourceCollection
    {
        return ExerciseRecommendationResource::collection($this->exercises->recommendations(
            $request->validated('muscle_groups'),
            $request->validated('per_page', self::DEFAULT_PER_PAGE),
        ));
    }
}
