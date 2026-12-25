<?php

namespace App\Http\Requests\Mobile;

use App\Services\Media\ImageUploadService;
use Illuminate\Foundation\Http\FormRequest;

/** Đổi email vẫn làm trên web vì cần xác thực lại. */
class UpdateProfileRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'bio' => ['sometimes', 'nullable', 'string', 'max:500'],
            'avatar' => [...ImageUploadService::rules('avatar', required: false), 'mimes:jpeg,png,gif,webp'],
        ];
    }
}
