<?php

namespace App\Observers;

use App\Models\Notification;
use Illuminate\Support\Facades\Http;

class NotificationObserver
{
    /**
     * Handle the Notification "created" event.
     */
    public function created(Notification $notification): void
    {
        // Lấy thông tin user sở hữu thông báo này thông qua quan hệ user()
        $user = $notification->user;

        // Nếu user có tồn tại và đã đăng ký OneSignal ID trên trình duyệt
        if ($user && !empty($user->onesignal_id)) {
            $this->sendBrowserPushNotification($user->onesignal_id, $notification);
        }
    }

    /**
     * Hàm gọi API đẩy thông báo qua OneSignal
     */
    protected function sendBrowserPushNotification(string $onesignalId, Notification $notification)
    {
        $appId = config('services.onesignal.app_id');
        $apiKey = config('services.onesignal.api_key');

        if (!$appId || !$apiKey) {
            return;
        }

        Http::withHeaders([
            'Authorization' => 'Basic ' . $apiKey,
            'Content-Type' => 'application/json',
        ])->post('https://onesignal.com/api/v1/notifications', [
            'app_id' => $appId,
            'include_player_ids' => [$onesignalId],
            'headings' => ['en' => $notification->title ?? 'Thông báo mới'],
            'contents' => ['en' => $notification->content ?? 'Bạn có một thông báo mới.'],
            'url' => $notification->action_url ? url($notification->action_url) : route('user.notifications'),
        ]);
    }
}
