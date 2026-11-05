<?php

namespace App\Services\Telegram;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Contracts\Auth\Factory as Auth;

/**
 * Xác định ai đã thực hiện thao tác (dựa trên người đang đăng nhập khi sự kiện xảy ra).
 */
class ActorResolver
{
    public const CUSTOMER = 'customer';

    public const HOTEL = 'hotel';

    public const ADMIN = 'admin';

    public const SYSTEM = 'system';

    public const LABELS = [
        self::CUSTOMER => 'Khách hàng',
        self::HOTEL => 'Chủ khách sạn',
        self::ADMIN => 'Quản trị viên',
        self::SYSTEM => 'Hệ thống',
    ];

    public function __construct(private readonly Auth $auth) {}

    public function user(): ?User
    {
        $user = $this->auth->guard()->user();

        return $user instanceof User ? $user : null;
    }

    public function isAdmin(?User $user): bool
    {
        return $user !== null && $user->hasAnyRole([User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN]);
    }

    /**
     * Vai trò của người đang thao tác đối với một đơn đặt phòng.
     */
    public function forBooking(Booking $booking): string
    {
        $user = $this->user();

        return match (true) {
            $user === null => self::SYSTEM,
            $this->isAdmin($user) => self::ADMIN,
            $booking->user_id === $user->id => self::CUSTOMER,
            $booking->hotel?->owner_id === $user->id => self::HOTEL,
            default => self::SYSTEM,
        };
    }

    /**
     * "Tên (vai trò)" của người đang thao tác, hoặc "Hệ thống".
     */
    public function describe(?string $role = null): string
    {
        $user = $this->user();

        if (! $user) {
            return self::LABELS[self::SYSTEM];
        }

        $role ??= $this->isAdmin($user) ? self::ADMIN : null;

        return $user->name.($role ? ' ('.self::LABELS[$role].')' : '');
    }
}
