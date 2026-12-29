<?php

namespace App\Http\Resources;

use App\Models\WorkoutSession;
use App\Models\WorkoutSessionSet;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * @mixin WorkoutSession
 */
class WorkoutSessionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'workoutId' => $this->workout_id,
            'name' => $this->name,
            'status' => $this->status,
            'startedAt' => $this->started_at,
            'finishedAt' => $this->finished_at,
            'pausedAt' => $this->paused_at,
            'pausedSeconds' => $this->paused_seconds,
            'exercises' => $this->whenLoaded('sets', fn (): Collection => $this->exercises()),
            'createdAt' => $this->created_at,
            'updatedAt' => $this->updated_at,
        ];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function exercises(): Collection
    {
        return $this->sets
            ->groupBy('position')
            ->map(static function (Collection $sets): array {
                /** @var WorkoutSessionSet $first */
                $first = $sets->first();

                return [
                    'position' => $first->position,
                    'exercise' => ExerciseSearchResource::make($first->exercise),
                    'sets' => WorkoutSessionSetResource::collection($sets),
                ];
            })
            ->values();
    }
}
