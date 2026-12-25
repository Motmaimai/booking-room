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

    /** Nguồn tọa độ */
    public const LOCATION_SOURCE_USER = 'user';

    public const LOCATION_SOURCE_ADMIN = 'admin';

    public const LOCATION_SOURCE_GEOCODED = 'geocoded';

    /** Trạng thái tọa độ (null: chưa kiểm tra) */
    public const LOCATION_VERIFIED = 'verified';       // quản trị viên đã xác minh — không bao giờ bị ghi đè tự động

    public const LOCATION_AUTO = 'auto';               // geocoding tự lưu (độ tin cậy đạt ngưỡng), chưa xác minh

    public const LOCATION_NEEDS_REVIEW = 'needs_review'; // có ứng viên, chờ xác nhận / tọa độ bất thường

    public const LOCATION_FAILED = 'failed';           // geocoding không tìm được vị trí đủ tin cậy

    protected $casts = [
        'geocode_candidate' => 'array',
        'location_checked_at' => 'datetime',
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

    /** Con dấu "Tôi đã đến đây" của những người đã ghé (app mobile). */
    public function visits()
    {
        return $this->hasMany(PlaceVisit::class)->latest();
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
