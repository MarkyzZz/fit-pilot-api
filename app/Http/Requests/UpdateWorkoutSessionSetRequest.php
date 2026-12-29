<?php

namespace App\Http\Requests;

use App\Data\WorkoutSession\WorkoutSessionSetData;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateWorkoutSessionSetRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'actual_reps' => ['present', 'nullable', 'integer', 'min:0', 'max:100'],
            'weight' => ['present', 'nullable', 'numeric', 'min:0', 'max:1000', 'decimal:0,2'],
            'completed' => ['required', 'boolean'],
        ];
    }

    public function toData(): WorkoutSessionSetData
    {
        return new WorkoutSessionSetData(
            actualReps: $this->filled('actual_reps') ? $this->integer('actual_reps') : null,
            weight: $this->filled('weight') ? $this->float('weight') : null,
            completed: $this->boolean('completed'),
        );
    }
}
