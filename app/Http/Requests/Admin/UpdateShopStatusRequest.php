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
            'status.required' => 'Vui lòng chọn trạng thái duyệt cửa hàng.',
            'status.in' => 'Trạng thái cửa hàng không hợp lệ.',
            'reject_reason.required_if' => 'Vui lòng nhập lý do từ chối cửa hàng.',
            'reject_reason.max' => 'Lý do từ chối không được vượt quá 255 ký tự.',
        ];
    }
}
