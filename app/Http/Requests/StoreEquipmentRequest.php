<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Support\UploadedDocumentValidator;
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
            'photo' => ['nullable', 'file', 'max:5120'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'standard_name.required' => __('errors_myspace.ga.equipment_name_required'),
            'standard_name.unique' => __('errors_myspace.ga.equipment_name_unique'),
            'category.required' => __('errors_myspace.ga.equipment_category_required'),
            'total_stock.required' => __('errors_myspace.ga.equipment_stock_required'),
            'total_stock.integer' => __('errors_myspace.ga.equipment_stock_min'),
            'total_stock.min' => __('errors_myspace.ga.equipment_stock_min'),
            'photo.file' => __('errors_myspace.documents.wrong_file_type'),
            'photo.max' => __('errors_myspace.documents.file_too_large'),
            'photo.uploaded' => __('errors_myspace.documents.file_too_large'),
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            if ($v->errors()->has('photo') || ! $this->hasFile('photo')) {
                return;
            }
            $err = UploadedDocumentValidator::validate(
                $this->file('photo'),
                __('errors_myspace.documents.wrong_file_type'),
                __('errors_myspace.documents.file_too_large')
            );
            if ($err !== null) {
                $v->errors()->add('photo', $err);
            }
        });
    }
}
