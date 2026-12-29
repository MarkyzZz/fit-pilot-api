<?php

namespace App\Http\Resources;

use App\Models\WorkoutSessionSet;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin WorkoutSessionSet
 */
class WorkoutSessionSetResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'setNumber' => $this->set_number,
            'plannedReps' => $this->planned_reps,
            'actualReps' => $this->actual_reps,
            'weight' => $this->weight,
            'completedAt' => $this->completed_at,
        ];
    }
}
