<?php

namespace App\Http\Requests\Mobile;

use App\Http\Requests\Auth\RegisterUserRequest;
use App\Models\User;

/**
 * Đăng ký trên app: luôn là khách check-in, vai trò gửi từ client bị bỏ qua.
 */
class RegisterRequest extends RegisterUserRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['role' => User::ROLE_USER]);
    }

    public function rules(): array
    {
        return [...parent::rules(), 'device_name' => ['required', 'string', 'max:100']];
    }
}
