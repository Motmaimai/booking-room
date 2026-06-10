<?php

namespace App\Livewire\Merchant;

use Livewire\Component;
use App\Models\Booking;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
    public function with()
    {
        $ownerId = Auth::id();

        // Chỉ lấy những đơn đặt phòng thuộc về Khách sạn sở hữu bởi chính chủ đang đăng nhập
        $pendingBookings = Booking::with(['roomType', 'hotel'])
            ->whereHas('hotel', function($query) use ($ownerId) {
                $query->where('owner_id', $ownerId);
            })
            ->where('status', 'pending')
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        return [
            'pendingBookings' => $pendingBookings
        ];
    }

    // Hàm xử lý duyệt nhanh từ phía chủ khách sạn
    public function approveBooking($bookingId)
    {
        // Thêm kiểm tra quyền cho chắc chắn để tránh hack chéo đơn hàng
        $booking = Booking::where('id', $bookingId)
            ->whereHas('hotel', function($query) {
                $query->where('owner_id', Auth::id());
            })->first();

        if ($booking) {
            $booking->update(['status' => 'confirmed']);
            session()->flash('success', "Đã xác nhận đơn hàng #{$booking->booking_code}!");
        }
    }
}
?>

<div class="w-full bg-white border border-slate-200/80 rounded-2xl p-1 shadow-sm overflow-hidden flex-1 flex flex-col">
    <div class="p-3 bg-gradient-to-r from-amber-50 to-orange-50 text-amber-700 font-bold text-xs uppercase tracking-wider rounded-t-xl flex items-center justify-between flex-shrink-0">
        <span class="flex items-center gap-1.5">⏳ Đơn chờ xác nhận</span>
        <span class="bg-amber-500 text-white text-[10px] px-1.5 py-0.5 rounded-md font-black">Realtime</span>
    </div>

    <div class="p-3 flex-1 overflow-y-auto space-y-3 max-h-[320px] scrollbar-hide">
        @if(session()->has('success'))
            <div class="p-2 text-[11px] bg-green-50 text-green-700 border border-green-100 rounded-lg">
                {{ session('success') }}
            </div>
        @endif

        @forelse($pendingBookings as $booking)
            <div class="p-2.5 border border-slate-100 rounded-xl bg-slate-50/50 hover:bg-white hover:border-amber-200 transition-all text-xs space-y-1.5">
                <div class="flex justify-between items-center">
                    <span class="font-mono font-bold text-slate-700">#{{ $booking->booking_code }}</span>
                    <span class="text-[10px] bg-amber-100 text-amber-800 font-bold px-1.5 py-0.5 rounded">Chờ QR</span>
                </div>
                <p class="font-semibold text-slate-800">Khách hàng: {{ $booking->customer_name }}</p>
                <p class="text-slate-500 text-[11px]">Phòng: {{ $booking->roomType->name ?? 'N/A' }}</p>
                <div class="flex justify-between items-center pt-1 border-t border-dashed border-slate-200">
                    <span class="font-bold text-rose-500">₫{{ number_format($booking->total_price, 0, ',', '.') }}</span>

                    <button wire:click="approveBooking('{{ $booking->id }}')"
                            wire:loading.attr="disabled"
                            class="px-2.5 py-1 bg-amber-500 hover:bg-amber-600 text-white font-bold rounded-lg text-[11px] shadow-sm transition-all disabled:opacity-50">
                        Duyệt nhanh
                    </button>
                </div>
            </div>
        @empty
            <div class="p-2.5 border border-slate-100 rounded-xl bg-slate-50/50 text-xs text-center text-slate-400 py-12 italic">
                Không có đơn hàng nào chờ duyệt.
            </div>
        @endforelse
    </div>
</div>
