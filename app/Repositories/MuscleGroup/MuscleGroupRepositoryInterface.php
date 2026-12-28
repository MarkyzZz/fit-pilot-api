<?php

namespace App\Repositories\MuscleGroup;

use App\Models\MuscleGroup;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

interface MuscleGroupRepositoryInterface
{
    /**
     * @return Collection<int, MuscleGroup>
     */
    public function all(): Collection;

    /**
     * @param  list<string>  $slugs
     * @return SupportCollection<string, int>
     */
    public function idsBySlug(array $slugs): SupportCollection;
}
