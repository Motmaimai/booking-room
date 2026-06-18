<?php

use Livewire\Component;
use App\Models\Hotel;
use Illuminate\Support\Facades\Storage;
use Livewire\WithPagination;

new class extends Component
{
    public $sort = 'latest';
    public $minPrice = 0;
    public $maxPrice = 10000000;

    public function with()
    {
        $query = Hotel::with(['images', 'roomTypes', 'primaryImage'])
            ->where('is_active', true);

        if ($this->minPrice > 0 || $this->maxPrice < 10000000) {
            $query->whereHas('roomTypes', function($q) {
                $q->whereBetween('base_price', [$this->minPrice, $this->maxPrice]);
            });
        }

        // Xử lý sắp xếp
        switch ($this->sort) {
            case 'price_asc':
                // Sắp xếp theo giá tăng dần (cần join hoặc xử lý collection)
                $hotels = $query->get()->sortBy(fn($h) => $h->roomTypes->min('base_price'));
                break;
            case 'price_desc':
                $hotels = $query->get()->sortByDesc(fn($h) => $h->roomTypes->min('base_price'));
                break;
            case 'rating':
                // Giả định bạn có cột star_rating hoặc reviews_avg_rating
                $hotels = $query->orderBy('star_rating', 'desc')->get();
                break;
            default: // latest
                $hotels = $query->latest()->get();
                break;
        }

        return [
            'hotels' => $hotels->map(function ($hotel) {
                $primaryImage = $hotel->primaryImage ? $hotel->primaryImage->image : null;
                $minPrice = $hotel->roomTypes->min('base_price') ?? 0;

                return [
                    'id' => $hotel->id,
                    'name' => $hotel->name,
                    'slug' => $hotel->slug,
                    'address' => $hotel->address,
                    'star_rating' => $hotel->star_rating,
                    'image_url' => $primaryImage ? Storage::url($primaryImage) : 'https://picsum.photos/600/600',
                    'price' => $minPrice,
                ];
            }),
        ];
    }
};
?>

