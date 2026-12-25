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
                    'image' => $primaryImage,
                    'image_url' => $primaryImage ? Storage::url($primaryImage) : null,
                    'price' => $minPrice,
                ];
            }),
            'allProvinces' => Province::with('translations')->get(),
        ];
    }
};
?>

@php
    $sorts = [
        'latest' => '883d0b8e-761a-4852-9624-a1a32ea66e86',
        'rating' => '2c54a0fb-fa2c-48f5-a0dd-a3354497f460',
        'price_asc' => 'c90cd82e-5e5d-4688-9b6e-6d785701bb0b',
    ];
    $hasFilters = $sort !== 'latest' || $maxPrice < 10000000 || filled($selectedCity);
    $selectedProvinceName = $selectedCity ? optional($allProvinces->firstWhere('id', $selectedCity))->name : null;
    $budgetLabel = $maxPrice >= 10000000 ? __('bb1e073b-11b4-4d70-ae86-bb25dca0341b') : __('c6ae12c7-b31d-4ca8-8102-ecf6f5c79013', ['p' => number_format($maxPrice / 1000, 0, ',', '.') . 'k']);
@endphp

<div class="ck-paper -mx-4 md:mx-0 -mt-4 min-h-screen px-4 md:px-6 lg:px-8 pt-6 md:pt-10 pb-14" x-data="{ filtersOpen: false }">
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
                    "image": "{{ asset($hotel['image_url'] ?? 'og-image.png') }}"
                }{{ !$loop->last ? ',' : '' }}
                @endforeach
            ]
        }
        }
        </script>
    @endpush

    <div class="max-w-[1500px] mx-auto">

        {{-- ============ ĐẦU TRANG ============ --}}
        <header class="mb-6 md:mb-8 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl space-y-2">
                <span class="ck-eyebrow">{{ __('6b580641-912c-4c6a-8477-57380f3bc063') }}</span>
                <h1 class="ck-heading text-3xl sm:text-4xl lg:text-5xl">{{ __('0495563d-c754-4619-b3df-3406114184df') }}</h1>
                <p class="text-sm md:text-base text-ink/60">{{ __('33e74fe5-5dd4-4631-99c7-f2b302cfecd3') }}</p>
            </div>
            <span class="ck-postmark h-20 w-20 shrink-0 self-start border-amber-500 bg-white/70 text-amber-600 lg:self-end" aria-hidden="true">
                <span class="font-display text-2xl normal-case tabular-nums">{{ $hotels->count() }}</span>
                <span class="text-[7px] tracking-widest">{{ __('0528216a-34b3-4c3f-886a-4755708f72ea') }}</span>
            </span>
        </header>

        {{-- ============ BẢNG LỌC ============ --}}
        <div class="relative z-30 mb-8 rounded-3xl bg-white p-2.5 shadow-[0_18px_40px_-24px_rgba(20,33,61,0.35)] ring-1 ring-ink/5 md:p-3">
            <div class="flex flex-col gap-2.5 lg:flex-row lg:items-center">

                {{-- thành phố --}}
                <div class="relative lg:w-72" x-data="{ open: @entangle('showCityDropdown') }" @keydown.escape="open = false">
                    <button type="button" @click="open = !open" :aria-expanded="open.toString()" aria-haspopup="listbox" aria-controls="hotel-city-list"
                        class="ck-focus flex w-full items-center justify-between gap-2 rounded-2xl border px-4 py-3 text-sm font-semibold transition
                        {{ $selectedCity ? 'border-rose-300 bg-rose-50 text-rose-700' : 'border-paper-300 bg-paper-50 text-ink hover:border-rose-300' }}">
                        <span class="flex min-w-0 items-center gap-2">
                            <i class="fa-solid fa-location-dot text-rose-500" aria-hidden="true"></i>
                            <span class="truncate">{{ $selectedProvinceName ?? __('142cbae4-c5ad-453e-90b0-ca524b84ffe5') }}</span>
                        </span>
                        <i class="fa-solid fa-chevron-down text-[10px] text-ink/40 transition" :class="open && 'rotate-180'" aria-hidden="true"></i>
                    </button>

                    <div x-show="open" @click.outside="open = false" x-transition
                        class="absolute left-0 right-0 top-full z-50 mt-2 rounded-2xl bg-white p-2.5 shadow-2xl ring-1 ring-ink/10 lg:w-80"
                        style="display: none;">
                        <div class="relative mb-2">
                            <label for="hotel-city-search" class="sr-only">{{ __('c463c8f1-e7d9-4476-81e2-d24cabadf30f') }}</label>
                            <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-ink/30" aria-hidden="true"></i>
                            <input id="hotel-city-search" type="text" autocomplete="off"
                                wire:model.live.debounce.300ms="searchCity"
                                placeholder="{{ __('c463c8f1-e7d9-4476-81e2-d24cabadf30f') }}"
                                class="w-full rounded-xl border-paper-300 bg-paper-50 py-2 pl-9 pr-3 text-sm focus:border-rose-400 focus:ring-4 focus:ring-rose-500/10">
                        </div>
                        <div id="hotel-city-list" role="listbox" aria-label="{{ __('4959cb26-5198-42c5-a47a-19143de10480') }}" class="custom-scrollbar max-h-64 overflow-y-auto">
                            <button type="button" role="option" aria-selected="{{ empty($selectedCity) ? 'true' : 'false' }}" wire:click="selectCity('')"
                                class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-left text-sm transition hover:bg-paper-100 {{ empty($selectedCity) ? 'bg-rose-50 font-bold text-rose-600' : 'text-ink/80' }}">
                                <i class="fa-solid fa-earth-asia text-xs text-ink/40" aria-hidden="true"></i> {{ __('0384ac87-6f28-42b8-a969-a7150315d2ff') }}
                            </button>
                            @php
                                $filteredProvinces = $allProvinces->filter(function($province) {
                                    return empty($this->searchCity) || str_contains(mb_strtolower($province->name), mb_strtolower($this->searchCity));
                                });
                            @endphp
                            @forelse($filteredProvinces as $province)
                                <button type="button" role="option" aria-selected="{{ $selectedCity == $province->id ? 'true' : 'false' }}" wire:click="selectCity('{{ $province->id }}')"
                                    class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-left text-sm transition hover:bg-paper-100 {{ $selectedCity == $province->id ? 'bg-rose-50 font-bold text-rose-600' : 'text-ink/80' }}">
                                    <i class="fa-solid fa-location-dot text-xs text-ink/30" aria-hidden="true"></i> {{ $province->name }}
                                </button>
                            @empty
                                <p class="px-3 py-3 text-center text-xs italic text-ink/40">{{ __('942dc024-7933-49f7-a9ea-c740b1b54ea6') }}</p>
                            @endforelse
                        </div>
                    </div>
                </div>

                {{-- sắp xếp --}}
                <div role="radiogroup" aria-label="{{ __('64f30964-81f8-4b6a-a79d-e01260cac3f2') }}" class="no-scrollbar flex gap-1 overflow-x-auto rounded-2xl bg-paper-100 p-1">
                    @foreach($sorts as $value => $labelKey)
                        <button type="button" role="radio" aria-checked="{{ $sort == $value ? 'true' : 'false' }}" wire:click="$set('sort', '{{ $value }}')"
                            class="ck-focus flex-1 whitespace-nowrap rounded-xl px-4 py-2.5 text-xs font-bold capitalize transition lg:flex-none
                            {{ $sort == $value ? 'bg-ink text-white shadow' : 'text-ink/60 hover:text-ink' }}">
                            {{ mb_convert_case(__($labelKey), MB_CASE_TITLE, 'UTF-8') }}
                        </button>
                    @endforeach
                </div>

                <div class="flex items-center gap-2 lg:ml-auto">
                    {{-- ngân sách (desktop) --}}
                    <div class="hidden min-w-[230px] rounded-2xl bg-paper-50 px-4 py-2 ring-1 ring-paper-300 md:block">
                        <div class="mb-1 flex items-center justify-between gap-3">
                            <label for="hotel-budget" class="text-[11px] font-bold text-ink/50">{{ __('b5d16dc1-3906-4b52-9d58-f452be82ff39') }}</label>
                            <span class="text-xs font-bold text-rose-600">{{ $budgetLabel }}</span>
                        </div>
                        <input id="hotel-budget" type="range" wire:model.live.debounce.400ms="maxPrice" min="500000" max="10000000" step="500000"
                            aria-valuetext="{{ $budgetLabel }}" class="w-full cursor-pointer accent-rose-500">
                    </div>

                    {{-- nút bộ lọc (mobile mở bảng ngân sách) --}}
                    <button type="button" @click="filtersOpen = !filtersOpen" :aria-expanded="filtersOpen.toString()" aria-controls="hotel-budget-panel"
                        class="ck-focus flex flex-1 items-center justify-center gap-2 rounded-2xl border border-paper-300 bg-paper-50 px-4 py-3 text-sm font-semibold text-ink transition hover:border-rose-300 md:hidden">
                        <i class="fa-solid fa-sliders text-xs" aria-hidden="true"></i> {{ __('41c1b01c-1a78-4dc5-9633-a2572f5ab50e') }}
                        @if($maxPrice < 10000000)<span class="h-2 w-2 rounded-full bg-rose-500" aria-hidden="true"></span>@endif
                    </button>

                    @if($hasFilters)
                        <button type="button" wire:click="$set('maxPrice', 10000000); $set('sort', 'latest'); $set('selectedCity', '')"
                            class="ck-focus inline-flex items-center gap-1.5 rounded-2xl px-3 py-3 text-xs font-bold text-ink/50 transition hover:bg-rose-50 hover:text-rose-600">
                            <i class="fa-solid fa-rotate-left" aria-hidden="true"></i> <span>{{ __('9d6177ed-2b0a-4b69-83d1-e46d1469493d') }}</span>
                        </button>
                    @endif
                </div>
            </div>

            <div id="hotel-budget-panel" x-show="filtersOpen" x-transition style="display: none;" class="mt-2.5 rounded-2xl bg-paper-50 px-4 py-3 ring-1 ring-paper-300 md:hidden">
                <div class="mb-1 flex items-center justify-between gap-3">
                    <label for="hotel-budget-mobile" class="text-[11px] font-bold text-ink/50">{{ __('b5d16dc1-3906-4b52-9d58-f452be82ff39') }}</label>
                    <span class="text-xs font-bold text-rose-600">{{ $budgetLabel }}</span>
                </div>
                <input id="hotel-budget-mobile" type="range" wire:model.live.debounce.400ms="maxPrice" min="500000" max="10000000" step="500000"
                    aria-valuetext="{{ $budgetLabel }}" class="w-full cursor-pointer accent-rose-500">
            </div>
        </div>

        {{-- ============ DANH SÁCH VÉ CHỖ NGHỈ ============ --}}
        <section class="relative" aria-live="polite">
            <div wire:loading.flex wire:target="sort, maxPrice, selectedCity, selectCity" class="absolute inset-0 z-20 items-start justify-center rounded-[2rem] bg-paper/70 pt-24 backdrop-blur-[1px]">
                <span class="flex items-center gap-2 font-hand text-2xl text-ink/70" role="status">
                    <i class="fa-solid fa-suitcase-rolling text-xl text-rose-500 motion-safe:animate-bounce" aria-hidden="true"></i>{{ __('9eb83a5d-ba02-4cef-9d1a-a3ca9a6d5321') }}
                </span>
            </div>

            @if($hotels->isNotEmpty())
                <ul class="grid grid-cols-1 gap-x-6 gap-y-8 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    @foreach($hotels as $hotel)
                        <li wire:key="hotel-{{ $hotel['id'] }}" class="drop-shadow-[0_16px_24px_rgba(20,33,61,0.14)] transition duration-300 hover:-translate-y-1">
                            <article class="ck-ticket group relative flex h-full flex-col rounded-[1.75rem] bg-white" style="--ck-notch: calc(100% - 4.5rem)">
                                {{-- ảnh --}}
                                <div class="relative m-2.5 mb-0 aspect-[4/3] overflow-hidden rounded-[1.3rem] bg-paper-200">
                                    <span class="absolute inset-0 flex items-center justify-center text-ink/20" aria-hidden="true"><i class="fa-solid fa-hotel text-4xl"></i></span>
                                    @if($hotel['image'])
                                        <x-common.responsive-image :path="$hotel['image']" sizes="(min-width: 1280px) 25vw, (min-width: 640px) 50vw, 100vw" onerror="this.remove()"
                                             class="relative h-full w-full object-cover transition-transform duration-700 group-hover:scale-105" />
                                    @endif
                                    @if($hotel['province_name'])
                                        <span class="absolute left-2.5 top-2.5 rounded-full bg-white/90 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-ink shadow-sm backdrop-blur">
                                            <i class="fa-solid fa-location-dot mr-0.5 text-rose-500" aria-hidden="true"></i>{{ $hotel['province_name'] }}
                                        </span>
                                    @endif
                                    @if($hotel['star_rating'] > 0)
                                        <span class="ck-postmark absolute bottom-2.5 right-2.5 h-16 w-16 border-amber-400 bg-white/90 text-amber-600" aria-hidden="true">
                                            <span class="font-display text-lg normal-case leading-none">{{ $hotel['star_rating'] }}<i class="fa-solid fa-star ml-0.5 text-[10px]"></i></span>
                                            <span class="text-[6px] tracking-widest">Hotel</span>
                                        </span>
                                    @endif
                                </div>

                                {{-- thông tin --}}
                                <div class="flex flex-1 flex-col px-4 pb-3 pt-3">
                                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-rose-500"><i class="fa-solid fa-bed mr-1" aria-hidden="true"></i>{{ __('3ce321d5-886e-4d8d-ba5a-b4592b2cc506') }}</p>
                                    <h2 class="mt-0.5 font-display text-xl font-semibold leading-tight text-ink line-clamp-2">
                                        <a href="{{ route('hotel.detail', ['slug' => $hotel['slug']]) }}" class="after:absolute after:inset-0 after:rounded-[1.75rem] hover:text-rose-600 focus:outline-none focus-visible:underline">{{ $hotel['name'] }}</a>
                                    </h2>
                                    @if($hotel['star_rating'] > 0)
                                        <p class="mt-1 text-xs text-amber-500" aria-label="{{ __('5150a687-e7b6-41a2-8b23-c2304efaf210', ['n' => $hotel['star_rating']]) }}">
                                            @for($i = 1; $i <= 5; $i++)<i class="{{ $i <= $hotel['star_rating'] ? 'fa-solid' : 'fa-regular' }} fa-star" aria-hidden="true"></i>@endfor
                                        </p>
                                    @endif
                                    @if($hotel['address'])
                                        <p class="mt-1.5 flex items-start gap-1.5 text-xs text-ink/55">
                                            <i class="fa-regular fa-map mt-0.5 text-ink/35" aria-hidden="true"></i>
                                            <span class="line-clamp-2">{{ $hotel['address'] }}</span>
                                        </p>
                                    @endif
                                </div>

                                {{-- cuống vé --}}
                                <div class="ck-perforation mx-5" aria-hidden="true"></div>
                                <div class="flex h-[4.5rem] items-center justify-between gap-3 px-4">
                                    <div class="min-w-0">
                                        @if($hotel['price'] > 0)
                                            <p class="text-[10px] font-bold uppercase tracking-wider text-ink/40">{{ __('92ef9901-65ba-4c0d-9f74-912bd09a620e') }}</p>
                                            <p class="truncate">
                                                <span class="font-display text-xl font-semibold text-ink tabular-nums">₫{{ number_format($hotel['price'], 0, ',', '.') }}</span>
                                                <span class="text-[11px] text-ink/45">{{ __('e8746e2d-3821-4862-8666-f999457fc77d') }}</span>
                                            </p>
                                        @else
                                            <p class="text-xs font-semibold text-rose-600">{{ __('0eaacd2e-c289-4e93-9b78-86a5772120a8') }}</p>
                                        @endif
                                    </div>
                                    <span class="inline-flex shrink-0 items-center gap-1.5 rounded-xl bg-ink px-3.5 py-2 text-xs font-bold text-white transition group-hover:bg-rose-500" aria-hidden="true">
                                        {{ __('9bbe45f9-7fd0-4b7b-90fa-92c57f117b57') }} <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                    </span>
                                </div>
                            </article>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="flex flex-col items-center gap-4 rounded-3xl border-2 border-dashed border-paper-300 bg-white/60 px-6 py-14 text-center">
                    <span class="ck-postmark h-20 w-20 border-ink/20 text-ink/30 text-2xl" aria-hidden="true"><i class="fa-solid fa-suitcase-rolling"></i></span>
                    <p class="max-w-md text-sm font-medium text-ink/60">
                        {{ $hasFilters ? __('f0276e40-9150-4d58-967b-d20ddf455806') : __('7f369487-d22f-4b58-bf8b-4bcfd6897192') }}
                    </p>
                    <div class="flex flex-wrap justify-center gap-2">
                        @if($hasFilters)
                            <button type="button" wire:click="$set('maxPrice', 10000000); $set('sort', 'latest'); $set('selectedCity', '')"
                                class="ck-focus inline-flex items-center gap-2 rounded-full border border-ink/15 bg-white px-4 py-2 text-xs font-bold text-ink transition hover:border-ink">
                                <i class="fa-solid fa-rotate-left" aria-hidden="true"></i> {{ __('9d6177ed-2b0a-4b69-83d1-e46d1469493d') }}
                            </button>
                        @endif
                        <a href="{{ route('register', ['role' => 'hotel_owner']) }}" class="ck-focus inline-flex items-center gap-2 rounded-full bg-rose-500 px-4 py-2 text-xs font-bold text-white transition hover:bg-rose-600">
                            <i class="fa-solid fa-handshake" aria-hidden="true"></i> {{ __('9003d8ca-095a-45a0-a109-0d0ca3073757') }}
                        </a>
                    </div>
                </div>
            @endif
        </section>
    </div>

    <style>
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
</div>
