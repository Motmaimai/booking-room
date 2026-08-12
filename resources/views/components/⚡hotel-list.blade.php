<?php

use Livewire\Component;
use App\Models\Hotel;
use App\Models\Province;
use Illuminate\Support\Facades\Storage;
use Livewire\WithPagination;

new class extends Component
{
    public $sort = 'latest';
    public $minPrice = 0;
    public $maxPrice = 10000000;

    public $selectedCity = '';
    public $searchCity = '';
    public $showCityDropdown = false;

    public function selectCity($key) {
        $this->selectedCity = $key;
        $this->showCityDropdown = false;
    }

    public function with()
    {
        $query = Hotel::with(['images', 'roomTypes', 'primaryImage', 'province.translations'])
            ->where('is_active', true);

        if (!empty($this->selectedCity)) {
            $query->where('province_id', $this->selectedCity);
        }

        if ($this->minPrice > 0 || $this->maxPrice < 10000000) {
            $query->whereHas('roomTypes', function($q) {
                $q->whereBetween('base_price', [$this->minPrice, $this->maxPrice]);
            });
        }

        switch ($this->sort) {
            case 'price_asc':
                $hotels = $query->get()->sortBy(fn($h) => $h->roomTypes->min('base_price'));
                break;
            case 'price_desc':
                $hotels = $query->get()->sortByDesc(fn($h) => $h->roomTypes->min('base_price'));
                break;
            case 'rating':
                $hotels = $query->orderBy('star_rating', 'desc')->get();
                break;
            default:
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
                    'province_name' => $hotel->province ? $hotel->province->name : null,
                    'address' => $hotel->address,
                    'star_rating' => $hotel->star_rating,
                    'image_url' => $primaryImage ? Storage::url($primaryImage) : 'https://picsum.photos/600/600',
                    'price' => $minPrice,
                ];
            }),
            'allProvinces' => Province::with('translations')->get(),
        ];
    }
};
?>

