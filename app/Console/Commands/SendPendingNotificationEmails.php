<?php


namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\Notification;
use App\Mail\UnreadNotificationsSummaryMail;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;

class SendPendingNotificationEmails extends Command
{
    protected $signature = 'notifications:send-unread-emails';
    protected $description = 'Gửi email tổng hợp thông báo chưa đọc cho người dùng, loại bỏ tin cũ';

    public function handle()
    {
        // Lấy danh sách user có thông báo chưa đọc
        User::has('notifications')->chunkById(100, function ($users) {
            foreach ($users as $user) {
                // Lọc các thông báo: Chưa đọc, chưa từng gửi mail, và MỚI PHÁT SINH trong 7 ngày gần nhất
                $unreadNotifications = $user->notifications()
                    ->whereNull('read_at')
                    ->whereNull('emailed_at')
                    ->where('created_at', '>=', Carbon::now()->subDays(7)) // Tránh dính tin từ mấy năm trước
                    ->latest()
                    ->get();

                if ($unreadNotifications->isEmpty()) {
                    continue;
                }

                // Thực hiện gửi email cho user
                Mail::to($user->email)->send(new UnreadNotificationsSummaryMail($unreadNotifications));

                // Đánh dấu các thông báo này là đã gửi email để không bị lặp lại ở lần sau
                $notificationIds = $unreadNotifications->pluck('id');
                Notification::whereIn('id', $notificationIds)->update([
                    'emailed_at' => Carbon::now()
                ]);
            }
        });

        $this->info('Đã quét và gửi email thông báo thành công!');
    }
}
