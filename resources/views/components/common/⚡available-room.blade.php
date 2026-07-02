<?php

use Livewire\Component;
use App\Models\RoomType;

new class extends Component
{
    public RoomType $room;
    public $checkIn;
    public $checkOut;

    public function mount(RoomType $room, $checkIn, $checkOut)
    {
        $this->room = $room;
        $this->checkIn = $checkIn;
        $this->checkOut = $checkOut;
    }

    public function openRoomSlider()
    {
        // Gửi sự kiện lên component cha (nếu slider nằm ở cha)
        $this->dispatch('open-room-slider', roomTypeId: $this->room->id);
    }

    public function notifyRestricted()
    {
        $this->dispatch('notify', [
            'message' => __('98b3eeeb-d62e-4923-bacd-23cac7bd39f3'),
            'type' => 'error'
        ]);
    }
};
?>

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
            <div class="flex gap-1.5 mt-2">
                @foreach(['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'] as $dIndex => $dayLabel)
                    @php
                        $price = $room->prices->firstWhere('day_of_week', $dIndex);
                        // Kiểm tra xem có phải là cuối tuần không (CN = 0, T7 = 6)
                        $isWeekend = ($dIndex === 0 || $dIndex === 6);
                    @endphp

                    <div class="flex-1 text-[9px] text-center border rounded-lg p-1 transition-colors
                        {{ $isWeekend
                            ? 'border-rose-300 bg-rose-100'
                            : ($price ? 'border-gray-200 bg-white' : 'border-gray-100 bg-gray-50')
                        }}">
                        <span class="block font-bold {{ $isWeekend ? 'text-rose-700' : 'text-gray-400' }}">
                            {{ $dayLabel }}
                        </span>
                        <span class="block font-bold {{ $isWeekend ? 'text-rose-600' : 'text-gray-600' }}">
                            {{ $price ? number_format($price->price/1000, 0) : number_format($room->base_price/1000, 0) }}k
                        </span>
                    </div>
                @endforeach
            </div>
            {{-- HIỂN THỊ TIỆN ÍCH PHÒNG --}}
            @if($room->amenities->isNotEmpty())
                <label class="block text-[9px] font-bold text-gray-400 uppercase tracking-widest mt-2">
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

        @php
            $user = auth()->user();
            $canBook = $user && $user->hasRole('user');
        @endphp

        @if($canBook)
            {{-- Nút cho khách hàng (Role user) --}}
            <a href="{{ route('hotel.booking', ['id' => $room->id, 'checkin' => $checkIn, 'checkout' => $checkOut]) }}"
            class="w-full py-4 bg-gray-900 text-white text-center text-xs font-black uppercase tracking-[0.2em] rounded-xl hover:bg-rose-500 transition-colors shadow-lg shadow-gray-200">
                {{ __('dbd62bc8-5702-46b0-9d24-95fa21629b54') }}
            </a>
        @elseif($user && $user->hasRole('hotel_owner'))
            {{-- Nút cho chủ khách sạn (Bị disable hoặc hiển thị thông báo) --}}
            <button type="button"
                    wire:click="notifyRestricted"
                    class="w-full py-4 bg-gray-100 text-gray-400 text-center text-xs font-black uppercase tracking-[0.2em] rounded-xl cursor-not-allowed">
                {{ __('e0448367-571d-42f4-9076-b736a9d07b58') }}
            </button>
        @else
            {{-- Nút cho khách chưa đăng nhập --}}
            <a href="{{ route('login') }}"
            class="w-full py-4 bg-gray-900 text-white text-center text-xs font-black uppercase tracking-[0.2em] rounded-xl hover:bg-rose-500 transition-colors">
                {{ __('7e9e66ab-ed16-4abf-9aa5-126b2146ac52') }}
            </a>
        @endif

    </div>
</div>
