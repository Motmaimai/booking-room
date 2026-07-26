<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ItineraryLike extends Model
{
    use HasFactory, HasUlids;

    // Các thuộc tính có thể gán hàng loạt
    protected $fillable = [
        'user_id',
        'itinerary_id',
    ];

    /**
     * Mối quan hệ: Một lượt like thuộc về một người dùng.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Mối quan hệ: Một lượt like thuộc về một địa điểm.
     */
    public function itinerary()
    {
        return $this->belongsTo(Itinerary::class);
    }
}
