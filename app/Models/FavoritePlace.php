<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class FavoritePlace extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'favorite_places';

    protected $fillable = [
        'user_id',
        'place_id',
    ];

    public function place()
    {
        return $this->belongsTo(Place::class);
    }
}