<div>
    @push('meta_seo')
        <title>Đặt Phòng Khách Sạn, Homestay Giá Tốt & Uy Tín Nhất - CheckinNao</title>
        <meta name="description" content="Khám phá và đặt phòng khách sạn, homestay, resort chất lượng với giá ưu đãi tốt nhất tại CheckinNao. Hệ thống đặt phòng nhanh chóng, an toàn, hỗ trợ 24/7.">
        <meta name="keywords" content="đặt phòng khách sạn, đặt homestay giá rẻ, đặt phòng trực tuyến, khách sạn giá tốt, homestay đẹp, CheckinNao booking, resort nghỉ dưỡng">

        <link rel="canonical" href="{{ url()->current() }}">

        <meta property="og:type" content="website">
        <meta property="og:title" content="Đặt Phòng Khách Sạn, Homestay Giá Tốt & Uy Tín Nhất - CheckinNao">
        <meta property="og:description" content="Hàng ngàn lựa chọn khách sạn, homestay view đẹp, giá ưu đãi đang chờ bạn. Đặt phòng nhanh chóng và an toàn cùng CheckinNao!">
        <meta property="og:image" content="{{ asset('og-image.png') }}">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="og:site_name" content="CheckinNao">

        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="Đặt Phòng Khách Sạn, Homestay Giá Tốt & Uy Tín Nhất - CheckinNao">
        <meta property="og:image" content="{{ asset('og-image.png') }}">

        <script type="application/ld+json">
        {
        "@@context": "https://schema.org",
        "@@type": "CollectionPage",
        "name": "Danh sách khách sạn và homestay tại CheckinNao",
        "url": "{{ url()->current() }}",
        "mainEntity": {
            "@@type": "ItemList",
            "itemListElement": [
                @foreach($hotels as $index => $hotel)
                {
                    "@@type": "ListItem",
                    "position": {{ $index + 1 }},
                    "name": "{{ addslashes($hotel['name']) }}",
                    "url": "{{ route('hotel.detail', ['slug' => $hotel['slug']]) }}",
                    "image": "{{ asset($hotel['image_url']) }}"
                }{{ !$loop->last ? ',' : '' }}
                @endforeach
            ]
        }
        }
        </script>
    @endpush

    <div class="sticky top-[80px] z-40 bg-white border-b border-gray-100 py-3 shadow-sm">
        <div class="max-w-[1600px] mx-auto px-4 sm:px-6 flex flex-col md:flex-row items-center justify-between gap-3">

            <div class="flex items-center bg-gray-100 p-1 rounded-xl w-full md:w-auto overflow-x-auto no-scrollbar">
                <button wire:click="$set('sort', 'latest')"
                    class="flex-1 md:flex-none px-3 sm:px-4 py-2 text-xs font-bold rounded-lg transition-all whitespace-nowrap {{ $sort == 'latest' ? 'bg-white shadow-sm text-black' : 'text-gray-500 hover:text-black' }}">
                    {{ __('883d0b8e-761a-4852-9624-a1a32ea66e86') }}
                </button>
                <button wire:click="$set('sort', 'rating')"
                    class="flex-1 md:flex-none px-3 sm:px-4 py-2 text-xs font-bold rounded-lg transition-all whitespace-nowrap {{ $sort == 'rating' ? 'bg-white shadow-sm text-black' : 'text-gray-500 hover:text-black' }}">
                    {{ __('2c54a0fb-fa2c-48f5-a0dd-a3354497f460') }}
                </button>
                <button wire:click="$set('sort', 'price_asc')"
                    class="flex-1 md:flex-none px-3 sm:px-4 py-2 text-xs font-bold rounded-lg transition-all whitespace-nowrap {{ $sort == 'price_asc' ? 'bg-white shadow-sm text-black' : 'text-gray-500 hover:text-black' }}">
                    {{ __('c90cd82e-5e5d-4688-9b6e-6d785701bb0b') }}
                </button>
            </div>

            <div class="flex items-center justify-between md:justify-end gap-3 w-full md:w-auto">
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

                <div class="relative flex-1 md:flex-none" x-data="{ open: @entangle('showCityDropdown') }">
                    <button @click="open = !open"
                        class="w-full md:w-auto flex items-center justify-between md:justify-start gap-2 px-4 py-2.5 border rounded-xl transition-all text-sm font-medium
                        {{ $selectedCity ? 'border-black bg-black text-white' : 'border-gray-200 hover:border-black' }}">
                        <div class="flex items-center gap-2 truncate">
                            <i class="fa-solid fa-location-dot"></i>
                            <span class="truncate">
                                @php
                                    $selectedProvinceName = $selectedCity ? optional($allProvinces->firstWhere('id', $selectedCity))->name : null;
                                @endphp
                                {{ $selectedProvinceName ?? __('Chọn thành phố') }}
                            </span>
                        </div>
                        <i class="fa-solid fa-chevron-down text-[10px] ml-1 shrink-0"></i>
                    </button>

                    <div x-show="open"
                        @click.outside="open = false"
                        class="absolute top-full mt-2 left-0 right-0 md:right-auto md:w-72 bg-white border border-gray-100 rounded-2xl shadow-2xl z-50 p-3"
                        style="display: none;">

                        <div class="relative mb-2">
                            <i class="fa-solid fa-magnifying-glass absolute left-3 top-3 text-gray-400 text-xs"></i>
                            <input type="text"
                                wire:model.live.debounce.300ms="searchCity"
                                placeholder="Tìm thành phố..."
                                class="w-full pl-9 pr-3 py-2 text-sm border border-gray-200 rounded-xl focus:ring-1 focus:ring-black outline-none">
                        </div>

                        <div class="max-h-60 overflow-y-auto custom-scrollbar">
                            <button wire:click="$set('selectedCity', ''); $set('showCityDropdown', false)"
                                class="w-full text-left px-3 py-2 rounded-lg text-sm hover:bg-gray-50 {{ empty($selectedCity) ? 'bg-rose-50 text-rose-600 font-bold' : '' }}">
                                {{ __('0384ac87-6f28-42b8-a969-a7150315d2ff') }}
                            </button>

                            @php
                                $filteredProvinces = $allProvinces->filter(function($province) {
                                    return empty($this->searchCity) || str_contains(mb_strtolower($province->name), mb_strtolower($this->searchCity));
                                });
                            @endphp

                            @forelse($filteredProvinces as $province)
                                <button wire:click="$set('selectedCity', '{{ $province->id }}'); $set('showCityDropdown', false)"
                                    class="w-full text-left px-3 py-2 rounded-lg text-sm hover:bg-gray-50 {{ $selectedCity == $province->id ? 'bg-rose-50 text-rose-600 font-bold' : '' }}">
                                    {{ $province->name }}
                                </button>
                            @empty
                                <div class="px-3 py-2 text-xs text-gray-400 italic">{{ __('942dc024-7933-49f7-a9ea-c740b1b54ea6') }}</div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="hidden md:block h-8 w-[1px] bg-gray-200"></div>

                <div class="flex items-center gap-2 shrink-0">
                    <button class="flex items-center gap-2 px-4 py-2.5 border border-gray-200 rounded-xl hover:border-black transition-all text-sm font-medium">
                        <i class="fa-solid fa-sliders text-xs"></i>
                        <span class="hidden sm:inline">{{ __('41c1b01c-1a78-4dc5-9633-a2572f5ab50e') }}</span>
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

    <div class="max-w-[1600px] mx-auto px-4 py-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">

            @foreach($hotels as $hotel)
                <div class="group bg-gradient-to-b from-white to-slate-50/80 rounded-2xl border border-slate-200/80 p-4 shadow-sm hover:shadow-xl hover:border-slate-300 transition-all duration-300 flex flex-col justify-between cursor-pointer -translate-y-0 hover:-translate-y-1">
                    <div>
                        <!-- Ảnh & Badge sao -->
                        <a href="{{ route('hotel.detail', ['slug' => $hotel['slug']]) }}" class="relative block aspect-square overflow-hidden rounded-xl bg-slate-100 shadow-inner">
                            <img src="{{ $hotel['image_url'] }}"
                                class="object-cover w-full h-full group-hover:scale-105 transition-transform duration-500"
                                alt="{{ $hotel['name'] }}">

                            <div class="absolute inset-0 bg-gradient-to-t from-black/40 via-transparent to-transparent opacity-60"></div>

                            @if($hotel['star_rating'] > 0)
                                <div class="absolute bottom-3 left-3 bg-white/95 backdrop-blur-md px-2.5 py-1 rounded-lg text-[10px] font-black text-slate-900 shadow-md flex items-center gap-1">
                                    <i class="fa-solid fa-star text-amber-400 text-[9px]"></i>
                                    <span>{{ $hotel['star_rating'] }} SAO</span>
                                </div>
                            @endif
                        </a>

                        <!-- Tên khách sạn & Rating góc phải -->
                        <div class="flex justify-between items-start gap-2 pt-3">
                            <a href="{{ route('hotel.detail', ['slug' => $hotel['slug']]) }}" class="font-bold text-[15px] text-slate-900 group-hover:text-rose-600 transition-colors line-clamp-1 flex-1" title="{{ $hotel['name'] }}">
                                {{ $hotel['name'] }}
                            </a>
                            <div class="flex items-center gap-1 text-xs font-bold text-slate-700 bg-white px-2 py-0.5 rounded-lg shrink-0 border border-slate-200/60 shadow-sm">
                                <i class="fa-solid fa-star text-[10px] text-amber-400"></i>
                                <span>{{ $hotel['star_rating'] }}</span>
                            </div>
                        </div>

                        <!-- Địa điểm & Địa chỉ chi tiết -->
                        <div class="flex flex-col gap-1.5 mt-2">
                            <div class="flex items-center gap-1.5 text-rose-600 font-semibold text-xs">
                                <svg class="w-3.5 h-3.5 text-rose-500 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z" />
                                </svg>
                                <span class="truncate">{{ $hotel['province_name'] }}</span>
                            </div>

                            <div class="flex items-start gap-1.5 text-slate-400">
                                <svg class="w-3.5 h-3.5 mt-0.5 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <span class="text-[12px] leading-relaxed line-clamp-2 text-slate-500 font-normal">{{ $hotel['address'] }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Giá tiền -->
                    <div class="mt-4 pt-3 border-t border-slate-200/60 flex items-baseline justify-between">
                        <span class="text-[11px] font-medium text-slate-400 uppercase tracking-wider">Mức giá</span>
                        <p class="text-right">
                            @if($hotel['price'] > 0)
                                <span class="font-black text-rose-600 text-base">₫{{ number_format($hotel['price'], 0, ',', '.') }}</span>
                                <span class="text-slate-400 font-normal text-[11px]">{{ __('20268958-71d2-47dc-8af3-4b1f879f79ee') }}</span>
                            @else
                                <span class="text-rose-500 font-semibold text-xs">{{ __('0eaacd2e-c289-4e93-9b78-86a5772120a8') }}</span>
                            @endif
                        </p>
                    </div>
                </div>
            @endforeach

            @if($hotels->isEmpty())
                <div class="col-span-full py-20 text-center bg-white rounded-3xl border border-slate-200 shadow-sm">
                    <i class="fa-solid fa-hotel text-4xl text-slate-300 mb-4"></i>
                    <p class="text-slate-500 mb-6 text-sm font-medium">{{ __('7f369487-d22f-4b58-bf8b-4bcfd6897192') }}</p>
                    <a href="{{ route('register') }}" class="inline-flex items-center gap-2 px-5 py-2.5 bg-rose-500 hover:bg-rose-600 text-white text-xs font-bold uppercase tracking-wider rounded-xl shadow-lg shadow-rose-500/20 transition-all duration-200 group">
                        <i class="fa-solid fa-handshake group-hover:scale-110 transition-transform"></i>
                        <span>{{ __('9003d8ca-095a-45a0-a109-0d0ca3073757') }}</span>
                        <i class="fa-solid fa-arrow-right text-[10px] opacity-70 group-hover:translate-x-1 transition-transform"></i>
                    </a>
                </div>
            @endif

        </div>
    </div>
</div>
