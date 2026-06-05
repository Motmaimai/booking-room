<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\Place;

new class extends Component
{
    public function with()
    {
        // 1. Đếm tổng số địa điểm
        $totalPlacesCount = Place::where('is_published', true)->count();

        // 2. Lấy danh sách Top 10 địa điểm hot nhất hệ thống
        $trendingPlaces = Place::where('is_published', true)
            ->withCount('likes')
            ->with(['primaryImage'])
            ->orderByDesc('likes_count')
            ->orderByDesc('views')
            ->take(10)
            ->get();

        // Map lại dữ liệu để lấy kèm URL ảnh, tránh xử lý logic phức tạp trong Blade
        $placesData = $trendingPlaces->map(function ($place, $index) {
            return [
                'rank' => $index + 1,
                'title' => $place->title,
                'slug' => $place->slug,
                'city' => $place->city,
                'likes_count' => $place->likes_count,
                'image' => $place->primaryImage->image,
            ];
        });

        // Tách thành 2 nhóm cho 2 cột chạy so le nhau (Mỗi cột 5 bài)
        $leftColPlaces = $placesData->slice(0, 5);
        $rightColPlaces = $placesData->slice(5, 10);


        return [
            'totalPlacesCount' => $totalPlacesCount,
            'leftColPlaces' => $leftColPlaces,
            'rightColPlaces' => $rightColPlaces,
        ];
    }
}
?>

<!-- THAY ĐỔI CẤU TRÚC CONTAINER: Thay hidden thành grid để hiện trên mobile, chỉnh h-[300px] trên mobile và h-[700px] trên lg -->
<div class="w-full grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-2 gap-3 lg:gap-4 relative h-[300px] sm:h-[400px] lg:h-[700px] overflow-hidden rounded-2xl border border-slate-100 bg-slate-50/50 p-1.5 lg:p-2">

    <!-- CSS ANIMATION CHO HIỆU ỨNG CUỘN VÔ TẬN -->
    <style>
        @keyframes scrollUp {
            0% { transform: translateY(0); }
            100% { transform: translateY(-50%); }
        }
        .animate-scroll-up {
            animation: scrollUp 20s linear infinite;
        }
        .animate-scroll-up-delayed {
            animation: scrollUp 25s linear infinite;
        }
    </style>

    <!-- LỚP MỜ TRÊN VÀ DƯỚI: Đổi màu gradient sang trắng/slate để tiệp với nền sáng mới của anh -->
    <div class="absolute inset-x-0 top-0 h-10 lg:h-16 bg-gradient-to-b from-white to-transparent z-20 pointer-events-none"></div>
    <div class="absolute inset-x-0 bottom-0 h-10 lg:h-16 bg-gradient-to-t from-white to-transparent z-20 pointer-events-none"></div>

    <!-- CỘT TRÁI: Hiện ở cả mobile và PC (Thu nhỏ card trên mobile bằng cách bọc một lớp scale chỉnh size) -->
    <div class="relative h-full overflow-hidden group/left">
        <div class="space-y-3 lg:space-y-4 animate-scroll-up group-hover/left:[animation-play-state:paused] cursor-pointer origin-top">
            <!-- Vòng lặp 1 -->
            @foreach($leftColPlaces as $item)
                <div class="transform scale-95 sm:scale-100 transition-transform origin-top">
                    @include('livewire.partials.hero-card', ['item' => $item])
                </div>
            @endforeach
            <!-- Vòng lặp 2 (Nhân bản tạo hiệu ứng lặp vô tận) -->
            @foreach($leftColPlaces as $item)
                <div class="transform scale-95 sm:scale-100 transition-transform origin-top">
                    @include('livewire.partials.hero-card', ['item' => $item])
                </div>
            @endforeach
        </div>
    </div>

    <!-- CỘT PHẢI: Ẩn trên mobile nhỏ (để đỡ rối mắt và thu hẹp không gian), hiện từ màn hình sm (tablet) trở lên -->
    <div class="relative h-full overflow-hidden hidden sm:block group/right pt-6 lg:pt-12">
        <div class="space-y-3 lg:space-y-4 animate-scroll-up-delayed group-hover/right:[animation-play-state:paused] cursor-pointer origin-top">
            <!-- Vòng lặp 1 -->
            @foreach($rightColPlaces as $item)
                @include('livewire.partials.hero-card', ['item' => $item])
            @endforeach
            <!-- Vòng lặp 2 (Nhân bản) -->
            @foreach($rightColPlaces as $item)
                @include('livewire.partials.hero-card', ['item' => $item])
            @endforeach
        </div>
    </div>

</div>
