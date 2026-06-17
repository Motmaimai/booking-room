<?php

namespace App\Livewire\Merchant;

use Livewire\Component;
use App\Models\Booking;
use App\Models\RoomType;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
    public function with()
    {
        $ownerId = Auth::id();
        // Lấy số lượng đơn check-in trong ngày hôm nay
        $todayCheckins = Booking::whereDate('check_in_date', Carbon::today())->count();

        // Giả lập số lượng phòng trống thực tế (hoặc truy vấn tùy DB của bro)
        $availableRooms = RoomType::whereHas('hotel', function ($query) use ($ownerId) {
                $query->where('owner_id', $ownerId);
            })
            ->where('is_active', true)
            ->sum('quantity');

        return [
            'todayCheckins' => $todayCheckins,
            'availableRooms' => $availableRooms
        ];
    }

}
?>

<div class="w-full bg-white border border-slate-200/80 rounded-2xl p-4 shadow-sm transition-all duration-300 hover:border-rose-300 flex-shrink-0">
    <div class="flex items-center justify-between mb-3 border-b border-slate-100 pb-2">
        <span class="text-xs font-bold text-slate-700 uppercase tracking-wider">📊 {{ __('62cb2185-5a07-45e1-adaf-79041694d2b6') }}</span>
        <span class="flex h-2 w-2 relative">
            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-green-400 opacity-75"></span>
            <span class="relative inline-flex rounded-full h-2 w-2 bg-green-500"></span>
        </span>
    </div>
    <div class="grid grid-cols-2 gap-3">
        <div class="bg-slate-50 p-3 rounded-xl border border-slate-100">
            <p class="text-[10px] font-bold text-slate-400 uppercase">{{ __("6aa6d575-18e3-4f77-876d-8dca736d0666") }}</p>
            <p class="text-xl font-extrabold text-slate-800 mt-1">{{ $todayCheckins }} <span class="text-xs font-normal text-slate-500">đơn</span></p>
        </div>
        <div class="bg-slate-50 p-3 rounded-xl border border-slate-100">
            <p class="text-[10px] font-bold text-slate-400 uppercase">{{ __('540c6df9-c866-4353-84ec-a5b2cd4ec252') }}</p>
            <p class="text-xl font-extrabold text-emerald-600 mt-1">{{ $availableRooms }} <span class="text-xs font-normal text-slate-500">phòng</span></p>
        </div>
    </div>
</div>
