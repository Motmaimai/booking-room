<?php

namespace App\Services\Community;

use App\Models\Notification;
use App\Models\User;

/**
 * Gửi thông báo cho chủ bài viết khi có người tương tác (thích, lưu, bình luận).
 *
 * Thích / lưu được gộp: trong 24 giờ, các lượt mới chỉ cập nhật lại một thông báo
 * "<người mới nhất> và những người khác …" thay vì tạo thông báo mới.
 */
class ActivityNotifier
{
    /**
     * Thông báo dạng gộp. Không gửi khi người tương tác chính là chủ bài viết.
     *
     * @param  array{title: string, match: string, icon: string, single: string, group: string}  $activity
     *                                                                                                      `single` / `group` chứa :actor và :title.
     */
    public function aggregate(?string $ownerId, User $actor, array $activity, string $subject, string $actionUrl): void
    {
        if (! $this->shouldNotify($ownerId, $actor)) {
            return;
        }

        $replace = [':actor' => $actor->name, ':title' => $subject];

        $recent = Notification::query()
            ->where('user_id', $ownerId)
            ->where('action_url', $actionUrl)
            ->where('title', 'like', $activity['match'])
            ->where('created_at', '>=', now()->subHours(24))
            ->first();

        if ($recent) {
            $recent->update([
                'content' => strtr($activity['group'], $replace),
                'created_at' => now(),
                'read_at' => null,
            ]);

            return;
        }

        Notification::create([
            'user_id' => $ownerId,
            'title' => $activity['title'],
            'content' => strtr($activity['single'], $replace),
            'icon' => $activity['icon'],
            'type' => Notification::TYPE_INFO,
            'action_url' => $actionUrl,
        ]);
    }

    /**
     * Gỡ thông báo đã gửi khi người dùng bỏ thích / bỏ lưu.
     */
    public function retract(?string $ownerId, User $actor, string $titleMatch, string $actionUrl): void
    {
        if (! $this->shouldNotify($ownerId, $actor)) {
            return;
        }

        Notification::query()
            ->where('user_id', $ownerId)
            ->where('action_url', $actionUrl)
            ->where('type', Notification::TYPE_INFO)
            ->where('content', 'like', '%'.$actor->name.'%')
            ->where('title', 'like', $titleMatch)
            ->delete();
    }

    /**
     * Thông báo đơn lẻ (vd: bình luận mới).
     */
    public function notify(?string $ownerId, User $actor, string $title, string $content, string $icon, string $actionUrl): void
    {
        if (! $this->shouldNotify($ownerId, $actor)) {
            return;
        }

        Notification::create([
            'user_id' => $ownerId,
            'title' => $title,
            'content' => $content,
            'icon' => $icon,
            'type' => Notification::TYPE_INFO,
            'action_url' => $actionUrl,
        ]);
    }

    private function shouldNotify(?string $ownerId, User $actor): bool
    {
        return $ownerId !== null && $ownerId !== $actor->id;
    }
}
