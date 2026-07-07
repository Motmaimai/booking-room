<?php

use Livewire\Component;
use App\Models\Hotel;
use App\Models\Booking;
use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

new class extends Component {

    public $withdrawAmount = 0;

    public function processWithdraw()
    {
        $userId = Auth::id();
        $wallet = Wallet::where('user_id', $userId)->where('type', Wallet::TYPE_HOTEL)->first();

        // 1. Validate
        $this->validate([
            'withdrawAmount' => 'required|numeric|min:10000|max:' . ($wallet->balance ?? 0),
        ], [
            'withdrawAmount.max' => 'Số tiền rút không được vượt quá số dư khả dụng.',
            'withdrawAmount.min' => 'Số tiền rút tối thiểu là 10.000đ',
        ]);

        // 2. Trừ tiền và lưu Transaction
        DB::transaction(function () use ($wallet) {
            // Cập nhật ví (trừ số dư khả dụng)
            $wallet->decrement('balance', $this->withdrawAmount);

            // Lưu giao dịch với cấu trúc model mới
            Transaction::create([
                'wallet_id'      => $wallet->id,
                'type'           => Transaction::TYPE_PAYOUT,
                'status'         => Transaction::STATUS_PENDING,
                'reference_code' => 'WITHDRAW-' . strtoupper(uniqid()),
                // Sử dụng các trường dữ liệu mới từ model
                'net_amount'     => $this->withdrawAmount, // Số tiền thực tế rút
                'direction'      => 'out',                 // Định hướng tiền ra
                'currency'       => 'VND',
            ]);
        });

        $this->dispatch('close-withdraw-modal');
        $this->withdrawAmount = 0;
        $this->dispatch('notify', message: 'Yêu cầu rút tiền thành công! ✅', type: 'info');
    }

    public function with(): array
    {
        $userId = Auth::id();

        // Lấy thông tin khách sạn của chủ sở hữu
        $hotel = Hotel::where('owner_id', $userId)->with(['roomTypes', 'reviews'])->first();

        $wallet = Wallet::where('user_id', $userId)
            ->where('type', Wallet::TYPE_HOTEL)
            ->first() ?? new Wallet(['balance' => 0, 'frozen_balance' => 0]);

        if (!$hotel) {
            return ['hotel' => null];
        }
        // Thống kê Booking
        $bookings = Booking::where('hotel_id', $hotel->id)->latest();

        $currentMonthRevenue = $bookings->clone()
            ->whereMonth('created_at', Carbon::now()->month)
            ->whereYear('created_at', Carbon::now()->year)
            ->whereIn('status', ['confirmed', 'checked_in', 'checked_out'])
            ->sum('total_price');

        $lastMonth = Carbon::now()->subMonth();
        $lastMonthRevenue = $bookings->clone()
            ->whereMonth('created_at', $lastMonth->month)
            ->whereYear('created_at', $lastMonth->year)
            ->whereIn('status', ['confirmed', 'checked_in', 'checked_out'])
            ->sum('total_price');

        $revenueGrowth = 0;
        if ($lastMonthRevenue > 0) {
            // Áp dụng công thức tăng trưởng
            $revenueGrowth = (($currentMonthRevenue - $lastMonthRevenue) / $lastMonthRevenue) * 100;
            $revenueGrowth = round($revenueGrowth, 1); // Làm tròn 1 chữ số thập phân
        } elseif ($currentMonthRevenue > 0) {
            // Nếu tháng trước bằng 0 mà tháng này có doanh thu -> Tăng trưởng 100%
            $revenueGrowth = 100;
        }

        return [
            'hotel' => $hotel,
            'stats' => [
                'total_revenue' => $currentMonthRevenue,
                'revenue_growth' => $revenueGrowth,
                'pending_bookings' => Booking::where('hotel_id', $hotel->id)->where('status', 'pending')->count(),
                'total_bookings' => Booking::where('hotel_id', $hotel->id)->count(),
                'avg_rating' => $hotel->average_rating,
            ],
            'recentBookings' => $bookings->clone()->take(5)->get(),
            'wallet' => $wallet,
        ];
    }
}; ?>

<div class="min-h-screen bg-[#fdfdfd] pb-12"
    x-data="{ showReportModal: false, showTransactionModal: false, showWithdrawModal: false  }"
    x-on:close-withdraw-modal.window="showWithdrawModal = false"
