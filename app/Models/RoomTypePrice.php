<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;

class RoomTypePrice extends Model
{
    use HasUlids;

    protected $fillable = [
        'room_type_id',
        'day_of_week',
        'price',
    ];
}
