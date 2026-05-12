<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PlaceImage extends Model
{
    use HasFactory, HasUlids;

    protected $fillable = ['place_id', 'image_path', 'is_primary'];

    public function place()
    {
        return $this->belongsTo(Place::class);
    }
}
