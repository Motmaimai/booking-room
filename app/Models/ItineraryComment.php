<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ItineraryComment extends Model
{
    protected $fillable = ['user_id', 'itinerary_id', 'comment'];

    public function user() {
        return $this->belongsTo(User::class);
    }
}
