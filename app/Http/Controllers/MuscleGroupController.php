<?php

namespace App\Http\Controllers;

use App\Http\Resources\MuscleGroupResource;
use App\Models\MuscleGroup;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MuscleGroupController extends Controller
{
    /**
     * List all muscle groups.
     */
    public function __invoke(): AnonymousResourceCollection
    {
        return MuscleGroupResource::collection(MuscleGroup::query()->orderBy('id')->get());
    }
}
