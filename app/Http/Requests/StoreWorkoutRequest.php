<?php

namespace App\Http\Requests;

use App\Data\Workout\CreateWorkoutData;
use App\Data\Workout\CreateWorkoutExerciseData;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreWorkoutRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'exercises' => ['required', 'array', 'min:1', 'max:50'],
            'exercises.*.exercise_id' => ['required', 'integer', 'exists:exercises,id'],
            'exercises.*.sets' => ['required', 'integer', 'min:1', 'max:20'],
            'exercises.*.reps' => ['required', 'integer', 'min:1', 'max:100'],
            'exercises.*.rest_seconds' => ['nullable', 'integer', 'min:0', 'max:600'],
        ];
    }

    public function toData(): CreateWorkoutData
    {
        return new CreateWorkoutData(
            name: $this->validated('name'),
            notes: $this->validated('notes'),
            exercises: collect($this->validated('exercises'))
                ->map(CreateWorkoutExerciseData::fromArray(...))
                ->values()
                ->all(),
        );
    }
}
