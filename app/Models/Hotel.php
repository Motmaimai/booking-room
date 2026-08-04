<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Hotel extends Model
{
    use HasUlids;

    protected $fillable = [
        'owner_id',
        'name',
        'slug',
        'description',
        'phone',
        'email',
        'country',
        'province_id',
        'district',
        'address',
        'star_rating',
        'checkin_time',
        'checkout_time',
        'is_active',
        'lat',
        'lng'
    ];

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function province()
    {
        return $this->belongsTo(Province::class);
    }

    public function roomTypes()
    {
        return $this->hasMany(RoomType::class);
    }

    public function amenities()
    {
        return $this->belongsToMany(Amenity::class, 'hotel_amenities');
    }

    public function images(): HasMany
    {
        return $this->hasMany(HotelImage::class, 'hotel_id');
    }

    public function primaryImage()
    {
        return $this->hasOne(HotelImage::class)->where('is_primary', true);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function getAverageRatingAttribute()
    {
        return round($this->reviews()->where('is_visible', true)->avg('rating'), 1) ?: 0;
    }
}
