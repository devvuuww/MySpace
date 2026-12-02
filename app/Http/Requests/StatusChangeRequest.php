<?php

namespace App\Http\Requests;

use App\Models\Request as RequestModel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StatusChangeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('status') && is_string($this->input('status'))) {
            $this->merge(['status' => strtoupper($this->input('status'))]);
        }
    }

    public function rules(): array
    {
        return [
            'status' => [
                'required',
                'string',
                Rule::in([
                    RequestModel::PENDING,
                    RequestModel::APPROVED,
                    RequestModel::REJECTED,
                    RequestModel::CANCELLED,
                    RequestModel::RELEASED,
                ]),
            ],
            'reason' => ['required_if:status,' . RequestModel::REJECTED, 'nullable', 'string', 'max:1000'],
        ];
    }
}
