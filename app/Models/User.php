<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use App\Mail\ResetPasswordMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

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
        'avatar', // Đường dẫn ảnh đại diện
        'bio',    // Thêm vào đây để lưu được tiểu sử phượt thủ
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

    public function getAvatarUrlAttribute()
    {
        if ($this->avatar) {
            return Storage::url($this->avatar);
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

    /**
     * Viết đè phương thức gửi thông báo quên mật khẩu mặc định của Laravel
     * Chuyển hướng sang dùng Class Custom Mailable Blade độc lập
     *
     * @param  string  $token
     * @return void
     */
    public function sendPasswordResetNotification($token)
    {
        Mail::to($this->email)->send(new ResetPasswordMail($token, $this->email));
    }
}
