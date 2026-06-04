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
        $rightColPlaces = $placesData->slice(5, 5);


        return [
            'totalPlacesCount' => $totalPlacesCount,
            'leftColPlaces' => $leftColPlaces,
            'rightColPlaces' => $rightColPlaces,
        ];
    }
}
?>

<div class="lg:col-span-5 hidden lg:grid grid-cols-2 gap-4 relative h-[520px] overflow-hidden rounded-2xl border border-white/5 bg-slate-950/20 p-2">
    <!-- CSS ANIMATION SẠCH SẼ CHO HIỆU ỨNG CUỘN VÔ TẬN -->
    <style>
        @keyframes scrollUp {
            0% { transform: translateY(0); }
            100% { transform: translateY(-50%); }
        }
        .animate-scroll-up {
            animation: scrollUp 20s linear infinite;
        }
        .animate-scroll-up-delayed {
            /* Chạy tốc độ khác đi một chút tạo sự so le độc đáo */
            animation: scrollUp 25s linear infinite;
        }
    </style>
    <!-- LỚP MỜ TRÊN VÀ DƯỚI: Giúp tạo hiệu ứng biến mất nghệ thuật khi thẻ chạy ra mép khung -->
    <div class="absolute inset-x-0 top-0 h-16 bg-gradient-to-b from-[#0f172a] to-transparent z-20 pointer-events-none"></div>
    <div class="absolute inset-x-0 bottom-0 h-16 bg-gradient-to-t from-[#0f172a] to-transparent z-20 pointer-events-none"></div>

    <!-- CỘT TRÁI: CHẠY TỪ DƯỚI LÊN TRÊN -->
    <div class="relative h-full overflow-hidden group/left">
        <div class="space-y-4 animate-scroll-up group-hover/left:[animation-play-state:paused] cursor-pointer">
            <!-- Vòng lặp 1 -->
            @foreach($leftColPlaces as $item)
                @include('livewire.partials.hero-card', ['item' => $item])
            @endforeach
            <!-- Vòng lặp 2 (Nhân bản để tạo hiệu ứng cuộn vô tận không vết đứt) -->
            @foreach($leftColPlaces as $item)
                @include('livewire.partials.hero-card', ['item' => $item])
            @endforeach
        </div>
    </div>

    <!-- CỘT PHẢI: CHẠY SO LE LỆCH NHỊP (Hoặc chạy ngược chiều tùy thích, ở đây cho chạy chậm hơn) -->
    <div class="relative h-full overflow-hidden group/right pt-12">
        <div class="space-y-4 animate-scroll-up-delayed group-hover/right:[animation-play-state:paused] cursor-pointer">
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
