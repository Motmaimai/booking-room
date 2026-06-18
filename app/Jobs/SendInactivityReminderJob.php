<?php

namespace App\Jobs;

use App\Models\User;
use App\Mail\InactivityReminderMail; // File Mail sẽ tạo ở bước sau
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Exception;
use Carbon\Carbon;

class SendInactivityReminderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Số lần thử lại tối đa nếu job lỗi (ví dụ: lỗi kết nối SMTP)
     */
    public $tries = 3;

    /**
     * Thời gian chờ trước khi thử lại (giây)
     */
    public $backoff = 60;

    protected $user;

    /**
     * Create a new job instance.
     */
    public function __construct(User $user)
    {
        // Sử dụng SerializesModels giúp truyền Model qua Queue một cách tối ưu
        $this->user = $user;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // 1. Kiểm tra nếu tài khoản bị khóa thì bỏ qua[cite: 3]
        if ($this->user->status === User::STATUS_BLOCKED) {
            return;
        }

        // 2. LẤY MỐC THỜI GIAN: Đúng 7 ngày trước tính từ thời điểm Job này chạy
        $sevenDaysAgo = Carbon::now()->subDays(7);

        // 3. ĐIỀU KIỆN CHẶN SPAM:
        // Nếu user có 'last_seen_at' mới hơn mốc 7 ngày trước (tức là họ mới vào dưới 7 ngày)
        // hoặc nếu họ chưa từng vào (last_seen_at bị null - tùy anh quyết định, ở đây ta check nếu có tương tác mới)
        if ($this->user->last_seen_at && $this->user->last_seen_at->gt($sevenDaysAgo)) {
            return; // Hủy không gửi mail nữa, thoát luôn!
        }

        // Thực hiện gửi mail nếu thỏa mãn tất cả điều kiện[cite: 3]
        Mail::to($this->user->email)->send(new InactivityReminderMail($this->user));
    }
}
