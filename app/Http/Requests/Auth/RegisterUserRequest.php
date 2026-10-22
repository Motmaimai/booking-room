<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules;

class RegisterUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'role' => ['required', 'in:room_owner,hotel_owner,user'],
            'hotel_name' => ['required_if:role,hotel_owner', 'nullable', 'string', 'max:255'],
            'hotel_phone' => ['required_if:role,hotel_owner', 'nullable', 'string', 'max:20'],
            'city' => ['required_if:role,hotel_owner', 'nullable', 'string', 'max:100'],
            'address' => ['required_if:role,hotel_owner', 'nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            // Name
            'name.required' => 'Vui lòng nhập họ tên.',
            'name.string' => 'Họ tên phải là chuỗi ký tự.',
            'name.max' => 'Họ tên không được vượt quá 255 ký tự.',

            // Email
            'email.required' => 'Vui lòng nhập địa chỉ email.',
            'email.string' => 'Email phải là chuỗi ký tự.',
            'email.email' => 'Địa chỉ email không đúng định dạng.',
            'email.max' => 'Email không được vượt quá 255 ký tự.',
            'email.unique' => 'Địa chỉ email này đã được sử dụng.',

            // Password
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.confirmed' => 'Mật khẩu xác nhận không khớp.',

            // Role
            'role.required' => 'Vui lòng chọn vai trò tài khoản.',
            'role.in' => 'Vai trò không hợp lệ.',

            // Hotel Owner Conditional Fields
            'hotel_name.required_if' => 'Vui lòng nhập tên khách sạn.',
            'hotel_name.max' => 'Tên khách sạn không được vượt quá 255 ký tự.',

            'hotel_phone.required_if' => 'Vui lòng nhập số điện thoại khách sạn.',
            'hotel_phone.max' => 'Số điện thoại không được vượt quá 20 ký tự.',

            'city.required_if' => 'Vui lòng chọn hoặc nhập thành phố.',
            'city.max' => 'Tên thành phố không được vượt quá 100 ký tự.',

            'address.required_if' => 'Vui lòng nhập địa chỉ khách sạn.',
            'address.max' => 'Địa chỉ không được vượt quá 255 ký tự.',
        ];
    }
}
