<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Mail\UpcomingBookingAlert;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class SendUpcomingBookingAlerts extends Command
{
    // Lệnh gọi command trong terminal (hoặc schedule)
    protected $signature = 'booking:send-alerts';

    // Mô tả của lệnh
    protected $description = 'Kiểm tra và gửi mail nhắc nhở các booking sắp đến ngày check-in';

    public function handle()
    {
        $this->info('Bắt đầu quét dữ liệu booking sắp diễn ra...');
        $timezone = config('app.timezone', 'Asia/Ho_Chi_Minh');
        // Tìm các booking ngày mai check-in và trạng thái đã xác nhận (confirmed)
        $targetDate = now( $timezone)->addDay(1)->toDateString();

        $bookings = Booking::with(['hotel', 'roomType'])
            ->where('status', 'confirmed')
            ->whereDate('check_in_date', $targetDate)
            ->get();

        if ($bookings->isEmpty()) {
            $this->info('Không có booking nào thỏa mãn điều kiện ngày mai check-in.');
            return Command::SUCCESS;
        }

        foreach ($bookings as $booking) {
            try {
                // 1. Gửi mail cho người dùng (Khách đặt)
                if (!empty($booking->customer_email)) {
                    Mail::to($booking->customer_email)
                        ->send(new UpcomingBookingAlert($booking, 'customer'));
                }

                // 2. Gửi mail cho Hotel (Giả định trong Model Hotel anh có trường email nhận thông báo)
                if (!empty($booking->hotel->email)) {
                    Mail::to($booking->hotel->email)
                        ->send(new UpcomingBookingAlert($booking, 'hotel'));
                }

                $this->info("Đã gửi thông báo cho mã đơn: #{$booking->booking_code}");
            } catch (\Exception $e) {
                Log::error("Lỗi gửi mail alert cho đơn {$booking->id}: " . $e->getMessage());
                $this->error("Lỗi gửi mail mã đơn: #{$booking->booking_code}");
            }
        }

        $this->info('Hoàn thành tiến trình gửi thông báo!');
        return Command::SUCCESS;
    }
}
