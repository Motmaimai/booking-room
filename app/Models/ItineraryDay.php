<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class ItineraryDay extends Model
{
    use HasUuids;

    protected $fillable = ['itinerary_id', 'day_number', 'title', 'activities', 'note'];

    protected $casts = [
        'activities' => 'array',
    ];
}
