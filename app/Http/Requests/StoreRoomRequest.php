<?php

namespace App\Http\Requests;

use App\Models\Room;
use App\Models\User;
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
            'photo' => ['nullable', 'file', 'image', 'max:5120'],
            'layout_image' => ['nullable', 'file', 'image', 'max:5120'],
            'status' => ['nullable', 'string', Rule::in([Room::AVAILABLE, Room::CLOSED, Room::UNDER_RENOVATION])],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'capacity.min' => 'Room capacity must be a positive integer (at least 1 person).',
            'lead_time_days.min' => 'Lead time must be at least 1 day.',
        ];
    }
}
