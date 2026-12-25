<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use App\Mail\ResetPasswordMail;
use App\Services\Media\ImageUploadService;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Filament\Models\Contracts\FilamentUser;
use App\Notifications\VerifyEmail;
use Filament\Panel;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements FilamentUser, MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles, HasUlids;

    /**
     * Định nghĩa các hằng số Role để tránh dùng "magic strings" trong code.
     */
    const ROLE_SUPER_ADMIN = 'super_admin';
    const ROLE_ADMIN = 'admin';
    const ROLE_ROOM_OWNER = 'room_owner';
    const ROLE_HOTEL_OWNER = 'hotel_owner';
    const ROLE_USER = 'user';

    const STATUS_ACTIVE = 'active';
    const STATUS_BLOCKED = 'blocked';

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
        'last_seen_at', // Thêm vào đây để lưu thời gian online gần nhất
        'ip_address', // Thêm vào đây để lưu IP
        'device_type', // Thêm vào đây để lưu loại thiết bị
        'browser_name', // Thêm vào đây để lưu tên trình duyệt
        'browser_version', // Thêm vào đây để lưu phiên bản trình duyệt
        'platform_name', // Thêm vào đây để lưu tên hệ điều hành
        'platform_version', // Thêm vào đây để lưu phiên bản hệ điều hành
        'device_model', // Thêm vào đây để lưu model thiết bị (nếu là mobile)
        'cover_photo',
        'locale',
        'is_verified',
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
            'last_seen_at' => 'datetime', // Thêm dòng này vào đây bro nhé
            'is_verified' => 'boolean',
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

    public static function getStatuses(): array
    {
        return [
            self::STATUS_ACTIVE  => 'Hoạt động (Active)',
            self::STATUS_BLOCKED => 'Đang khóa (Blocked)',
        ];
    }

    public static function getRoles(): array
    {
        return [
            self::ROLE_SUPER_ADMIN  => 'Super Admin (Hệ thống)',
            self::ROLE_ADMIN        => 'Quản trị viên (Admin)',
            self::ROLE_HOTEL_OWNER  => 'Chủ khách sạn (Hotel Owner)',
            self::ROLE_ROOM_OWNER   => 'Chủ phòng/Homestay (Room Owner)',
            self::ROLE_USER         => 'Khách hàng (User)',
        ];
    }

    public function getCoverPhotoUrlAttribute()
    {
        if ($this->cover_photo) {
            return Storage::url($this->cover_photo);
        }

        return 'https://ui-avatars.com/api/?name=' . urlencode($this->name) . '&color=FFFFFF&background=F43F5E';
    }

    public function getAvatarUrlAttribute()
    {
        if ($this->avatar) {
            return ImageUploadService::publicUrl(ImageUploadService::variantPath($this->avatar, 320));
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

    public function sendEmailVerificationNotification()
    {
        $this->notify(new VerifyEmail);
    }

    public function places()
    {
        return $this->hasMany(Place::class);
    }

    public function visits()
    {
        return $this->hasMany(PlaceVisit::class);
    }

    /** Những người mà người dùng này đang theo dõi. */
    public function following()
    {
        return $this->belongsToMany(self::class, 'user_follows', 'follower_id', 'followed_id')->withTimestamps();
    }

    public function followers()
    {
        return $this->belongsToMany(self::class, 'user_follows', 'followed_id', 'follower_id')->withTimestamps();
    }

    public function itineraries()
    {
        return $this->hasMany(Itinerary::class);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        // Hoặc nếu bro dùng Spatie Permission:
        return $this->hasRole('admin') || $this->hasRole('super_admin');
    }

    public function isOnline(): bool
    {
        return $this->last_seen_at && $this->last_seen_at->gt(now()->subMinutes(5));
    }

    public function wallet()
    {
        return $this->hasOne(Wallet::class);
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }
}
