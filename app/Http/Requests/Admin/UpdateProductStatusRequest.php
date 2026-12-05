<?php

namespace App\Http\Requests\Admin;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('reject_reason')) {
            $reason = trim((string) $this->input('reject_reason'));
            $this->merge([
                'reject_reason' => $reason !== '' ? $reason : null,
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'status' => [
                'required',
                Rule::in([
                    Product::STATUS_ACTIVE,
                    Product::STATUS_REJECTED,
                    Product::STATUS_HIDDEN,
                ]),
            ],
            'reject_reason' => [
                'nullable',
                'required_if:status,'.Product::STATUS_REJECTED,
                'string',
                'max:255',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Please select a product moderation status.',
            'status.in' => 'The product status is invalid.',
            'reject_reason.required_if' => 'Please enter a reason for rejecting the product.',
            'reject_reason.max' => 'The rejection reason may not exceed 255 characters.',
        ];
    }
}
