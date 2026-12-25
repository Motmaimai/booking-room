<?php

namespace App\Http\Requests;

use App\Services\Media\ImageUploadService;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            'phone' => ['nullable', 'string', 'max:20'],
            'bio' => ['nullable', 'string', 'max:500'],
            'avatar' => [...ImageUploadService::rules('avatar', required: false), 'mimes:jpeg,png,gif,webp'],
            'cover_photo' => [...ImageUploadService::rules('cover', required: false), 'mimes:jpeg,png,gif,webp'],
        ];
    }
}
