<?php

namespace App\Http\Requests\Buyer;

use App\Models\Order;
use App\Services\VnpayService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Validates the checkout form: a saved address OR a new address, payment method, note. */
class PlaceOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function usesNewAddress(): bool
    {
        return $this->input('address_id') === 'new';
    }

    public function rules(): array
    {
        $new = fn () => $this->usesNewAddress();

        return [
            'address_id' => [
                'required',
                Rule::when(! $this->usesNewAddress(), [
                    'integer',
                    Rule::exists('addresses', 'id')->where('user_id', $this->user()->id), // only the user's own addresses are allowed
                ]),
            ],

            'receiver_name'  => [Rule::requiredIf($new), 'nullable', 'string', 'max:100'],
            'receiver_phone' => [Rule::requiredIf($new), 'nullable', 'string', 'regex:' . StoreAddressRequest::PHONE_REGEX],
            'province'       => [Rule::requiredIf($new), 'nullable', 'string', 'max:100'],
            'district'       => ['nullable', 'string', 'max:100'],
            'ward'           => [Rule::requiredIf($new), 'nullable', 'string', 'max:100'],
            'address_line'   => [Rule::requiredIf($new), 'nullable', 'string', 'max:255'],
            'save_address'   => ['nullable', 'boolean'],

            'payment_method' => ['required', Rule::in([Order::PAYMENT_COD, Order::PAYMENT_BANK_TRANSFER, Order::PAYMENT_VNPAY])],
            'note'           => ['nullable', 'string', 'max:500'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($this->input('payment_method') === Order::PAYMENT_VNPAY
                    && app(VnpayService::class)->mode() === VnpayService::MODE_OFF) {
                    $validator->errors()->add('payment_method', 'VNPay is currently unavailable, please choose another payment method.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'address_id.required'  => 'Please choose or enter a delivery address.',
            'address_id.exists'    => 'The delivery address is not valid.',
            'receiver_phone.regex' => 'The receiver phone number is not valid (e.g. 0912345678).',
            'payment_method.required' => 'Please choose a payment method.',
            'payment_method.in'       => 'The payment method is not valid.',
        ];
    }

    public function attributes(): array
    {
        return [
            'address_id'     => 'delivery address',
            'district'       => 'district',
            'ward'           => 'ward',
            'address_line'   => 'street address',
            'payment_method' => 'payment method',
            'note'           => 'note',
        ];
    }
}
