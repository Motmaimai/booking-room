<?php

namespace App\Http\Resources\Mobile;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Bình luận của địa điểm (PlaceComment) hoặc con dấu trong sổ lưu bút (PlaceVisit). */
class CommentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'user' => new UserSummaryResource($this->user),
            'content' => $this->content ?? $this->note,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
