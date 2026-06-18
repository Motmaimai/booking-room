<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Jobs\SendInactivityReminderJob;
use Illuminate\Console\Command;
use Carbon\Carbon;

class SendWeeklyInactivityReminders extends Command
{
    /**
     * Lệnh chạy command trong terminal
     */
    protected $signature = 'checkinnao:send-inactivity-reminders';

    /**
     * Mô tả command
     */
    protected $description = 'Quét và đẩy vào hàng đợi các user đã 1 tuần không đăng nhập vào hệ thống';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Bắt đầu quét danh sách user...');

        // Mốc thời gian tròn 7 ngày trước (hoặc tính từ 7 ngày trở lên)
        $oneWeekAgo = Carbon::now()->subDays(7);

        /**
         * Giải pháp tối ưu: Sử dụng chunkById để không load toàn bộ user cùng lúc vào RAM
         * Chỉ quét những user có trạng thái Active và không thuộc nhóm Admin/Super Admin nếu cần
         */
        User::where('status', User::STATUS_ACTIVE)
            ->where('last_seen_at', '<=', $oneWeekAgo)
            ->chunkById(200, function ($users) {
                foreach ($users as $user) {
                    // Đẩy từng user vào Queue Job
                    SendInactivityReminderJob::dispatch($user);
                }
            });

        $this->info('Đã đẩy toàn bộ danh sách user đủ điều kiện vào Queue thành công!');
    }
}
