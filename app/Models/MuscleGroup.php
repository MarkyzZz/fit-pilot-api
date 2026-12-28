<?php

namespace App\Models;

use App\Enums\BodySide;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'slug',
    'name',
    'body_side',
])]
class MuscleGroup extends Model
{
    use HasFactory;

    /**
     * @return BelongsToMany<Exercise, $this>
     */
    public function exercises(): BelongsToMany
    {
        return $this->belongsToMany(Exercise::class)->withPivot('role')->withTimestamps();
    }

    protected function casts(): array
    {
        return [
            'body_side' => BodySide::class,
        ];
    }
}
