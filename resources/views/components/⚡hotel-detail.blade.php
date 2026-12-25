<?php

use Livewire\Component;
use App\Models\Hotel;
use App\Models\RoomType;
use Livewire\Attributes\On;
use Carbon\Carbon;

new class extends Component {
    public $hotel;
    public $selectedImage = null;

    public $roomImages = [];
    public $currentImageIndex = 0;

    public $checkIn;
    public $checkOut;
    public $guests = 2;
    public $availableRooms = [];
    public $hasSearched = false;

    public function mount(Hotel $hotel)
    {
        $this->hotel = $hotel->load(['images', 'amenities', 'roomTypes.images', 'owner', 'province.translations']);

        $this->checkIn = now()->format('Y-m-d');
        $this->checkOut = now()->addDay()->format('Y-m-d');
    }

    #[On('open-room-slider')]
    public function handleOpenRoomSlider($roomTypeId)
    {
        $roomType = RoomType::with('images')->find($roomTypeId);

        if ($roomType && $roomType->images->count() > 0) {
            $this->roomImages = $roomType->images->pluck('image')->map(fn($img) => Storage::url($img))->toArray();
            $this->currentImageIndex = 0;
        }
    }

    public function openLightbox($imagePath)
    {
        $this->selectedImage = $imagePath;
    }

    public function closeLightbox()
    {
        $this->selectedImage = null;
    }

    public function closeRoomSlider()
    {
        $this->roomImages = [];
        $this->currentImageIndex = 0;
    }

    public function nextImage()
    {
        if (count($this->roomImages) > 0) {
            $this->currentImageIndex = ($this->currentImageIndex + 1) % count($this->roomImages);
        }
    }

    public function prevImage()
    {
        if (count($this->roomImages) > 0) {
            $this->currentImageIndex = ($this->currentImageIndex - 1 + count($this->roomImages)) % count($this->roomImages);
        }
    }

    public function checkAvailability()
    {
        $this->validate(
            [
                'checkIn'  => 'required|date|after_or_equal:today',
                'checkOut' => 'required|date|after:checkIn',
                'guests'   => 'required|integer|min:1',
            ],
            [
                'checkIn.required'       => __('b33a9094-161e-416e-953d-b67475239441'),
                'checkIn.date'           => __('650886c8-411e-41ab-a87e-246c0db44f7c'),
                'checkIn.after_or_equal' => __('0ee1e2b8-aafc-4e99-a8de-ce551183da25'),

                'checkOut.required'      => __('1e286bca-ee28-4f68-b89e-86721fbc358c'),
                'checkOut.date'          => __('951d8b66-3a82-4b07-810f-27080c4a65a8'),
                'checkOut.after'         => __('52f8b128-2f26-420e-8798-18cdd524c3d8'),

                'guests.required'        => __('9ef5ac31-c05a-401a-8d29-1390144da19d'),
                'guests.integer'         => __('02ba2bed-b28f-4481-947f-3a660711d065'),
                'guests.min'             => __('4424cbfe-f076-40f2-aa3e-43fb33713f42'),
            ]
        );

        $this->availableRooms = RoomType::where('hotel_id', $this->hotel->id)
            ->with(['images', 'amenities'])
            ->where('is_active', true)
            ->where('max_adults', '>=', $this->guests)
            ->get()
            ->map(function ($roomType) {
                $bookedCount = $roomType->bookings()
                    ->where('status', '!=', 'cancelled')
                    ->where(function ($query) {
                        $query->whereBetween('check_in_date', [$this->checkIn, $this->checkOut])
                            ->orWhereBetween('check_out_date', [$this->checkIn, $this->checkOut])
                            ->orWhere(function ($q) {
                                $q->where('check_in_date', '<=', $this->checkIn)
                                    ->where('check_out_date', '>=', $this->checkOut);
                            });
                    })->sum('rooms');

                $roomType->available_count = $roomType->quantity - $bookedCount;
                return $roomType;
            })
            ->filter(function ($roomType) {
                return $roomType->available_count > 0;
            });

        $this->hasSearched = true;

        if($this->availableRooms->count() > 0) {
            $this->dispatch('notify', message: __('68c9dfcb-c1f2-4d8d-8d52-ccfdce055f34').' ' . $this->availableRooms->count() . ' '.__('efa8c8b2-0108-4343-bee6-b7580f506e1b').' 🎉', type: 'success');
        } else {
            $this->dispatch('notify', message: __('7add5423-f38e-4749-be8e-696a11febab5').' 😢', type: 'success');
        }
    }

}; ?>

