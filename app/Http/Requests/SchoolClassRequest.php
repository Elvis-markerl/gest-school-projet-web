<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SchoolClassRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $class = $this->route('schoolClass');

        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('classes', 'name')->ignore($class?->id)],
            'level' => ['required', 'string', 'max:50'],
            'tuition_fee' => ['required', 'integer', 'min:0'],
        ];
    }
}
