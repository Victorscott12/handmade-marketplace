<?php

namespace App\Http\Requests\Buyer;

use Illuminate\Foundation\Http\FormRequest;

class StoreAddressRequest extends FormRequest
{
    /** Số điện thoại VN: 0xxxxxxxxx (10 số) hoặc +84xxxxxxxxx, cho phép 9-10 số sau đầu số. */
    public const PHONE_REGEX = '/^(0|\+84)[0-9]{9,10}$/';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'receiver_name'  => ['required', 'string', 'max:100'],
            'receiver_phone' => ['required', 'string', 'regex:' . self::PHONE_REGEX],
            'province'       => ['required', 'string', 'max:100'],
            'district'       => ['nullable', 'string', 'max:100'],   // cấp huyện đã bỏ từ 01/07/2025
            'ward'           => ['required', 'string', 'max:100'],
            'address_line'   => ['required', 'string', 'max:255'],
            'is_default'     => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['receiver_phone.regex' => 'Số điện thoại người nhận không đúng định dạng (ví dụ 0912345678).'];
    }

    public function attributes(): array
    {
        return [
            'district'     => 'quận/huyện',
            'ward'         => 'phường/xã',
            'address_line' => 'số nhà, tên đường',
        ];
    }
}
