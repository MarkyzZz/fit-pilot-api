<?php

namespace App\Repositories\MuscleGroup;

use App\Models\MuscleGroup;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

class MuscleGroupRepository implements MuscleGroupRepositoryInterface
{
    public function all(): Collection
    {
        return MuscleGroup::query()->orderBy('id')->get();
    }

    public function idsBySlug(array $slugs): SupportCollection
    {
        return MuscleGroup::query()->whereIn('slug', $slugs)->pluck('id', 'slug');
    }
}
