<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\Concerns\HasUlids;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles, HasUlids;

    /**
     * Định nghĩa các hằng số Role để tránh dùng "magic strings" trong code.
     */
    const ROLE_ADMIN = 'admin';
    const ROLE_ROOM_OWNER = 'room_owner'; // Chủ phòng đơn
    const ROLE_HOTEL_OWNER = 'hotel_owner'; // Chủ nhà nghỉ - khách sạn
    const ROLE_USER = 'user';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone', // Nên có số điện thoại để liên lạc chủ nhà
        'status', // Trạng thái tài khoản (active, blocked...)
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Helper methods để kiểm tra nhanh vai trò mà không cần gọi spatie methods trực tiếp
     */

    public function isAdmin(): bool
    {
        return $this->hasRole(self::ROLE_ADMIN);
    }

    public function isRoomOwner(): bool
    {
        return $this->hasRole(self::ROLE_ROOM_OWNER);
    }

    public function isHotelOwner(): bool
    {
        return $this->hasRole(self::ROLE_HOTEL_OWNER);
    }

    // Trong app/Models/User.php

    public function getProfilePhotoUrlAttribute()
    {
        if ($this->profile_photo_path) {
            return Storage::url($this->profile_photo_path);
        }

        return 'https://ui-avatars.com/api/?name=' . urlencode($this->name) . '&color=FFFFFF&background=F43F5E';
    }

    // Ví dụ về quan hệ: Nếu là chủ hotel thì có nhiều khách sạn
    public function hotels()
    {
        return $this->hasMany(Hotel::class, 'owner_id');
    }

    // Nếu là chủ phòng đơn
    public function rooms()
    {
        return $this->hasMany(Room::class, 'owner_id');
    }
}
