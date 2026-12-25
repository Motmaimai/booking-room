<?php

namespace App\Http\Requests\Mobile;

use Illuminate\Foundation\Http\FormRequest;

class FeedRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'scope' => ['nullable', 'in:latest,nearby,following'],
            'lat' => ['required_if:scope,nearby', 'nullable', 'numeric', 'between:-90,90'],
            'lng' => ['required_if:scope,nearby', 'nullable', 'numeric', 'between:-180,180'],
            'radius_km' => ['nullable', 'numeric', 'between:1,200'],
            'province_id' => ['nullable', 'string', 'exists:provinces,id'],
            'category_id' => ['nullable', 'string', 'exists:categories,id'],
            'q' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array{province_id?: ?string, category_id?: ?string, q?: ?string}
     */
    public function filters(): array
    {
        return $this->safe()->only(['province_id', 'category_id', 'q']);
    }
}
