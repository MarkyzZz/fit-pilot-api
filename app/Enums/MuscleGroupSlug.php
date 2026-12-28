<?php

namespace App\Enums;

use Illuminate\Support\Str;

/**
 * The muscle groups of the frontend body map.
 * The exercise dataset uses finer muscle names, which fromDatasetMuscle() maps onto these groups.
 */
enum MuscleGroupSlug: string
{
    case Chest = 'chest';
    case Back = 'back';
    case Shoulders = 'shoulders';
    case Biceps = 'biceps';
    case Triceps = 'triceps';
    case Forearms = 'forearms';
    case Abs = 'abs';
    case Quads = 'quads';
    case Hamstrings = 'hamstrings';
    case Glutes = 'glutes';
    case Calves = 'calves';

    public function label(): string
    {
        return Str::ucfirst($this->value);
    }

    public function bodySide(): BodySide
    {
        return match ($this) {
            self::Back, self::Triceps, self::Hamstrings, self::Glutes, self::Calves => BodySide::Back,
            default => BodySide::Front,
        };
    }

    /**
     * Map a muscle name from the exercise dataset to a group. Returns null for muscles the map doesn't show (neck).
     */
    public static function fromDatasetMuscle(string $muscle): ?self
    {
        return match ($muscle) {
            'chest' => self::Chest,
            'lats', 'middle back', 'lower back', 'traps' => self::Back,
            'shoulders' => self::Shoulders,
            'biceps' => self::Biceps,
            'triceps' => self::Triceps,
            'forearms' => self::Forearms,
            'abdominals' => self::Abs,
            'quadriceps', 'adductors', 'abductors' => self::Quads,
            'hamstrings' => self::Hamstrings,
            'glutes' => self::Glutes,
            'calves' => self::Calves,
            default => null,
        };
    }
}
