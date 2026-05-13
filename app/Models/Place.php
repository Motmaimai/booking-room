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
        'address', 'city', 'lat', 'lng', 'category', 'is_published'
    ];

    // Tự động tạo slug khi tạo title
    protected static function boot()
    {
        parent::boot();
        static::creating(function ($place) {
            $place->slug = Str::slug($place->title) . '-' . rand(1000, 9999);
        });
    }

    // Quan hệ với User (Người đăng)
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Quan hệ với hình ảnh
    public function images()
    {
        return $this->hasMany(PlaceImage::class);
    }

    // Lấy ảnh chính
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
}
