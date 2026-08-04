<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;
use App\Models\CategoryTranslation;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $checkinTypes = [
            'coffee'      => ['icon' => '☕'],
            'eatery'      => ['icon' => '🍽️'],
            'hotel'       => ['icon' => '🏨'],
            'motel'       => ['icon' => '🏠'],
            'attraction'  => ['icon' => '🗺️'],
            'checkin'     => ['icon' => '📸'],
        ];
        // Định nghĩa từ điển dịch mẫu cho các ngôn ngữ (có thể mở rộng thêm en, zh, v.v.)
        $translationsData = [
            'coffee' => [
                'vi' => 'Cà phê',
                'en' => 'Coffee & Tea',
            ],
            'eatery' => [
                'vi' => 'Quán ăn',
                'en' => 'Eatery & Restaurant',
            ],
            'hotel' => [
                'vi' => 'Khách sạn',
                'en' => 'Hotel',
            ],
            'motel' => [
                'vi' => 'Nhà nghỉ',
                'en' => 'Motel',
            ],
            'attraction' => [
                'vi' => 'Điểm tham quan',
                'en' => 'Attraction',
            ],
            'checkin' => [
                'vi' => 'Điểm check-in',
                'en' => 'Check-in Spot',
            ],
        ];

        foreach ($checkinTypes as $key => $data) {
            // Tạo hoặc cập nhật Category dựa theo slug gốc
            $category = Category::updateOrCreate(
                ['slug' => $key],
                [
                    'icon' => $data['icon'] ?? '📍',
                ]
            );

            // Thêm các bản dịch đa ngôn ngữ cho từng category
            if (isset($translationsData[$key])) {
                foreach ($translationsData[$key] as $locale => $name) {
                    CategoryTranslation::updateOrCreate(
                        [
                            'category_id' => $category->id,
                            'locale' => $locale,
                        ],
                        [
                            'name' => $name,
                        ]
                    );
                }
            }
        }
    }
}
