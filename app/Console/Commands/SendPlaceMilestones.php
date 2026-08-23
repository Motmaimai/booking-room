<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Mail\PlaceMilestoneMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;

class SendPlaceMilestones extends Command
{
    protected $signature = 'places:send-milestones';
    protected $description = 'Gửi email tri ân khi user đạt mốc lượt xem địa điểm';

    // Các mốc lượt xem cấu hình sẵn (giống phong cách Google)
    protected array $milestones = [1000, 5000, 10000, 50000, 100000, 150000, 500000, 1000000];

    public function handle()
    {
        // Lấy danh sách các user có tổng view từ các place của họ
        User::has('places')->chunk(100, function ($users) {
            foreach ($users as $user) {
                // Tính tổng views từ tất cả các place đã đăng của user
                $totalViews = $user->places()->sum('views');

                foreach ($this->milestones as $milestone) {
                    // Nếu vượt mốc và chưa từng nhận email mốc này
                    if ($totalViews >= $milestone) {
                        $exists = DB::table('user_milestones')
                            ->where('user_id', $user->id)
                            ->where('milestone', $milestone)
                            ->exists();

                        if (!$exists) {
                            // Ghi nhận đã đạt mốc
                            DB::table('user_milestones')->insert([
                                'user_id' => $user->id,
                                'milestone' => $milestone,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);

                            // Gửi mail (vào hàng đợi queue để tối ưu hiệu năng)
                            Mail::to($user->email)->queue(new PlaceMilestoneMail($user, $totalViews));

                            $this->info("Đã gửi email mốc {$milestone} views cho user: {$user->email}");
                        }
                    }
                }
            }
        });

        $this->info('Hoàn tất quét mốc lượt xem địa điểm.');
    }
}
