<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;

class RoomTypeImage extends Model
{
    use HasUlids;

    protected $fillable = [
        'room_type_id',
        'name',
        'image',
        'is_primary',
        'sort_order'
    ];

    public function roomType()
    {
        return $this->belongsTo(RoomType::class);
    }
}
