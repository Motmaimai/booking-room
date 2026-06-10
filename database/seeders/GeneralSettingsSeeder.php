<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GeneralSettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $group = 'general';

        // Danh sách các cài đặt mẫu cho hệ thống Checkin Nào
        $settings = [
            'site_name'        => 'Checkin Nào',
            'site_email'       => 'contact@checkinnao.com',
            'site_phone'       => '0901234567',
            'site_contact'     => 'Hỗ trợ khách hàng Checkin Nào',
            'site_address'     => '123 Đường Số 1, Phường Bến Nghé, Quận 1, TP. Hồ Chí Minh',
            'logo'             => null, // Có thể cập nhật mảng chứa path ảnh sau
            'tax'              => '10',  // Thuế VAT (%)
            'floor_fee'        => '5',   // Phí sàn hệ thống (Ví dụ: 5%)
            'slogan'           => 'Khám phá và Đặt phòng nhanh chóng',
            'google_map'       => '<iframe src="https://www.google.com/maps/embed..."></iframe>',
            'site_facebook'    => 'https://facebook.com/checkinnao',
            'site_twitter'     => 'https://twitter.com/checkinnao',
            'site_instagram'   => 'https://instagram.com/checkinnao',
            'site_pinterest'   => 'https://pinterest.com/checkinnao',
            'meta_title'       => 'Checkin Nào - Nền tảng đặt phòng và homestay uy tín hàng đầu',
            'meta_description' => 'Tìm kiếm và đặt phòng khách sạn, homestay, biệt thự nghỉ dưỡng với giá tốt nhất tại Checkin Nào.',
            'meta_keywords'    => 'đặt phòng, homestay, khách sạn, du lịch, checkin nào, checkinnao',
        ];

        foreach ($settings as $name => $value) {
            // Kiểm tra xem cài đặt này đã tồn tại trong DB chưa để tránh trùng lặp unique(group, name)
            $exists = DB::table('settings')
                ->where('group', $group)
                ->where('name', $name)
                ->exists();

            if (!$exists) {
                DB::table('settings')->insert([
                    'id'         => (string) Str::ulid(), // Sinh mã ULID hợp lệ cho cột id char(26)
                    'group'      => $group,
                    'name'       => $name,
                    'locked'     => false,
                    // Quy đổi giá trị sang chuỗi JSON và bọc trong dấu ngoặc kép theo chuẩn Spatie Settings
                    'payload'    => json_encode($value, JSON_UNESCAPED_UNICODE),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}
