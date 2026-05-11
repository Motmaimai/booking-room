<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;

class AmenityRoomType extends Model
{
    use HasUlids;

     protected $fillable = [
        'amenity_id',
        'room_type_id'
    ];

}
