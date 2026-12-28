<?php

namespace App\Repositories\Exercise;

use App\Enums\PerPage;
use App\Models\Exercise;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ExerciseRepositoryInterface
{
    /**
     * @param  list<string>  $muscleGroupSlugs
     * @return LengthAwarePaginator<int, Exercise>
     */
    public function recommendations(array $muscleGroupSlugs, PerPage $perPage): LengthAwarePaginator;
}
