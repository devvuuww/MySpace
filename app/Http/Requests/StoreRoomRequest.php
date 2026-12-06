<?php

namespace App\Http\Requests;

use App\Models\Room;
use App\Models\User;
use App\Support\UploadedDocumentValidator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->role === User::GA_STAFF;
    }

    public function rules(): array
    {
        return [
            'code' => ['nullable', 'string', 'max:30'],
            'name' => ['required', 'string', 'max:100'],
            'building' => ['required', 'string', 'max:60'],
            'category' => ['nullable', 'string', 'max:60'],
            'category_id' => ['nullable', 'integer', 'exists:room_categories,id'],
            'capacity' => ['required', 'integer', 'min:1'],
            'dimensions' => ['required', 'string', 'max:50'],
            'operating_hours' => ['required', 'string', 'max:50'],
            'lead_time_days' => ['required', 'integer', 'min:1'],
            'description' => ['nullable', 'string'],
            'fixed_assets' => ['nullable', 'string'],
            'room_rules' => ['nullable', 'string'],
            'facility_rules' => ['nullable', 'string'],
            'photo' => ['nullable', 'file', 'max:5120'],
            'layout_image' => ['nullable', 'file', 'max:5120'],
            'status' => ['nullable', 'string', Rule::in([Room::AVAILABLE, Room::CLOSED, Room::UNDER_RENOVATION])],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => __('errors_myspace.ga.room_name_required'),
            'building.required' => __('errors_myspace.ga.room_building_required'),
            'capacity.required' => __('errors_myspace.ga.room_capacity_required'),
            'capacity.integer' => __('errors_myspace.ga.room_capacity_min'),
            'capacity.min' => __('errors_myspace.ga.room_capacity_min'),
            'dimensions.required' => __('errors_myspace.ga.room_dimensions_required'),
            'operating_hours.required' => __('errors_myspace.ga.room_operating_hours_required'),
            'lead_time_days.required' => __('errors_myspace.ga.room_lead_time_required'),
            'lead_time_days.integer' => __('errors_myspace.ga.room_lead_time_min'),
            'lead_time_days.min' => __('errors_myspace.ga.room_lead_time_min'),
            'photo.file' => __('errors_myspace.documents.wrong_file_type'),
            'photo.max' => __('errors_myspace.documents.file_too_large'),
            'photo.uploaded' => __('errors_myspace.documents.file_too_large'),
            'layout_image.file' => __('errors_myspace.documents.wrong_file_type'),
            'layout_image.max' => __('errors_myspace.documents.file_too_large'),
            'layout_image.uploaded' => __('errors_myspace.documents.file_too_large'),
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            foreach (['photo', 'layout_image'] as $field) {
                if ($v->errors()->has($field) || ! $this->hasFile($field)) {
                    continue;
                }
                $err = UploadedDocumentValidator::validate(
                    $this->file($field),
                    __('errors_myspace.documents.wrong_file_type'),
                    __('errors_myspace.documents.file_too_large')
                );
                if ($err !== null) {
                    $v->errors()->add($field, $err);
                }
            }
        });
    }
}
