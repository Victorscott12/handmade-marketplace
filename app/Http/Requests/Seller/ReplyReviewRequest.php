<?php

namespace App\Http\Requests\Seller;

use Illuminate\Foundation\Http\FormRequest;

class ReplyReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isSeller();
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('seller_reply')) {
            $this->merge([
                'seller_reply' => trim((string) $this->input('seller_reply')),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'seller_reply' => ['required', 'string', 'min:2', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'seller_reply.required' => 'Vui lòng nhập nội dung phản hồi cho khách hàng.',
            'seller_reply.min' => 'Phản hồi phải có ít nhất 2 ký tự.',
            'seller_reply.max' => 'Phản hồi không được vượt quá 2000 ký tự.',
        ];
    }
}
