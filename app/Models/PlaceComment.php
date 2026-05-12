<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;

class PlaceComment extends Model
{
    use HasFactory, HasUlids;

    // Tên bảng (nếu bạn không dùng số nhiều mặc định)
    protected $table = 'place_comments';

    protected $fillable = [
        'user_id',
        'place_id',
        'content',
    ];

    /**
     * Mối quan hệ: Một bình luận được viết bởi một người dùng.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Mối quan hệ: Một bình luận thuộc về một địa điểm cụ thể.
     */
    public function place()
    {
        return $this->belongsTo(Place::class);
    }

    /**
     * Định dạng thời gian hiển thị (tùy chọn)
     * Ví dụ: "2 giờ trước"
     */
    public function getCreatedAtForHumansAttribute()
    {
        return $this->created_at->diffForHumans();
    }
}
