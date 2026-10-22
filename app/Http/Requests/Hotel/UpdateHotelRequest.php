<?php

namespace App\Http\Requests\Hotel;

use Illuminate\Foundation\Http\FormRequest;

class UpdateHotelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Quyền sở hữu được kiểm tra khi tìm khách sạn theo owner_id trong controller
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'star_rating' => ['nullable', 'numeric', 'min:0', 'max:5'],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:100'],
        ];
    }
}
