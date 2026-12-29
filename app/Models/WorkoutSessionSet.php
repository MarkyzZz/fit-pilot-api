<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'exercise_id',
    'position',
    'set_number',
    'planned_reps',
    'actual_reps',
    'weight',
    'completed_at',
])]
class WorkoutSessionSet extends Model
{
    use HasFactory;

    /**
     * @return BelongsTo<WorkoutSession, $this>
     */
    public function workoutSession(): BelongsTo
    {
        return $this->belongsTo(WorkoutSession::class);
    }

    /**
     * @return BelongsTo<Exercise, $this>
     */
    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }

    protected function casts(): array
    {
        return [
            'weight' => 'float',
            'completed_at' => 'datetime',
        ];
    }
}
