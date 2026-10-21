<?php

use Livewire\Component;
use App\Models\Hotel;
use App\Models\RoomType;
use App\Models\Booking;
use App\Models\Wallet;
use App\Models\Transaction;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use App\Mail\CustomerBookingConfirmedMail;
use App\Mail\HotelNewBookingMail;
use Livewire\Attributes\Url;
use App\Services\BookingPaymentService;

new class extends Component {
    public Hotel $hotel;
    public RoomType $roomType;

    #[Url]
    public $checkin;

    #[Url]
    public $checkout;

    public $adults = 2;
    public $children = 0;

    public $days = 1;
    public $subtotal = 0;
    public $amount_tax = 0;
    public $tax = 0;
    public $serviceFee = 0;
    public $floor_fee = 0;
    public $total = 0;

    public $customer_name;
    public $customer_email;
    public $customer_phone;
    public $note;

    public $payment_method = 'platform';

    public $showQrModal = false;
    public $currentBookingId = null;
    public $currentBookingCode = null;

    public function mount($hotel, $roomType)
    {
        $this->tax = settings()->tax;
        $this->floor_fee = settings()->floor_fee;
        $this->hotel = $hotel;
        $this->roomType = $roomType;

        if (!$this->checkin || !Carbon::hasFormat($this->checkin, 'Y-m-d')) {
            $this->checkin = Carbon::tomorrow()->format('Y-m-d');
        }

        if (!$this->checkout || !Carbon::hasFormat($this->checkout, 'Y-m-d')) {
            $this->checkout = Carbon::tomorrow()->addDay()->format('Y-m-d');
        }

        // Điền sẵn thông tin người đặt từ tài khoản đang đăng nhập (vẫn sửa được)
        if ($user = Auth::user()) {
            $this->customer_name ??= $user->name;
            $this->customer_email ??= $user->email;
            $this->customer_phone ??= $user->phone;
        }

        $this->calculatePrice();
    }

    public function updated($propertyName)
    {
        $this->calculatePrice();
    }

    public function calculatePrice()
    {
        try {
            $start = Carbon::parse($this->checkin);
            $end = Carbon::parse($this->checkout);
        } catch (\Exception $e) {
            $start = Carbon::tomorrow();
            $end = Carbon::tomorrow()->addDay();
            $this->checkin = $start->format('Y-m-d');
            $this->checkout = $end->format('Y-m-d');
        }

        if ($end->isBefore($start)) {
            $end = $start->copy()->addDay();
            $this->checkout = $end->format('Y-m-d');
        }

        $this->days = $start->diffInDays($end);

        $subtotal = 0;
        $pricesInWeek = $this->roomType->prices;

        $period = CarbonPeriod::create($start, $end->copy()->subDay());

        foreach ($period as $date) {
            $dayOfWeek = $date->dayOfWeek; // 0 (CN) - 6 (T7)

            $priceRecord = $pricesInWeek->firstWhere('day_of_week', $dayOfWeek);
            $subtotal += $priceRecord ? $priceRecord->price : $this->roomType->base_price;
        }

        $this->subtotal = $subtotal;

        if ($this->payment_method === 'platform') {
            $this->serviceFee = $this->subtotal * ($this->floor_fee / 100);
            $this->amount_tax = $this->subtotal * ($this->tax / 100);
        } else {
            $this->serviceFee = 0;
            $this->amount_tax = 0;
        }

        $this->total = $this->subtotal + $this->serviceFee + $this->amount_tax;
    }

    public function increment($type)
    {
        if ($type === 'adults' && $this->adults < $this->roomType->max_adults) {
            $this->adults++;
        } elseif ($type === 'children' && $this->children < 4) {
            $this->children++;
        }
        $this->calculatePrice();
    }

    public function decrement($type)
    {
        if ($type === 'adults' && $this->adults > 1) {
            $this->adults--;
        } elseif ($type === 'children' && $this->children > 0) {
            $this->children--;
        }
        $this->calculatePrice();
    }

    public function checkPaymentStatus()
    {
        if (!$this->currentBookingId) return;

        $booking = Booking::find($this->currentBookingId);

        if ($booking && $booking->status === 'confirmed') {
            $this->showQrModal = false;

            try {
                Mail::to($booking->customer_email)->send(new CustomerBookingConfirmedMail($booking));
                if ($this->hotel->email) {
                    Mail::to($this->hotel->email)->send(new HotelNewBookingMail($booking));
                }
            } catch (\Exception $e) {
            }

            return redirect()->route('hotel.booking.success', ['id' => $booking->id]);
        }
    }

    public function confirmBooking()
    {
        $this->validate([
            'customer_name'  => 'required|string|max:255',
            'customer_email' => 'required|email',
            'customer_phone' => 'required|string|max:20',
            'checkin'        => 'required|date|after_or_equal:today',
            'checkout'       => 'required|date|after:checkin',
        ], [
            'customer_name.required'   => __('cc1d502d-16f6-4a76-bd44-f71971d1c4b8'),
            'customer_name.max'        => __('e2d20683-1d3c-42eb-a486-fb655f84b65e'),
            'customer_email.required'  => __('d198ea3d-dff2-4850-9168-9ecdfad6a634'),
            'customer_email.email'     => __('e3bd9cc0-520e-4c4e-a0ac-b4e404e30191'),
            'customer_phone.required'  => __('00c5d71d-18f5-4384-a509-21318eafa71c'),
            'customer_phone.max'       => __('c5374433-d3cd-4ef7-83db-f0b70f228549'),
            'checkin.required'         => __('0f48c2eb-bb00-4e92-baeb-412bb1d25656'),
            'checkin.date'             => __('44b34f9c-2493-48cf-a5d3-9fe3bf2c1763'),
            'checkin.after_or_equal'   => __('c4db735c-f29b-4c9a-9eea-b0e082c0547f'),
            'checkout.required'        => __('366389b9-8730-4757-aaf1-98a8c1f579b4'),
            'checkout.date'            => __('6f3afdb1-6a53-48fb-99ba-33c81d5d2462'),
            'checkout.after'           => __('3234bd8f-7137-492c-aa10-b7b47463e8fd'),
        ]);

        try {
            DB::beginTransaction();

            $bookingCode = 'BK-' . strtoupper(Str::random(8));
            $hotelAmount =
                $this->subtotal +
                $this->amount_tax;

            $booking = Booking::create([
                'hotel_id' => $this->hotel->id,
                'room_type_id' => $this->roomType->id,
                'user_id' => Auth::id(),

                'booking_code' => $bookingCode,

                'customer_name' => $this->customer_name,
                'customer_email' => $this->customer_email,
                'customer_phone' => $this->customer_phone,

                'check_in_date' => $this->checkin,
                'check_out_date' => $this->checkout,

                'adults' => $this->adults,
                'children' => $this->children,
                'rooms' => 1,

                'subtotal' => $this->subtotal,
                'tax_amount' => $this->amount_tax,
                'platform_fee' => $this->serviceFee,
                'hotel_amount' => $hotelAmount,

                'total_price' => $this->total,

                'status' => Booking::STATUS_PENDING,

                'note' => $this->note,
                'payment_method' => $this->payment_method,
            ]);

            DB::commit();

            if ($this->payment_method === 'platform') {
                app(BookingPaymentService::class)
                ->lockEscrow(
                    booking: $booking,
                    subtotal: $this->subtotal,
                    taxAmount: $this->amount_tax,
                    platformFee: $this->serviceFee
                );

                $this->currentBookingId = $booking->id;
                $this->currentBookingCode = $bookingCode;
                $this->showQrModal = true;

            } else {
                Mail::to($booking->customer_email)->send(new CustomerBookingConfirmedMail($booking));
                if ($this->hotel->email) {
                    Mail::to($this->hotel->email)->send(new HotelNewBookingMail($booking));
                }
                return redirect()->route('hotel.booking.success', ['id' => $booking->id]);
            }

        } catch (\Exception $e) {
            DB::rollBack();
            $this->dispatch('notify', message: __('8c59f719-e8c3-4815-ad70-2946b157a093') . $e->getMessage(), type: 'error');
        }
    }
}; ?>

