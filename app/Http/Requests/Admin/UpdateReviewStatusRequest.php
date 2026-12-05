<?php

namespace App\Http\Requests\Admin;

use App\Models\Review;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateReviewStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in([Review::STATUS_VISIBLE, Review::STATUS_HIDDEN])],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Please select a review visibility status.',
            'status.in' => 'The review status is invalid.',
        ];
    }
}
