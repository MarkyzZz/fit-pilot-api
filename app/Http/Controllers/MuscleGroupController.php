<?php

namespace App\Http\Controllers;

use App\Http\Resources\MuscleGroupResource;
use App\Repositories\MuscleGroup\MuscleGroupRepositoryInterface;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MuscleGroupController extends Controller
{
    public function __construct(private readonly MuscleGroupRepositoryInterface $muscleGroups) {}

    /**
     * List all muscle groups.
     */
    public function __invoke(): AnonymousResourceCollection
    {
        return MuscleGroupResource::collection($this->muscleGroups->all());
    }
}
