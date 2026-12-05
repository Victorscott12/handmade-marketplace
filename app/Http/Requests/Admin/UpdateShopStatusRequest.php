<?php

namespace App\Http\Requests\Admin;

use App\Models\Shop;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateShopStatusRequest extends FormRequest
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
                    Shop::STATUS_APPROVED,
                    Shop::STATUS_REJECTED,
                    Shop::STATUS_SUSPENDED,
                ]),
            ],
            'reject_reason' => [
                'nullable',
                'required_if:status,'.Shop::STATUS_REJECTED,
                'string',
                'max:255',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Please select a shop moderation status.',
            'status.in' => 'The shop status is invalid.',
            'reject_reason.required_if' => 'Please enter a reason for rejecting the shop.',
            'reject_reason.max' => 'The rejection reason may not exceed 255 characters.',
        ];
    }
}
