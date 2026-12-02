<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBannerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('banner_title') && ! $this->has('title')) {
            $this->merge(['title' => $this->input('banner_title')]);
        }
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'placement_location' => ['nullable', 'string', 'max:255'],
            'banner_type' => ['nullable', 'string', 'max:100'],
            'banner_type_id' => ['nullable', 'integer', 'exists:banner_types,id'],
            'banner_location_id' => ['nullable', 'integer', 'exists:banner_locations,id'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'banner_size' => ['required', 'string', 'max:50'],
            'artwork_doc' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'approval_letter_doc' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'The banner title is mandatory.',
            'artwork_doc.required' => 'The artwork design file is mandatory.',
            'artwork_doc.mimes' => 'The artwork file must be a PDF, JPG, or PNG document.',
            'artwork_doc.max' => 'The artwork file may not exceed 5 MB.',
            'approval_letter_doc.required' => 'The faculty / unit approval letter is mandatory.',
            'approval_letter_doc.mimes' => 'The approval letter must be a PDF, JPG, or PNG document.',
            'approval_letter_doc.max' => 'The approval letter may not exceed 5 MB.',
            'end_date.after_or_equal' => 'The end date must be on or after the start date.',
        ];
    }
}
