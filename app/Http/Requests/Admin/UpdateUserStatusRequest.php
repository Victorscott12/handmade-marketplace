<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in([User::STATUS_ACTIVE, User::STATUS_BLOCKED])],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Please select an account status.',
            'status.in' => 'The account status is invalid.',
        ];
    }
}
