<?php

namespace App\Http\Requests\Map;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class MapPlacesRequest extends FormRequest
{
    /** Độ rộng tối đa của khung nhìn (độ) — đủ cho toàn cảnh Việt Nam trên màn hình rộng, chặn truy vấn cả thế giới */
    private const MAX_SPAN = 90;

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
            // west,south,east,north
            'bbox' => ['required', 'string', 'regex:/^-?\d{1,3}(\.\d+)?,-?\d{1,2}(\.\d+)?,-?\d{1,3}(\.\d+)?,-?\d{1,2}(\.\d+)?$/'],
            'zoom' => ['nullable', 'numeric', 'between:0,22'],
            'province_id' => ['nullable', 'string', 'exists:provinces,id'],
            'category_id' => ['nullable', 'string', 'exists:categories,id'],
            'q' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->has('bbox')) {
                return;
            }

            [$west, $south, $east, $north] = $this->bbox();

            if ($west < -180 || $east > 180 || $south < -90 || $north > 90 || $west >= $east || $south >= $north) {
                $validator->errors()->add('bbox', 'Khung bản đồ không hợp lệ (west,south,east,north).');
            } elseif ($east - $west > self::MAX_SPAN || $north - $south > self::MAX_SPAN) {
                $validator->errors()->add('bbox', 'Khung bản đồ quá rộng.');
            }
        }];
    }

    /**
     * @return array{0: float, 1: float, 2: float, 3: float}
     */
    public function bbox(): array
    {
        return array_map('floatval', explode(',', (string) $this->input('bbox')));
    }
}
