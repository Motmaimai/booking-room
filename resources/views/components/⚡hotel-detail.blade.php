<?php

use Livewire\Component;
use App\Models\Hotel;
use App\Models\RoomType;
use Carbon\Carbon;

new class extends Component {
    public $hotel;
    public $selectedImage = null;

    // Các thuộc tính mới xử lý Slider ảnh phòng
    public $roomImages = [];
    public $currentImageIndex = 0;

    public $checkIn;
    public $checkOut;
    public $guests = 2;
    public $availableRooms = [];
    public $hasSearched = false;

    public function mount(Hotel $hotel)
    {
        // Load các quan hệ cần thiết để hiển thị
        $this->hotel = $hotel->load(['images', 'amenities', 'roomTypes.images']);

        $this->checkIn = now()->format('Y-m-d');
        $this->checkOut = now()->addDay()->format('Y-m-d');
    }

    public function openLightbox($imagePath)
    {
        $this->selectedImage = $imagePath;
    }

    public function closeLightbox()
    {
        $this->selectedImage = null;
    }

    /*
    |--------------------------------------------------------------------------
    | Xử lý Slider cho các loại phòng (RoomType)
    |--------------------------------------------------------------------------
    */
    public function openRoomSlider($roomTypeId)
    {
        $roomType = RoomType::with('images')->find($roomTypeId);

        if ($roomType && $roomType->images->count() > 0) {
            // Sắp xếp ảnh chính lên đầu, chuyển thành danh sách mảng đường dẫn URL công khai
            $this->roomImages = $roomType->images->sortByDesc('is_primary')
                ->map(fn($img) => Storage::url($img->image))
                ->values()
                ->toArray();

            $this->currentImageIndex = 0;
        }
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
            // 1. Mảng quy tắc (Rules)
            [
                'checkIn'  => 'required|date|after_or_equal:today',
                'checkOut' => 'required|date|after:checkIn',
                'guests'   => 'required|integer|min:1',
            ],
            // 2. Mảng thông báo lỗi (Custom Messages)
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
                // Đếm số phòng đã đặt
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

                // Gán số lượng còn lại vào thuộc tính động
                $roomType->available_count = $roomType->quantity - $bookedCount;
                return $roomType;
            })
            ->filter(function ($roomType) {
                // Chỉ lấy phòng có số lượng > 0
                return $roomType->available_count > 0;
            });

        $this->hasSearched = true;

        // Bắn một thông báo nhỏ cho Nhất biết
        if($this->availableRooms->count() > 0) {
            $this->dispatch('notify', message: __('68c9dfcb-c1f2-4d8d-8d52-ccfdce055f34').' ' . $this->availableRooms->count() . ' '.__('efa8c8b2-0108-4343-bee6-b7580f506e1b').' 🎉', type: 'success');
        } else {
            $this->dispatch('notify', message: __('7add5423-f38e-4749-be8e-696a11febab5').' 😢', type: 'success');
        }
    }

}; ?>

