<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $student = $this->route('student');

        return [
            'matricule' => ['required', 'string', 'max:50', Rule::unique('students', 'matricule')->ignore($student?->id)],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'birth_date' => ['required', 'date', 'before:today'],
            'gender' => ['required', Rule::in(['M', 'F'])],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')],
            'guardian_name' => ['nullable', 'string', 'max:255'],
            'guardian_email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')],
            'guardian_phone' => ['nullable', 'string', 'max:30', 'required_with:guardian_email'],
        ];
    }
}
