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
            'seller_reply.required' => 'Please enter a reply to the customer.',
            'seller_reply.min' => 'Your reply must be at least 2 characters.',
            'seller_reply.max' => 'Your reply may not exceed 2000 characters.',
        ];
    }
}