@php
    $images = $hotel->images->sortByDesc('is_primary')->values();
    $sideImages = $images->slice(1, 4)->values();
    $sideCount = $sideImages->count();
    $extraPhotos = max(0, $images->count() - 5);
    $provinceName = $hotel->province?->name;
    $fullAddress = collect([$hotel->address, $hotel->district, $provinceName])->filter()->implode(', ');
    $mapUrl = ($hotel->lat && $hotel->lng)
        ? 'https://www.google.com/maps/search/?api=1&query=' . $hotel->lat . ',' . $hotel->lng
        : 'https://www.google.com/maps/search/?api=1&query=' . urlencode($hotel->name . ', ' . $fullAddress);
    $minPrice = $hotel->roomTypes->min('base_price');
    $owner = $hotel->owner;
    // Bố cục ô ảnh phụ trên desktop theo số lượng ảnh thực có (không còn ô trống xám)
    $sideSpan = fn ($i) => match ($sideCount) {
        1 => 'md:col-span-2 md:row-span-2',
        2 => 'md:col-span-2',
        3 => $i === 2 ? 'md:col-span-2' : 'md:col-span-1',
        default => 'md:col-span-1',
    };
    $mobileCols = ['grid-cols-1', 'grid-cols-1', 'grid-cols-2', 'grid-cols-3', 'grid-cols-4'][$sideCount];
@endphp