<div class="max-w-[1200px] mx-auto px-6 py-8">
    {{-- Header Section --}}
    <div class="mb-6">
        <h1 class="text-4xl font-black text-gray-900 uppercase tracking-tighter leading-tight flex items-center gap-2">
            <span>{{ $hotel->name }}</span>

            @if($hotel->owner->is_verified)
                <span class="flex items-center" title="Thành viên uy tín">
                    <i class="fa-solid fa-circle-check text-rose-500 text-2xl"></i>
                </span>
            @endif
        </h1>
        <div class="flex items-center gap-4 mt-3 text-sm font-bold">
            <div class="flex items-center gap-1 text-[#fb7185]">
                @for($i = 0; $i < $hotel->star_rating; $i++)
                    <i class="fa-solid fa-star text-[10px]"></i>
                @endfor
                <span class="ml-1 text-gray-900">{{ $hotel->star_rating }} {{ __('be64ffd3-adfd-41df-8abc-dc2b0e2955d9') }}</span>
            </div>
            <span class="text-gray-400 font-medium">•</span>
            <span class="underline text-gray-500 decoration-rose-300 decoration-2 underline-offset-4 cursor-pointer hover:text-rose-500 transition-colors">
                {{ $hotel->address }}
            </span>
        </div>
    </div>

    {{-- Bento Grid Images - Reset Key để ảnh Main to nhất --}}
    <div class="grid grid-cols-4 grid-rows-2 gap-3 h-[500px] rounded-[2.5rem] overflow-hidden mb-12 shadow-2xl shadow-gray-200/50">
        @php
            // Sort ảnh chính lên đầu và reset key về 0, 1, 2...
            $images = $hotel->images->sortByDesc('is_primary')->values();
        @endphp

        {{-- Ảnh Hero (Chắc chắn là index 0 sau khi dùng values()) --}}
        <div class="col-span-2 row-span-2 bg-gray-100 relative group cursor-zoom-in overflow-hidden"
             wire:click="openLightbox('{{ Storage::url($images[0]->image ?? '') }}')">
            @if(isset($images[0]))
                <img src="{{ Storage::url($images[0]->image) }}"
                     class="w-full h-full object-cover transition-transform duration-1000 group-hover:scale-110">
                <div class="absolute inset-0 bg-black/10 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                    <i class="fa-solid fa-magnifying-glass-plus text-white text-3xl"></i>
                </div>
            @else
                <div class="w-full h-full flex items-center justify-center bg-gray-50">
                    <i class="fa-regular fa-image text-gray-200 text-5xl"></i>
                </div>
            @endif
        </div>

        {{-- 4 Ảnh phụ xung quanh --}}
        @for($i = 1; $i <= 4; $i++)
            <div class="bg-gray-100 relative group overflow-hidden cursor-zoom-in border border-white/10"
                 @if(isset($images[$i])) wire:click="openLightbox('{{ Storage::url($images[$i]->image) }}')" @endif>

                @if(isset($images[$i]))
                    <img src="{{ Storage::url($images[$i]->image) }}"
                         class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110">
                    <div class="absolute inset-0 bg-black/10 opacity-0 group-hover:opacity-100 transition-opacity"></div>
                @else
                    <div class="w-full h-full flex items-center justify-center bg-gray-50">
                        <i class="fa-regular fa-image text-gray-200 text-3xl"></i>
                    </div>
                @endif
            </div>
        @endfor
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-12">
        <div class="md:col-span-2">
            {{-- Giới thiệu --}}
            <div class="border-b border-gray-100 pb-10 mb-10">
                <h2 class="text-2xl font-black mb-4 uppercase tracking-tight text-gray-900">{{ __('a986fcdc-77de-4b98-a950-07be31eb1113') }}</h2>
                <div class="text-gray-600 leading-relaxed text-sm bg-gray-50 p-6 rounded-[2rem] border border-gray-100 italic" style="white-space: pre-line;">
                    {{ $hotel->description ?: 'Chưa có mô tả chi tiết cho khách sạn này.' }}
                </div>
            </div>

            {{-- Tiện nghi Bento Style --}}
            <div class="border-b border-gray-100 pb-10 mb-10">
                <h2 class="text-xl font-black mb-6 uppercase tracking-tight">{{ __('d3380cd3-d9a1-437d-a8fc-494eae271308') }}</h2>
                <div class="grid grid-cols-2 gap-4">
                    @foreach($hotel->amenities as $amenity)
                        <div class="flex items-center gap-4 p-4 bg-white border border-gray-100 rounded-2xl hover:border-rose-200 hover:shadow-md transition-all group">
                            <div class="w-12 h-12 rounded-xl bg-rose-50 flex items-center justify-center text-rose-500 group-hover:bg-rose-500 group-hover:text-white transition-colors">
                                <i class="{{ $amenity->icon }} text-xl"></i>
                            </div>
                            <span class="text-sm font-bold text-gray-700 uppercase tracking-tighter">{{ $amenity->name }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Quy định chung --}}
            <div class="pb-8">
                <h2 class="text-xl font-black mb-6 uppercase tracking-tight">{{ __('926fb8d7-0e5a-4231-a2bd-48273d06dd75') }}</h2>
                <div class="flex gap-12 p-6 bg-gray-900 rounded-[2rem] text-white shadow-xl">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-full bg-white/10 flex items-center justify-center">
                            <i class="fa-solid fa-clock-rotate-left text-rose-400"></i>
                        </div>
                        <div>
                            <p class="text-[10px] font-black uppercase text-gray-400 tracking-widest">{{ __('33224df9-0f70-4361-8acf-9adeccf10695') }}</p>
                            <p class="text-lg font-bold">{{ $hotel->checkin_time }}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-full bg-white/10 flex items-center justify-center">
                            <i class="fa-solid fa-clock text-rose-400"></i>
                        </div>
                        <div>
                            <p class="text-[10px] font-black uppercase text-gray-400 tracking-widest">{{ __('a4fba239-23e8-43ad-9d0e-cf0aa9880e57') }}</p>
                            <p class="text-lg font-bold">{{ $hotel->checkout_time }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        {{-- Sidebar Booking --}}
        <div class="relative">
            <div class="sticky top-24 p-8 border border-gray-100 rounded-[3rem] shadow-2xl shadow-gray-200 bg-white">
                <div class="mb-8">
                    @php $minPrice = $hotel->roomTypes->min('base_price'); @endphp
                    <div class="flex flex-col">
                        <span class="text-4xl font-black text-gray-900">₫{{ number_format($minPrice, 0, ',', '.') }}</span>
                        <span class="text-[10px] text-gray-400 font-black uppercase tracking-[0.2em] mt-1">{{ __('3b4eb4a9-884f-41b8-8384-e65cf4f37fa4') }}</span>
                    </div>
                </div>

                <div class="border-2 border-gray-100 rounded-2xl mb-6 overflow-hidden focus-within:border-rose-200 transition-colors"
                    x-data="{
                        init() {
                            flatpickr($refs.dateRange, {
                                mode: 'range',
                                dateFormat: 'Y-m-d',
                                minDate: 'today',
                                onChange: (selectedDates) => {
                                    if (selectedDates.length === 2) {
                                        $wire.set('checkIn', flatpickr.formatDate(selectedDates[0], 'Y-m-d'));
                                        $wire.set('checkOut', flatpickr.formatDate(selectedDates[1], 'Y-m-d'));
                                    }
                                }
                            });
                        }
                    }">

                    <div class="border-b-2 border-gray-100 p-4">
                        <label class="block text-[9px] font-black uppercase tracking-widest text-gray-400 mb-1">
                            {{ __('936f3b0b-3361-46c1-a0aa-55ecbf3a1335') }}
                        </label>
                        <input x-ref="dateRange"
                            type="text"
                            wire:ignore
                            class="w-full text-xs font-bold border-none p-0 focus:ring-0 cursor-pointer"
                            placeholder="{{ __('5a1e1ba2-3218-4dbb-944a-b7d7e66cb730') }}">
                    </div>

                    <div class="p-4 "
                        x-data="{
                            open: false,
                            selected: @entangle('guests') || 2
                        }"
                        @click.away="open = false">

                        <label class="block text-[9px] font-black uppercase tracking-widest text-gray-400 mb-1 pointer-events-none">
                            {{ __('1f7ec6ba-3d3e-47ee-9101-e52c4b6a6595') }}
                        </label>

                        <button type="button"
                                @click="open = !open"
                                class="w-full flex items-center justify-between text-sm font-black text-slate-800 bg-transparent uppercase tracking-wider text-left outline-none transition-all duration-200">
                            <span x-text="selected + ' {{ __('f7ca9095-ba66-47e4-bdba-24889c71bf17') }}'"></span>
                            <i class="fa-solid fa-chevron-down text-[10px] text-gray-400 transition-transform duration-300"
                            :class="open ? 'rotate-180 text-rose-500' : ''"></i>
                        </button>

                        <div x-show="open"
                            x-transition:enter="transition ease-out duration-150 transform"
                            x-transition:enter-start="opacity-0 scale-95 -translate-y-2"
                            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-100 transform"
                            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                            x-transition:leave-end="opacity-0 scale-95 -translate-y-2"
                            class="absolute z-30 left-3 right-3 mt-3 max-h-60 overflow-y-auto bg-white/95 backdrop-blur-xl border border-slate-100 rounded-2xl shadow-2xl p-1.5 custom-scrollbar"
                            style="display: none; box-shadow: 0 20px 40px -15px rgba(0,0,0,0.08);">

                            <div class="grid grid-cols-1 gap-0.5">
                                @for($i=1; $i<=10; $i++)
                                    <button type="button"
                                            @click="selected = {{ $i }}; open = false;"
                                            class="w-full flex items-center justify-between px-3.5 py-2.5 text-xs font-bold uppercase tracking-wider rounded-xl transition-all text-left"
                                            :class="selected == {{ $i }}
                                                ? 'bg-rose-500 text-white shadow-md shadow-rose-500/20 font-black'
                                                : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900'">

                                        <span class="flex items-center gap-2">
                                            <i class="fa-regular fa-user text-[10px]" :class="selected == {{ $i }} ? 'text-white' : 'text-slate-400'"></i>
                                            <span>{{ $i }} {{ __('f7ca9095-ba66-47e4-bdba-24889c71bf17') }}</span>
                                        </span>

                                        <template x-if="selected == {{ $i }}">
                                            <i class="fa-solid fa-check text-[10px]"></i>
                                        </template>
                                    </button>
                                @endfor
                            </div>
                        </div>
                    </div>
                </div>
                <button wire:click="checkAvailability"
                        wire:loading.attr="disabled"
                        class="w-full py-5 bg-[#fb7185] text-white font-black uppercase tracking-widest rounded-2xl hover:bg-rose-600 transition-all shadow-lg shadow-rose-200 active:scale-95 disabled:opacity-50">
                    <span wire:loading.remove>{{ __('f4bc1ae4-b913-49fa-948d-054ea024cfa3') }}</span>
                    <span wire:loading><i class="fa-solid fa-circle-notch animate-spin mr-2"></i> {{ __('43f14b6a-97bd-4180-b9ef-dc0c6d28a1af') }}</span>
                </button>

                <p class="text-center text-[10px] text-gray-400 mt-5 font-bold italic">{{ __('98974a40-f378-4f00-8496-a91c63bd5bf2') }}</p>
            </div>
        </div>
        <div class="md:col-span-3 space-y-12">
            {{-- DANH SÁCH PHÒNG TRỐNG (Hiển thị sau khi nhấn Check) --}}
            @if($hasSearched)
                <div id="available-rooms" class="scroll-mt-24 animate-fade-in">
                    <h2 class="text-2xl font-black mb-8 uppercase tracking-tight">{{ __('36d9beb3-91e6-4451-9583-85d78d07164c') }}</h2>

                    @if($availableRooms->count() > 0)
                        <div class="grid grid-cols-1 gap-6">
                            @foreach($availableRooms as $room)
                                <div class="group flex flex-col md:flex-row bg-white border border-gray-100 rounded-[2rem] overflow-hidden hover:shadow-xl transition-all duration-500">

                                    {{-- KHỐI ẢNH PHÒNG - CLICK ĐỂ BẬT SLIDER DANH SÁCH ẢNH --}}
                                    <div class="md:w-1/3 aspect-[4/3] md:aspect-auto relative overflow-hidden cursor-zoom-in"
                                        wire:click="openRoomSlider('{{ $room->id }}')">
                                        @php $roomImg = $room->images->where('is_primary', true)->first() ?? $room->images->first(); @endphp
                                        <img src="{{ $roomImg ? Storage::url($roomImg->image) : 'https://picsum.photos/seed/'.$room->id.'/400/300' }}"
                                                class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700">

                                        {{-- Lớp phủ overlay chỉ báo khi hover vào ảnh phòng --}}
                                        <div class="absolute inset-0 bg-black/20 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center gap-2 text-white font-black text-xs uppercase tracking-widest">
                                            <i class="fa-solid fa-images text-lg animate-pulse"></i>
                                            {{ __('6001170d-1b14-47aa-baa3-86b20a59649d') }} ({{ $room->images->count() }})
                                        </div>
                                    </div>

                                    <div class="p-8 flex-1 flex flex-col justify-between">
                                        <div>
                                            <div class="flex justify-between items-start mb-2">
                                                <h3 class="text-xl font-black uppercase tracking-tighter">{{ $room->name }}</h3>
                                                <span class="text-rose-500 font-black text-lg">₫{{ number_format($room->base_price, 0, ',', '.') }} <span class="text-xs text-gray-400 font-bold tracking-widest">{{ __('8f0c02c2-6c93-4483-b5ee-95f2c777114d') }}</span></span>
                                            </div>

                                            <div class="flex gap-4 text-[10px] font-black uppercase text-gray-400 tracking-widest mb-4 items-center">
                                                <span><i class="fa-solid fa-user-group mr-1 text-rose-400"></i> {{ $room->max_adults }} {{ __('425c98a9-79f0-4814-b8af-808a9ec51a17') }}</span>
                                                <span><i class="fa-solid fa-bed mr-1 text-rose-400"></i> {{ $room->beds }} {{ __('fb0a3ca2-6691-42a4-bbb1-b31ff06acc88') }}</span>
                                                <span><i class="fa-solid fa-bath w-5 text-rose-400"></i> {{ $room->bathrooms }} {{ __('23001977-6810-43aa-beca-1de7a2790041') }}</span>
                                                <span><i class="fa-solid fa-maximize mr-1 text-rose-400"></i> {{ $room->room_size }} m²</span>

                                                <span class="flex items-center px-2 py-1 rounded-md {{ $room->available_count < 3 ? 'bg-rose-50 text-rose-600 animate-pulse' : 'bg-green-50 text-green-600' }}">
                                                    <i class="fa-solid fa-door-open mr-1"></i>
                                                    {{ __('a8c58b05-7dd7-40d5-9a80-ba9258dc9dd8') }} {{ $room->available_count }} {{ __('25cb0fe5-e045-4bbf-aea6-2209fa423950') }}
                                                </span>
                                            </div>

                                            {{-- HIỂN THỊ TIỆN ÍCH PHÒNG --}}
                                            @if($room->amenities->isNotEmpty())
                                                <label class="block text-[9px] font-bold text-gray-400 uppercase tracking-widest mb-2">
                                                    {{ __('3e2126d2-f85b-46d7-997b-41333c51bb6c') }}
                                                </label>
                                                <div class="flex flex-wrap gap-2 mb-6">
                                                    @foreach($room->amenities->take(6) as $amenity)
                                                        <div class="flex items-center gap-1.5 bg-gray-50 border border-gray-100 px-2 py-1 rounded-lg">
                                                            <i class="{{ $amenity->icon }} text-rose-400 text-[10px]"></i>
                                                            <span class="text-[9px] font-bold text-gray-600 uppercase tracking-wider">
                                                                {{ $amenity->name }}
                                                            </span>
                                                        </div>
                                                    @endforeach

                                                    {{-- Hiển thị số lượng tiện ích còn lại nếu quá 6 --}}
                                                    @if($room->amenities->count() > 6)
                                                        <div class="flex items-center px-2 py-1 text-[9px] font-bold text-gray-400">
                                                            +{{ $room->amenities->count() - 6 }} {{ __('tiện ích khác') }}
                                                        </div>
                                                    @endif
                                                </div>
                                            @endif
                                            <p class="text-gray-500 text-sm line-clamp-2 italic mb-6">{{ $room->description }}</p>

                                        </div>

                                        <a href="{{ route('hotel.booking', ['id' => $room->id, 'checkin' => $checkIn, 'checkout' => $checkOut]) }}"
                                            class="w-full py-4 bg-gray-900 text-white text-center text-xs font-black uppercase tracking-[0.2em] rounded-xl hover:bg-rose-500 transition-colors shadow-lg shadow-gray-200">
                                            {{ __('dbd62bc8-5702-46b0-9d24-95fa21629b54') }}
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="p-12 text-center bg-gray-50 rounded-[2.5rem] border-2 border-dashed border-gray-200">
                            <i class="fa-solid fa-calendar-xmark text-4xl text-gray-200 mb-4"></i>
                            <p class="text-gray-400 font-bold uppercase tracking-widest text-sm">{{ __('04b8344a-ada8-46d8-88e9-922bf129554d') }}</p>
                        </div>
                    @endif
                </div>
            @endif
        </div>

    </div>

    {{-- MODAL LIGHTBOX (ZOOM ẢNH) --}}
    @if($selectedImage)
        <div class="fixed inset-0 z-[100] flex items-center justify-center p-4 md:p-10 backdrop-blur-xl animate-fade-in"
             wire:click="closeLightbox">

            <button class="absolute top-8 right-10 text-white/40 hover:text-white text-5xl font-light transition-all cursor-pointer z-[110]">&times;</button>

            <div class="relative max-w-6xl w-full flex flex-col items-center justify-center" wire:click.stop>
                <img src="{{ $selectedImage }}"
                     class="max-w-full max-h-[85vh] rounded-[2rem] shadow-[0_0_50px_rgba(0,0,0,0.5)] object-contain animate-zoom-in border-4 border-white/5">

                <div class="mt-6 flex gap-4">
                    <button wire:click="closeLightbox" class="px-8 py-3 bg-gray-900/95 hover:bg-gray/20 text-white text-[10px] font-black uppercase tracking-widest rounded-xl transition-all">
                        {{ __('b4ab0e6e-4c5a-42ab-b0d6-a2291e08088e') }}
                    </button>
                    <a href="{{ $selectedImage }}" download class="px-8 py-3 bg-rose-500 hover:bg-rose-600 text-white text-[10px] font-black uppercase tracking-widest rounded-xl transition-all">
                        {{ __('581fd33e-6db7-4400-bd5b-074d3c2bba3c') }}
                    </a>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL SLIDER DUYỆT ẢNH RIÊNG CỦA ROOM TYPE --}}
    @if(count($roomImages) > 0)
        <div class="fixed inset-0 z-[100] flex items-center justify-center p-4 md:p-10 backdrop-blur-xl bg-black/60 animate-fade-in"
             wire:click="closeRoomSlider">

            {{-- Nút Đóng --}}
            <button class="absolute top-6 right-8 text-white/60 hover:text-white text-5xl font-light transition-all cursor-pointer z-[110]"
                    wire:click="closeRoomSlider">&times;</button>

            <div class="relative max-w-5xl w-full flex flex-col items-center justify-center" wire:click.stop>

                {{-- Vùng hiển thị ảnh lớn kèm nút chuyển hướng --}}
                <div class="relative w-full flex items-center justify-center group/slider">

                    {{-- Nút Quay lại (Prev) --}}
                    <button wire:click="prevImage"
                            class="absolute left-4 z-10 w-12 h-12 rounded-full bg-black/40 hover:bg-black/70 text-white flex items-center justify-center border border-white/10 transition-all opacity-80 group-hover/slider:opacity-100">
                        <i class="fa-solid fa-chevron-left text-lg"></i>
                    </button>

                    {{-- Ảnh hiện tại theo chỉ mục --}}
                    <img src="{{ $roomImages[$currentImageIndex] }}"
                         class="max-w-full max-h-[75vh] rounded-[2.5rem] shadow-[0_0_60px_rgba(0,0,0,0.6)] object-contain border-4 border-white/10 select-none transition-all duration-300">

                    {{-- Nút Tiếp theo (Next) --}}
                    <button wire:click="nextImage"
                            class="absolute right-4 z-10 w-12 h-12 rounded-full bg-black/40 hover:bg-black/70 text-white flex items-center justify-center border border-white/10 transition-all opacity-80 group-hover/slider:opacity-100">
                        <i class="fa-solid fa-chevron-right text-lg"></i>
                    </button>
                </div>

                {{-- Khối thông tin phân trang & Tiện ích dưới gầm ảnh --}}
                <div class="mt-6 flex items-center justify-between w-full max-w-md bg-gray-900/90 px-6 py-3 rounded-full border border-white/10 text-white text-xs font-bold">
                    <span class="tracking-widest uppercase text-gray-400 text-[10px]">
                        Ảnh <span class="text-white font-black">{{ $currentImageIndex + 1 }}</span> / {{ count($roomImages) }}
                    </span>

                    <div class="flex gap-2">
                        <a href="{{ $roomImages[$currentImageIndex] }}" download
                           class="w-8 h-8 rounded-full bg-white/10 hover:bg-rose-500 text-white flex items-center justify-center transition-colors">
                            <i class="fa-solid fa-download text-[10px]"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
