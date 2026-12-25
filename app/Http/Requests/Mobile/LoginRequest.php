<?php

namespace App\Http\Requests\Mobile;

use App\Http\Requests\Auth\LoginRequest as WebLoginRequest;

class LoginRequest extends WebLoginRequest
{
    public function rules(): array
    {
        return [...parent::rules(), 'device_name' => ['required', 'string', 'max:100']];
    }
}
