<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'name',
    'force',
    'level',
    'mechanic',
    'equipment',
    'category',
    'primary_muscles',
    'secondary_muscles',
    'instructions',
])]
class Exercise extends Model
{
    use HasFactory;

    /**
     * @return BelongsToMany<MuscleGroup, $this>
     */
    public function muscleGroups(): BelongsToMany
    {
        return $this->belongsToMany(MuscleGroup::class)->withPivot('role')->withTimestamps();
    }

    protected function casts(): array
    {
        return [
            'primary_muscles' => 'array',
            'secondary_muscles' => 'array',
            'instructions' => 'array',
        ];
    }
}
