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

    public function likes()
    {
        return $this->hasMany(ItineraryLike::class);
    }

    public function isLikedBy($user)
    {
        if (!$user) return false;
        return $this->likes()->where('user_id', $user->id)->exists();
    }

    public function favoriteItineraries(): HasMany
    {
        return $this->hasMany(FavoriteItinerary::class, 'itinerary_id');
    }

    public function isFavoritedBy($user)
    {
        if (!$user) return false;
        return $this->favoriteItineraries()->where('user_id', $user->id)->exists();
    }

}
