<?php

namespace App\Http\Requests;

use App\Models\WorkoutSession;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddWorkoutSessionSetRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var WorkoutSession $session */
        $session = $this->route('workoutSession');

        return [
            'position' => [
                'required',
                'integer',
                Rule::exists('workout_session_sets', 'position')->where('workout_session_id', $session->id),
            ],
        ];
    }
}
