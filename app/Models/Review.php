<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Review extends Model
{
    use HasUlids;

    protected $fillable = [
        'hotel_id',
        'user_id',
        'booking_id',
        'rating',
        'comment',
        'cleanliness',
        'service',
        'location',
        'value',
        'is_visible',
    ];

    /**
     * Quan hệ với Khách sạn
     */
    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    /**
     * Quan hệ với Người dùng
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Quan hệ với Đơn đặt phòng
     */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * Quan hệ với danh sách ảnh thực tế của review
     */
    public function images(): HasMany
    {
        return $this->hasMany(ReviewImage::class);
    }
}
