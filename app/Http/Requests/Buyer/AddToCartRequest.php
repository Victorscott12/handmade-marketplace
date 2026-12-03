<?php

namespace App\Http\Requests\Buyer;

use Illuminate\Foundation\Http\FormRequest;

class AddToCartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // đã có middleware auth + role ở routes/web.php
    }

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity'   => ['nullable', 'integer', 'min:1', 'max:' . config('checkout.max_quantity_per_item', 99)],
            'buy_now'    => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['product_id' => 'sản phẩm'];
    }

    public function quantity(): int
    {
        return (int) ($this->input('quantity') ?: 1);
    }
}
