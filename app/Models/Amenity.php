<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;

class Amenity extends Model
{
    use HasUlids;

    protected $fillable = [
        'name',
        'icon'
    ];

    public function hotels()
    {
        return $this->belongsToMany(Hotel::class, 'hotel_amenities');
    }

    public function roomTypes()
    {
        return $this->belongsToMany(RoomType::class, 'amenity_room_type');
    }

}
