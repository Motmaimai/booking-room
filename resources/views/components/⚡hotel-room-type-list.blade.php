<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\Hotel;
use App\Models\RoomType;
use Illuminate\Support\Facades\Storage;

new class extends Component {
    public Hotel $hotel;

    // Quản lý trạng thái slider bộ sưu tập ảnh phòng
    public $roomImages = [];
    public $currentImageIndex = 0;

    public function mount($hotel)
    {
        $this->hotel = $hotel;
    }

    /**
     * Kích hoạt mở Slider ảnh của riêng loại phòng được chọn
     */
    public function openRoomSlider($roomTypeId)
    {
        $roomType = RoomType::with('images')->find($roomTypeId);

        if ($roomType && $roomType->images->count() > 0) {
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

    public function with(): array
    {
        return [
            'roomTypes' => $this->hotel->roomTypes
        ];
    }
}
?>

<div>
    <div class="border-t border-gray-100 pt-12">
        <h2 class="text-2xl font-black mb-8 uppercase tracking-tight">{{ __('830aefaa-e115-415c-976b-d24cd2fa5d66') }}</h2>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            @foreach($roomTypes as $room)
                <div class="bg-white border border-gray-100 rounded-[2rem] overflow-hidden group hover:shadow-2xl hover:shadow-gray-200 transition-all duration-500 flex flex-col">

                    {{-- Khối ảnh đại diện phòng - Click để bật bộ sưu tập slider --}}
                    <div class="aspect-[4/3] bg-gray-100 relative overflow-hidden cursor-zoom-in"
                         wire:click="openRoomSlider('{{ $room->id }}')">
                        @php
                            $primaryRoomImage = $room->images->where('is_primary', true)->first() ?? $room->images->first();
                        @endphp

                        <img src="{{ $primaryRoomImage ? Storage::url($primaryRoomImage->image) : 'https://picsum.photos/seed/'.$room->id.'/400/300' }}"
                            class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700"
                            alt="{{ $room->name }}">

                        {{-- Hiệu ứng lớp phủ báo hiệu xem album khi hover --}}
                        <div class="absolute inset-0 bg-black/20 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center gap-2 text-white font-black text-[10px] uppercase tracking-widest">
                            <i class="fa-solid fa-images text-sm"></i>
                            {{ __('44ad5204-5b77-41ed-b008-6cb80a845373') }} ({{ $room->images->count() }})
                        </div>

                        {{-- Badge Giá --}}
                        <div class="absolute top-4 right-4 bg-white/95 backdrop-blur-sm px-3 py-1.5 rounded-xl shadow-sm border border-gray-100">
                            <span class="text-rose-500 font-black text-sm">₫{{ number_format($room->base_price, 0, ',', '.') }}</span>
                            <span class="text-[9px] text-gray-400 font-bold uppercase tracking-tighter">{{ __('e1dda48e-426a-4b22-b890-c63a704c3be0') }}</span>
                        </div>

                        {{-- Badge Diện tích --}}
                        <div class="absolute bottom-4 left-4 bg-gray-900/60 backdrop-blur-md px-3 py-1 rounded-lg">
                            <span class="text-white text-[10px] font-bold uppercase tracking-widest">
                                <i class="fa-solid fa-maximize mr-1 text-rose-400"></i> {{ $room->room_size }} m²
                            </span>
                        </div>
                    </div>

                    {{-- Content --}}
                    <div class="p-6 flex-1 flex flex-col">
                        <div class="flex-1">
                            <h3 class="font-black text-lg mb-2 uppercase tracking-tighter text-gray-900 group-hover:text-rose-500 transition-colors">
                                {{ $room->name }}
                            </h3>

                            {{-- Room Stats Grid --}}
                            <div class="grid grid-cols-2 gap-y-3 gap-x-2 mb-4">
                                <div class="flex items-center text-[11px] font-bold text-gray-500 uppercase tracking-tighter">
                                    <i class="fa-solid fa-user-group w-5 text-rose-400"></i>
                                    <span>{{ $room->max_adults }} {{ __('2b1e807f-28bb-4b7f-81fa-ca112da077e0') }}, {{ $room->max_children }} {{ __('7b993554-4275-4fd3-8b09-182156923c03') }}</span>
                                </div>
                                <div class="flex items-center text-[11px] font-bold text-gray-500 uppercase tracking-tighter">
                                    <i class="fa-solid fa-bed w-5 text-rose-400"></i>
                                    <span>{{ $room->beds }} {{ __('41a17d85-473f-492c-826f-4d76fcebf495') }} / {{ $room->bedrooms }} {{ __('a9da1cb7-abe9-4702-882c-d5289bc23cfe') }}</span>
                                </div>
                                <div class="flex items-center text-[11px] font-bold text-gray-500 uppercase tracking-tighter">
                                    <i class="fa-solid fa-bath w-5 text-rose-400"></i>
                                    <span>{{ $room->bathrooms }} {{ __('23001977-6810-43aa-beca-1de7a2790041') }}</span>
                                </div>
                                <div class="flex items-center text-[11px] font-bold text-gray-500 uppercase tracking-tighter">
                                    <i class="fa-solid fa-box-open w-5 text-rose-400"></i>
                                    <span>{{ __('52c74fbd-0ead-477f-ac06-5d898747ec64') }} : {{ $room->quantity }} {{ __('27e22035-e628-4613-bac0-57cba8e695ad') }}</span>
                                </div>
                            </div>

                            @if($room->amenities->isNotEmpty())
                                <div class="mb-6">
                                    <label class="block text-[9px] font-bold text-gray-400 uppercase tracking-widest mb-2">
                                        {{ __('3e2126d2-f85b-46d7-997b-41333c51bb6c') }}
                                    </label>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach($room->amenities->take(6) as $amenity)
                                            <span class="flex items-center gap-1.5 px-2 py-1 bg-gray-50 border border-gray-100 rounded-lg text-[9px] font-bold text-gray-600 uppercase">
                                                <i class="{{ $amenity->icon }} text-rose-400"></i>
                                                {{ $amenity->name }}
                                            </span>
                                        @endforeach

                                        @if($room->amenities->count() > 6)
                                            <span class="px-2 py-1 text-[9px] font-bold text-gray-400">+{{ $room->amenities->count() - 6 }}</span>
                                        @endif
                                    </div>
                                </div>
                            @endif

                            {{-- Description --}}
                            <p class="text-gray-500 text-xs italic line-clamp-2 mb-6 leading-relaxed">
                                {{ $room->description }}
                            </p>

                        </div>
                        @if(auth()->check() && auth()->user()->hasRole('user'))
                            <a href="{{ route('hotel.booking', ['id' => $room->id, 'checkin' => $checkIn, 'checkout' => $checkOut]) }}"
                            class="flex items-center justify-center w-full py-4 bg-gray-900 text-white text-center text-xs font-black uppercase tracking-[0.2em] rounded-xl hover:bg-rose-500 transition-colors shadow-lg shadow-gray-200">
                                {{ __('0d5627f7-78ed-466c-8887-1c919e5c0fb0') }}
                                <i class="fa-solid fa-arrow-right ml-2 opacity-0 group-hover:opacity-100 group-hover:translate-x-1 transition-all"></i>
                            </a>
                        @elseif(auth()->check() && auth()->user()->hasRole('hotel_owner'))
                            <button disabled
                                    class="flex items-center justify-center w-full py-4 bg-gray-100 text-gray-400 cursor-not-allowed text-xs font-black uppercase tracking-[0.2em] rounded-xl">
                                {{ __('5b9ccee4-6d8e-4806-9b72-d7ad8bc1b063') }}
                            </button>
                        @else
                            <a href="{{ route('login') }}"
                            class="flex items-center justify-center w-full py-4 bg-gray-900 text-white text-xs font-black uppercase rounded-xl">
                                {{ __('b9865408-7e60-40c6-b05d-27278f44a76b') }}
                            </a>
                        @endif
                    </div>

                </div>
            @endforeach
        </div>
    </div>

    {{-- MODAL LIGHTBOX SLIDER PHÂN TÁCH CHO TỪNG LOẠI PHÒNG --}}
    @if(count($roomImages) > 0)
        <div class="fixed inset-0 z-[110] flex items-center justify-center p-4 md:p-10 backdrop-blur-xl bg-black/60"
             wire:click="closeRoomSlider">

            {{-- Nút Đóng Close --}}
            <button class="absolute top-6 right-8 text-white/60 hover:text-white text-5xl font-light transition-all cursor-pointer z-[120]"
                    wire:click="closeRoomSlider">&times;</button>

            <div class="relative max-w-5xl w-full flex flex-col items-center justify-center" wire:click.stop>
                <div class="relative w-full flex items-center justify-center group/slider">

                    {{-- Nút Quay lại (Prev) --}}
                    <button wire:click="prevImage"
                            class="absolute left-4 z-10 w-12 h-12 rounded-full bg-black/40 hover:bg-black/70 text-white flex items-center justify-center border border-white/10 transition-all">
                        <i class="fa-solid fa-chevron-left text-lg"></i>
                    </button>

                    {{-- Ảnh lớn --}}
                    <img src="{{ $roomImages[$currentImageIndex] }}"
                         class="max-w-full max-h-[75vh] rounded-[2.5rem] shadow-2xl object-contain border-4 border-white/10 select-none transition-all duration-300">

                    {{-- Nút Tiếp theo (Next) --}}
                    <button wire:click="nextImage"
                            class="absolute right-4 z-10 w-12 h-12 rounded-full bg-black/40 hover:bg-black/70 text-white flex items-center justify-center border border-white/10 transition-all">
                        <i class="fa-solid fa-chevron-right text-lg"></i>
                    </button>
                </div>

                {{-- Thanh Phân Trang Dưới Slide --}}
                <div class="mt-6 flex items-center justify-between w-full max-w-md bg-gray-900/90 px-6 py-3 rounded-full border border-white/10 text-white text-xs font-bold">
                    <span class="tracking-widest uppercase text-gray-400 text-[10px]">
                        {{ __('11a1e5d7-e60c-4a57-823d-5f18e49f573a') }} <span class="text-white font-black">{{ $currentImageIndex + 1 }}</span> / {{ count($roomImages) }}
                    </span>
                    <a href="{{ $roomImages[$currentImageIndex] }}" download
                       class="w-8 h-8 rounded-full bg-white/10 hover:bg-rose-500 text-white flex items-center justify-center transition-colors">
                        <i class="fa-solid fa-download text-[10px]"></i>
                    </a>
                </div>
            </div>
        </div>
    @endif
</div>
