<?php

namespace App\Http\Requests\Buyer;

use App\Models\Order;
use App\Services\VnpayService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Validate form thanh toán: chọn địa chỉ có sẵn HOẶC nhập địa chỉ mới, phương thức thanh toán, ghi chú. */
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
                    Rule::exists('addresses', 'id')->where('user_id', $this->user()->id), // chỉ dùng địa chỉ của chính mình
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
                    $validator->errors()->add('payment_method', 'VNPay hiện chưa khả dụng, vui lòng chọn phương thức khác.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'address_id.required'  => 'Vui lòng chọn hoặc nhập địa chỉ giao hàng.',
            'address_id.exists'    => 'Địa chỉ giao hàng không hợp lệ.',
            'receiver_phone.regex' => 'Số điện thoại người nhận không đúng định dạng (ví dụ 0912345678).',
            'payment_method.required' => 'Vui lòng chọn phương thức thanh toán.',
            'payment_method.in'       => 'Phương thức thanh toán không hợp lệ.',
        ];
    }

    public function attributes(): array
    {
        return [
            'address_id'     => 'địa chỉ giao hàng',
            'district'       => 'quận/huyện',
            'ward'           => 'phường/xã',
            'address_line'   => 'số nhà, tên đường',
            'payment_method' => 'phương thức thanh toán',
            'note'           => 'ghi chú',
        ];
    }
}
