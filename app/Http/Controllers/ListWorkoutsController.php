<?php

namespace App\Http\Controllers;

use App\Enums\PerPage;
use App\Http\Requests\ListWorkoutsRequest;
use App\Http\Resources\WorkoutResource;
use App\Repositories\Workout\WorkoutRepositoryInterface;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListWorkoutsController extends Controller
{
    public function __construct(private readonly WorkoutRepositoryInterface $workouts) {}

    public function __invoke(ListWorkoutsRequest $request): AnonymousResourceCollection
    {
        return WorkoutResource::collection($this->workouts->paginateForUser(
            $request->user(),
            $request->enum('per_page', PerPage::class) ?? PerPage::default(),
        ));
    }
}
