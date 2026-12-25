<?php

namespace App\Http\Requests\Mobile;

use App\Services\Map\CoordinateValidator;
use App\Services\Media\ImageUploadService;
use App\Services\Place\PlaceService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Cùng quy tắc với form đăng địa điểm trên web, thêm kiểm tra tọa độ GPS nằm trong Việt Nam.
 */
class StorePlaceRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:5', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'address' => ['required', 'string', 'max:255'],
            'province_id' => ['required', 'string', 'exists:provinces,id'],
            'category_id' => ['required', 'string', 'exists:categories,id'],
            'lat' => ['nullable', 'numeric', 'required_with:lng'],
            'lng' => ['nullable', 'numeric', 'required_with:lat'],
            'images' => ['required', 'array', 'min:1', 'max:'.PlaceService::MAX_IMAGES],
            'images.*' => [...ImageUploadService::rules('checkin'), 'mimes:jpeg,png,gif,webp'],
        ];
    }

    public function after(CoordinateValidator $coordinates): array
    {
        return [function (Validator $validator) use ($coordinates) {
            if ($this->filled('lat') && ! $validator->errors()->hasAny(['lat', 'lng'])
                && ! $coordinates->isValid($this->input('lat'), $this->input('lng'))) {
                $validator->errors()->add('lat', 'Vị trí này nằm ngoài Việt Nam.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Đặt tên cho địa điểm này nhé.',
            'title.min' => 'Tên địa điểm cần ít nhất 5 ký tự.',
            'address.required' => 'Cho mọi người biết địa chỉ để tìm đến.',
            'province_id.required' => 'Chọn tỉnh thành để đóng dấu hộ chiếu.',
            'category_id.required' => 'Chọn loại địa điểm.',
            'images.required' => 'Cần ít nhất một tấm ảnh.',
            'images.max' => 'Mỗi bài tối đa '.PlaceService::MAX_IMAGES.' ảnh.',
            'images.*.max' => 'Ảnh quá lớn.',
        ];
    }
}
