<?php

namespace App\Http\Requests;

use App\Enums\PerPage;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExerciseRecommendationRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'muscle_groups' => ['required', 'array', 'min:1'],
            'muscle_groups.*' => ['required', 'string', 'distinct', 'exists:muscle_groups,slug'],
            'per_page' => ['sometimes', 'integer', Rule::enum(PerPage::class)],
        ];
    }
}
