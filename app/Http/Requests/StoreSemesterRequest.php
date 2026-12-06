<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class StoreSemesterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->role === User::ITD_ADMIN;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('semester_name') && ! $this->has('name')) {
            $this->merge(['name' => $this->input('semester_name')]);
        }
        if ($this->has('name') && ! $this->has('semester_name')) {
            $this->merge(['semester_name' => $this->input('name')]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50'],
            'semester_name' => ['nullable', 'string', 'max:50'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => __('errors_myspace.ga.semester_name_required'),
            'start_date.required' => __('errors_myspace.event.date_required'),
            'start_date.date' => __('errors_myspace.event.date_required'),
            'end_date.required' => __('errors_myspace.event.date_required'),
            'end_date.date' => __('errors_myspace.event.date_required'),
            'end_date.after' => __('errors_myspace.ga.semester_end_after_start'),
        ];
    }
}
