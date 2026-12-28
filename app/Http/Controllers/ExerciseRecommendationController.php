<?php

namespace App\Http\Controllers;

use App\Enums\PerPage;
use App\Http\Requests\ExerciseRecommendationRequest;
use App\Http\Resources\ExerciseRecommendationResource;
use App\Repositories\Exercise\ExerciseRepositoryInterface;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ExerciseRecommendationController extends Controller
{
    public function __construct(private readonly ExerciseRepositoryInterface $exercises) {}

    public function __invoke(ExerciseRecommendationRequest $request): AnonymousResourceCollection
    {
        return ExerciseRecommendationResource::collection($this->exercises->recommendations(
            $request->validated('muscle_groups'),
            $request->enum('per_page', PerPage::class) ?? PerPage::default(),
        ));
    }
}
