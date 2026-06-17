<?php

namespace App\Livewire\Merchant;

use Livewire\Component;
use App\Models\RoomType;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
    public function with()
    {
        // Lấy ID của chủ khách sạn hiện tại
        $ownerId = Auth::id();

        // Truy vấn tất cả RoomType thuộc các Hotel có owner_id là chủ hiện tại
        // Sử dụng eager loading 'hotel' để lấy infor hotel tương ứng không lo tốn hiệu năng
        $roomTypes = RoomType::with(['hotel', 'bookings'])
            ->whereHas('hotel', function ($query) use ($ownerId) {
                $query->where('owner_id', $ownerId);
            })
            ->where('is_active', true) // Chỉ lấy các hạng phòng đang hoạt động (nếu có)
            ->get();

        return [
           'roomTypes' => $roomTypes
        ];
    }

}
?>

<div class="w-full flex-1 bg-white border border-slate-200/80 rounded-2xl p-4 shadow-sm min-h-[450px] flex flex-col justify-between">

    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 flex-1 content-start">
        @forelse($roomTypes as $room)
            <div class="border border-slate-100 bg-slate-50/50 p-4 rounded-xl flex flex-col justify-between hover:border-rose-300 hover:bg-white transition-all group duration-300">
                <div class="flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <span class="text-sm font-bold text-slate-800 block truncate group-hover:text-rose-600 transition-colors">
                            {{ $room->name }}
                        </span>
                        <span class="text-[10px] text-gray-400 block truncate flex items-center gap-0.5 mt-0.5">
                            🏨 {{ $room->hotel->name ?? 'N/A' }}
                        </span>
                    </div>
                    <span class="w-2 h-2 rounded-full shrink-0 {{ $room->quantity > 0 ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                </div>

                <div class="mt-4">
                    <p class="text-[10px] uppercase font-bold text-slate-400 tracking-tighter">{{ __('63fde206-3de0-46a2-a5e7-1b07b8ec817f') }}</p>
                    <p class="text-base font-black text-rose-500 mt-0.5">
                        ₫{{ number_format($room->base_price, 0, ',', '.') }}
                    </p>
                    <p class="text-[10px] text-slate-500 mt-1">
                        {{ __('9561df87-8edd-40c2-b0be-cb07b82c3d0a') }}: <b>{{ $room->max_adults }}L + {{ $room->max_children }}N</b> | {{ __('1c672f6b-a4da-40b4-bb11-5c0eaa69d9c6') }}: <b>{{ $room->quantity }} {{ __('6af30eae-a103-426c-91af-f220c532685f') }}</b>
                    </p>
                </div>
            </div>
        @empty
            <div class="col-span-full py-20 flex flex-col items-center justify-center text-slate-400 italic text-xs">
                <span>📭 {{ __('d9c906da-8d75-426c-b28b-fb0a5338e4d1') }}</span>
            </div>
        @endforelse
    </div>

    <div class="mt-6 pt-4 border-t border-slate-100 flex flex-wrap gap-3 justify-end">
        <a href="{{ route('hotel.info') }}" class="px-4 py-2 border border-slate-200 hover:border-slate-300 text-slate-600 text-xs font-bold rounded-xl transition-all">
            ⚙️ {{ __('7051471a-5d55-4449-ac14-91ba48e22376') }}
        </a>
        <a href="{{ route('hotel.booking.manager') }}" class="px-4 py-2 bg-rose-500 hover:bg-rose-600 text-white text-xs font-bold rounded-xl shadow-sm transition-all">
            📊 {{ __('0d648ee0-145d-446d-a7d5-7364bed610d7') }}
        </a>
    </div>
</div>
