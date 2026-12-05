<?php

namespace App\Http\Requests\Buyer;

use Illuminate\Foundation\Http\FormRequest;

class StoreReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('comment')) {
            $this->merge([
                'comment' => trim((string) $this->input('comment')),
            ]);
        }

        if ($this->has('order_item_id') && $this->input('order_item_id') === '') {
            $this->merge(['order_item_id' => null]);
        }
    }

    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['required', 'string', 'min:5', 'max:2000'],
            'order_item_id' => ['nullable', 'integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'rating.required' => 'Please select a star rating (1 to 5 stars).',
            'rating.integer' => 'The star rating must be a whole number.',
            'rating.min' => 'The minimum star rating is 1.',
            'rating.max' => 'The maximum star rating is 5.',
            'comment.required' => 'Please enter your review.',
            'comment.min' => 'Your review must be at least 5 characters.',
            'comment.max' => 'Your review may not exceed 2000 characters.',
        ];
    }
}
