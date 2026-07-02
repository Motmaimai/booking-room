<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;

class RoomType extends Model
{
    use HasUlids;

    protected $fillable = [
        'hotel_id',
        'name',
        'description',
        'max_adults',
        'max_children',
        'bedrooms',
        'beds',
        'bathrooms',
        'base_price',
        'quantity',
        'room_size',
        'is_active'
    ];

    public function hotel()
    {
        return $this->belongsTo(Hotel::class);
    }

    public function images()
    {
        return $this->hasMany(RoomTypeImage::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function amenities()
    {
        return $this->belongsToMany(Amenity::class, 'amenity_room_type');
    }

    public function prices()
    {
        return $this->hasMany(RoomTypePrice::class);
    }
}
