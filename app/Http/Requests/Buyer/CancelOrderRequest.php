<?php

namespace App\Http\Requests\Buyer;

use App\Support\OrderLabels;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CancelOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', Rule::in(OrderLabels::CANCEL_REASONS)],
            'detail' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.required' => 'Please choose a reason for cancelling.',
            'reason.in'       => 'The cancellation reason is not valid.',
        ];
    }

    /** Final reason stored in orders.cancel_reason (max 255 characters). */
    public function finalReason(): string
    {
        $detail = trim((string) $this->input('detail'));

        return mb_substr($this->input('reason') . ($detail !== '' ? ': ' . $detail : ''), 0, 250);
    }
}
