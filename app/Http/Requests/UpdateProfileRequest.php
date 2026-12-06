<?php

namespace App\Http\Requests;

use App\Models\RoomBooking;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('requester_type') && is_string($this->input('requester_type'))) {
            $this->merge(['requester_type' => strtoupper($this->input('requester_type'))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:20'],
            'npm_nik' => ['required', 'string', 'max:30'],
            'faculty_unit' => ['nullable', 'string', 'max:150'],
            'faculty_unit_id' => ['required_without:faculty_unit', 'nullable', 'integer', 'exists:faculty_units,id'],
            'study_program' => ['nullable', 'string', 'max:100'],
            'requester_type' => [
                'nullable',
                'string',
                Rule::in([
                    RoomBooking::STUDENT,
                    RoomBooking::ORGANIZATION,
                    RoomBooking::LECTURER,
                    RoomBooking::STAFF,
                ]),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => __('errors_myspace.profile.name_required'),
            'npm_nik.required' => __('errors_myspace.profile.npm_nik_required'),
            'faculty_unit_id.required_without' => __('errors_myspace.profile.faculty_required'),
            'faculty_unit_id.integer' => __('errors_myspace.profile.faculty_required'),
            'faculty_unit_id.exists' => __('errors_myspace.profile.faculty_required'),
            'phone.required' => __('errors_myspace.profile.phone_required'),
        ];
    }
}
