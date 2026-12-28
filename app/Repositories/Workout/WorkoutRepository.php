<?php

namespace App\Repositories\Workout;

use App\Enums\PerPage;
use App\Models\User;
use App\Models\Workout;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class WorkoutRepository implements WorkoutRepositoryInterface
{
    public function withExercises(Workout $workout): Workout
    {
        return $workout->load(['workoutExercises.exercise', 'exercises.muscleGroups']);
    }

    public function paginateForUser(User $user, PerPage $perPage): LengthAwarePaginator
    {
        return Workout::query()
            ->whereBelongsTo($user)
            ->withCount('workoutExercises')
            ->with('exercises.muscleGroups')
            ->latest()
            ->latest('id')
            ->paginate($perPage->value)
            ->withQueryString();
    }
}
