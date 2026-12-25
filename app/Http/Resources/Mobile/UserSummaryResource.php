<?php

namespace App\Http\Resources\Mobile;

use App\Models\User;
use App\Services\Media\ImageUploadService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Thông tin công khai của một người dùng (không có email / số điện thoại).
 *
 * @mixin User
 */
class UserSummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'avatar' => $this->avatar ? ImageUploadService::publicUrl(ImageUploadService::variantPath($this->avatar, 320)) : null,
            'is_verified' => (bool) $this->is_verified,
        ];
    }
}
