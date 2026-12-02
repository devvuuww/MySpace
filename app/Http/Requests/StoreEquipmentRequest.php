<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class StoreEquipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->role === User::GA_STAFF;
    }

    public function rules(): array
    {
        $itemId = $this->route('item') ? $this->route('item')->id : null;

        return [
            'standard_name' => ['required', 'string', 'max:150', 'unique:equipment_items,standard_name,' . $itemId],
            'detail' => ['nullable', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:50'],
            'total_stock' => ['required', 'integer', 'min:0'],
            'photo' => ['nullable', 'file', 'image', 'max:5120'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'total_stock.min' => 'Total stock must be a non-negative integer (0 or more).',
            'standard_name.unique' => 'An equipment item with this standard name already exists.',
        ];
    }
}
