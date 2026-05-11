<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;

class HotelImage extends Model
{
    use HasUlids;

    protected $fillable = [
        'hotel_id',
        'image',
        'is_primary',
        'sort_order',
    ];

    public function hotel()
    {
        return $this->belongsTo(Hotel::class, 'hotel_id');
    }
}
