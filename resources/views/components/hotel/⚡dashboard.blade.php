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

        $this->validate([
            'withdrawAmount' => 'required|numeric|min:10000|max:' . ($wallet->balance ?? 0),
        ], [
            'withdrawAmount.max' => 'Số tiền rút không được vượt quá số dư khả dụng.',
            'withdrawAmount.min' => 'Số tiền rút tối thiểu là 10.000đ',
        ]);

        DB::transaction(function () use ($wallet) {
            $wallet->decrement('balance', $this->withdrawAmount);

            Transaction::create([
                'wallet_id'      => $wallet->id,
                'type'           => Transaction::TYPE_PAYOUT,
                'status'         => Transaction::STATUS_PENDING,
                'reference_code' => 'WITHDRAW-' . strtoupper(uniqid()),
                'net_amount'     => $this->withdrawAmount,
                'direction'      => 'out',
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

        $hotel = Hotel::where('owner_id', $userId)->with(['roomTypes', 'reviews', 'province'])->first();

        $wallet = Wallet::where('user_id', $userId)
            ->where('type', Wallet::TYPE_HOTEL)
            ->first() ?? new Wallet(['balance' => 0, 'frozen_balance' => 0]);

        if (!$hotel) {
            return ['hotel' => null];
        }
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
            $revenueGrowth = (($currentMonthRevenue - $lastMonthRevenue) / $lastMonthRevenue) * 100;
            $revenueGrowth = round($revenueGrowth, 1); // Làm tròn 1 chữ số thập phân
        } elseif ($currentMonthRevenue > 0) {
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

<div class="ck-paper -mx-4 md:mx-0 -mt-4 min-h-screen px-4 md:px-6 lg:px-8 pt-6 md:pt-10 pb-14"
    x-data="{ showReportModal: false, showWithdrawModal: false }"
    x-on:close-withdraw-modal.window="showWithdrawModal = false"
    x-on:keydown.escape.window="showReportModal = false; showWithdrawModal = false"
    x-effect="document.documentElement.classList.toggle('overflow-hidden', showReportModal || showWithdrawModal)">

    @if(!$hotel)
        <div class="mx-auto flex max-w-xl flex-col items-center gap-4 pt-16 text-center">
            <span class="ck-postmark h-24 w-24 border-amber-400 text-amber-500" aria-hidden="true">
                <i class="fa-solid fa-hotel text-2xl"></i>
                <span class="mt-1 text-[8px] tracking-widest">Partner</span>
            </span>
            <h1 class="ck-heading text-3xl">{{ __('34526859-4fb6-49b5-b830-3ca8091239c4') }}</h1>
            <p class="text-ink/60">{{ __('1702ad2c-678f-4eb9-8bdd-e50c5bdadffa') }}</p>
            <a href="/hotels/create" class="ck-focus mt-2 inline-flex items-center gap-2 rounded-full bg-rose-500 px-6 py-3 text-sm font-bold text-white shadow-lg shadow-rose-500/25 transition hover:bg-rose-600">
                <i class="fa-solid fa-plus" aria-hidden="true"></i> {{ __('db10c34f-a9ba-41bf-90be-91da41b56149') }}
            </a>
        </div>
    @else
        @php
            $statusTone = [
                'pending' => 'bg-amber-50 text-amber-700 ring-amber-200',
                'confirmed' => 'bg-sky-50 text-sky-700 ring-sky-200',
                'checked_in' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
                'checked_out' => 'bg-teal-50 text-stamp-teal ring-teal-200',
                'cancelled' => 'bg-rose-50 text-rose-600 ring-rose-200',
            ];
            $fullAddress = collect([$hotel->address, $hotel->district, $hotel->province?->name])->filter()->implode(', ');
            $growth = $stats['revenue_growth'];
            $rating = (float) $stats['avg_rating'];
        @endphp

        <div class="mx-auto max-w-7xl">

            {{-- ============ ĐẦU TRANG ============ --}}
            <header class="mb-8 flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                <div class="min-w-0 space-y-3">
                    <span class="ck-eyebrow">{{ __('072bafb2-166b-4aa9-ae97-5049475bc8b2') }}</span>
                    <h1 class="ck-heading text-[2rem] sm:text-4xl lg:text-5xl">{{ __('9381e36d-d910-470c-b6b6-c7cdb152a411') }}</h1>
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <a href="{{ route('hotel.detail', $hotel->slug) }}" class="ck-focus inline-flex max-w-full items-center gap-1.5 rounded-full bg-white px-3 py-1.5 font-bold text-ink shadow-sm ring-1 ring-paper-300 transition hover:text-rose-600 hover:ring-rose-300">
                            <i class="fa-solid fa-hotel text-rose-500" aria-hidden="true"></i>
                            <span class="truncate">{{ $hotel->name }}</span>
                            <i class="fa-solid fa-arrow-up-right-from-square text-[9px] text-ink/40" aria-hidden="true"></i>
                            <span class="sr-only">({{ __('73298445-9188-4345-bb40-3c68145637ff') }})</span>
                        </a>
                        <button type="button" x-data="{ copied: false }"
                            x-on:click="navigator.clipboard?.writeText('{{ $hotel->id }}').then(() => { copied = true; setTimeout(() => copied = false, 1500) }).catch(() => {})"
                            class="ck-focus inline-flex items-center gap-1.5 rounded-full bg-white/70 px-3 py-1.5 font-mono font-semibold text-ink/60 ring-1 ring-paper-300 transition hover:text-ink"
                            aria-label="{{ __('63437607-b0e4-4ad6-9938-c186a9f633ad') }}">
                            {{ __('58c63e1d-4f71-42f6-b94e-8c6077a5bd56') }} {{ strtoupper(substr($hotel->id, 0, 8)) }}
                            <i class="fa-regular text-[10px]" :class="copied ? 'fa-circle-check text-emerald-600' : 'fa-copy'" aria-hidden="true"></i>
                        </button>
                        @if($hotel->is_active)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1.5 font-bold text-emerald-700 ring-1 ring-emerald-200">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span> {{ __('9b5940d2-b6a6-47bf-bd65-1879df2e405a') }}
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1.5 font-bold text-amber-700 ring-1 ring-amber-200">
                                <span class="h-1.5 w-1.5 rounded-full bg-amber-500" aria-hidden="true"></span> {{ __('8e8b9d36-dcfb-445e-a58e-d5c8418509a5') }}
                            </span>
                        @endif
                    </div>
                </div>

                <nav aria-label="{{ __('83dfdea2-761c-4ca8-9af6-c3cb63d295f0') }}" class="grid grid-cols-3 gap-2 sm:flex sm:flex-wrap">
                    <a href="{{ route('hotel.info') }}"
                        class="ck-focus flex flex-col items-center justify-center gap-1 rounded-2xl bg-white px-3 py-3 text-center text-xs font-bold text-ink shadow-sm ring-1 ring-paper-300 transition hover:ring-rose-300 sm:flex-row sm:gap-2 sm:rounded-full sm:px-5">
                        <i class="fa-solid fa-sliders text-rose-500" aria-hidden="true"></i> {{ __('5a9c5b20-ca29-403a-9f72-e9b7bc38d326') }}
                    </a>
                    <button type="button" x-on:click="$dispatch('openTransactionModal', { wallet: @js($wallet) })"
                        class="ck-focus flex flex-col items-center justify-center gap-1 rounded-2xl bg-white px-3 py-3 text-center text-xs font-bold text-ink shadow-sm ring-1 ring-paper-300 transition hover:ring-rose-300 sm:flex-row sm:gap-2 sm:rounded-full sm:px-5">
                        <i class="fa-solid fa-receipt text-stamp-teal" aria-hidden="true"></i> {{ __('e2fadeba-5bd0-4462-ba69-3ce541c05a1d') }}
                    </button>
                    <button type="button" x-on:click="showReportModal = true" aria-haspopup="dialog"
                        class="ck-focus flex flex-col items-center justify-center gap-1 rounded-2xl bg-ink px-3 py-3 text-center text-xs font-bold text-white shadow-lg transition hover:bg-rose-500 sm:flex-row sm:gap-2 sm:rounded-full sm:px-5">
                        <i class="fa-solid fa-calendar-days" aria-hidden="true"></i> {{ __('843fa177-e66f-473e-aff0-16a293dc3c55') }}
                    </button>
                </nav>
            </header>

            {{-- ============ VÍ: VÉ THU NGÂN ============ --}}
            <section aria-label="{{ __('ab7c3dd6-7138-439f-99bb-327c37341f60') }}" class="mb-8 drop-shadow-[0_22px_36px_rgba(20,33,61,0.18)]">
                <div class="ck-ticket-v overflow-hidden rounded-[2rem] bg-ink text-white max-md:[mask:none] max-md:[-webkit-mask:none]" style="--ck-notch-x: 62%">
                    <div class="grid grid-cols-1 md:grid-cols-[62%_38%]">
                        <div class="relative p-6 md:p-8">
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-white/50">{{ __('84224015-8105-4c01-86a5-b1612f617edc') }}</p>
                                    <p class="mt-1 font-display text-4xl font-semibold tabular-nums md:text-5xl">₫{{ number_format($wallet->balance, 0, ',', '.') }}</p>
                                </div>
                                <span class="ck-postmark h-16 w-16 shrink-0 border-rose-400 text-rose-300" aria-hidden="true">
                                    <i class="fa-solid fa-wallet text-base"></i>
                                    <span class="mt-1 text-[7px] tracking-widest">Wallet</span>
                                </span>
                            </div>
                            <div class="mt-6 flex flex-wrap items-center gap-3">
                                @if($wallet->balance > 0)
                                    <button type="button" x-on:click="showWithdrawModal = true; $nextTick(() => document.getElementById('db-withdraw-amount')?.focus())" aria-haspopup="dialog"
                                        class="ck-focus inline-flex items-center gap-2 rounded-full bg-rose-500 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-rose-500/30 transition hover:bg-rose-600 focus-visible:ring-offset-ink">
                                        <i class="fa-solid fa-money-bill-transfer" aria-hidden="true"></i> {{ __('a1a30cf9-5770-4b4b-a7c8-c8c71029bce2') }}
                                    </button>
                                @else
                                    <button type="button" disabled class="inline-flex cursor-not-allowed items-center gap-2 rounded-full bg-white/10 px-5 py-3 text-sm font-bold text-white/40">
                                        <i class="fa-solid fa-lock" aria-hidden="true"></i> {{ __('63f0e3e8-a213-4b90-99f2-018de6c5a42e') }}
                                    </button>
                                @endif
                                <button type="button" x-on:click="$dispatch('openTransactionModal', { wallet: @js($wallet) })"
                                    class="ck-focus inline-flex items-center gap-2 rounded-full px-4 py-3 text-xs font-bold text-white/70 transition hover:text-white focus-visible:ring-offset-ink">
                                    {{ __('a62ad886-2b2e-454e-9932-27ac89e2c8ba') }} <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>

                        <div class="relative border-t-2 border-dashed border-white/15 p-6 md:border-l-2 md:border-t-0 md:p-8">
                            <p class="flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-[0.2em] text-white/50">
                                <i class="fa-solid fa-shield-halved text-amber-300" aria-hidden="true"></i> {{ __('0d699cce-141d-411a-a11f-282139ac6fa0') }}
                            </p>
                            <p class="mt-1 font-display text-3xl font-semibold tabular-nums text-amber-200">₫{{ number_format($wallet->frozen_balance, 0, ',', '.') }}</p>
                            <p class="mt-2 text-xs leading-relaxed text-white/50">{{ __('778e6f31-ff0e-4ef6-a6b3-e4ca5821edb5') }}</p>
                            <span class="ck-barcode mt-5 block h-7 w-full max-w-[12rem] text-white/15" aria-hidden="true"></span>
                        </div>
                    </div>
                </div>
            </section>

            {{-- ============ CHỈ SỐ ============ --}}
            <section aria-label="{{ __('888eefde-e8f5-4d1c-a553-e294b192ddef') }}" class="mb-10 grid grid-cols-2 gap-3 md:gap-5 lg:grid-cols-4">
                <div class="rounded-[1.5rem] bg-white p-4 shadow-sm ring-1 ring-paper-300 md:p-5">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-ink/50">{{ __('0b2ed9d3-2dd1-4380-a222-b7add11fbc39') }}</p>
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-500" aria-hidden="true"><i class="fa-solid fa-sack-dollar text-xs"></i></span>
                    </div>
                    <p class="mt-3 font-display text-xl font-semibold tabular-nums text-ink md:text-2xl">₫{{ number_format($stats['total_revenue'], 0, ',', '.') }}</p>
                    <p class="mt-1 inline-flex items-center gap-1 text-[11px] font-bold {{ $growth >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                        <i class="fa-solid {{ $growth >= 0 ? 'fa-arrow-trend-up' : 'fa-arrow-trend-down' }}" aria-hidden="true"></i>
                        {{ $growth >= 0 ? '+' : '' }}{{ $growth }}%
                        <span class="font-medium text-ink/40">{{ __('9002a292-e9a3-492b-9e05-77de73e58e60') }}</span>
                    </p>
                </div>

                <a href="{{ route('hotel.booking.manager') }}" class="ck-focus group rounded-[1.5rem] bg-white p-4 shadow-sm ring-1 transition hover:-translate-y-0.5 hover:shadow-md md:p-5 {{ $stats['pending_bookings'] > 0 ? 'ring-amber-300' : 'ring-paper-300' }}">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-ink/50">{{ __('3ba798f1-7d86-4a38-a472-a886413907bf') }}</p>
                        <span class="relative flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600" aria-hidden="true">
                            <i class="fa-solid fa-bell text-xs"></i>
                            @if($stats['pending_bookings'] > 0)
                                <span class="absolute -right-0.5 -top-0.5 h-2.5 w-2.5 rounded-full bg-rose-500 ring-2 ring-white"></span>
                            @endif
                        </span>
                    </div>
                    <p class="mt-3 font-display text-2xl font-semibold tabular-nums text-ink">{{ $stats['pending_bookings'] }}</p>
                    <p class="mt-1 inline-flex items-center gap-1 text-[11px] font-bold text-rose-600">
                        {{ $stats['pending_bookings'] > 0 ? __('e3dd50b3-db12-472a-89e6-c8d0fe2a982b') : __('e8d33255-e698-41e3-b2e8-9d3ff75eca6c') }}
                        <i class="fa-solid fa-arrow-right text-[9px] transition-transform group-hover:translate-x-0.5" aria-hidden="true"></i>
                    </p>
                </a>

                <div class="rounded-[1.5rem] bg-white p-4 shadow-sm ring-1 ring-paper-300 md:p-5">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-ink/50">{{ __('b343553e-3cd5-4976-aa48-32f8cdd25c71') }}</p>
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600" aria-hidden="true"><i class="fa-solid fa-calendar-check text-xs"></i></span>
                    </div>
                    <p class="mt-3 font-display text-2xl font-semibold tabular-nums text-ink">{{ $stats['total_bookings'] }}</p>
                    <p class="mt-1 text-[11px] font-medium text-ink/40">{{ __('232f70e6-4cec-4064-afcb-b9956c720222') }}</p>
                </div>

                <div class="rounded-[1.5rem] bg-white p-4 shadow-sm ring-1 ring-paper-300 md:p-5">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-ink/50">{{ __('b35e9dcc-7e5e-4f62-89f8-da9e1b4c6313') }}</p>
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-500" aria-hidden="true"><i class="fa-solid fa-star text-xs"></i></span>
                    </div>
                    <p class="mt-3 font-display text-2xl font-semibold tabular-nums text-ink">{{ $rating ? number_format($rating, 1) : '—' }}<span class="text-sm text-ink/40">/5</span></p>
                    <p class="mt-1 flex gap-0.5 text-[10px] text-amber-400" aria-hidden="true">
                        @for($i = 0; $i < 5; $i++)
                            <i class="fa-{{ $i < round($rating) ? 'solid' : 'regular' }} fa-star"></i>
                        @endfor
                    </p>
                </div>
            </section>

            {{-- ============ ĐƠN GẦN ĐÂY + HỒ SƠ CƠ SỞ ============ --}}
            <div class="grid grid-cols-1 gap-8 lg:grid-cols-3">
                <section aria-labelledby="db-recent-title" class="lg:col-span-2">
                    <div class="mb-4 flex items-end justify-between gap-3">
                        <div class="space-y-1">
                            <span class="ck-eyebrow">{{ __('3b7d638e-7f21-4e97-a00c-92118ea444a3') }}</span>
                            <h2 id="db-recent-title" class="ck-heading text-2xl">{{ __('1a5a650c-3dd8-44d4-bbbe-fa1082e25430') }}</h2>
                        </div>
                        <a href="{{ route('hotel.booking.manager') }}" class="ck-focus inline-flex shrink-0 items-center gap-1.5 rounded-full bg-white px-4 py-2 text-xs font-bold text-rose-600 shadow-sm ring-1 ring-paper-300 transition hover:bg-rose-500 hover:text-white">
                            {{ __('1fdaaf4d-77ac-4555-85ff-baee05d87d37') }} <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                        </a>
                    </div>

                    <div class="overflow-hidden rounded-[1.75rem] bg-white shadow-[0_14px_30px_-22px_rgba(20,33,61,0.45)] ring-1 ring-ink/5">
                        @if($recentBookings->isEmpty())
                            <div class="flex flex-col items-center gap-2 px-6 py-14 text-center">
                                <i class="fa-regular fa-calendar text-3xl text-ink/20" aria-hidden="true"></i>
                                <p class="font-display text-lg font-semibold text-ink">{{ __('c7757b2e-36a9-4d2f-aa3e-4832775658cc') }}</p>
                                <p class="font-hand text-xl text-ink/50">{{ __('1c789ce1-6420-4a35-b899-af83085902e1') }}</p>
                            </div>
                        @else
                            {{-- Desktop: bảng --}}
                            <table class="hidden w-full text-left md:table">
                                <thead class="bg-paper-50 text-[10px] font-bold uppercase tracking-[0.16em] text-ink/50">
                                    <tr>
                                        <th scope="col" class="px-6 py-3.5">{{ __('63da3c5d-cac1-4c08-9fc9-885b056d1ba0') }}</th>
                                        <th scope="col" class="px-6 py-3.5">{{ __('34a7ee48-2cb1-49ab-94f5-9e7a0627482c') }}</th>
                                        <th scope="col" class="px-6 py-3.5">{{ __('1401b891-1807-4cc8-a4c7-72320dcbd12e') }}</th>
                                        <th scope="col" class="px-6 py-3.5 text-right">{{ __('41b9df48-2d9b-4b00-899e-bd278c34a282') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-dashed divide-paper-300">
                                    @foreach($recentBookings as $booking)
                                        <tr class="transition-colors hover:bg-paper-50">
                                            <td class="px-6 py-4">
                                                <p class="text-sm font-semibold text-ink">{{ $booking->customer_name }}</p>
                                                @if($booking->customer_phone)
                                                    <a href="tel:{{ $booking->customer_phone }}" class="ck-focus rounded text-[11px] text-ink/50 hover:text-rose-600">{{ $booking->customer_phone }}</a>
                                                @endif
                                            </td>
                                            <td class="px-6 py-4">
                                                <p class="font-mono text-xs font-bold text-ink/80">{{ $booking->booking_code }}</p>
                                                <p class="mt-0.5 text-[11px] text-ink/50">{{ $booking->check_in_date->format('d/m') }} → {{ $booking->check_out_date->format('d/m') }}</p>
                                            </td>
                                            <td class="px-6 py-4">
                                                <span class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold ring-1 {{ $statusTone[$booking->status] ?? 'bg-paper-100 text-ink/60 ring-paper-300' }}">{{ $booking->status_title }}</span>
                                            </td>
                                            <td class="px-6 py-4 text-right font-display text-base font-semibold tabular-nums text-ink">₫{{ number_format($booking->total_price, 0, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>

                            {{-- Mobile: danh sách thẻ --}}
                            <ul class="divide-y divide-dashed divide-paper-300 md:hidden">
                                @foreach($recentBookings as $booking)
                                    <li class="flex items-start justify-between gap-3 px-4 py-4">
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-semibold text-ink">{{ $booking->customer_name }}</p>
                                            <p class="mt-0.5 font-mono text-[11px] text-ink/50">{{ $booking->booking_code }} · {{ $booking->check_in_date->format('d/m') }} → {{ $booking->check_out_date->format('d/m') }}</p>
                                            <span class="mt-2 inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-bold ring-1 {{ $statusTone[$booking->status] ?? 'bg-paper-100 text-ink/60 ring-paper-300' }}">{{ $booking->status_title }}</span>
                                        </div>
                                        <p class="shrink-0 font-display text-base font-semibold tabular-nums text-ink">₫{{ number_format($booking->total_price, 0, ',', '.') }}</p>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </section>

                <aside class="space-y-6">
                    {{-- Thẻ hồ sơ cơ sở --}}
                    <section aria-labelledby="db-profile-title" class="ck-ticket rounded-[1.75rem] bg-white shadow-sm" style="--ck-notch: 6.5rem">
                        <div class="flex h-[6.5rem] items-center justify-between gap-3 px-6">
                            <div class="min-w-0">
                                <p id="db-profile-title" class="text-[10px] font-bold uppercase tracking-[0.2em] text-ink/40">{{ __('587e2c4f-d24f-456f-9d57-1c1c83d9a7c5') }}</p>
                                <p class="truncate font-display text-lg font-semibold text-ink">{{ $hotel->name }}</p>
                                @if($fullAddress)
                                    <p class="mt-0.5 line-clamp-1 text-xs text-ink/50"><i class="fa-solid fa-location-dot mr-1 text-rose-500" aria-hidden="true"></i>{{ $fullAddress }}</p>
                                @endif
                            </div>
                            <a href="{{ route('hotel.info') }}" class="ck-focus flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-paper-100 text-ink/60 transition hover:bg-rose-500 hover:text-white" aria-label="{{ __('5a9c5b20-ca29-403a-9f72-e9b7bc38d326') }}">
                                <i class="fa-solid fa-pen text-xs" aria-hidden="true"></i>
                            </a>
                        </div>
                        <div class="ck-perforation mx-5" aria-hidden="true"></div>
                        <div class="space-y-4 px-6 pb-6 pt-5">
                            <div class="flex items-center gap-3">
                                <div>
                                    <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-ink/40">{{ __('cfad1cac-5212-4793-b1cd-69d27627821e') }}</p>
                                    <p class="font-display text-2xl font-semibold text-ink">{{ $hotel->checkin_time ? substr($hotel->checkin_time, 0, 5) : '--:--' }}</p>
                                </div>
                                <span class="flex flex-1 items-center gap-1.5 text-rose-400" aria-hidden="true">
                                    <span class="h-px flex-1 border-t-2 border-dashed border-paper-300"></span>
                                    <i class="fa-solid fa-moon text-xs"></i>
                                    <span class="h-px flex-1 border-t-2 border-dashed border-paper-300"></span>
                                </span>
                                <div class="text-right">
                                    <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-ink/40">{{ __('6a4c2aed-efae-441a-87ea-b47d79d9316b') }}</p>
                                    <p class="font-display text-2xl font-semibold text-ink">{{ $hotel->checkout_time ? substr($hotel->checkout_time, 0, 5) : '--:--' }}</p>
                                </div>
                            </div>
                            <div>
                                <p class="mb-2 text-[10px] font-bold uppercase tracking-[0.18em] text-ink/40">{{ __('c101cfb7-d52a-4e62-916c-52f534ce5b04') }}</p>
                                @if($hotel->roomTypes->isNotEmpty())
                                    <ul class="flex flex-wrap gap-1.5">
                                        @foreach($hotel->roomTypes as $room)
                                            <li class="inline-flex items-center gap-1.5 rounded-full bg-paper-100 px-2.5 py-1 text-[11px] font-semibold text-ink/70 ring-1 ring-paper-300">
                                                <span class="h-1.5 w-1.5 rounded-full {{ $room->is_active ? 'bg-emerald-500' : 'bg-ink/20' }}" aria-hidden="true"></span>
                                                {{ $room->name }}
                                            </li>
                                        @endforeach
                                    </ul>
                                @else
                                    <a href="{{ route('hotel.info') }}" class="ck-focus inline-flex items-center gap-1.5 rounded-full border-2 border-dashed border-paper-300 px-3 py-1.5 text-xs font-bold text-ink/50 hover:border-rose-300 hover:text-rose-600">
                                        <i class="fa-solid fa-plus text-[10px]" aria-hidden="true"></i> {{ __('e1738e77-3d9a-488b-8e8c-7de09eced7ab') }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    </section>

                    {{-- Mẹo vận hành: giấy nhớ --}}
                    <div class="ck-tape relative rotate-[0.8deg] bg-amber-100 px-6 pb-6 pt-7 shadow-[0_12px_24px_-16px_rgba(120,80,10,0.6)]">
                        <p class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-[0.2em] text-amber-800">
                            <i class="fa-solid fa-lightbulb" aria-hidden="true"></i> {{ __('7ec419fd-fc3d-44fa-824b-0f532e46c442') }}
                        </p>
                        <p class="mt-2 font-hand text-2xl leading-snug text-amber-900">{{ __('bbf4c5ad-720b-4e92-ad03-db4d4611f961') }}</p>
                    </div>
                </aside>
            </div>
        </div>
    @endif

    {{-- ============ MODAL BÁO CÁO CÔNG SUẤT ============ --}}
    <div x-show="showReportModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog" aria-modal="true" aria-label="{{ __('843fa177-e66f-473e-aff0-16a293dc3c55') }}"
        x-transition.opacity>
        <div class="fixed inset-0 bg-ink/60 backdrop-blur-sm" x-on:click="showReportModal = false" aria-hidden="true"></div>
        <div class="relative flex min-h-full items-start justify-center p-3 sm:items-center sm:p-6">
            <div class="relative w-full max-w-7xl overflow-hidden rounded-[1.75rem] bg-paper shadow-2xl"
                x-show="showReportModal" x-transition
                x-effect="if (showReportModal) $nextTick(() => { $refs.reportClose.focus(); $dispatch('report-opened') })">
                <button type="button" x-ref="reportClose" x-on:click="showReportModal = false" aria-label="{{ __('f7e49856-a1fe-4f86-8b98-a77a040e5bcc') }}"
                    class="ck-focus absolute right-3 top-3 z-40 flex h-10 w-10 items-center justify-center rounded-full bg-white text-ink/60 shadow ring-1 ring-paper-300 transition hover:bg-rose-500 hover:text-white">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
                <livewire:hotel.room-grid-report />
            </div>
        </div>
    </div>

    <livewire:common.transaction-modal/>

    {{-- ============ MODAL RÚT TIỀN ============ --}}
    @if($hotel)
        <div x-show="showWithdrawModal" style="display: none;"
            class="fixed inset-0 z-50 flex items-end justify-center bg-ink/60 p-0 backdrop-blur-sm sm:items-center sm:p-4"
            role="dialog" aria-modal="true" aria-labelledby="db-withdraw-title"
            x-transition.opacity>
            <div x-on:click.outside="showWithdrawModal = false" x-show="showWithdrawModal" x-transition
                class="w-full max-w-md rounded-t-[2rem] bg-white shadow-2xl sm:rounded-[2rem]">
                <div class="flex items-start justify-between gap-4 px-6 pb-4 pt-6 sm:px-7">
                    <div>
                        <h3 id="db-withdraw-title" class="ck-heading text-2xl">{{ __('a6df68b5-61b9-48e7-ae21-ba904635cfcf') }}</h3>
                        <p class="mt-1 text-xs text-ink/50">{{ __('d5873b0e-bc87-42be-84e0-a2135ad9c538') }}</p>
                    </div>
                    <button type="button" x-on:click="showWithdrawModal = false" aria-label="{{ __('f7e49856-a1fe-4f86-8b98-a77a040e5bcc') }}"
                        class="ck-focus flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-paper-100 text-ink/60 transition hover:bg-rose-500 hover:text-white">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>

                <form wire:submit="processWithdraw" class="space-y-5 px-6 pb-7 sm:px-7" novalidate
                    x-data="{ balance: {{ (float) $wallet->balance }}, fmt(v) { return new Intl.NumberFormat('vi-VN').format(Math.max(0, Math.floor(Number(v) || 0))) } }">
                    <div class="flex items-center justify-between rounded-2xl bg-paper-50 px-4 py-3 ring-1 ring-paper-300">
                        <span class="text-[10px] font-bold uppercase tracking-[0.18em] text-ink/50">{{ __('84224015-8105-4c01-86a5-b1612f617edc') }}</span>
                        <span class="font-display text-lg font-semibold tabular-nums text-ink">₫{{ number_format($wallet->balance, 0, ',', '.') }}</span>
                    </div>

                    <div>
                        <label for="db-withdraw-amount" class="mb-1.5 block text-sm font-semibold text-ink">{{ __('cc61e080-2b8e-4f44-97bf-68be3141d1c7') }}</label>
                        <div class="relative">
                            <input id="db-withdraw-amount" type="number" inputmode="numeric" min="10000" step="1000"
                                wire:model="withdrawAmount"
                                @error('withdrawAmount') aria-invalid="true" aria-describedby="db-withdraw-error" @enderror
                                class="w-full rounded-2xl border-paper-300 bg-white py-3.5 pl-4 pr-14 font-display text-2xl font-semibold tabular-nums text-ink placeholder:text-ink/20 focus:border-rose-400 focus:ring-4 focus:ring-rose-500/10 @error('withdrawAmount') border-rose-400 @enderror"
                                placeholder="0">
                            <span class="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 text-sm font-bold text-ink/40">₫</span>
                        </div>
                        <p class="mt-1.5 text-xs text-ink/50" aria-live="polite">= <span class="font-semibold text-ink" x-text="fmt($wire.withdrawAmount) + ' ₫'"></span></p>
                        @error('withdrawAmount')
                            <p id="db-withdraw-error" class="mt-1 text-xs font-semibold text-rose-600" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-wrap gap-2" role="group" aria-label="{{ __('f6a51d71-ec73-48a6-9c56-848c18081ff7') }}">
                        @foreach([25, 50, 75] as $pct)
                            <button type="button" x-on:click="$wire.withdrawAmount = Math.floor(balance * {{ $pct }} / 100)"
                                class="ck-focus rounded-full bg-paper-100 px-3.5 py-1.5 text-xs font-bold text-ink/70 ring-1 ring-paper-300 transition hover:bg-ink hover:text-white">{{ $pct }}%</button>
                        @endforeach
                        <button type="button" x-on:click="$wire.withdrawAmount = Math.floor(balance)"
                            class="ck-focus rounded-full bg-paper-100 px-3.5 py-1.5 text-xs font-bold text-ink/70 ring-1 ring-paper-300 transition hover:bg-ink hover:text-white">{{ __('55fd7261-b4a4-4a2f-bea3-27c11c8356da') }}</button>
                    </div>

                    <div class="flex items-center justify-between border-t border-dashed border-paper-300 pt-4 text-xs">
                        <span class="text-ink/50">{{ __('2db74e10-1033-4c04-8e02-2fcfc91ed1d5') }}</span>
                        <span class="font-bold text-emerald-600">{{ __('ddcff02a-17a1-4bdb-b525-79ac8e502ac8') }}</span>
                    </div>

                    <button type="submit" wire:loading.attr="disabled" wire:target="processWithdraw"
                        class="ck-focus flex w-full items-center justify-center gap-2 rounded-2xl bg-rose-500 py-4 text-sm font-bold text-white shadow-lg shadow-rose-500/25 transition hover:bg-rose-600 disabled:opacity-60">
                        <span wire:loading.remove wire:target="processWithdraw" class="inline-flex items-center gap-2">
                            <i class="fa-solid fa-paper-plane" aria-hidden="true"></i> {{ __('2672954d-0cb7-4de2-92f2-b39a7806b17c') }}
                        </span>
                        <span wire:loading wire:target="processWithdraw">
                            <i class="fa-solid fa-circle-notch animate-spin" aria-hidden="true"></i> {{ __('083a3a9e-6f8e-4c54-9797-94776403f10f') }}
                        </span>
                    </button>
                </form>
            </div>
        </div>
    @endif
</div>
