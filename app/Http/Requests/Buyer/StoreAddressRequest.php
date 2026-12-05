<?php

namespace App\Http\Requests\Buyer;

use Illuminate\Foundation\Http\FormRequest;

class StoreAddressRequest extends FormRequest
{
    /** Vietnamese phone number: 0xxxxxxxxx (10 digits) or +84xxxxxxxxx, 9-10 digits after the prefix. */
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
            'district'       => ['nullable', 'string', 'max:100'],   // district level was abolished on 01/07/2025
            'ward'           => ['required', 'string', 'max:100'],
            'address_line'   => ['required', 'string', 'max:255'],
            'is_default'     => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['receiver_phone.regex' => 'The receiver phone number is not valid (e.g. 0912345678).'];
    }

    public function attributes(): array
    {
        return [
            'district'     => 'district',
            'ward'         => 'ward',
            'address_line' => 'street address',
        ];
    }
}