>
    @if(!$hotel)
        <div class="max-w-7xl mx-auto px-8 pt-20 text-center">
            <div class="inline-flex items-center justify-center w-20 h-20 bg-amber-50 text-amber-500 rounded-3xl mb-6">
                <i class="fa-solid fa-hotel text-3xl"></i>
            </div>
            <h2 class="text-2xl font-black text-gray-900 uppercase">{{ __('34526859-4fb6-49b5-b830-3ca8091239c4') }}</h2>
            <p class="text-gray-500 mt-2">{{ __('1702ad2c-678f-4eb9-8bdd-e50c5bdadffa') }}</p>
            <a href="/hotels/create" class="inline-block mt-8 px-8 py-4 bg-gray-900 text-white rounded-2xl font-bold uppercase tracking-widest text-xs">{{ __('db10c34f-a9ba-41bf-90be-91da41b56149') }}</a>
        </div>
    @else
        <div class="max-w-7xl mx-auto px-4 md:px-8 pt-10">
            {{-- Header --}}
            <div class="flex flex-col md:flex-row justify-between items-start mb-10 gap-6">
                <div>
                    <h1 class="text-3xl font-black text-gray-900 tracking-tighter uppercase leading-none">
                        {{ __('9381e36d-d910-470c-b6b6-c7cdb152a411') }}
                    </h1>
                    <div class="flex items-center gap-3 mt-3 flex-wrap">
                        {{-- Tên khách sạn --}}
                        <span class="px-3 py-1 bg-emerald-50/10 border border-emerald-500/20 text-emerald-400 text-[10px] font-black uppercase rounded-lg">
                            {{ $hotel->name }}
                        </span>

                        {{-- ID Khách sạn --}}
                        <span class="text-gray-400 text-xs font-bold uppercase tracking-widest italic">
                            {{ __('58c63e1d-4f71-42f6-b94e-8c6077a5bd56') }} {{ substr($hotel->id, 0, 8) }}
                        </span>

                        {{-- Cột trạng thái duyệt --}}
                        @if($hotel->is_active)
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-lg bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-[10px] font-bold uppercase tracking-wider">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                                Đã Duyệt
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-lg bg-amber-500/10 border border-amber-500/30 text-amber-400 text-[10px] font-bold uppercase tracking-wider">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                                Chờ Duyệt
                            </span>
                        @endif
                    </div>
                </div>
                <div class="flex gap-3">
                    <a href="{{ route('hotel.info') }}" class="px-6 py-3 bg-white border border-gray-100 text-gray-900 rounded-xl font-bold text-xs uppercase tracking-widest shadow-sm hover:bg-gray-50 transition-all">
                        {{ __('5a9c5b20-ca29-403a-9f72-e9b7bc38d326') }}
                    </a>
                    <button @click="showTransactionModal = true"
                            class="px-6 py-3 bg-emerald-600 text-white rounded-xl font-bold text-xs uppercase tracking-widest shadow-lg shadow-emerald-100 hover:bg-emerald-700 transition-all">
                        Giao dịch
                    </button>
                    <button @click="showReportModal = true" class="px-6 py-3 bg-gray-900 text-white rounded-xl font-bold text-xs uppercase tracking-widest shadow-xl shadow-gray-200 hover:bg-black transition-all">
                        {{ __('843fa177-e66f-473e-aff0-16a293dc3c55') }}
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-10">
                <div class="bg-blue-600 p-6 rounded-[2rem] shadow-lg shadow-blue-200">
                    <div class="flex justify-between items-start mb-4">
                        <div>
                            <p class="text-[10px] font-black text-blue-100 uppercase tracking-widest">Số dư khả dụng</p>
                            <span class="text-3xl font-black text-white mt-1 block">₫{{ number_format($wallet->balance, 0, ',', '.') }}</span>
                        </div>
                        <i class="fa-solid fa-wallet text-2xl text-blue-300"></i>
                    </div>

                    @if($wallet->balance > 0)
                        <button @click="showWithdrawModal = true"
                                class="w-full py-3 bg-white text-blue-600 text-[10px] font-black uppercase tracking-widest rounded-xl hover:bg-blue-50 transition-all shadow-sm">
                            Rút tiền về tài khoản
                        </button>
                    @else
                        <button disabled
                                class="w-full py-3 bg-blue-700 text-blue-300 text-[10px] font-black uppercase tracking-widest rounded-xl cursor-not-allowed">
                            Số dư chưa đủ
                        </button>
                    @endif
                </div>

                <div class="bg-white p-6 rounded-[2rem] border border-gray-100 shadow-sm">
                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-4">Tiền đang ký quỹ (Chờ duyệt)</p>
                    <div class="flex items-end justify-between">
                        <span class="text-3xl font-black text-gray-900">₫{{ number_format($wallet->frozen_balance, 0, ',', '.') }}</span>
                        <div class="w-10 h-10 rounded-2xl bg-rose-50 text-rose-500 flex items-center justify-center">
                            <i class="fa-solid fa-shield-halved"></i>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Bento Stats --}}
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-10">
                <div class="bg-white p-6 rounded-[2rem] border border-gray-100 shadow-sm transition-all hover:shadow-md">
                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-4">{{ __('0b2ed9d3-2dd1-4380-a222-b7add11fbc39') }}</p>
                    <div class="flex items-end justify-between">
                        <span class="text-2xl font-black text-gray-900">{{ __('7f1cc490-05f5-414d-a7ff-254bb1a65006') }} {{ number_format($stats['total_revenue'], 0) }}</span>
                        @if($stats['revenue_growth'] >= 0)
                            <div class="text-emerald-500 text-xs font-bold">
                                +{{ $stats['revenue_growth'] }}% <i class="fa-solid fa-arrow-trend-up"></i>
                            </div>
                        @else
                            <div class="text-rose-500 text-xs font-bold">
                                {{ $stats['revenue_growth'] }}% <i class="fa-solid fa-arrow-trend-down"></i>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="bg-white p-6 rounded-[2rem] border border-gray-100 shadow-sm transition-all hover:shadow-md">
                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-4">{{ __('3ba798f1-7d86-4a38-a472-a886413907bf') }}</p>
                    <div class="flex items-end justify-between">
                        <span class="text-2xl font-black text-gray-900">{{ $stats['pending_bookings'] }}</span>
                        <span class="w-8 h-8 bg-rose-50 text-rose-500 rounded-lg flex items-center justify-center text-xs">
                            <i class="fa-solid fa-bell animate-swing"></i>
                        </span>
                    </div>
                </div>

                <div class="bg-white p-6 rounded-[2rem] border border-gray-100 shadow-sm transition-all hover:shadow-md">
                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-4">{{ __('b343553e-3cd5-4976-aa48-32f8cdd25c71') }}</p>
                    <div class="flex items-end justify-between">
                        <span class="text-2xl font-black text-gray-900">{{ $stats['total_bookings'] }}</span>
                        <i class="fa-solid fa-calendar-check text-gray-100 text-3xl"></i>
                    </div>
                </div>

                <div class="bg-white p-6 rounded-[2rem] border border-gray-100 shadow-sm transition-all hover:shadow-md">
                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-4">{{ __('b35e9dcc-7e5e-4f62-89f8-da9e1b4c6313') }}</p>
                    <div class="flex items-end justify-between">
                        <span class="text-2xl font-black text-gray-900">{{ $stats['avg_rating'] }}/5</span>
                        <div class="flex text-amber-400 text-[10px] mb-1">
                            @for($i=0; $i<5; $i++)
                                <i class="fa-{{ $i < $stats['avg_rating'] ? 'solid' : 'regular' }} fa-star"></i>
                            @endfor
                        </div>
                    </div>
                </div>
            </div>

            {{-- Main Content --}}
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                {{-- Recent Bookings Table --}}
                <div class="lg:col-span-2 bg-white rounded-[2.5rem] border border-gray-100 shadow-sm overflow-hidden">
                    <div class="p-8 border-b border-gray-50 flex justify-between items-center">
                        <h3 class="text-sm font-black text-gray-900 uppercase tracking-[0.2em]">{{ __('1a5a650c-3dd8-44d4-bbbe-fa1082e25430') }}</h3>
                        <a href="{{ route('hotel.booking.manager') }}" class="text-[10px] font-black text-rose-500 uppercase tracking-widest">{{ __('1fdaaf4d-77ac-4555-85ff-baee05d87d37') }}</a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-gray-50/50">
                                    <th class="px-8 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest">{{ __('63da3c5d-cac1-4c08-9fc9-885b056d1ba0') }}</th>
                                    <th class="px-8 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest">{{ __('34a7ee48-2cb1-49ab-94f5-9e7a0627482c') }}</th>
                                    <th class="px-8 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest">{{ __('1401b891-1807-4cc8-a4c7-72320dcbd12e') }}</th>
                                    <th class="px-8 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest text-right">{{ __('41b9df48-2d9b-4b00-899e-bd278c34a282') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50">
                                @forelse($recentBookings as $booking)
                                    <tr class="hover:bg-gray-50/30 transition-colors">
                                        <td class="px-8 py-5">
                                            <p class="font-bold text-gray-900 text-sm">{{ $booking->customer_name }}</p>
                                            <p class="text-[10px] text-gray-400 font-medium">{{ $booking->customer_phone }}</p>
                                        </td>
                                        <td class="px-8 py-5">
                                            <p class="text-xs font-black text-gray-700 uppercase tracking-tighter">{{ $booking->booking_code }}</p>
                                            <p class="text-[10px] text-gray-400 font-bold mt-1">
                                                {{ $booking->check_in_date->format('d/m') }} - {{ $booking->check_out_date->format('d/m') }}
                                            </p>
                                        </td>
                                        <td class="px-8 py-5">
                                            <span class="px-2 py-1 text-[9px] font-black uppercase rounded-md
                                                {{ $booking->status == 'pending' ? 'bg-amber-50 text-amber-600' : 'bg-emerald-50 text-emerald-600' }}">
                                                {{ $booking->status_title }}
                                            </span>
                                        </td>
                                        <td class="px-8 py-5 text-right font-black text-gray-900 text-sm">
                                            VND {{ number_format($booking->total_price, 0) }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-8 py-20 text-center text-gray-400 font-bold text-xs uppercase tracking-widest">
                                           {{ __('c7757b2e-36a9-4d2f-aa3e-4832775658cc') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Hotel Info Sidebar --}}
                <div class="space-y-8">
                    <div class="bg-gray-900 rounded-[2.5rem] p-8 text-white relative overflow-hidden group">
                        <div class="absolute top-0 right-0 w-32 h-32 bg-white/5 rounded-full -mr-16 -mt-16 transition-transform group-hover:scale-150 duration-700"></div>
                        <h4 class="text-xs font-black uppercase tracking-[0.3em] text-gray-400 mb-6 italic">{{ __('587e2c4f-d24f-456f-9d57-1c1c83d9a7c5') }}</h4>

                        <div class="space-y-6 relative z-10">
                            <div>
                                <p class="text-[9px] font-black text-gray-500 uppercase tracking-[0.2em] mb-1">{{ __('c16e76e8-5113-41a5-9d86-82848f4ff323') }}</p>
                                <p class="text-sm font-bold leading-relaxed text-gray-200">
                                    {{ $hotel->address }}, {{ $hotel->district }}, {{ __(config('locations.vne_provinces.' . $hotel->city, $hotel->city)) }}
                                </p>
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <p class="text-[9px] font-black text-gray-500 uppercase tracking-[0.2em] mb-1">{{ __('cfad1cac-5212-4793-b1cd-69d27627821e') }}</p>
                                    <p class="text-sm font-black text-white italic">{{ $hotel->checkin_time }}</p>
                                </div>
                                <div>
                                    <p class="text-[9px] font-black text-gray-500 uppercase tracking-[0.2em] mb-1">{{ __('6a4c2aed-efae-441a-87ea-b47d79d9316b') }}</p>
                                    <p class="text-sm font-black text-white italic">{{ $hotel->checkout_time }}</p>
                                </div>
                            </div>
                            <div class="pt-6 border-t border-white/10">
                                <p class="text-[9px] font-black text-gray-500 uppercase tracking-[0.2em] mb-3">{{ __('c101cfb7-d52a-4e62-916c-52f534ce5b04') }}</p>
                                <div class="flex flex-wrap gap-2">
                                    @foreach($hotel->roomTypes as $room)
                                        <span class="px-3 py-1 bg-white/10 rounded-lg text-[10px] font-bold text-gray-300">
                                            {{ $room->name }}
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Quick Tip Card --}}
                    <div class="bg-amber-50 rounded-[2rem] p-6 border border-amber-100">
                        <div class="flex items-center gap-3 mb-3">
                            <div class="w-8 h-8 bg-amber-400 rounded-xl flex items-center justify-center text-white text-xs shadow-lg shadow-amber-200">
                                <i class="fa-solid fa-lightbulb"></i>
                            </div>
                            <span class="text-[10px] font-black uppercase tracking-widest text-amber-700">{{ __('7ec419fd-fc3d-44fa-824b-0f532e46c442') }}</span>
                        </div>
                        <p class="text-xs font-medium text-amber-800 leading-relaxed italic">
                            "{{ __('bbf4c5ad-720b-4e92-ad03-db4d4611f961') }}"
                        </p>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div x-show="showReportModal"
        class="fixed inset-0 z-50 overflow-y-auto"
        style="display: none;"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0">

        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" @click="showReportModal = false"></div>

        <div class="flex min-h-full items-center justify-center p-4 sm:p-6 lg:p-8 relative z-10">
            <div class="relative w-full max-w-7xl bg-white rounded-[2rem] shadow-2xl border border-slate-100 transform transition-all overflow-hidden"
                x-show="showReportModal"
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="transition ease-in duration-200"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95">

                <div class="absolute top-5 right-5 z-50">
                    <button @click="showReportModal = false"
                            type="button"
                            class="w-10 h-10 rounded-xl bg-slate-100 hover:bg-rose-500 hover:text-white text-slate-500 flex items-center justify-center shadow-sm transition-all duration-300 group">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"
                            class="w-5 h-5 transform group-hover:rotate-90 transition-transform duration-300">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="p-2 sm:p-4 bg-slate-50/50">
                    <livewire:hotel.room-grid-report />
                </div>

            </div>
        </div>
    </div>


    <div x-show="showTransactionModal"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/50 backdrop-blur-sm"
        x-transition>

        <div @click.away="showTransactionModal = false"
            class="bg-white w-full max-w-7xl rounded-[2.5rem] p-8 shadow-2xl overflow-y-auto max-h-[80vh]">

            <div class="flex justify-between items-center mb-6">
                <h3 class="text-xl font-black uppercase tracking-tighter">Lịch sử giao dịch khách sạn</h3>
                <button @click="showTransactionModal = false" class="text-gray-400 hover:text-gray-900">
                    <i class="fa-solid fa-xmark text-xl"></i>
                </button>
            </div>

            {{-- Gọi component lịch sử giao dịch (cần truyền wallet của hotel vào) --}}
            <livewire:hotel.transaction-history :wallet="$wallet" />
        </div>
    </div>

    <div x-show="showWithdrawModal"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/40 backdrop-blur-sm"
        x-transition:enter="ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0">

        <div @click.away="showWithdrawModal = false"
            class="bg-white w-full max-w-md rounded-[2.5rem] p-8 shadow-2xl transform transition-all"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100">

            <div class="flex justify-between items-center mb-8">
                <div>
                    <h3 class="text-xl font-black uppercase tracking-tighter text-gray-900">{{ __('a6df68b5-61b9-48e7-ae21-ba904635cfcf') }}</h3>
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mt-1">{{ __('d5873b0e-bc87-42be-84e0-a2135ad9c538') }}</p>
                </div>
                <button @click="showWithdrawModal = false" class="text-gray-400 hover:text-gray-900 transition-colors">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <div class="space-y-6">
                <div class="bg-gray-50 p-5 rounded-2xl flex justify-between items-center border border-gray-100">
                    <span class="text-[10px] font-black uppercase text-gray-400 tracking-widest">{{ __('84224015-8105-4c01-86a5-b1612f617edc') }}</span>
                    <span class="text-lg font-black text-gray-900">₫{{ number_format($wallet->balance, 0, ',', '.') }}</span>
                </div>

                <div class="space-y-2">
                    <label class="text-[10px] font-black uppercase text-gray-400 ml-2 tracking-widest">{{ __('cc61e080-2b8e-4f44-97bf-68be3141d1c7') }}</label>
                    <div class="relative">
                        <input type="number"
                            wire:model="withdrawAmount"
                            class="w-full px-6 py-4 bg-white border-2 border-gray-100 rounded-2xl font-black text-xl text-gray-900 focus:border-blue-500 focus:ring-0 transition-all placeholder:text-gray-200"
                            placeholder="0">
                        <span class="absolute right-6 top-4 text-gray-400 font-bold text-sm">VNĐ</span>
                    </div>
                    @error('withdrawAmount')
                        <p class="text-[10px] text-rose-500 font-bold ml-2 animate-pulse">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-between px-2 text-[10px] text-gray-400 font-bold">
                    <span>{{ __('2db74e10-1033-4c04-8e02-2fcfc91ed1d5') }}</span>
                    <span>{{ __('ddcff02a-17a1-4bdb-b525-79ac8e502ac8') }}</span>
                </div>

                <button wire:click="processWithdraw"
                        wire:loading.attr="disabled"
                        class="w-full py-4 bg-gray-900 text-white rounded-2xl font-black uppercase text-xs hover:bg-black transition-all flex items-center justify-center gap-2">
                    <span wire:loading.remove wire:target="processWithdraw">{{ __('2672954d-0cb7-4de2-92f2-b39a7806b17c') }}</span>
                    <span wire:loading wire:target="processWithdraw">
                        <i class="fa-solid fa-spinner animate-spin"></i> {{ __('083a3a9e-6f8e-4c54-9797-94776403f10f') }}
                    </span>
                </button>
            </div>
        </div>
    </div>
</div>
