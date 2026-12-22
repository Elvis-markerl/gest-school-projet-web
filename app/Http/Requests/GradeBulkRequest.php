<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GradeBulkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'grades' => ['required', 'array'],
            'grades.*' => ['array'],
            'grades.*.interro1' => ['nullable', 'numeric', 'min:0', 'max:20'],
            'grades.*.interro2' => ['nullable', 'numeric', 'min:0', 'max:20'],
            'grades.*.devoir1' => ['nullable', 'numeric', 'min:0', 'max:20'],
            'grades.*.devoir2' => ['nullable', 'numeric', 'min:0', 'max:20'],
        ];
    }

    public function messages(): array
    {
        return [
            'grades.*.*.min' => 'Une note doit être comprise entre 0 et 20.',
            'grades.*.*.max' => 'Une note doit être comprise entre 0 et 20.',
            'grades.*.*.numeric' => 'Une note doit être un nombre.',
        ];
    }
}
