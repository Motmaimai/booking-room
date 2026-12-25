<?php

namespace App\Services\Community;

use App\Exceptions\BusinessException;
use App\Models\User;

class FollowService
{
    public function __construct(private readonly ActivityNotifier $notifier) {}

    /**
     * @return bool true nếu sau thao tác người dùng đang theo dõi.
     *
     * @throws BusinessException
     */
    public function toggle(User $follower, User $target): bool
    {
        if ($follower->is($target)) {
            throw new BusinessException('Bạn không thể tự theo dõi chính mình.');
        }

        $changes = $follower->following()->toggle([$target->id]);
        if ($changes['attached'] === []) {
            return false;
        }

        $this->notifier->notify(
            $target->id,
            $follower,
            'Người đồng hành mới 👣',
            $follower->name.' đã bắt đầu theo dõi hành trình của bạn',
            'fa-solid fa-user-plus text-rose-500',
            route('user.profile', $follower->id),
        );

        return true;
    }
}
