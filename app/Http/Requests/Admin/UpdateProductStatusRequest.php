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
            'status.required' => 'Vui lòng chọn trạng thái duyệt sản phẩm.',
            'status.in' => 'Trạng thái sản phẩm không hợp lệ.',
            'reject_reason.required_if' => 'Vui lòng nhập lý do từ chối sản phẩm.',
            'reject_reason.max' => 'Lý do từ chối không được vượt quá 255 ký tự.',
        ];
    }
}