<div class="max-w-7xl mx-auto">

    {{-- ============ ĐẦU TRANG: TÊN CHỖ NGHỈ ============ --}}
    <header class="relative mb-6 md:mb-8">
        <nav aria-label="{{ __('b6e7aea5-7116-4e28-bdf5-de487f771ff1') }}" class="mb-3 flex items-center gap-2 text-xs font-semibold text-ink/50">
            <a href="{{ route('hotel.index') }}" class="ck-focus rounded hover:text-rose-500">{{ __('436fb64c-0543-4bf7-8de8-021bc8159992') }}</a>
            @if($provinceName)
                <i class="fa-solid fa-chevron-right text-[8px]" aria-hidden="true"></i>
                <span>{{ $provinceName }}</span>
            @endif
        </nav>

        <div class="flex items-start justify-between gap-6">
            <div class="min-w-0 space-y-3">
                <span class="ck-eyebrow">{{ __('4f0142ef-2e9f-496e-a02f-6e919a7bd6b7') }}</span>
                <h1 class="ck-heading text-[2rem] sm:text-4xl lg:text-5xl">
                    {{ $hotel->name }}
                    @if($owner?->is_verified)
                        <i class="fa-solid fa-circle-check align-middle text-xl text-rose-500 sm:text-2xl" title="{{ __('d8f7ff06-a8dc-408d-8d18-bdbde2e9a281') }}" aria-hidden="true"></i>
                        <span class="sr-only">{{ __('d8f7ff06-a8dc-408d-8d18-bdbde2e9a281') }}</span>
                    @endif
                </h1>

                <div class="flex flex-wrap items-center gap-2 text-sm">
                    @if($hotel->star_rating)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1.5 font-bold text-ink shadow-sm ring-1 ring-paper-300">
                            <span class="flex gap-0.5 text-[10px] text-amber-500" aria-hidden="true">
                                @for($i = 0; $i < $hotel->star_rating; $i++)<i class="fa-solid fa-star"></i>@endfor
                            </span>
                            {{ $hotel->star_rating }} {{ __('be64ffd3-adfd-41df-8abc-dc2b0e2955d9') }}
                        </span>
                    @endif
                    @if($fullAddress)
                        <a href="{{ $mapUrl }}" target="_blank" rel="noopener"
                            class="ck-focus inline-flex min-w-0 items-center gap-1.5 rounded-full bg-white px-3 py-1.5 text-ink/70 shadow-sm ring-1 ring-paper-300 transition hover:text-rose-600 hover:ring-rose-300">
                            <i class="fa-solid fa-location-dot text-rose-500" aria-hidden="true"></i>
                            <span class="truncate">{{ $fullAddress }}</span>
                            <span class="sr-only">({{ __('57bd1898-aa52-43b6-8fff-fff947f89284') }})</span>
                        </a>
                    @endif
                </div>
            </div>

            <div class="hidden sm:flex ck-postmark h-24 w-24 shrink-0 border-rose-400 bg-paper/70 text-rose-500" aria-hidden="true">
                <span class="text-[8px] tracking-widest">Check-in</span>
                <span class="mt-1 max-w-[5rem] font-display text-xs leading-tight normal-case line-clamp-2">{{ $provinceName ?? 'Việt Nam' }}</span>
                <span class="mt-1 text-[7px] tracking-widest">{{ now()->format('d.m.Y') }}</span>
            </div>
        </div>
    </header>

    {{-- ============ ALBUM ẢNH ============ --}}
    <section aria-label="{{ __('eb5e8560-66b0-4491-b199-360c4a31bc5b') }}" class="mb-10 md:mb-14 rounded-[1.75rem] bg-white p-2 md:p-3 shadow-[0_18px_40px_-24px_rgba(20,33,61,0.45)] ring-1 ring-ink/5">
        @if($images->isEmpty())
            <div class="flex h-56 md:h-80 flex-col items-center justify-center gap-3 rounded-[1.25rem] bg-paper-100 text-ink/40">
                <i class="fa-solid fa-hotel text-4xl" aria-hidden="true"></i>
                <p class="font-hand text-2xl">{{ __('f1d14ef8-d4ba-4642-800b-f65f35a9a114') }}</p>
            </div>
        @else
            <div class="grid {{ $mobileCols }} gap-2 md:h-[460px] md:grid-cols-4 md:grid-rows-2">
                <button type="button" wire:click="openLightbox('{{ Storage::url($images[0]->image) }}')"
                    class="ck-focus group relative col-span-full h-60 sm:h-72 overflow-hidden rounded-[1.25rem] bg-paper-100 md:h-auto md:row-span-2 {{ $sideCount ? 'md:col-span-2' : 'md:col-span-4' }}"
                    aria-label="{{ __('4efcc25a-a046-49a0-a297-7ef9a0bb9caf') }} 1">
                    <x-common.responsive-image :path="$images[0]->image" :sizes="$sideCount ? '(min-width: 1280px) 600px, (min-width: 768px) 50vw, 100vw' : '(min-width: 1280px) 1200px, 100vw'" priority alt="{{ $hotel->name }}" class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-105" />
                    <span class="absolute bottom-3 left-3 inline-flex items-center gap-1.5 rounded-full bg-white/90 px-3 py-1.5 text-xs font-bold text-ink shadow backdrop-blur">
                        <i class="fa-solid fa-camera-retro text-rose-500" aria-hidden="true"></i>
                        {{ $images->count() }} {{ __('1c215f73-4580-4fcf-87b3-bdeb79a984db') }}
                    </span>
                </button>

                @foreach($sideImages as $i => $img)
                    <button type="button" wire:click="openLightbox('{{ Storage::url($img->image) }}')" wire:key="hd-side-{{ $img->id }}"
                        class="ck-focus group relative col-span-1 aspect-[4/3] overflow-hidden rounded-xl bg-paper-100 md:aspect-auto md:rounded-[1.25rem] {{ $sideSpan($i) }}"
                        aria-label="{{ __('4efcc25a-a046-49a0-a297-7ef9a0bb9caf') }} {{ $i + 2 }}">
                        <x-common.responsive-image :path="$img->image" sizes="(min-width: 768px) 25vw, 50vw" class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-110" />
                        @if($loop->last && $extraPhotos > 0)
                            <span class="absolute inset-0 flex items-center justify-center bg-ink/55 font-display text-xl font-semibold text-white md:text-3xl">+{{ $extraPhotos }}</span>
                        @endif
                    </button>
                @endforeach
            </div>
        @endif
    </section>

    {{-- ============ NỘI DUNG + VÉ GIỮ CHỖ ============ --}}
    <div class="grid grid-cols-1 gap-10 lg:grid-cols-3 lg:gap-12">

        {{-- Vé giữ chỗ (trên mobile đứng ngay sau album) --}}
        <aside aria-labelledby="hd-book-title" class="order-1 lg:order-2 lg:col-start-3 lg:row-start-1">
            <div class="lg:sticky lg:top-24">
                <div class="drop-shadow-[0_22px_36px_rgba(20,33,61,0.16)]">
                    <div class="ck-ticket rounded-[2rem] bg-white" style="--ck-notch: 8rem">
                        <div class="flex h-32 items-center justify-between gap-4 px-6 md:px-7">
                            <div class="min-w-0">
                                <p id="hd-book-title" class="text-[10px] font-bold uppercase tracking-[0.2em] text-ink/40">{{ __('0b234461-dbec-4102-8722-3008ef59815d') }}</p>
                                @if($minPrice)
                                    <p class="mt-1 font-display text-3xl font-semibold text-ink md:text-[2.1rem]">₫{{ number_format($minPrice, 0, ',', '.') }}</p>
                                    <p class="text-xs text-ink/50">{{ __('8e4b8f42-6b6a-4e17-ae30-9c780a04744b') }}</p>
                                @else
                                    <p class="mt-1 font-display text-2xl font-semibold text-rose-600">{{ __('2c64dc26-1755-40f2-aba7-bb6b41102488') }}</p>
                                @endif
                            </div>
                            <span class="ck-postmark h-16 w-16 shrink-0 border-stamp-teal text-stamp-teal" aria-hidden="true">
                                <i class="fa-solid fa-bed text-base"></i>
                                <span class="mt-1 text-[7px] tracking-widest">Stay</span>
                            </span>
                        </div>

                        <div class="ck-perforation mx-6" aria-hidden="true"></div>

                        <form wire:submit="checkAvailability" class="space-y-3 px-5 pb-6 pt-5 md:px-6" novalidate>
                            <div x-data="{
                                    init() {
                                        flatpickr($refs.dateRange, {
                                            mode: 'range',
                                            minDate: 'today',
                                            dateFormat: 'd/m/Y',
                                            locale: { rangeSeparator: '  →  ' },
                                            defaultDate: [$wire.checkIn, $wire.checkOut].filter(Boolean).map((d) => flatpickr.parseDate(d, 'Y-m-d')),
                                            onChange: (selectedDates) => {
                                                if (selectedDates.length === 2) {
                                                    $wire.set('checkIn', flatpickr.formatDate(selectedDates[0], 'Y-m-d'));
                                                    $wire.set('checkOut', flatpickr.formatDate(selectedDates[1], 'Y-m-d'));
                                                }
                                            }
                                        });
                                    }
                                }"
                                class="rounded-2xl border border-paper-300 bg-paper-50 px-4 py-3 transition focus-within:border-rose-400 focus-within:ring-4 focus-within:ring-rose-500/10 @error('checkIn') border-rose-400 @enderror @error('checkOut') border-rose-400 @enderror">
                                <label for="hd-dates" class="flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-[0.18em] text-ink/50">
                                    <i class="fa-regular fa-calendar text-rose-500" aria-hidden="true"></i>
                                    {{ __('936f3b0b-3361-46c1-a0aa-55ecbf3a1335') }}
                                </label>
                                <div wire:ignore>
                                    <input id="hd-dates" x-ref="dateRange" type="text" readonly
                                        class="mt-1 w-full cursor-pointer border-0 bg-transparent p-0 text-sm font-bold text-ink placeholder:text-ink/30 focus:ring-0"
                                        placeholder="{{ __('5a1e1ba2-3218-4dbb-944a-b7d7e66cb730') }}">
                                </div>
                            </div>
                            @error('checkIn') <p class="px-1 text-xs font-semibold text-rose-600" role="alert">{{ $message }}</p> @enderror
                            @error('checkOut') <p class="px-1 text-xs font-semibold text-rose-600" role="alert">{{ $message }}</p> @enderror

                            <div class="relative rounded-2xl border border-paper-300 bg-paper-50 px-4 py-3 transition focus-within:border-rose-400 focus-within:ring-4 focus-within:ring-rose-500/10"
                                x-data="{
                                    open: false,
                                    selected: @entangle('guests') || 2
                                }"
                                @click.outside="open = false" @keydown.escape="open = false">
                                <span id="hd-guests-label" class="flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-[0.18em] text-ink/50">
                                    <i class="fa-solid fa-user-group text-rose-500" aria-hidden="true"></i>
                                    {{ __('1f7ec6ba-3d3e-47ee-9101-e52c4b6a6595') }}
                                </span>
                                <button type="button" @click="open = !open" :aria-expanded="open.toString()" aria-haspopup="listbox" aria-labelledby="hd-guests-label hd-guests-value"
                                    class="mt-1 flex w-full items-center justify-between text-left text-sm font-bold text-ink focus:outline-none">
                                    <span id="hd-guests-value" x-text="selected + ' {{ __('f7ca9095-ba66-47e4-bdba-24889c71bf17') }}'">{{ $guests }} {{ __('f7ca9095-ba66-47e4-bdba-24889c71bf17') }}</span>
                                    <i class="fa-solid fa-chevron-down text-[10px] text-ink/40 transition-transform" :class="open && 'rotate-180 text-rose-500'" aria-hidden="true"></i>
                                </button>

                                <div x-show="open" x-transition.origin.top style="display: none;"
                                    class="custom-scrollbar absolute inset-x-0 top-full z-30 mt-2 max-h-60 overflow-y-auto rounded-2xl bg-white p-1.5 shadow-2xl ring-1 ring-ink/10"
                                    role="listbox" aria-labelledby="hd-guests-label">
                                    @for($i = 1; $i <= 10; $i++)
                                        <button type="button" role="option" :aria-selected="(selected == {{ $i }}).toString()"
                                            @click="selected = {{ $i }}; open = false;"
                                            class="flex w-full items-center justify-between rounded-xl px-3.5 py-2.5 text-left text-sm font-semibold transition"
                                            :class="selected == {{ $i }} ? 'bg-ink text-white' : 'text-ink/70 hover:bg-paper-100'">
                                            <span class="flex items-center gap-2">
                                                <i class="fa-regular fa-user text-[11px] opacity-60" aria-hidden="true"></i>
                                                {{ $i }} {{ __('f7ca9095-ba66-47e4-bdba-24889c71bf17') }}
                                            </span>
                                            <i class="fa-solid fa-check text-[11px]" x-show="selected == {{ $i }}" aria-hidden="true"></i>
                                        </button>
                                    @endfor
                                </div>
                            </div>
                            @error('guests') <p class="px-1 text-xs font-semibold text-rose-600" role="alert">{{ $message }}</p> @enderror

                            <button type="submit" wire:loading.attr="disabled" wire:target="checkAvailability"
                                class="ck-focus flex w-full items-center justify-center gap-2 rounded-2xl bg-rose-500 py-4 text-sm font-bold text-white shadow-lg shadow-rose-500/25 transition hover:bg-rose-600 active:scale-[0.98] disabled:opacity-60">
                                <span wire:loading.remove wire:target="checkAvailability" class="inline-flex items-center gap-2">
                                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                    {{ __('f4bc1ae4-b913-49fa-948d-054ea024cfa3') }}
                                </span>
                                <span wire:loading wire:target="checkAvailability">
                                    <i class="fa-solid fa-circle-notch animate-spin mr-1" aria-hidden="true"></i>
                                    {{ __('43f14b6a-97bd-4180-b9ef-dc0c6d28a1af') }}
                                </span>
                            </button>

                            <div class="flex items-center justify-between gap-3 pt-1">
                                <p class="text-[11px] font-medium text-ink/50">{{ __('98974a40-f378-4f00-8496-a91c63bd5bf2') }}</p>
                                <span class="ck-barcode h-6 w-16 shrink-0 text-ink/25" aria-hidden="true"></span>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </aside>

        {{-- Kết quả kiểm tra phòng trống --}}
        @if($hasSearched)
            @php
                $fmtDate = fn ($d) => rescue(fn () => \Carbon\Carbon::parse($d)->format('d/m'), $d, false);
            @endphp
            <section id="available-rooms" wire:key="hd-results-{{ md5($checkIn . $checkOut . $guests) }}"
                x-data x-init="$nextTick(() => $el.scrollIntoView({ behavior: 'smooth', block: 'start' }))"
                aria-labelledby="hd-results-title" class="order-2 scroll-mt-24 lg:order-3 lg:col-span-3">
                <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
                    <div class="space-y-2">
                        <span class="ck-eyebrow">{{ __('025c09fe-95fe-4eae-af09-5a8f4e4a292c') }}</span>
                        <h2 id="hd-results-title" class="ck-heading text-2xl md:text-3xl">{{ __('36d9beb3-91e6-4451-9583-85d78d07164c') }}</h2>
                    </div>
                    <p class="inline-flex items-center gap-2 rounded-full bg-white px-4 py-2 text-xs font-bold text-ink/70 shadow-sm ring-1 ring-paper-300">
                        <i class="fa-solid fa-plane-departure text-rose-500" aria-hidden="true"></i>
                        {{ $fmtDate($checkIn) }} → {{ $fmtDate($checkOut) }}
                        <span class="text-ink/30" aria-hidden="true">•</span>
                        {{ $guests }} {{ __('f7ca9095-ba66-47e4-bdba-24889c71bf17') }}
                    </p>
                </div>

                @if($availableRooms->count() > 0)
                    <div class="grid grid-cols-1 gap-6">
                        @foreach($availableRooms as $room)
                            <livewire:common.available-room
                                :key="'room-'.$room->id"
                                :room="$room"
                                :checkIn="$checkIn"
                                :checkOut="$checkOut"
                            />
                        @endforeach
                    </div>
                @else
                    <div class="flex flex-col items-center gap-3 rounded-[2rem] border-2 border-dashed border-paper-300 bg-white/60 px-6 py-12 text-center">
                        <span class="ck-postmark h-20 w-20 border-ink/30 text-ink/40" aria-hidden="true">
                            <i class="fa-solid fa-calendar-xmark text-xl"></i>
                            <span class="mt-1 text-[7px] tracking-widest">Full</span>
                        </span>
                        <p class="font-display text-lg font-semibold text-ink">{{ __('04b8344a-ada8-46d8-88e9-922bf129554d') }}</p>
                        <p class="text-sm text-ink/60">{{ __('eb799b9d-d2e6-4cf6-a710-8693946ed80c') }}</p>
                    </div>
                @endif
            </section>
        @endif

        {{-- Cột nội dung --}}
        <div class="order-3 space-y-10 lg:order-1 lg:col-span-2 lg:col-start-1 lg:row-start-1 md:space-y-12">

            {{-- Lời chủ nhà --}}
            <section aria-labelledby="hd-about-title" class="space-y-5">
                <div class="space-y-2">
                    <span class="ck-eyebrow">01 — {{ __('d024e9ca-54e8-439c-b08e-2269d3bcb4f8') }}</span>
                    <h2 id="hd-about-title" class="ck-heading text-2xl md:text-3xl">{{ __('a986fcdc-77de-4b98-a950-07be31eb1113') }}</h2>
                </div>

                <div class="ck-tape relative">
                    <div class="ck-ruled rounded-2xl px-6 pb-6 pt-8 shadow-[0_14px_30px_-20px_rgba(20,33,61,0.45)] ring-1 ring-ink/5 md:px-8">
                        <p class="text-[15px] leading-7 text-ink/80" style="white-space: pre-line;">{{ $hotel->description ?: __('693283e0-0e0e-47d7-ad26-c373ec79ea29') }}</p>
                        @if($owner)
                            <p class="mt-4 text-right font-hand text-2xl text-rose-500">— {{ $owner->name }}</p>
                        @endif
                    </div>
                </div>

                @if($owner)
                    <div class="flex flex-col gap-4 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-paper-300 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-rose-100 font-display text-lg font-semibold text-rose-600" aria-hidden="true">
                                {{ mb_strtoupper(mb_substr($owner->name, 0, 1)) }}
                            </span>
                            <div class="min-w-0">
                                <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-ink/40">{{ __('fa5899b1-b742-4c34-81cf-2a80c8691d70') }}</p>
                                <p class="truncate font-semibold text-ink">
                                    {{ $owner->name }}
                                    @if($owner->is_verified)
                                        <i class="fa-solid fa-circle-check text-xs text-rose-500" aria-hidden="true"></i>
                                    @endif
                                </p>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @if($owner->phone)
                                <a href="tel:{{ $owner->phone }}" class="ck-focus inline-flex items-center gap-2 rounded-full bg-ink px-4 py-2 text-xs font-bold text-white transition hover:bg-rose-500">
                                    <i class="fa-solid fa-phone" aria-hidden="true"></i> {{ $owner->phone }}
                                </a>
                            @endif
                            @if($owner->email)
                                <a href="mailto:{{ $owner->email }}" class="ck-focus inline-flex max-w-full items-center gap-2 rounded-full bg-paper-100 px-4 py-2 text-xs font-bold text-ink/70 ring-1 ring-paper-300 transition hover:text-rose-600">
                                    <i class="fa-regular fa-envelope" aria-hidden="true"></i>
                                    <span class="truncate">{{ $owner->email }}</span>
                                </a>
                            @endif
                        </div>
                    </div>
                @endif
            </section>

            {{-- Tiện nghi --}}
            <section aria-labelledby="hd-amenities-title" class="space-y-5">
                <div class="space-y-2">
                    <span class="ck-eyebrow">02 — {{ __('69f9a919-2bad-4b56-8ec8-1e1db8dd1a92') }}</span>
                    <h2 id="hd-amenities-title" class="ck-heading text-2xl md:text-3xl">{{ __('d3380cd3-d9a1-437d-a8fc-494eae271308') }}</h2>
                </div>

                @if($hotel->amenities->isNotEmpty())
                    <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                        @foreach($hotel->amenities as $amenity)
                            <li class="flex items-center gap-3 rounded-2xl bg-white px-3 py-3 shadow-sm ring-1 ring-paper-300 transition hover:-rotate-1 hover:ring-rose-300 ck-motion-safe">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-500">
                                    <i class="{{ $amenity->icon }}" aria-hidden="true"></i>
                                </span>
                                <span class="text-sm font-semibold leading-snug text-ink">{{ $amenity->name }}</span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="rounded-2xl border-2 border-dashed border-paper-300 px-5 py-6 text-center font-hand text-xl text-ink/50">{{ __('3fc4de12-3d56-474d-93b5-d2570f35d226') }}</p>
                @endif
            </section>

            {{-- Giờ giấc: thẻ lên máy bay --}}
            <section aria-labelledby="hd-rules-title" class="space-y-5">
                <div class="space-y-2">
                    <span class="ck-eyebrow">03 — {{ __('9e53be6f-0f4f-43aa-8a1d-6024cbfe52ad') }}</span>
                    <h2 id="hd-rules-title" class="ck-heading text-2xl md:text-3xl">{{ __('926fb8d7-0e5a-4231-a2bd-48273d06dd75') }}</h2>
                </div>

                <div class="ck-ticket flex items-center gap-4 rounded-[1.75rem] bg-ink px-6 py-6 text-white md:px-10" style="--ck-notch: 50%">
                    <div class="min-w-0">
                        <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-white/50">{{ __('33224df9-0f70-4361-8acf-9adeccf10695') }}</p>
                        <p class="font-display text-3xl font-semibold md:text-4xl">{{ $hotel->checkin_time ? \Illuminate\Support\Str::of($hotel->checkin_time)->substr(0, 5) : '--:--' }}</p>
                    </div>
                    <div class="flex flex-1 items-center gap-2 text-rose-400" aria-hidden="true">
                        <span class="h-px flex-1 border-t-2 border-dashed border-white/20"></span>
                        <i class="fa-solid fa-moon text-sm"></i>
                        <span class="h-px flex-1 border-t-2 border-dashed border-white/20"></span>
                    </div>
                    <div class="min-w-0 text-right">
                        <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-white/50">{{ __('a4fba239-23e8-43ad-9d0e-cf0aa9880e57') }}</p>
                        <p class="font-display text-3xl font-semibold md:text-4xl">{{ $hotel->checkout_time ? \Illuminate\Support\Str::of($hotel->checkout_time)->substr(0, 5) : '--:--' }}</p>
                    </div>
                </div>
            </section>

            {{-- Bản đồ: tấm bưu thiếp --}}
            @if($hotel->lat && $hotel->lng)
                <section aria-labelledby="hd-map-title" class="space-y-5">
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <div class="space-y-2">
                            <span class="ck-eyebrow">04 — {{ __('ad1e3f5c-2fd3-4188-9b6a-d42822154eb4') }}</span>
                            <h2 id="hd-map-title" class="ck-heading text-2xl md:text-3xl">{{ __('ff78277d-bc60-4902-8316-21b7d1efc12e') }}</h2>
                        </div>
                        <a href="{{ $mapUrl }}" target="_blank" rel="noopener"
                            class="ck-focus inline-flex items-center gap-2 rounded-full bg-white px-4 py-2 text-xs font-bold text-ink shadow-sm ring-1 ring-paper-300 transition hover:bg-rose-500 hover:text-white">
                            <i class="fa-solid fa-location-arrow" aria-hidden="true"></i>
                            {{ __('57bd1898-aa52-43b6-8fff-fff947f89284') }}
                        </a>
                    </div>

                    <div class="relative rotate-[0.4deg] bg-white p-2 pb-10 shadow-[0_14px_30px_-18px_rgba(20,33,61,0.45)] ring-1 ring-ink/5 md:p-3 md:pb-12">
                        <div class="h-64 w-full overflow-hidden bg-paper-100 md:h-72">
                            <iframe title="{{ __('ff78277d-bc60-4902-8316-21b7d1efc12e') }} — {{ $hotel->name }}" loading="lazy"
                                width="100%" height="100%" frameborder="0" style="border:0"
                                src="https://www.openstreetmap.org/export/embed.html?bbox={{ (float)$hotel->lng - 0.01 }},{{ (float)$hotel->lat - 0.01 }},{{ (float)$hotel->lng + 0.01 }},{{ (float)$hotel->lat + 0.01 }}&layer=mapnik&marker={{ $hotel->lat }},{{ $hotel->lng }}"
                                allowfullscreen>
                            </iframe>
                        </div>
                        <p class="absolute inset-x-4 bottom-2 truncate font-hand text-xl text-ink/60 md:bottom-3">📍 {{ $fullAddress ?: $hotel->name }}</p>
                        <span class="ck-postmark absolute -right-2 -top-4 h-16 w-16 border-rose-400 bg-white/90 text-rose-500" aria-hidden="true">
                            <i class="fa-solid fa-map-pin text-sm"></i>
                            <span class="mt-1 text-[7px] tracking-widest">Here</span>
                        </span>
                    </div>
                </section>
            @endif
        </div>
    </div>

    @if($selectedImage)
        <x-common.photo-viewer :src="$selectedImage" :caption="$hotel->name" close="closeLightbox" />
    @endif

    @if(count($roomImages) > 0)
        <x-common.photo-viewer :src="$roomImages[$currentImageIndex]" :caption="$hotel->name"
            :index="$currentImageIndex" :total="count($roomImages)"
            close="closeRoomSlider" prev="prevImage" next="nextImage" />
    @endif
</div>
