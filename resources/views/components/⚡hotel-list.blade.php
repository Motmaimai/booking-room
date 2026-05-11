<?php

use Livewire\Component;
use App\Models\Hotel;
use Illuminate\Support\Facades\Storage;

new class extends Component
{
    public function with()
    {
        return [
            'hotels' => Hotel::with(['images', 'roomTypes'])
                ->where('is_active', true) // Chỉ hiện khách sạn đang hoạt động
                ->get()
                ->map(function ($hotel) {
                    // Lấy ảnh chính hoặc ảnh đầu tiên
                    $primaryImage = $hotel->images->where('is_primary', true)->first()
                                    ?? $hotel->images->first();

                    // Lấy giá thấp nhất từ các loại phòng
                    $minPrice = $hotel->roomTypes->min('base_price') ?? 0;

                    return [
                        'id' => $hotel->id,
                        'name' => $hotel->name,
                        'slug' => $hotel->slug,
                        'address' => $hotel->address,
                        'star_rating' => $hotel->star_rating,
                        'image_url' => $primaryImage ? Storage::url($primaryImage->image) : 'https://picsum.photos/600/600',
                        'price' => $minPrice,
                    ];
                }),
        ];
    }
};
?>

<div class="max-w-[1600px] mx-auto px-6 py-8">
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 2xl:grid-cols-6 gap-x-6 gap-y-10">

        @foreach($hotels as $hotel)
            <a href="{{ route('hotels.show', $hotel['slug']) }}" class="flex flex-col gap-2 group cursor-pointer">
                {{-- Khu vực hình ảnh --}}
                <div class="relative aspect-square overflow-hidden rounded-xl bg-gray-100">
                    <img src="{{ $hotel['image_url'] }}"
                         class="object-cover w-full h-full group-hover:scale-105 transition-transform duration-300"
                         alt="{{ $hotel['name'] }}">

                    {{-- Nút yêu thích --}}
                    <button class="absolute top-3 right-3 text-white/90 drop-shadow-md hover:scale-110 transition z-10"
                            onclick="event.preventDefault(); /* Logic yêu thích ở đây */">
                        <i class="fa-regular fa-heart text-xl"></i>
                    </button>

                    {{-- Badge giảm giá hoặc Star rating nếu cần --}}
                    @if($hotel['star_rating'] > 0)
                        <div class="absolute bottom-3 left-3 bg-white/90 backdrop-blur-sm px-2 py-0.5 rounded-md text-[10px] font-bold shadow-sm">
                            {{ $hotel['star_rating'] }} SAO
                        </div>
                    @endif
                </div>

                {{-- Thông tin chữ --}}
                <div class="flex justify-between items-start pt-1">
                    <h3 class="font-bold text-[15px] truncate pr-2">{{ $hotel['name'] }}</h3>
                    <div class="flex items-center gap-1 text-sm shrink-0">
                        <i class="fa-solid fa-star text-[10px]"></i>
                        <span>{{ number_format(4.5 + (rand(0, 50)/100), 2) }}</span> {{-- Giả lập rating --}}
                    </div>
                </div>

                <p class="text-gray-500 text-[14px] leading-4 truncate">{{ $hotel['address'] }}</p>
                <p class="text-gray-400 text-[13px] leading-4">Cập nhật mới nhất</p>

                <p class="mt-1 text-[15px]">
                    @if($hotel['price'] > 0)
                        <span class="font-bold">₫{{ number_format($hotel['price'], 0, ',', '.') }}</span>
                        <span class="text-gray-500 font-light text-sm">/ đêm</span>
                    @else
                        <span class="text-rose-500 font-medium text-sm">Liên hệ để xem giá</span>
                    @endif
                </p>
            </a>
        @endforeach

        {{-- Hiển thị thông báo nếu không có khách sạn nào --}}
        @if($hotels->isEmpty())
            <div class="col-span-full py-20 text-center">
                <i class="fa-solid fa-hotel text-4xl text-gray-200 mb-4"></i>
                <p class="text-gray-500">Hiện chưa có khách sạn nào được đăng ký.</p>
            </div>
        @endif

    </div>
</div>
