<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Itinerary extends Model
{
    use HasUuids;

    protected $fillable = ['user_id', 'title', 'slug', 'thumbnail' , 'total_days', 'description', 'is_published'];

    public function days(): HasMany
    {
        return $this->hasMany(ItineraryDay::class)->orderBy('day_number', 'asc');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function comments() : HasMany
    {
        return $this->hasMany(ItineraryComment::class)->latest();
    }

}
