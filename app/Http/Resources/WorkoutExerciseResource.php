<?php

namespace App\Http\Resources;

use App\Models\WorkoutExercise;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin WorkoutExercise
 */
class WorkoutExerciseResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'position' => $this->position,
            'sets' => $this->sets,
            'reps' => $this->reps,
            'restSeconds' => $this->rest_seconds,
            'exercise' => ExerciseSearchResource::make($this->whenLoaded('exercise')),
        ];
    }
}
