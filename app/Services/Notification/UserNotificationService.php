<?php

namespace App\Services\Notification;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Hộp thư thông báo của người dùng: thông báo riêng (user_id) và thông báo hệ thống gửi tất cả (user_id = null).
 */
class UserNotificationService
{
    /**
     * @return Builder<Notification>
     */
    public function visibleTo(User $user): Builder
    {
        return Notification::query()->where(function (Builder $query) use ($user) {
            $query->whereNull('user_id')->orWhere('user_id', $user->id);
        });
    }

    public function paginate(User $user, int $perPage = 10): LengthAwarePaginator
    {
        return $this->visibleTo($user)->latest()->paginate($perPage);
    }

    /**
     * @return Collection<int, Notification>
     */
    public function latest(User $user, int $limit = 10): Collection
    {
        return $this->visibleTo($user)->latest()->take($limit)->get();
    }

    public function unreadCount(?User $user): int
    {
        return $user ? $this->visibleTo($user)->whereNull('read_at')->count() : 0;
    }

    /**
     * Đánh dấu một thông báo là đã đọc. Trả về null nếu thông báo không thuộc về người dùng.
     * Dùng `$notification->wasChanged('read_at')` để biết lần gọi này có thực sự đổi trạng thái hay không.
     */
    public function markAsRead(User $user, string $notificationId): ?Notification
    {
        $notification = $this->visibleTo($user)->whereKey($notificationId)->first();

        if ($notification && is_null($notification->read_at)) {
            $notification->update(['read_at' => now()]);
        }

        return $notification;
    }

    /**
     * @return int Số thông báo vừa được đánh dấu đã đọc.
     */
    public function markAllAsRead(User $user): int
    {
        return $this->visibleTo($user)->whereNull('read_at')->update(['read_at' => now()]);
    }
}
