<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Concerns\HasUlids;

class Place extends Model
{
    use HasFactory, HasUlids;

    protected $fillable = [
        'user_id', 'title', 'slug', 'description','views',
        'address', 'province_id', 'lat', 'lng', 'category_id', 'is_published'
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($place) {
            $place->slug = Str::slug($place->title) . '-' . rand(1000, 9999);
        });
    }

    public function province()
    {
        return $this->belongsTo(Province::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function images()
    {
        return $this->hasMany(PlaceImage::class);
    }

    public function primaryImage()
    {
        return $this->hasOne(PlaceImage::class)->where('is_primary', true);
    }

    public function likes()
    {
        return $this->hasMany(PlaceLike::class);
    }

    public function isLikedBy($user)
    {
        if (!$user) return false;
        return $this->likes()->where('user_id', $user->id)->exists();
    }

    public function comments()
    {
        return $this->hasMany(PlaceComment::class)->latest();
    }

    public function favoritePlaces()
    {
        return $this->hasMany(FavoritePlace::class, 'place_id');
    }

    public function isFavoritedBy($user)
    {
        if (!$user) return false;
        return $this->favoritePlaces()->where('user_id', $user->id)->exists();
    }
}