@php
    $roomImages = $roomType->images->sortByDesc('is_primary')->values();
    $hotelImage = $hotel->images->sortByDesc('is_primary')->first();
    $fmtDate = fn ($d, $f = 'd/m') => rescue(fn () => Carbon::parse($d)->format($f), $d, false);
    $isPlatform = $payment_method === 'platform';
    $nights = rescue(fn () => CarbonPeriod::create($checkin, Carbon::parse($checkout)->subDay()), [], false);
    $priceTargets = 'checkin, checkout, payment_method, increment, decrement, adults, children';
@endphp

<div class="mx-auto max-w-7xl pb-24 lg:pb-0">

    {{-- ============ ĐẦU TRANG ============ --}}
    <header class="mb-6 md:mb-8">
        <div class="flex items-start gap-3 md:gap-4">
            <a href="{{ route('hotel.detail', ['slug' => $hotel->slug]) }}" aria-label="{{ __('93813939-5aac-42c0-aa03-d745fcd77e95') }}"
                class="ck-focus mt-1 flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-white text-ink/70 shadow-sm ring-1 ring-paper-300 transition hover:text-rose-600 hover:ring-rose-300">
                <i class="fa-solid fa-chevron-left text-xs" aria-hidden="true"></i>
            </a>
            <div class="min-w-0 space-y-2">
                <span class="ck-eyebrow">{{ __('e3c51856-ed6d-400a-b017-7bc15b4a7c71') }}</span>
                <h1 class="ck-heading text-[2rem] sm:text-4xl lg:text-5xl">{{ __('9abd8021-1d93-4ebe-ba69-33ee5b0e2b26') }}</h1>
            </div>
        </div>

        <ol class="mt-5 flex flex-wrap items-center gap-2 text-xs font-bold" aria-label="{{ __('1d669466-3bdc-4684-94c3-9b87a05fc128') }}">
            @foreach([['bk-trip', '01', 'a5281fa9-7ef6-4929-bf24-507a6231d683'], ['bk-guest', '02', '18938221-2d5d-4d4d-9d85-43bd79eef914'], ['bk-pay', '03', 'ab85b467-c6db-4f2b-bc9d-089a5773eb66']] as [$anchor, $no, $label])
                <li class="flex items-center gap-2">
                    <a href="#{{ $anchor }}" class="ck-focus inline-flex items-center gap-2 rounded-full bg-white px-3 py-1.5 text-ink/70 shadow-sm ring-1 ring-paper-300 transition hover:text-rose-600">
                        <span class="font-display text-rose-500">{{ $no }}</span> {{ __($label) }}
                    </a>
                    @unless($loop->last)<i class="fa-solid fa-plane text-[10px] text-ink/25" aria-hidden="true"></i>@endunless
                </li>
            @endforeach
        </ol>
    </header>

    <form id="booking-form" wire:submit="confirmBooking" novalidate class="grid grid-cols-1 gap-8 lg:grid-cols-12 lg:gap-10">

        {{-- ============ CỘT TRÁI: CÁC BƯỚC ============ --}}
        <div class="space-y-8 lg:col-span-7 xl:col-span-8">

            @if($errors->any())
                <div wire:key="bk-errors-{{ md5(json_encode($errors->getMessages())) }}"
                    x-data x-init="$nextTick(() => document.querySelector('#booking-form [aria-invalid=true]')?.focus())"
                    class="flex items-start gap-3 rounded-2xl bg-rose-50 px-4 py-3 text-sm text-rose-700 ring-1 ring-rose-200" role="alert">
                    <i class="fa-solid fa-circle-exclamation mt-0.5" aria-hidden="true"></i>
                    <div>
                        <p class="font-bold">{{ __('d377eea3-684f-479e-9c1e-3a8d4c5cff4f') }}</p>
                        <ul class="mt-1 list-disc pl-4 text-xs">
                            @foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach
                        </ul>
                    </div>
                </div>
            @endif

            {{-- Phòng đã chọn --}}
            <section aria-labelledby="bk-room-title" class="rounded-[1.75rem] bg-white p-3 shadow-[0_18px_36px_-24px_rgba(20,33,61,0.45)] ring-1 ring-ink/5 md:p-4"
                x-data="{ active: 0 }">
                <div class="flex flex-col gap-5 md:flex-row">
                    <div class="shrink-0 md:w-64">
                        <div class="relative aspect-[16/9] overflow-hidden rounded-[1.25rem] bg-paper-100 md:aspect-[4/3]">
                            @forelse($roomImages as $i => $img)
                                <img src="{{ Storage::url($img->image) }}" alt="{{ $roomType->name }}" x-show="active === {{ $i }}" @if($i > 0) style="display: none;" @endif
                                    class="absolute inset-0 h-full w-full object-cover" onerror="this.remove()">
                            @empty
                                <span class="absolute inset-0 flex items-center justify-center text-4xl text-ink/15" aria-hidden="true"><i class="fa-solid fa-bed"></i></span>
                            @endforelse
                        </div>
                        @if($roomImages->count() > 1)
                            <div class="mt-2 flex gap-2 overflow-x-auto pb-1" role="group" aria-label="{{ __('2a115f88-a560-47c4-9076-9f3fe6d822c4') }}">
                                @foreach($roomImages as $i => $img)
                                    <button type="button" x-on:click="active = {{ $i }}" :aria-pressed="(active === {{ $i }}).toString()"
                                        aria-label="{{ __('78ebdb2c-5b27-4879-9838-19a082952630') }} {{ $i + 1 }}"
                                        class="ck-focus h-12 w-12 shrink-0 overflow-hidden rounded-lg ring-2 transition"
                                        :class="active === {{ $i }} ? 'ring-rose-500' : 'ring-transparent opacity-70 hover:opacity-100'">
                                        <img src="{{ Storage::url($img->image) }}" alt="" class="h-full w-full object-cover">
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="min-w-0 flex-1 px-1 pb-1 md:py-1">
                        <p class="flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-[0.2em] text-rose-500">
                            <i class="fa-solid fa-key" aria-hidden="true"></i> {{ __('78d144b9-d678-44b1-bf94-48aa96cf3dba') }}
                        </p>
                        <h2 id="bk-room-title" class="mt-1 font-display text-2xl font-semibold text-ink">{{ $roomType->name }}</h2>
                        <p class="text-sm text-ink/50"><i class="fa-solid fa-location-dot mr-1 text-rose-400" aria-hidden="true"></i>{{ $hotel->name }}</p>

                        <ul class="mt-3 flex flex-wrap gap-x-4 gap-y-1.5 text-xs text-ink/70">
                            <li class="flex items-center gap-1.5"><i class="fa-solid fa-user-group text-rose-400" aria-hidden="true"></i> {{ __('c00e1e17-4255-4247-9ae8-43cb8ad78152') }} {{ $roomType->max_adults }} {{ __('ba9d69c8-c6d1-44e6-a026-ec445d85f147') }}</li>
                            <li class="flex items-center gap-1.5"><i class="fa-solid fa-child text-rose-400" aria-hidden="true"></i> {{ $roomType->max_children }} {{ __('b1e8925c-f3c6-4df7-98af-8da7cf0f5d62') }}</li>
                            <li class="flex items-center gap-1.5"><i class="fa-solid fa-bed text-rose-400" aria-hidden="true"></i> {{ $roomType->beds }} {{ __('956c203f-b443-4df4-ad50-7f50ff26500c') }}</li>
                            @if($roomType->room_size)
                                <li class="flex items-center gap-1.5"><i class="fa-solid fa-maximize text-rose-400" aria-hidden="true"></i> {{ $roomType->room_size }} {{ __('25555509-6252-45ed-b980-9739d62b81ad') }}</li>
                            @endif
                        </ul>

                        <div class="mt-4">
                            <p class="mb-1.5 text-[10px] font-bold uppercase tracking-[0.18em] text-ink/40">{{ __('c0374d75-6b23-482b-9920-aa21d166e555') }}</p>
                            <ol class="grid grid-cols-7 gap-1">
                                @foreach(['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'] as $dIndex => $dayLabel)
                                    @php
                                        $priceRecord = $roomType->prices->firstWhere('day_of_week', $dIndex);
                                        $dayPrice = $priceRecord ? $priceRecord->price : $roomType->base_price;
                                        $isWeekend = ($dIndex === 0 || $dIndex === 6);
                                    @endphp
                                    <li class="rounded-lg py-1 text-center text-[10px] leading-tight ring-1 {{ $isWeekend ? 'bg-rose-50 ring-rose-200' : 'bg-paper-50 ring-paper-300' }}">
                                        <span class="block font-bold {{ $isWeekend ? 'text-rose-600' : 'text-ink/40' }}">{{ $dayLabel }}</span>
                                        <span class="block font-semibold tabular-nums text-ink/80">{{ number_format($dayPrice/1000, 0) }}k</span>
                                    </li>
                                @endforeach
                            </ol>
                        </div>

                        @if($roomType->amenities->isNotEmpty())
                            <ul class="mt-4 flex flex-wrap gap-1.5" aria-label="{{ __('cdf46d12-4811-45a6-863f-65cbd2889dd3') }}">
                                @foreach($roomType->amenities->take(8) as $amenity)
                                    <li class="inline-flex items-center gap-1.5 rounded-full bg-paper-100 px-2.5 py-1 text-[11px] font-semibold text-ink/70 ring-1 ring-paper-300">
                                        <i class="{{ $amenity->icon }} text-[10px] text-rose-400" aria-hidden="true"></i> {{ $amenity->name }}
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        <div class="mt-4 flex flex-wrap gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-emerald-700 ring-1 ring-emerald-200">
                                <i class="fa-solid fa-check" aria-hidden="true"></i> {{ __('3d609c55-d852-4ee0-be85-d6849b24f4d8') }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-sky-50 px-2.5 py-1 text-[11px] font-bold text-sky-700 ring-1 ring-sky-200">
                                <i class="fa-solid fa-bolt" aria-hidden="true"></i> {{ __('c697362f-a249-44df-b6dd-4b46d7108d10') }}
                            </span>
                        </div>
                    </div>
                </div>
            </section>

            {{-- 01 · Chuyến đi --}}
            <section id="bk-trip" aria-labelledby="bk-trip-title" class="scroll-mt-24 space-y-4">
                <div class="space-y-1">
                    <span class="ck-eyebrow">01 — {{ __('a5281fa9-7ef6-4929-bf24-507a6231d683') }}</span>
                    <h2 id="bk-trip-title" class="ck-heading text-2xl">{{ __('732a834a-aee2-498a-ad97-7e51f10d7c24') }}</h2>
                </div>

                <div class="rounded-[1.5rem] bg-white p-4 shadow-sm ring-1 ring-paper-300 md:p-5">
                    <div x-data="{
                            init() {
                                flatpickr($refs.dates, {
                                    mode: 'range',
                                    dateFormat: 'd/m/Y',
                                    minDate: 'today',
                                    locale: { rangeSeparator: '  →  ' },
                                    defaultDate: [$wire.checkin, $wire.checkout].filter(Boolean).map((d) => flatpickr.parseDate(d, 'Y-m-d')),
                                    onChange: (selectedDates) => {
                                        if (selectedDates.length === 2) {
                                            $wire.set('checkin', flatpickr.formatDate(selectedDates[0], 'Y-m-d'));
                                            $wire.set('checkout', flatpickr.formatDate(selectedDates[1], 'Y-m-d'));
                                        }
                                    }
                                });
                            }
                        }"
                        class="flex items-center gap-3 rounded-2xl border bg-paper-50 px-4 py-3 transition focus-within:border-rose-400 focus-within:ring-4 focus-within:ring-rose-500/10 {{ $errors->has('checkin') || $errors->has('checkout') ? 'border-rose-400' : 'border-paper-300' }}">
                        <i class="fa-regular fa-calendar text-lg text-rose-500" aria-hidden="true"></i>
                        <div class="min-w-0 flex-1">
                            <label for="bk-dates" class="block text-[10px] font-bold uppercase tracking-[0.18em] text-ink/50">{{ __('6a4e3d58-1195-4d3b-a103-e478a743ec80') }}</label>
                            <div wire:ignore>
                                <input id="bk-dates" x-ref="dates" type="text" readonly
                                    @if($errors->has('checkin') || $errors->has('checkout')) aria-invalid="true" @endif
                                    class="mt-0.5 w-full cursor-pointer border-0 bg-transparent p-0 text-sm font-bold text-ink focus:ring-0 sm:text-base"
                                    placeholder="{{ __('8a5b5aa7-13e9-4bf6-8657-499bf410f521') }}">
                            </div>
                        </div>
                        <span class="shrink-0 rounded-full bg-ink px-3 py-1 text-xs font-bold text-white">{{ $days }} {{ __('b957b860-e041-4cbe-a30a-0ccf5fc55c6d') }}</span>
                    </div>
                    @error('checkin') <p class="mt-1.5 px-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                    @error('checkout') <p class="mt-1.5 px-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror

                    <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        @foreach([
                            ['adults', $adults, '6a6bfa5a-af73-439b-9ddb-f9fc90002bbb', 1, $roomType->max_adults, 'fa-user'],
                            ['children', $children, '829aa7bd-7cb2-4241-84ad-5e602820dd18', 0, 4, 'fa-child'],
                        ] as [$key, $value, $labelKey, $min, $max, $icon])
                            <div class="flex items-center justify-between gap-3 rounded-2xl bg-paper-50 px-4 py-3 ring-1 ring-paper-300" role="group" aria-labelledby="bk-{{ $key }}-label">
                                <div class="flex items-center gap-3">
                                    <i class="fa-solid {{ $icon }} text-rose-400" aria-hidden="true"></i>
                                    <div>
                                        <p id="bk-{{ $key }}-label" class="text-sm font-semibold text-ink">{{ __($labelKey) }}</p>
                                        <p class="text-[11px] text-ink/40">{{ __('cf3d6f43-1075-4269-a9c9-d5d1aadf5048') }} {{ $max }}</p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-3">
                                    <button type="button" wire:click="decrement('{{ $key }}')" @disabled($value <= $min)
                                        aria-label="{{ __('8afef374-2287-4889-99b0-5dded0901908') }} {{ mb_strtolower(__($labelKey)) }}"
                                        class="ck-focus flex h-9 w-9 items-center justify-center rounded-full bg-white text-ink/70 ring-1 ring-paper-300 transition hover:text-rose-600 hover:ring-rose-300 disabled:cursor-not-allowed disabled:opacity-30">
                                        <i class="fa-solid fa-minus text-xs" aria-hidden="true"></i>
                                    </button>
                                    <span class="w-6 text-center font-display text-lg font-semibold tabular-nums text-ink" aria-live="polite">{{ $value }}</span>
                                    <button type="button" wire:click="increment('{{ $key }}')" @disabled($value >= $max)
                                        aria-label="{{ __('2589c441-c6c6-4877-bc5a-f6aeea32229d') }} {{ mb_strtolower(__($labelKey)) }}"
                                        class="ck-focus flex h-9 w-9 items-center justify-center rounded-full bg-white text-ink/70 ring-1 ring-paper-300 transition hover:text-rose-600 hover:ring-rose-300 disabled:cursor-not-allowed disabled:opacity-30">
                                        <i class="fa-solid fa-plus text-xs" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- 02 · Người đặt --}}
            <section id="bk-guest" aria-labelledby="bk-guest-title" class="scroll-mt-24 space-y-4">
                <div class="space-y-1">
                    <span class="ck-eyebrow">02 — {{ __('18938221-2d5d-4d4d-9d85-43bd79eef914') }}</span>
                    <h2 id="bk-guest-title" class="ck-heading text-2xl">{{ __('12457e22-a495-4976-8291-dd5f08194b2d') }}</h2>
                </div>

                <div class="grid grid-cols-1 gap-4 rounded-[1.5rem] bg-white p-4 shadow-sm ring-1 ring-paper-300 sm:grid-cols-2 md:p-5">
                    @foreach([
                        ['customer_name', 'ef6fa5cd-71a9-4293-8e25-6b8aab7d11ef', 'text', 'name', 'text', 'fa-user', ''],
                        ['customer_phone', 'eb6b48be-b6aa-437d-b541-dac2534a0b77', 'tel', 'tel', 'tel', 'fa-phone', ''],
                        ['customer_email', 'e3604482-cf7b-4225-8f36-788ca6cb8ae1', 'email', 'email', 'email', 'fa-envelope', 'sm:col-span-2'],
                    ] as [$field, $labelKey, $type, $autocomplete, $inputmode, $icon, $span])
                        <div class="{{ $span }}">
                            <label for="bk-{{ $field }}" class="mb-1.5 block text-sm font-semibold text-ink">{{ __($labelKey) }} <span class="text-rose-500" aria-hidden="true">*</span></label>
                            <div class="relative">
                                <i class="fa-solid {{ $icon }} pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-xs text-ink/30" aria-hidden="true"></i>
                                <input id="bk-{{ $field }}" type="{{ $type }}" wire:model="{{ $field }}" autocomplete="{{ $autocomplete }}" inputmode="{{ $inputmode }}" required
                                    @error($field) aria-invalid="true" aria-describedby="bk-{{ $field }}-error" @enderror
                                    class="w-full rounded-2xl bg-paper-50 py-3 pl-10 pr-4 text-sm text-ink focus:border-rose-400 focus:ring-4 focus:ring-rose-500/10 {{ $errors->has($field) ? 'border-rose-400' : 'border-paper-300' }}">
                            </div>
                            @error($field) <p id="bk-{{ $field }}-error" class="mt-1 px-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    @endforeach
                    <div class="sm:col-span-2">
                        <label for="bk-note" class="mb-1.5 block text-sm font-semibold text-ink">{{ __('12f05694-b1cd-41ed-8ebc-6c9247cb198c') }} <span class="font-normal text-ink/40">({{ __('8c0d9ddb-e8aa-4beb-bac3-e38ee71f503e') }})</span></label>
                        <textarea id="bk-note" wire:model="note" rows="3" maxlength="1000"
                            class="ck-ruled w-full rounded-2xl border-paper-300 px-4 py-2 text-sm leading-7 text-ink placeholder:text-ink/30 focus:border-rose-400 focus:ring-4 focus:ring-rose-500/10"
                            placeholder="{{ __('c03ed572-38d7-4627-b3d7-fd77712fc6a7') }}"></textarea>
                    </div>
                </div>
            </section>

            {{-- 03 · Thanh toán --}}
            <section id="bk-pay" aria-labelledby="bk-pay-title" class="scroll-mt-24 space-y-4">
                <div class="space-y-1">
                    <span class="ck-eyebrow">03 — {{ __('ab85b467-c6db-4f2b-bc9d-089a5773eb66') }}</span>
                    <h2 id="bk-pay-title" class="ck-heading text-2xl">{{ __('d2b4a96e-fd97-45fd-900f-addd6b8f52ba') }}</h2>
                </div>

                <div role="radiogroup" aria-labelledby="bk-pay-title" class="grid grid-cols-1 gap-3">
                    <button type="button" role="radio" aria-checked="{{ $isPlatform ? 'true' : 'false' }}" wire:click="$set('payment_method', 'platform')"
                        class="ck-focus rounded-[1.5rem] p-4 text-left ring-2 transition md:p-5 {{ $isPlatform ? 'bg-white ring-rose-500 shadow-lg shadow-rose-500/10' : 'bg-white/70 ring-paper-300 hover:ring-rose-200' }}">
                        <span class="flex items-start gap-4">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $isPlatform ? 'bg-rose-500 text-white' : 'bg-paper-100 text-ink/40' }}" aria-hidden="true">
                                <i class="fa-solid fa-shield-halved"></i>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="flex flex-wrap items-center gap-2">
                                    <span class="font-semibold text-ink">{{ __('55472acc-d35a-4af4-bfa8-a3d75efad330') }}</span>
                                    <span class="rounded-full bg-rose-50 px-2 py-0.5 text-[10px] font-bold text-rose-600 ring-1 ring-rose-200">{{ __('a389cd8f-c8b0-4faf-8ccb-45a384ec9d51') }}</span>
                                </span>
                                <span class="mt-0.5 block text-xs text-ink/50">{{ __('3920dd3a-e212-4fcd-b592-cc56f8136bf7') }} {{ $floor_fee }}% · {{ __('bd70d339-4fa3-4022-b621-c41c760ab26e') }}</span>
                                <span class="mt-3 block rounded-xl bg-amber-50 px-3 py-2 text-xs leading-relaxed text-amber-900 ring-1 ring-amber-100">
                                    <i class="fa-solid fa-circle-info mr-1 text-amber-500" aria-hidden="true"></i>{{ __('09f07cfe-b2a3-4b12-9787-7ef3a3ad90fd') }}
                                </span>
                            </span>
                            <i class="fa-solid {{ $isPlatform ? 'fa-circle-check text-rose-500' : 'fa-circle text-paper-300' }} mt-1 text-lg" aria-hidden="true"></i>
                        </span>
                    </button>

                    <button type="button" role="radio" aria-checked="{{ !$isPlatform ? 'true' : 'false' }}" wire:click="$set('payment_method', 'hotel')"
                        class="ck-focus rounded-[1.5rem] p-4 text-left ring-2 transition md:p-5 {{ !$isPlatform ? 'bg-white ring-rose-500 shadow-lg shadow-rose-500/10' : 'bg-white/70 ring-paper-300 hover:ring-rose-200' }}">
                        <span class="flex items-start gap-4">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ !$isPlatform ? 'bg-rose-500 text-white' : 'bg-paper-100 text-ink/40' }}" aria-hidden="true">
                                <i class="fa-solid fa-hotel"></i>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block font-semibold text-ink">{{ __('a47f4093-bc5b-48f5-a6d9-82a5bbfdb387') }}</span>
                                <span class="mt-0.5 block text-xs text-ink/50">{{ __('a59af7b2-4e13-4fad-be62-085b95cb674d') }}</span>
                            </span>
                            <i class="fa-solid {{ !$isPlatform ? 'fa-circle-check text-rose-500' : 'fa-circle text-paper-300' }} mt-1 text-lg" aria-hidden="true"></i>
                        </span>
                    </button>
                </div>
            </section>
        </div>

        {{-- ============ CỘT PHẢI: VÉ TỔNG KẾT ============ --}}
        <aside aria-labelledby="bk-summary-title" class="lg:col-span-5 xl:col-span-4">
            <div class="lg:sticky lg:top-24 drop-shadow-[0_22px_36px_rgba(20,33,61,0.16)]">
                <div class="ck-ticket rounded-[2rem] bg-white" style="--ck-notch: 7.5rem">
                    <div class="flex h-[7.5rem] items-center gap-4 px-5 md:px-6">
                        <div class="h-16 w-16 shrink-0 overflow-hidden rounded-2xl bg-paper-100">
                            @if($hotelImage)
                                <img src="{{ Storage::url($hotelImage->image) }}" alt="" class="h-full w-full object-cover" onerror="this.remove()">
                            @else
                                <span class="flex h-full w-full items-center justify-center text-ink/20" aria-hidden="true"><i class="fa-solid fa-hotel text-xl"></i></span>
                            @endif
                        </div>
                        <div class="min-w-0">
                            <p id="bk-summary-title" class="text-[10px] font-bold uppercase tracking-[0.2em] text-ink/40">{{ __('6ff09357-4917-4b46-b62d-230e384c9d3f') }}</p>
                            <p class="truncate font-display text-lg font-semibold text-ink">{{ $hotel->name }}</p>
                            <p class="truncate text-xs text-ink/50">{{ $roomType->name }}</p>
                        </div>
                    </div>

                    <div class="ck-perforation mx-5" aria-hidden="true"></div>

                    <div class="space-y-4 px-5 pb-6 pt-5 md:px-6 transition-opacity" wire:loading.class="opacity-50" wire:target="{{ $priceTargets }}">
                        <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-2 rounded-2xl bg-paper-50 px-4 py-3 ring-1 ring-paper-300">
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-ink/40">{{ __('543753df-de7b-46e9-8bf0-6e3df41cdcb1') }}</p>
                                <p class="font-display text-lg font-semibold text-ink">{{ $fmtDate($checkin) }}</p>
                                <p class="text-[11px] text-ink/40">{{ $hotel->checkin_time ? substr($hotel->checkin_time, 0, 5) : '' }}</p>
                            </div>
                            <span class="flex flex-col items-center text-rose-400" aria-hidden="true">
                                <i class="fa-solid fa-moon text-xs"></i>
                                <span class="text-[10px] font-bold text-ink/50">{{ $days }}</span>
                            </span>
                            <div class="text-right">
                                <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-ink/40">{{ __('72a67d02-d060-41a8-abf1-853aba47e2ef') }}</p>
                                <p class="font-display text-lg font-semibold text-ink">{{ $fmtDate($checkout) }}</p>
                                <p class="text-[11px] text-ink/40">{{ $hotel->checkout_time ? substr($hotel->checkout_time, 0, 5) : '' }}</p>
                            </div>
                        </div>
                        <p class="text-xs text-ink/60">
                            <i class="fa-solid fa-user-group mr-1 text-rose-400" aria-hidden="true"></i>
                            {{ $adults }} {{ __('345bcc67-d3db-49b5-9d8c-789107e5d757') }}@if($children > 0), {{ $children }} {{ __('13c73aeb-a02a-4759-927f-ae75d08e2945') }}@endif
                        </p>

                        <details class="group rounded-2xl bg-paper-50 ring-1 ring-paper-300" @if(count($nights) <= 4) open @endif>
                            <summary class="ck-focus flex cursor-pointer list-none items-center justify-between gap-3 rounded-2xl px-4 py-3 text-sm font-semibold text-ink">
                                <span>{{ __('7df75b1d-ebe0-4b22-a8d9-5384c7e13e4a') }} · {{ $days }} {{ __('b957b860-e041-4cbe-a30a-0ccf5fc55c6d') }}</span>
                                <span class="flex items-center gap-2 tabular-nums">₫{{ number_format($subtotal, 0, ',', '.') }}
                                    <i class="fa-solid fa-chevron-down text-[10px] text-ink/40 transition-transform group-open:rotate-180" aria-hidden="true"></i>
                                </span>
                            </summary>
                            <ul class="max-h-44 space-y-1.5 overflow-y-auto border-t border-dashed border-paper-300 px-4 py-3">
                                @foreach($nights as $date)
                                    @php $dayPrice = $roomType->prices->firstWhere('day_of_week', $date->dayOfWeek)?->price ?? $roomType->base_price; @endphp
                                    <li class="flex justify-between text-xs text-ink/60">
                                        <span>{{ $date->format('d/m') }} · {{ $date->translatedFormat('D') }}</span>
                                        <span class="tabular-nums">₫{{ number_format($dayPrice, 0, ',', '.') }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </details>

                        @if($isPlatform)
                            <dl class="space-y-2 text-sm">
                                <div class="flex justify-between text-ink/60">
                                    <dt>{{ __('6de9497f-3526-41c3-98c1-52a11d216696') }} ({{ $floor_fee }}%)</dt>
                                    <dd class="tabular-nums">₫{{ number_format($serviceFee, 0, ',', '.') }}</dd>
                                </div>
                                <div class="flex justify-between text-ink/60">
                                    <dt>{{ __('cf82ef47-9249-410f-8eed-0abada9e4a33') }} ({{ $tax }}%)</dt>
                                    <dd class="tabular-nums">₫{{ number_format($amount_tax, 0, ',', '.') }}</dd>
                                </div>
                            </dl>
                        @else
                            <p class="rounded-xl bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200">
                                <i class="fa-solid fa-hand-holding-dollar mr-1" aria-hidden="true"></i> {{ __('8ac75f54-c78d-48e7-909f-057541ed3d43') }}
                            </p>
                        @endif

                        <div class="flex items-end justify-between border-t-2 border-dashed border-paper-300 pt-4">
                            <span class="text-sm font-bold text-ink">{{ __('e8bb287f-eff5-436a-9923-e052339e510d') }}</span>
                            <span class="font-display text-3xl font-semibold tabular-nums text-rose-600" aria-live="polite">₫{{ number_format($total, 0, ',', '.') }}</span>
                        </div>

                        <button type="submit" wire:loading.attr="disabled" wire:target="confirmBooking"
                            class="ck-focus hidden w-full items-center justify-center gap-2 rounded-2xl bg-rose-500 py-4 text-base font-bold text-white shadow-lg shadow-rose-500/25 transition hover:bg-rose-600 disabled:opacity-60 lg:flex">
                            <i wire:loading.remove wire:target="confirmBooking" class="fa-solid fa-ticket" aria-hidden="true"></i>
                            <i wire:loading wire:target="confirmBooking" class="fa-solid fa-circle-notch animate-spin" aria-hidden="true"></i>
                            {{ __('bfa579e2-343b-4b07-90a9-8a1485d88175') }}
                        </button>

                        <p class="flex items-center justify-between gap-3 text-[11px] text-ink/40">
                            <span><i class="fa-solid fa-lock mr-1" aria-hidden="true"></i>{{ __('c4ec355a-a650-44d7-a2d7-ec8184aca9a4') }}</span>
                            <span class="ck-barcode h-5 w-14 shrink-0 text-ink/20" aria-hidden="true"></span>
                        </p>
                    </div>
                </div>
            </div>
        </aside>

        {{-- Thanh đặt phòng cố định trên mobile --}}
        <div class="fixed inset-x-0 bottom-0 z-[45] flex items-center justify-between gap-3 border-t border-paper-300 bg-paper/95 px-4 py-3 backdrop-blur-md lg:hidden">
            <div class="min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-ink/40">{{ __('e8bb287f-eff5-436a-9923-e052339e510d') }} · {{ $days }} {{ __('b957b860-e041-4cbe-a30a-0ccf5fc55c6d') }}</p>
                <p class="font-display text-xl font-semibold tabular-nums text-rose-600">₫{{ number_format($total, 0, ',', '.') }}</p>
            </div>
            <button type="submit" wire:loading.attr="disabled" wire:target="confirmBooking"
                class="ck-focus inline-flex shrink-0 items-center gap-2 rounded-full bg-rose-500 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-rose-500/25 transition hover:bg-rose-600 disabled:opacity-60">
                <i wire:loading.remove wire:target="confirmBooking" class="fa-solid fa-ticket" aria-hidden="true"></i>
                <i wire:loading wire:target="confirmBooking" class="fa-solid fa-circle-notch animate-spin" aria-hidden="true"></i>
                {{ __('bfa579e2-343b-4b07-90a9-8a1485d88175') }}
            </button>
        </div>
    </form>

    {{-- ============ MODAL QR THANH TOÁN ============ --}}
    @if($showQrModal)
        @php
            $qrUrl = "https://img.vietqr.io/image/" .
                    settings()->bank_name . "-" .
                    settings()->bank_account_number . "-vietqr_logo.png?" .
                    http_build_query([
                        'amount'   => round($total),
                        'addInfo'  => $currentBookingCode,
                        'accountName' => settings()->bank_account_name,
                        'template'    => 'compact'
                    ]);
        @endphp
        <div class="fixed inset-0 z-50 flex items-end justify-center overflow-y-auto bg-ink/70 backdrop-blur-sm sm:items-center sm:p-4"
            role="dialog" aria-modal="true" aria-labelledby="bk-qr-title"
            wire:poll.3s="checkPaymentStatus">
            <div class="w-full max-w-md rounded-t-[2rem] bg-paper shadow-2xl sm:rounded-[2rem]"
                x-data="{ copied: null, copy(key, text) { navigator.clipboard?.writeText(text).then(() => { this.copied = key; setTimeout(() => this.copied = null, 1500) }).catch(() => {}) } }">
                <div class="px-6 pb-2 pt-6 text-center">
                    <span class="ck-eyebrow justify-center">{{ __('371e041e-5fef-4962-8e8e-ba0e921c2b95') }}</span>
                    <h3 id="bk-qr-title" class="ck-heading mt-1 text-2xl">{{ __('20149e88-fb24-4af4-b9a9-6841088dd678') }}</h3>
                </div>

                <div class="px-6">
                    <div class="mx-auto w-fit -rotate-1 bg-white p-3 pb-9 shadow-lg ring-1 ring-ink/5 relative">
                        <img src="{{ $qrUrl }}" alt="{{ __('0f182975-77f3-4efe-96ba-1450a39988a4') }}" class="h-56 w-56 object-contain"
                            onerror="this.style.display='none'; this.nextElementSibling.style.display='flex'">
                        <div style="display: none;" class="h-56 w-56 items-center justify-center bg-paper-100 px-4 text-center text-xs text-ink/50">{{ __('4338beda-c996-4a6d-8b3e-45acff1a184d') }}</div>
                        <p class="absolute inset-x-3 bottom-2 text-center font-hand text-lg text-ink/60">{{ $currentBookingCode }}</p>
                    </div>
                </div>

                <dl class="mx-6 mt-5 divide-y divide-dashed divide-paper-300 rounded-2xl bg-white text-sm ring-1 ring-paper-300">
                    @foreach([
                        ['amount', '0bb3f6c9-f27f-4b5e-94e1-ed7bea9bc935', '₫' . number_format($total, 0, ',', '.'), (string) round($total), 'font-display text-lg font-semibold text-rose-600'],
                        ['content', '0cfbfbcb-f656-4923-bd32-4766dd6625a4', $currentBookingCode, $currentBookingCode, 'font-mono font-bold text-ink'],
                        ['account', 'f657fe3b-d5df-4d93-999e-82d6fe8e03b5', settings()->bank_account_number, settings()->bank_account_number, 'font-mono font-bold text-ink'],
                    ] as [$key, $labelKey, $display, $raw, $cls])
                        <div class="flex items-center justify-between gap-3 px-4 py-2.5">
                            <dt class="text-xs text-ink/50">{{ __($labelKey) }}</dt>
                            <dd class="flex items-center gap-2">
                                <span class="{{ $cls }}">{{ $display }}</span>
                                <button type="button" x-on:click="copy('{{ $key }}', @js($raw))" aria-label="{{ __('f7a4a1b9-68f3-4fe4-9159-a56617cbbc41') }} {{ mb_strtolower(__($labelKey)) }}"
                                    class="ck-focus flex h-7 w-7 items-center justify-center rounded-full bg-paper-100 text-ink/50 transition hover:bg-ink hover:text-white">
                                    <i class="fa-regular text-[11px]" :class="copied === '{{ $key }}' ? 'fa-circle-check text-emerald-600' : 'fa-copy'" aria-hidden="true"></i>
                                </button>
                            </dd>
                        </div>
                    @endforeach
                    <div class="flex items-center justify-between gap-3 px-4 py-2.5">
                        <dt class="text-xs text-ink/50">{{ __('270c530f-6603-4035-b50e-26c1000e8108') }}</dt>
                        <dd class="font-semibold text-ink">{{ settings()->bank_name }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 px-4 py-2.5">
                        <dt class="text-xs text-ink/50">{{ __('fc9dba6a-48c3-4adc-a132-260f7d237f1c') }}</dt>
                        <dd class="text-right font-semibold text-ink">{{ settings()->bank_account_name }}</dd>
                    </div>
                </dl>

                <div class="space-y-3 px-6 pb-6 pt-4">
                    <p class="flex items-center justify-center gap-2 rounded-xl bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-800 ring-1 ring-amber-100" role="status">
                        <i class="fa-solid fa-circle-notch fa-spin" aria-hidden="true"></i> {{ __('be5a2690-e03c-4c65-aa72-051d0f88e0e6') }}
                    </p>
                    <p class="text-center text-[11px] leading-relaxed text-ink/50">{{ __('4b16ecac-5ac8-49b9-93bc-4af956e4444e') }}</p>
                </div>
            </div>
        </div>
    @endif
</div>
