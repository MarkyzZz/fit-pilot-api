<?php

namespace App\Repositories\Workout;

use App\Enums\PerPage;
use App\Models\User;
use App\Models\Workout;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface WorkoutRepositoryInterface
{
    public function withExercises(Workout $workout): Workout;

    /**
     * @return LengthAwarePaginator<int, Workout>
     */
    public function paginateForUser(User $user, PerPage $perPage): LengthAwarePaginator;
}
