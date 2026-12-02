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
            'faculty_unit_id' => ['nullable', 'integer', 'exists:faculty_units,id'],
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
}
