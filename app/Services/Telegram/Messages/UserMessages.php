<?php

namespace App\Services\Telegram\Messages;

use App\Models\User;
use App\Services\Telegram\TelegramChannel;
use App\Services\Telegram\TelegramFormat as F;
use App\Services\Telegram\TelegramLinks;
use App\Services\Telegram\TelegramMessage;

class UserMessages
{
    public function registered(User $user): TelegramMessage
    {
        $roles = $user->getRoleNames()->map(fn ($role) => User::getRoles()[$role] ?? $role)->implode(', ');
        $isHotelOwner = $user->hasRole(User::ROLE_HOTEL_OWNER);

        $html = F::lines([
            F::title($isHotelOwner ? '🏨' : '🆕', $isHotelOwner ? 'Chủ khách sạn mới đăng ký' : 'Người dùng mới'),
            '',
            ['👤 Họ tên:', $user->name],
            ['📧 Email:', $user->email],
            ['🆔 User ID:', $user->id],
            ['🎭 Vai trò:', $roles ?: 'Chưa gán vai trò'],
            ['📱 Thiết bị:', collect([$user->device_type, $user->platform_name, $user->browser_name])->filter()->implode(' · ') ?: null],
            ['📅 Thời gian:', F::date($user->created_at, 'H:i d/m/Y')],
        ]);

        return new TelegramMessage(
            $isHotelOwner ? TelegramChannel::HOTEL : TelegramChannel::SOCIAL,
            'user.registered',
            $html,
            F::buttons([F::button('👤 Xem người dùng', TelegramLinks::admin('user', $user->id))]),
            "user.registered:{$user->id}",
        );
    }

    public function statusChanged(User $user, string $actor): TelegramMessage
    {
        $blocked = $user->status === User::STATUS_BLOCKED;

        $html = F::lines([
            $blocked ? F::title('🔒', 'Tài khoản bị khóa') : F::title('🔓', 'Tài khoản được mở khóa'),
            '',
            ['👤 Họ tên:', $user->name],
            ['📧 Email:', $user->email],
            ['🎭 Vai trò:', $user->getRoleNames()->map(fn ($role) => User::getRoles()[$role] ?? $role)->implode(', ') ?: null],
            ['👨‍💼 Thực hiện bởi:', $actor],
            ['🕒 Thời gian:', F::now()],
        ]);

        return new TelegramMessage(
            $user->hasRole(User::ROLE_HOTEL_OWNER) ? TelegramChannel::HOTEL : TelegramChannel::ADMIN,
            $blocked ? 'user.blocked' : 'user.unblocked',
            $html,
            F::buttons([F::button('👤 Xem người dùng', TelegramLinks::admin('user', $user->id))]),
            'user.status:'.$user->id.':'.$user->status.':'.now()->format('YmdHi'),
        );
    }
}