<div>
    <div class="sticky top-[80px] z-40 bg-white border-b border-gray-100 py-3 shadow-sm">
        <div class="max-w-[1600px] mx-auto px-6 flex items-center justify-between">

            <div class="flex items-center bg-gray-100 p-1 rounded-xl">
                <button wire:click="$set('sort', 'latest')"
                    class="px-4 py-2 text-xs font-bold rounded-lg transition-all {{ $sort == 'latest' ? 'bg-white shadow-sm text-black' : 'text-gray-500 hover:text-black' }}">
                    {{ __('883d0b8e-761a-4852-9624-a1a32ea66e86') }}
                </button>
                <button wire:click="$set('sort', 'rating')"
                    class="px-4 py-2 text-xs font-bold rounded-lg transition-all {{ $sort == 'rating' ? 'bg-white shadow-sm text-black' : 'text-gray-500 hover:text-black' }}">
                    {{ __('2c54a0fb-fa2c-48f5-a0dd-a3354497f460') }}
                </button>
                <button wire:click="$set('sort', 'price_asc')"
                    class="px-4 py-2 text-xs font-bold rounded-lg transition-all {{ $sort == 'price_asc' ? 'bg-white shadow-sm text-black' : 'text-gray-500 hover:text-black' }}">
                    {{ __('c90cd82e-5e5d-4688-9b6e-6d785701bb0b') }}
                </button>
            </div>

            <div class="flex items-center gap-6">
                <div class="hidden md:flex flex-col min-w-[200px]">
                    <div class="flex justify-between items-center mb-2">
                        <span class="text-[11px] font-black uppercase tracking-wider text-gray-400">{{ __('76b9979d-5d3e-4003-a609-0150de18ccd9') }}</span>
                        <span class="text-xs font-bold text-black">
                            {{ $maxPrice >= 10000000 ? __('bb1e073b-11b4-4d70-ae86-bb25dca0341b') : '< ' . number_format($maxPrice/1000, 0) . 'k' }}
                        </span>
                    </div>
                    <input type="range"
                        wire:model.live.debounce.400ms="maxPrice"
                        min="500000" max="10000000" step="500000"
                        class="w-full h-1.5 bg-gray-200 rounded-lg appearance-none cursor-pointer accent-black hover:accent-gray-800">
                </div>

                <div class="h-8 w-[1px] bg-gray-200"></div>

                <div class="flex items-center gap-3">
                    <button class="flex items-center gap-2 px-4 py-2.5 border border-gray-200 rounded-xl hover:border-black transition-all text-sm font-medium">
                        <i class="fa-solid fa-sliders text-xs"></i>
                        {{ __('41c1b01c-1a78-4dc5-9633-a2572f5ab50e') }}
                    </button>

                    @if($sort !== 'latest' || $maxPrice < 10000000)
                        <button wire:click="$set('maxPrice', 10000000); $set('sort', 'latest')"
                            class="p-2.5 text-gray-400 hover:text-rose-500 transition-colors" title="Xóa lọc">
                            <i class="fa-solid fa-circle-xmark text-lg"></i>
                        </button>
                    @endif
                </div>
            </div>

        </div>
    </div>

    <div class="max-w-[1600px] mx-auto px-6 py-8">
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 2xl:grid-cols-6 gap-x-6 gap-y-10">

            @foreach($hotels as $hotel)
                <div class="flex flex-col gap-2 group cursor-pointer">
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
                        <a href="{{ route('hotel.detail', ['slug' => $hotel['slug']]) }}" class="font-bold text-[15px] truncate pr-2">{{ $hotel['name'] }}</a>
                        <div class="flex items-center gap-1 text-sm shrink-0">
                            <i class="fa-solid fa-star text-[10px]"></i>
                            <span>{{ $hotel['star_rating'] }}</span> {{-- Giả lập rating --}}
                        </div>
                    </div>

                    <p class="text-gray-500 text-[14px] leading-4 truncate">{{ $hotel['address'] }}</p>
                    <p class="text-gray-400 text-[13px] leading-4">{{ __('bee3d187-dce1-431f-adbd-8a502877ebc6') }}</p>

                    <p class="mt-1 text-[15px]">
                        @if($hotel['price'] > 0)
                            <span class="font-bold">₫{{ number_format($hotel['price'], 0, ',', '.') }}</span>
                            <span class="text-gray-500 font-light text-sm">{{ __('20268958-71d2-47dc-8af3-4b1f879f79ee') }}</span>
                        @else
                            <span class="text-rose-500 font-medium text-sm">{{ __('0eaacd2e-c289-4e93-9b78-86a5772120a8') }}</span>
                        @endif
                    </p>
                </div>
            @endforeach

            {{-- Hiển thị thông báo nếu không có khách sạn nào --}}
            @if($hotels->isEmpty())
                <div class="col-span-full py-20 text-center">
                    <i class="fa-solid fa-hotel text-4xl text-gray-200 mb-4"></i>
                    <p class="text-gray-500 mb-6">{{ __('7f369487-d22f-4b58-bf8b-4bcfd6897192') }}</p>
                    <!-- Nút điều hướng đăng ký đối tác -->
                    <a href="{{ route('register') }}" class="inline-flex items-center gap-2 px-5 py-2.5 bg-rose-500 hover:bg-rose-600 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow-md transition-all duration-200 group">
                        <i class="fa-solid fa-handshake group-hover:scale-110 transition-transform"></i>
                        <span>{{ __('9003d8ca-095a-45a0-a109-0d0ca3073757') }}</span>
                        <i class="fa-solid fa-arrow-right text-xs opacity-70 group-hover:translate-x-1 transition-transform"></i>
                    </a>
                </div>
            @endif

        </div>
    </div>
</div>
