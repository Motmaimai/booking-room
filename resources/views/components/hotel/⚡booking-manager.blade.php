<?php

use Livewire\Component;
use App\Models\Booking;
use App\Models\Hotel;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use App\Services\BookingPaymentService;

new class extends Component {
    use WithPagination;

    public $search = '';
    public $statusFilter = '';

    public function with(): array
    {
        $ownerId = Auth::id();

        $hotel = Hotel::where('owner_id', $ownerId)->first();

        if (!$hotel) {
            return ['bookings' => collect([])];
        }

        $query = Booking::where('hotel_id', $hotel->id)
            ->with(['roomType'])
            ->latest();

        if ($this->search) {
            $query->where(function($q) {
                $q->where('booking_code', 'like', '%' . $this->search . '%')
                  ->orWhere('customer_name', 'like', '%' . $this->search . '%')
                  ->orWhere('customer_phone', 'like', '%' . $this->search . '%');
            });
        }

        if ($this->statusFilter) {
            $query->where('status', $this->statusFilter);
        }

        // 1. TÍNH DOANH THU TRONG THÁNG HIỆN TẠI (Chỉ tính các đơn thành công hoặc đã check-out)
        $monthlyRevenue = Booking::whereHas('hotel', function ($query) use ($ownerId) {
                $query->where('owner_id', $ownerId);
            })
            ->whereIn('status', ['confirmed', 'checked_in', 'checked_out'])
            ->whereMonth('created_at', Carbon::now()->month)
            ->whereYear('created_at', Carbon::now()->year)
            ->sum('total_price');

        // 2. ĐẾM TỔNG SỐ ĐƠN ĐANG CHỜ XÁC NHẬN (Status: pending)
        $pendingCount = Booking::whereHas('hotel', function ($query) use ($ownerId) {
                $query->where('owner_id', $ownerId);
            })
            ->where('status', 'pending')
            ->count();

        // 3. ĐẾM SỐ PHÒNG ĐANG LƯU TRÚ THỰC TẾ (Status: checked_in)
        // Tính tổng số lượng phòng ('rooms') khách đang ở thời điểm hiện tại
        $activeRoomsCount = Booking::whereHas('hotel', function ($query) use ($ownerId) {
                $query->where('owner_id', $ownerId);
            })
            ->where('status', 'checked_in')
            ->sum('rooms');

        // 4. TÍNH TỶ LỆ HỦY PHÒNG TRONG THÁNG
        // Lấy tổng số đơn phát sinh trong tháng
        $totalMonthlyBookings = Booking::whereHas('hotel', function ($query) use ($ownerId) {
                $query->where('owner_id', $ownerId);
            })
            ->whereMonth('created_at', Carbon::now()->month)
            ->whereYear('created_at', Carbon::now()->year)
            ->count();

        // Lấy số đơn bị hủy trong tháng
        $cancelledMonthlyBookings = Booking::whereHas('hotel', function ($query) use ($ownerId) {
                $query->where('owner_id', $ownerId);
            })
            ->where('status', 'cancelled')
            ->whereMonth('created_at', Carbon::now()->month)
            ->whereYear('created_at', Carbon::now()->year)
            ->count();

        // Tính toán tỷ lệ % hủy
        $cancellationRate = $totalMonthlyBookings > 0
            ? round(($cancelledMonthlyBookings / $totalMonthlyBookings) * 100, 1)
            : 0;

        // --- Đoạn này là logic lấy danh sách booking chính của bro cũ (giữ nguyên) ---
        $bookings = Booking::with(['roomType', 'hotel'])
            ->whereHas('hotel', function ($query) use ($ownerId) {
                $query->where('owner_id', $ownerId);
            })
            // Thêm các điều kiện search và filter status nếu có...
            ->orderBy('created_at', 'desc')
            ->get();

        return [
            'bookings' => $query->paginate(10),
            'hotel' => $hotel,
            'monthlyRevenue' => $monthlyRevenue,
            'pendingCount' => $pendingCount,
            'activeRoomsCount' => $activeRoomsCount,
            'cancellationRate' => $cancellationRate,
        ];
    }

    // Chỉ cập nhật trạng thái
    public function updateStatus($bookingId, $newStatus)
    {
        $allowedStatus = ['pending', 'confirmed', 'checked_in', 'checked_out', 'cancelled'];
        if (!in_array($newStatus, $allowedStatus)) {
            $this->dispatch('notify', message: __('bc2a40da-b58a-43d3-9d17-f464aa21eca1'), type: 'error');
            return;
        }

        $booking = Booking::whereHas('hotel', function($q) {
            $q->where('owner_id', Auth::id());
        })->findOrFail($bookingId);

        $booking->update(['status' => $newStatus]);
        if($newStatus === 'checked_out'){
            app(BookingPaymentService::class)
            ->releaseEscrow($booking);
        }
        $this->dispatch('notify', message: __('184c04c7-bcde-493b-a288-dff73074aa45') . " {$booking->booking_code} " . __('910f6d71-796b-432f-a905-71523b83296e') . " " . strtoupper($newStatus), type: 'info');
    }

    public function updateStatus($bookingId, $newStatus)
    {
        $allowedStatus = [
            Booking::STATUS_PENDING,
            Booking::STATUS_CONFIRMED,
            Booking::STATUS_CHECKED_IN,
            Booking::STATUS_CHECKED_OUT,
            Booking::STATUS_CANCELLED,
        ];

        if (!in_array($newStatus, $allowedStatus)) {
            $this->dispatch('notify', message: __('bc2a40da-b58a-43d3-9d17-f464aa21eca1'), type: 'error');
            return;
        }

        $booking = Booking::whereHas('hotel', function ($q) {
            $q->where('owner_id', Auth::id());
        })->findOrFail($bookingId);

        DB::transaction(function () use ($booking, $newStatus) {

            $updateData = [
                'status' => $newStatus,
            ];

            // set timestamps theo status
            if ($newStatus === Booking::STATUS_CHECKED_IN) {
                $updateData['checked_in_at'] = now();
            }

            if ($newStatus === Booking::STATUS_CHECKED_OUT) {
                $updateData['checked_out_at'] = now();
            }

            $booking->update($updateData);

            /**
             * CHỈ RELEASE 1 LẦN
             */
            if (
                $newStatus === Booking::STATUS_CHECKED_OUT &&
                is_null($booking->escrow_released_at)
            ) {

                app(BookingPaymentService::class)
                    ->releaseEscrow($booking);

                $booking->update([
                    'escrow_released_at' => now()
                ]);
            }
        });

        $this->dispatch('notify', message: __('184c04c7-bcde-493b-a288-dff73074aa45') . " {$booking->booking_code} " . __('910f6d71-796b-432f-a905-71523b83296e') . " " . strtoupper($newStatus), type: 'info');
    }

    public function updatingSearch() { $this->resetPage(); }
}; ?>

