<?php

namespace App\Models;

use App\Enums\WorkoutSessionStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'workout_id',
    'name',
    'status',
    'started_at',
    'finished_at',
    'paused_at',
    'paused_seconds',
])]
class WorkoutSession extends Model
{
    use HasFactory;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Workout, $this>
     */
    public function workout(): BelongsTo
    {
        return $this->belongsTo(Workout::class);
    }

    /**
     * @return HasMany<WorkoutSessionSet, $this>
     */
    public function sets(): HasMany
    {
        return $this->hasMany(WorkoutSessionSet::class)
            ->orderBy('position')
            ->orderBy('set_number');
    }

    protected function casts(): array
    {
        return [
            'status' => WorkoutSessionStatus::class,
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'paused_at' => 'datetime',
        ];
    }
}
