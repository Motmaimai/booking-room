<?php

namespace App\Http\Requests\Mobile;

use Illuminate\Foundation\Http\FormRequest;

class StampVisitRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0'],
            'mocked' => ['nullable', 'boolean'],
            'note' => ['nullable', 'string', 'max:280'],
        ];
    }

    /**
     * @return array{lat: float, lng: float, accuracy: ?float, mocked: bool, note: ?string}
     */
    public function position(): array
    {
        return [
            'lat' => (float) $this->validated('lat'),
            'lng' => (float) $this->validated('lng'),
            'accuracy' => $this->filled('accuracy') ? (float) $this->validated('accuracy') : null,
            'mocked' => $this->boolean('mocked'),
            'note' => $this->validated('note'),
        ];
    }
}