<div class="min-h-screen bg-[#f8fafc] p-4 md:p-8">

    <div class="max-w-7xl mx-auto">
        {{-- Header --}}
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8 gap-4">
            <div class="flex items-center gap-3.5">
                <a href="{{ route('hotel.dashboard') }}"
                class="group w-12 h-12 rounded-2xl bg-white border border-gray-100 flex items-center justify-center shadow-sm transition-all duration-300 hover:border-rose-200 hover:bg-rose-50/30 shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"
                        class="w-5 h-5 text-gray-500 group-hover:text-rose-500 transition-colors transform group-hover:-translate-x-0.5 duration-300">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                    </svg>
                </a>

                <div>
                    <h2 class="text-3xl font-black tracking-tight text-gray-900 uppercase">{{ __('934292ba-ec62-4cb1-b433-0483743b0e66') }}</h2>
                    <p class="text-gray-500 text-sm font-bold mt-1 uppercase tracking-widest">{{ __('665dca40-2d67-410a-bd41-ae2ba53e501e') }}</p>
                </div>
            </div>

            <div class="flex gap-3 w-full md:w-auto items-center">
                <div class="relative flex-1 md:w-64">
                    <span class="absolute inset-y-0 left-5 flex items-center pointer-events-none text-slate-400">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.603 10.603Z" />
                        </svg>
                    </span>
                    <input type="text" wire:model.live="search" placeholder="{{ __('a4499095-7212-487b-94ef-5b2b1fcf0964') }}"
                        class="w-full pl-12 pr-6 py-3 bg-white border border-slate-200/80 rounded-2xl text-sm font-semibold focus:border-rose-500 focus:ring-4 focus:ring-rose-500/10 outline-none shadow-sm transition-all duration-300 placeholder-slate-400">
                </div>

                <div class="relative shrink-0" x-data="{ open: false }">
                    <button @click="open = !open" @click.outside="open = false" type="button"
                        class="px-5 py-3 bg-white border border-slate-200/80 text-xs font-black uppercase tracking-widest text-slate-700 rounded-2xl shadow-sm hover:border-slate-300 hover:bg-slate-50 transition-all duration-300 flex items-center gap-3 active:scale-95">
                        <span class="flex items-center gap-2">
                            <span class="w-1.5 h-1.5 rounded-full
                                @if($statusFilter == 'pending') bg-amber-500
                                @elseif($statusFilter == 'confirmed') bg-blue-500
                                @elseif($statusFilter == 'checked_in') bg-emerald-500
                                @elseif($statusFilter == 'checked_out') bg-slate-500
                                @elseif($statusFilter == 'cancelled') bg-rose-500
                                @else bg-slate-400 @endif">
                            </span>
                            <span>
                                @if($statusFilter == '') {{ __('9ed4a482-760d-425b-a96b-f2c7de4be89e') }}
                                @elseif($statusFilter == 'pending') {{ __('c0b9b2f2-1193-44f1-b16d-5b10c1ab7e1c') }}
                                @elseif($statusFilter == 'confirmed') {{ __('655c647e-e66a-4bb5-805c-8a212d13d946') }}
                                @elseif($statusFilter == 'checked_in') {{ __('ede6a677-f041-4540-a0bf-f9331db489ff') }}
                                @elseif($statusFilter == 'checked_out') {{ __('74df8736-8be2-469b-9a3d-f1ce3be5afd7') }}
                                @elseif($statusFilter == 'cancelled') {{ __('40e6c28a-f5ee-408f-b3c9-551c9f94bb25') }} @endif
                            </span>
                        </span>
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"
                            class="w-3.5 h-3.5 text-slate-400 transition-transform duration-300" :class="open ? 'rotate-180' : ''">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                        </svg>
                    </button>

                    <div x-show="open"
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 scale-95 -translate-y-2"
                        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                        x-transition:leave="transition ease-in duration-150"
                        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                        x-transition:leave-end="opacity-0 scale-95 -translate-y-2"
                        class="absolute right-0 mt-2 w-60 bg-white border border-slate-100 rounded-2xl shadow-xl p-2 z-50 origin-top-right focus:outline-none"
                        style="display: none;">

                        <button type="button" @click="open = false" wire:click="$set('statusFilter', '')"
                            class="w-full text-left px-4 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider transition-colors flex items-center gap-2.5 @if($statusFilter == '') bg-slate-50 text-slate-900 @else text-slate-600 hover:bg-slate-50/80 hover:text-slate-900 @endif">
                            <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                            {{ __('9ed4a482-760d-425b-a96b-f2c7de4be89e') }}
                        </button>

                        <button type="button" @click="open = false" wire:click="$set('statusFilter', 'pending')"
                            class="w-full text-left px-4 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider transition-colors flex items-center gap-2.5 @if($statusFilter == 'pending') bg-amber-50 text-amber-800 @else text-slate-600 hover:bg-slate-50/80 hover:text-amber-600 @endif">
                            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                            {{ __('c0b9b2f2-1193-44f1-b16d-5b10c1ab7e1c') }}
                        </button>

                        <button type="button" @click="open = false" wire:click="$set('statusFilter', 'confirmed')"
                            class="w-full text-left px-4 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider transition-colors flex items-center gap-2.5 @if($statusFilter == 'confirmed') bg-blue-50 text-blue-800 @else text-slate-600 hover:bg-slate-50/80 hover:text-blue-600 @endif">
                            <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                            {{ __('655c647e-e66a-4bb5-805c-8a212d13d946') }}
                        </button>

                        <button type="button" @click="open = false" wire:click="$set('statusFilter', 'checked_in')"
                            class="w-full text-left px-4 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider transition-colors flex items-center gap-2.5 @if($statusFilter == 'checked_in') bg-emerald-50 text-emerald-800 @else text-slate-600 hover:bg-slate-50/80 hover:text-emerald-600 @endif">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            {{ __('ede6a677-f041-4540-a0bf-f9331db489ff') }}
                        </button>

                        <button type="button" @click="open = false" wire:click="$set('statusFilter', 'checked_out')"
                            class="w-full text-left px-4 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider transition-colors flex items-center gap-2.5 @if($statusFilter == 'checked_out') bg-slate-100 text-slate-800 @else text-slate-600 hover:bg-slate-50/80 hover:text-slate-700 @endif">
                            <span class="w-2 h-2 rounded-full bg-slate-500"></span>
                            {{ __('74df8736-8be2-469b-9a3d-f1ce3be5afd7') }}
                        </button>

                        <button type="button" @click="open = false" wire:click="$set('statusFilter', 'cancelled')"
                            class="w-full text-left px-4 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider transition-colors flex items-center gap-2.5 @if($statusFilter == 'cancelled') bg-rose-50 text-rose-800 @else text-slate-600 hover:bg-slate-50/80 hover:text-rose-600 @endif">
                            <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                            {{ __('40e6c28a-f5ee-408f-b3c9-551c9f94bb25') }}
                        </button>
                    </div>
                </div>
            </div>

        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
            <div class="bg-white border border-slate-200/60 rounded-2xl p-4 shadow-sm flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-rose-50 flex items-center justify-center text-xl text-rose-500 shrink-0">💰</div>
                <div class="min-w-0">
                    <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider truncate">Doanh thu tháng</p>
                    <p class="text-lg font-black text-slate-800 mt-0.5 truncate">
                        @if($monthlyRevenue >= 1000000)
                            ₫{{ round($monthlyRevenue / 1000000, 1) }}M
                        @else
                            ₫{{ number_format($monthlyRevenue, 0, ',', '.') }}
                        @endif
                    </p>
                </div>
            </div>

            <div class="bg-white border border-slate-200/60 rounded-2xl p-4 shadow-sm flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-amber-50 flex items-center justify-center text-xl text-amber-500 shrink-0">⏳</div>
                <div class="min-w-0">
                    <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider truncate">Chờ xác nhận</p>
                    <p class="text-lg font-black {{ $pendingCount > 0 ? 'text-amber-600' : 'text-slate-800' }} mt-0.5">
                        {{ str_pad($pendingCount, 2, '0', STR_PAD_LEFT) }} đơn
                    </p>
                </div>
            </div>

            <div class="bg-white border border-slate-200/60 rounded-2xl p-4 shadow-sm flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-emerald-50 flex items-center justify-center text-xl text-emerald-500 shrink-0">🏨</div>
                <div class="min-w-0">
                    <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider truncate">Đang lưu trú</p>
                    <p class="text-lg font-black text-slate-800 mt-0.5">
                        {{ str_pad($activeRoomsCount, 2, '0', STR_PAD_LEFT) }} phòng
                    </p>
                </div>
            </div>

            <div class="bg-white border border-slate-200/60 rounded-2xl p-4 shadow-sm flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-blue-50 flex items-center justify-center text-xl text-blue-500 shrink-0">📉</div>
                <div class="min-w-0">
                    <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider truncate">Tỷ lệ hủy phòng</p>
                    <p class="text-lg font-black {{ $cancellationRate > 10 ? 'text-rose-500' : 'text-slate-800' }} mt-0.5">
                        {{ $cancellationRate }}%
                    </p>
                </div>
            </div>
        </div>
        {{-- Table Card --}}
        <div class="bg-white rounded-[2.5rem] border border-gray-100 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50/50">
                            <th class="px-8 py-5 text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">{{ __('610f8df9-397e-477a-b037-4a4692c836e5') }}</th>
                            <th class="px-8 py-5 text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">{{ __('af6faff8-3167-49a1-bb51-b41425dd68d4') }}</th>
                            <th class="px-8 py-5 text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">{{ __('4881b156-d768-4980-bf50-bb1b1c0ff282') }}</th>
                            <th class="px-8 py-5 text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">{{ __('63cd6eac-048c-4b19-9abc-6371aa965ebc') }}</th>
                            <th class="px-8 py-5 text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">{{ __('00aa158f-3bd0-4223-8c10-fa62dd381741') }}</th>
                            <th class="px-8 py-5 text-[10px] font-black text-gray-400 uppercase tracking-[0.2em] text-center">{{ __('63d7634e-a518-4fec-a57c-8f0d295e5c8d') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse($bookings as $booking)
                            <tr class="hover:bg-gray-50/30 transition-all">
                                <td class="px-8 py-6">
                                    <div class="font-black text-gray-900 text-sm uppercase">{{ $booking->customer_name }}</div>
                                    <div class="text-[10px] text-gray-400 font-bold mt-1 tracking-wider">{{ $booking->customer_phone }}</div>
                                </td>
                                <td class="px-8 py-6">
                                    <div class="text-xs font-black text-gray-700 uppercase tracking-tighter">{{ $booking->roomType->name ?? 'N/A' }}</div>
                                    <div class="text-[10px] text-gray-400 font-bold mt-1 italic">{{ $booking->rooms }} {{ __('95d002d5-2554-4b69-acf5-8270a8a7fa78') }} - {{ $booking->adults }}NL/{{ $booking->children }}TE</div>
                                </td>
                                <td class="px-8 py-6">
                                    <div class="flex items-center gap-2">
                                        <div class="text-center bg-gray-50 px-2 py-1 rounded-lg border border-gray-100">
                                            <p class="text-[9px] font-black text-gray-400 uppercase">{{ __('93dbd924-ef9c-493b-a27d-e33922bd61a9') }}</p>
                                            <p class="text-xs font-black text-gray-900 leading-none">{{ $booking->check_in_date->format('d/m') }}</p>
                                        </div>
                                        <i class="fa-solid fa-arrow-right text-[10px] text-gray-300"></i>
                                        <div class="text-center bg-gray-50 px-2 py-1 rounded-lg border border-gray-100">
                                            <p class="text-[9px] font-black text-gray-400 uppercase">{{ __('005977b2-78a5-4b9a-90df-0f99940c517c') }}</p>
                                            <p class="text-xs font-black text-gray-900 leading-none">{{ $booking->check_out_date->format('d/m') }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-8 py-6">
                                    <p class="text-sm font-black text-rose-500">{{ __('c4e6aca5-9959-4850-8f93-0905ff329d7a') }} {{ number_format($booking->total_price, 0) }}</p>
                                    <p class="text-[9px] font-bold text-gray-400 uppercase tracking-widest mt-1">{{ $booking->booking_code }}</p>
                                </td>
                                <td class="px-8 py-6">
                                    <span class="px-3 py-1 text-[9px] font-black uppercase rounded-full
                                        {{ $booking->status == 'pending' ? 'bg-amber-50 text-amber-600' : '' }}
                                        {{ $booking->status == 'confirmed' ? 'bg-blue-50 text-blue-600' : '' }}
                                        {{ $booking->status == 'checked_in' ? 'bg-indigo-50 text-indigo-600' : '' }}
                                        {{ $booking->status == 'checked_out' ? 'bg-emerald-50 text-emerald-600' : '' }}
                                        {{ $booking->status == 'cancelled' ? 'bg-rose-50 text-rose-600' : '' }}">
                                        {{ $booking->status_title }}
                                    </span>
                                </td>
                                <td class="px-8 py-6">
                                    <div class="flex justify-center items-center gap-2">
                                        @if($booking->status == 'pending')
                                            <button wire:click="updateStatus('{{ $booking->id }}', 'confirmed')" class="w-8 h-8 flex items-center justify-center rounded-xl bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white transition-all shadow-sm" title="Xác nhận">
                                                <i class="fa-solid fa-check text-xs"></i>
                                            </button>
                                        @endif

                                        @if($booking->status == 'confirmed')
                                            <button wire:click="updateStatus('{{ $booking->id }}', 'checked_in')" class="w-8 h-8 flex items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 hover:bg-indigo-600 hover:text-white transition-all shadow-sm" title="Nhận phòng">
                                                <i class="fa-solid fa-key text-xs"></i>
                                            </button>
                                        @endif

                                        @if($booking->status == 'checked_in')
                                            {{-- Thay đổi từ completed thành checked_out ở đây --}}
                                            <button wire:click="updateStatus('{{ $booking->id }}', 'checked_out')" class="w-8 h-8 flex items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 hover:bg-emerald-600 hover:text-white transition-all shadow-sm" title="Trả phòng (Check-out)">
                                                <i class="fa-solid fa-right-from-bracket text-xs"></i>
                                            </button>
                                        @endif

                                        @if(in_array($booking->status, ['pending', 'confirmed']))
                                            <button wire:click="updateStatus('{{ $booking->id }}', 'cancelled')"
                                                wire:confirm="Bro chắc chắn muốn hủy đơn này chứ?"
                                                class="w-8 h-8 flex items-center justify-center rounded-xl bg-rose-50 text-rose-500 hover:bg-rose-600 hover:text-white transition-all shadow-sm" title="Hủy đơn">
                                                <i class="fa-solid fa-xmark text-xs"></i>
                                            </button>
                                        @endif

                                        @if(in_array($booking->status, ['checked_out', 'cancelled']))
                                            <i class="fa-solid fa-lock text-gray-200" title="Đã khóa"></i>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-8 py-20 text-center bg-white">
                                    <div class="w-20 h-20 bg-gray-50 rounded-[2rem] flex items-center justify-center mx-auto mb-4">
                                        <i class="fa-solid fa-calendar-xmark text-gray-200 text-3xl"></i>
                                    </div>
                                    <p class="text-gray-400 font-bold uppercase text-xs tracking-[0.3em]">{{ __('a3ba2558-1889-4d28-bc79-cb356cc8a5e0') }}</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($bookings->isNotEmpty())
                <div class="p-8 border-t border-gray-50 bg-gray-50/30">
                    {{ $bookings->links('livewire.pagination.custom-pagination') }}
                </div>
            @endif
        </div>
    </div>
</div>
