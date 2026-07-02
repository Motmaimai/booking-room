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

    // Lấy ngày tự động từ URL query string
    #[Url]
    public $checkin;

    #[Url]
    public $checkout;

    public $adults = 2;
    public $children = 0;

    // Thuộc tính tính toán chi phí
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

    // Quản lý phương thức thanh toán
    public $payment_method = 'platform';

    // Biến quản lý trạng thái modal QR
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

        $this->calculatePrice();
    }

    public function updated($propertyName)
    {
        $this->calculatePrice();
    }

    public function calculatePrice()
    {
        // 1. Validate ngày tháng (giữ nguyên logic của bạn)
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

        // 2. TÍNH SUB-TOTAL DỰA TRÊN TỪNG NGÀY TRONG TUẦN
        $subtotal = 0;
        // Load sẵn giá của loại phòng này vào một collection để tránh truy vấn trong vòng lặp
        $pricesInWeek = $this->roomType->prices;

        $period = CarbonPeriod::create($start, $end->copy()->subDay());

        foreach ($period as $date) {
            $dayOfWeek = $date->dayOfWeek; // 0 (CN) - 6 (T7)

            // Tìm giá cụ thể cho ngày đó, nếu không có thì lấy base_price
            $priceRecord = $pricesInWeek->firstWhere('day_of_week', $dayOfWeek);
            $subtotal += $priceRecord ? $priceRecord->price : $this->roomType->base_price;
        }

        $this->subtotal = $subtotal;

        // 3. Tính toán phí dịch vụ và thuế dựa trên subtotal mới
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

    // Hàm kiểm tra trạng thái booking tự động (chạy ngầm từ giao diện modal)
    public function checkPaymentStatus()
    {
        if (!$this->currentBookingId) return;

        $booking = Booking::find($this->currentBookingId);

        if ($booking && $booking->status === 'confirmed') {
            $this->showQrModal = false;

            // Gửi email sau khi đã thanh toán/xác nhận thành công
            try {
                Mail::to($booking->customer_email)->send(new CustomerBookingConfirmedMail($booking));
                if ($this->hotel->email) {
                    Mail::to($this->hotel->email)->send(new HotelNewBookingMail($booking));
                }
            } catch (\Exception $e) {
                // Bỏ qua lỗi gửi mail để tránh gián đoạn trải nghiệm của khách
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

                // Snapshot tài chính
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

            // LOGIC QUYẾT ĐỊNH:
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
                // Nếu chọn trực tiếp khách sạn: Gửi mail ngay lập trì và đi tiếp tới trang success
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

<div class="flex flex-col lg:flex-row gap-10">
    <div class="lg:w-2/3 space-y-8">
        <div class="flex items-center gap-4">
            <a href="{{ route('hotel.detail', ['slug' => $hotel->slug]) }}"
            class="inline-flex items-center justify-center w-11 h-11 bg-white border border-gray-100 rounded-full text-gray-700 hover:text-rose-500 hover:border-rose-100 shadow-sm hover:shadow-md transition-all duration-300 group"
            title="Quay lại">

                <i class="fa-solid fa-chevron-left text-xs transition-transform duration-300 group-hover:-translate-x-0.5"></i>
            </a>
            <h1 class="text-3xl font-bold text-gray-900">{{ __('9abd8021-1d93-4ebe-ba69-33ee5b0e2b26') }}</h1>
        </div>

        <section class="bg-white p-6 rounded-2xl border border-gray-200 shadow-sm flex flex-col md:flex-row gap-6">
            <div class="flex flex-col gap-2 shrink-0">
                <div class="w-full md:w-64 h-44 rounded-xl overflow-hidden shadow-sm">
                    @php
                        $primaryImg = $roomType->images->where('is_primary', true)->first() ?? $roomType->images->first();
                    @endphp
                    <img src="{{ $primaryImg ? Storage::url($primaryImg->image) : 'https://picsum.photos/seed/'.$roomType->id.'/400/300' }}"
                        class="w-full h-full object-cover">
                </div>

                @if($roomType->images->count() > 1)
                    <div class="flex gap-2 overflow-x-auto pb-2 scrollbar-hide w-full md:w-64">
                        @foreach($roomType->images as $img)
                            <div class="w-14 h-14 rounded-lg overflow-hidden shrink-0 border border-gray-100 hover:border-rose-500 transition cursor-pointer">
                                <img src="{{ Storage::url($img->image) }}" class="w-full h-full object-cover">
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="flex-1 flex flex-col justify-between">
                <div>
                    <p class="text-[10px] font-bold text-rose-500 uppercase tracking-widest">{{ __('78d144b9-d678-44b1-bf94-48aa96cf3dba') }}</p>
                    <h2 class="text-2xl font-bold text-gray-900">{{ $roomType->name }}</h2>

                    <div class="flex flex-wrap gap-x-6 gap-y-2 mt-3 text-sm text-gray-600">
                        <span class="flex items-center gap-2">
                            <i class="fa-solid fa-user-group text-gray-400"></i>
                            {{ __('c00e1e17-4255-4247-9ae8-43cb8ad78152') }} {{ $roomType->max_adults }} {{ __('ba9d69c8-c6d1-44e6-a026-ec445d85f147') }}
                        </span>
                        <span class="flex items-center gap-2">
                            <i class="fa-solid fa-child text-gray-400"></i>
                            {{ $roomType->max_children }} {{ __('b1e8925c-f3c6-4df7-98af-8da7cf0f5d62') }}
                        </span>
                        <span class="flex items-center gap-2">
                            <i class="fa-solid fa-bed text-gray-400"></i>
                            {{ $roomType->beds }} {{ __('956c203f-b443-4df4-ad50-7f50ff26500c') }}
                        </span>
                        <span class="flex items-center gap-2">
                            <i class="fa-solid fa-maximize text-gray-400"></i>
                            {{ $roomType->room_size }} {{ __('25555509-6252-45ed-b980-9739d62b81ad') }}
                        </span>
                    </div>

                    <div class="flex-1 flex flex-col justify-between">
                        <div class="mt-6">
                            <label class="text-[9px] font-bold text-gray-400 uppercase tracking-widest mb-2 block">
                                {{ __('c0374d75-6b23-482b-9920-aa21d166e555') }}
                            </label>
                            <div class="flex gap-1.5">
                                @foreach(['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'] as $dIndex => $dayLabel)
                                    @php
                                        $priceRecord = $roomType->prices->firstWhere('day_of_week', $dIndex);
                                        $dayPrice = $priceRecord ? $priceRecord->price : $roomType->base_price;
                                        $isWeekend = ($dIndex === 0 || $dIndex === 6);
                                    @endphp
                                    <div class="flex-1 text-[9px] text-center border rounded-lg p-1 {{ $isWeekend ? 'bg-rose-50 border-rose-200' : 'bg-gray-50 border-gray-100' }}">
                                        <span class="block font-bold {{ $isWeekend ? 'text-rose-600' : 'text-gray-500' }}">{{ $dayLabel }}</span>
                                        <span class="block font-bold text-gray-800">{{ number_format($dayPrice/1000, 0) }}k</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        @if($roomType->amenities->isNotEmpty())
                            <div class="mt-6">
                                <label class="text-[9px] font-bold text-gray-400 uppercase tracking-widest mb-2 block">
                                    {{ __('cdf46d12-4811-45a6-863f-65cbd2889dd3') }}
                                </label>
                                <div class="flex flex-wrap gap-2">
                                    @foreach($roomType->amenities->take(8) as $amenity)
                                        <span class="text-[10px] bg-white border border-gray-200 text-gray-600 px-2 py-1 rounded-md flex items-center gap-1">
                                            <i class="{{ $amenity->icon }}"></i> {{ $amenity->name }}
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="mt-4 flex gap-2">
                    <span class="text-[10px] bg-green-50 text-green-700 px-2 py-1 rounded-md border border-green-100 font-bold uppercase">
                        <i class="fa-solid fa-check mr-1"></i> {{ __('3d609c55-d852-4ee0-be85-d6849b24f4d8') }}
                    </span>
                    <span class="text-[10px] bg-blue-50 text-blue-700 px-2 py-1 rounded-md border border-blue-100 font-bold uppercase">
                        <i class="fa-solid fa-bolt mr-1"></i> {{ __('c697362f-a249-44df-b6dd-4b46d7108d10') }}
                    </span>
                </div>
            </div>
        </section>

        <section class="space-y-6 pt-4 bg-gray-50 p-6 rounded-2xl border border-dashed border-gray-300">
            <h3 class="text-xl font-semibold italic">{{ __('732a834a-aee2-498a-ad97-7e51f10d7c24') }}</h3>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                <div class="relative md:col-span-2">
                    <label class="block text-[10px] font-bold uppercase text-gray-400">{{ __('6a4e3d58-1195-4d3b-a103-e478a743ec80') }}</label>
                    <input id="date-range-picker"
                        type="text"
                        wire:ignore
                        data-checkin="{{ request('checkin') }}"
                        data-checkout="{{ request('checkout') }}"
                        class="w-full border-gray-300 rounded-xl mt-1 focus:ring-rose-500"
                        placeholder="Chọn ngày check-in đến check-out">
                </div>
                @push('scripts')
                <script>
                    document.addEventListener('livewire:init', () => {
                        const el = document.getElementById('date-range-picker');

                        // Lấy dữ liệu từ attribute
                        const checkin = el.getAttribute('data-checkin');
                        const checkout = el.getAttribute('data-checkout');

                        const config = {
                            mode: 'range',
                            dateFormat: 'Y-m-d',
                            minDate: 'today',
                            // Sử dụng arrow function để giữ ngữ cảnh 'this' hoặc truy cập trực tiếp qua scope
                            onChange: function(selectedDates, dateStr, instance) {
                                if (selectedDates.length === 2) {
                                    const formattedStart = flatpickr.formatDate(selectedDates[0], 'Y-m-d');
                                    const formattedEnd = flatpickr.formatDate(selectedDates[1], 'Y-m-d');

                                    // CÁCH SỬA: Dùng Livewire.dispatch hoặc $wire trực tiếp nếu có thể
                                    // Nếu dùng Alpine kết hợp Livewire, bạn có thể dùng $wire từ Alpine context
                                    // Nhưng ở đây ta dùng cách an toàn nhất là:
                                    @this.set('checkin', formattedStart);
                                    @this.set('checkout', formattedEnd);
                                }
                            }
                        };

                        if (checkin && checkout) {
                            config.defaultDate = [checkin, checkout];
                        }

                        flatpickr(el, config);
                    });
                </script>
                @endpush
                <div class="flex items-center justify-between p-4 bg-white border border-gray-200 rounded-2xl shadow-sm">
                    <div class="space-y-0.5">
                        <label class="block text-xs font-bold uppercase text-gray-400 tracking-wider">
                            {{ __('6a6bfa5a-af73-439b-9ddb-f9fc90002bbb') }}
                        </label>
                        <p class="text-sm font-semibold text-gray-800">
                            {{ $adults }} {{ __('345bcc67-d3db-49b5-9d8c-789107e5d757') }}
                        </p>
                    </div>
                    <div class="flex items-center gap-4">
                        <button type="button" wire:click="decrement('adults')" @if($adults <= 1) disabled @endif class="w-10 h-10 rounded-full border border-gray-300 flex items-center justify-center text-gray-600 hover:border-rose-500 hover:text-rose-500 active:bg-rose-50 transition-all disabled:opacity-30 disabled:hover:border-gray-300 disabled:hover:text-gray-600">
                            <i class="fa-solid fa-minus text-xs"></i>
                        </button>
                        <span class="text-base font-bold text-gray-900 w-6 text-center select-none">{{ $adults }}</span>
                        <button type="button" wire:click="increment('adults')" @if($adults >= $roomType->max_adults) disabled @endif class="w-10 h-10 rounded-full border border-gray-300 flex items-center justify-center text-gray-600 hover:border-rose-500 hover:text-rose-500 active:bg-rose-50 transition-all disabled:opacity-30 disabled:hover:border-gray-300 disabled:hover:text-gray-600">
                            <i class="fa-solid fa-plus text-xs"></i>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between p-4 bg-white border border-gray-200 rounded-2xl shadow-sm">
                    <div class="space-y-0.5">
                        <label class="block text-xs font-bold uppercase text-gray-400 tracking-wider">
                            {{ __('829aa7bd-7cb2-4241-84ad-5e602820dd18') }}
                        </label>
                        <p class="text-sm font-semibold text-gray-800">
                            {{ $children }} {{ __('13c73aeb-a02a-4759-927f-ae75d08e2945') }}
                        </p>
                    </div>
                    <div class="flex items-center gap-4">
                        <button type="button" wire:click="decrement('children')" @if($children <= 0) disabled @endif class="w-10 h-10 rounded-full border border-gray-300 flex items-center justify-center text-gray-600 hover:border-rose-500 hover:text-rose-500 active:bg-rose-50 transition-all disabled:opacity-30 disabled:hover:border-gray-300 disabled:hover:text-gray-600">
                            <i class="fa-solid fa-minus text-xs"></i>
                        </button>
                        <span class="text-base font-bold text-gray-900 w-6 text-center select-none">{{ $children }}</span>
                        <button type="button" wire:click="increment('children')" @if($children >= 4) disabled @endif class="w-10 h-10 rounded-full border border-gray-300 flex items-center justify-center text-gray-600 hover:border-rose-500 hover:text-rose-500 active:bg-rose-50 transition-all disabled:opacity-30 disabled:hover:border-gray-300 disabled:hover:text-gray-600">
                            <i class="fa-solid fa-plus text-xs"></i>
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <section class="border-t pt-8">
            <h3 class="text-xl font-semibold mb-6">{{ __('d2b4a96e-fd97-45fd-900f-addd6b8f52ba') }}</h3>
            <div class="grid grid-cols-1 gap-4">

                <button type="button" wire:click="$set('payment_method', 'platform')"
                    class="flex flex-col p-5 border-2 rounded-2xl transition-all text-left {{ $payment_method === 'platform' ? 'border-rose-500 bg-rose-50/50' : 'border-gray-200 bg-white hover:border-gray-300' }}">
                    <div class="flex items-center justify-between w-full mb-2">
                        <div class="flex items-center gap-4">
                            <i class="fa-solid fa-shield-halved {{ $payment_method === 'platform' ? 'text-rose-500' : 'text-gray-400' }} text-xl"></i>
                            <div>
                                <p class="font-bold text-sm">{{ __('55472acc-d35a-4af4-bfa8-a3d75efad330') }}</p>
                                <p class="text-xs text-rose-500 font-medium">({{ __('3920dd3a-e212-4fcd-b592-cc56f8136bf7') }} {{ $this->floor_fee }}%)</p>
                            </div>
                        </div>
                        <i class="fa-solid {{ $payment_method === 'platform' ? 'fa-circle-check text-rose-500' : 'fa-circle text-gray-200' }} text-lg"></i>
                    </div>
                    <div class="text-xs text-gray-600 bg-amber-50 border border-amber-100 p-3 rounded-xl mt-1 leading-relaxed">
                        <i class="fa-solid fa-circle-info text-amber-500 mr-1"></i> {{ __('09f07cfe-b2a3-4b12-9787-7ef3a3ad90fd') }}
                    </div>
                </button>

                <button type="button" wire:click="$set('payment_method', 'hotel')"
                    class="flex items-center justify-between p-5 border-2 rounded-2xl transition-all text-left {{ $payment_method === 'hotel' ? 'border-rose-500 bg-rose-50/50' : 'border-gray-200 bg-white hover:border-gray-300' }}">
                    <div class="flex items-center gap-4">
                        <i class="fa-solid fa-hotel {{ $payment_method === 'hotel' ? 'text-rose-500' : 'text-gray-400' }} text-xl"></i>
                        <div>
                            <p class="font-bold text-sm">{{ __('a47f4093-bc5b-48f5-a6d9-82a5bbfdb387') }}</p>
                            <p class="text-xs text-gray-500">{{ __('a59af7b2-4e13-4fad-be62-085b95cb674d') }}</p>
                        </div>
                    </div>
                    <i class="fa-solid {{ $payment_method === 'hotel' ? 'fa-circle-check text-rose-500' : 'fa-circle text-gray-200' }} text-lg"></i>
                </button>

            </div>
        </section>
    </div>

    <div class="lg:w-1/3">
        <div class="sticky top-24 border rounded-3xl p-8 shadow-2xl bg-white space-y-6">
            <div class="flex gap-4 pb-6 border-b">
                <div class="w-20 h-20 rounded-lg overflow-hidden shrink-0">
                    <img src="{{ Storage::url($hotel->images->first()->image ?? '') }}" class="w-full h-full object-cover">
                </div>
                <div class="flex flex-col justify-center">
                    <h4 class="font-bold text-sm">{{ $hotel->name }}</h4>
                    <p class="text-[11px] text-gray-500 mt-1 line-clamp-2">{{ $hotel->address }}</p>
                </div>
            </div>

            <div class="space-y-4">
                <h3 class="text-lg font-bold">{{ __('87e65ba3-5713-46b1-8b53-1c04f4f1ed79') }}</h3>

                <div class="bg-gray-50 rounded-xl p-4 border border-gray-100">
                    <div class="space-y-2 max-h-40 overflow-y-auto">
                        @php
                            $period = CarbonPeriod::create($checkin, Carbon::parse($checkout)->subDay());
                        @endphp
                        @foreach($period as $date)
                            <div class="flex justify-between text-xs text-gray-600">
                                <span>{{ $date->format('d/m') }} ({{ $date->translatedFormat('D') }})</span>
                                @php
                                    $dayPrice = $roomType->prices->firstWhere('day_of_week', $date->dayOfWeek)?->price ?? $roomType->base_price;
                                @endphp
                                <span class="font-medium">₫{{ number_format($dayPrice, 0, ',', '.') }}</span>
                            </div>
                        @endforeach
                    </div>

                    <div class="flex justify-between pt-3 mt-3 border-t border-gray-200 font-bold text-gray-800">
                        <span>{{ __('7df75b1d-ebe0-4b22-a8d9-5384c7e13e4a') }} ({{ $days }} {{ __('b63634bd-9bc9-4e84-a771-7bbbc5783d2d') }})</span>
                        <span>₫{{ number_format($subtotal, 0, ',', '.') }}</span>
                    </div>
                </div>
                <div class="flex justify-between text-sm text-gray-600">
                    <span class="underline">{{ __('6de9497f-3526-41c3-98c1-52a11d216696') }}  ({{ $floor_fee }}%)</span>
                    <span>₫{{ number_format($serviceFee, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-sm text-gray-600">
                    <span class="underline">{{ __('cf82ef47-9249-410f-8eed-0abada9e4a33') }}  ({{ $tax }}%)</span>
                    <span>₫{{ number_format($amount_tax, 0, ',', '.') }}</span>
                </div>
            </div>

            <div class="pt-6 border-t flex justify-between items-center">
                <span class="text-lg font-extrabold text-gray-900">{{ __('e8bb287f-eff5-436a-9923-e052339e510d') }}</span>
                <span class="text-2xl font-black text-rose-500">₫{{ number_format($total, 0, ',', '.') }}</span>
            </div>

            <section class="border-t pt-8 space-y-4">
                <h3 class="text-xl font-semibold">{{ __('12457e22-a495-4976-8291-dd5f08194b2d') }}</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase">{{ __('ef6fa5cd-71a9-4293-8e25-6b8aab7d11ef') }}</label>
                        <input type="text" wire:model="customer_name" class="w-full border-gray-300 rounded-xl mt-1 focus:ring-rose-500">
                        @error('customer_name') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase">{{ __('eb6b48be-b6aa-437d-b541-dac2534a0b77') }}</label>
                        <input type="text" wire:model="customer_phone" class="w-full border-gray-300 rounded-xl mt-1 focus:ring-rose-500">
                        @error('customer_phone') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-gray-500 uppercase">{{ __('e3604482-cf7b-4225-8f36-788ca6cb8ae1') }}</label>
                        <input type="email" wire:model="customer_email" class="w-full border-gray-300 rounded-xl mt-1 focus:ring-rose-500">
                        @error('customer_email') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-gray-500 uppercase">{{ __('12f05694-b1cd-41ed-8ebc-6c9247cb198c') }}</label>
                        <textarea wire:model="note" rows="3" class="w-full border-gray-300 rounded-xl mt-1 focus:ring-rose-500" placeholder="{{ __('c03ed572-38d7-4627-b3d7-fd77712fc6a7') }}"></textarea>
                    </div>
                </div>
            </section>

            <button wire:click="confirmBooking" wire:loading.attr="disabled"
                class="w-full py-4 bg-rose-500 text-white font-black rounded-2xl hover:bg-rose-600 transition-all text-lg shadow-lg flex justify-center items-center gap-2">
                <span wire:loading wire:target="confirmBooking"><i class="fa-solid fa-spinner fa-spin"></i></span>
                {{ __('bfa579e2-343b-4b07-90a9-8a1485d88175') }}
            </button>
        </div>
    </div>

    @if($showQrModal)
        <div class="fixed inset-0 bg-black/60 backdrop-blur-md flex items-center justify-center z-50 p-4"
             wire:poll.3s="checkPaymentStatus">
            <div class="bg-white rounded-3xl p-6 md:p-8 max-w-md w-full shadow-2xl border border-gray-100 text-center space-y-6 animate-fade-in">

                <div>
                    <h3 class="text-xl font-bold text-gray-900">{{ __('20149e88-fb24-4af4-b9a9-6841088dd678') }}</h3>
                    <p class="text-xs text-gray-500 mt-1">Mã đơn đặt: <span class="font-mono font-bold text-gray-700">{{ $currentBookingCode }}</span></p>
                </div>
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
                <div class="relative bg-gray-50 p-4 rounded-2xl border border-gray-100 inline-block mx-auto shadow-inner">
                    <img src="{{ $qrUrl }}"
                         class="w-56 h-56 mx-auto object-contain rounded-xl" alt="Mã QR Chuyển khoản">

                    <div class="absolute inset-0 bg-white/5 flex items-center justify-center pointer-events-none rounded-xl"></div>
                </div>

                <div class="bg-gray-50 p-4 rounded-xl text-left border text-xs space-y-3">
                    <div class="space-y-2">
                        <div class="flex justify-between">
                            <span class="text-gray-500">{{ __('0bb3f6c9-f27f-4b5e-94e1-ed7bea9bc935') }}:</span>
                            <span class="font-bold text-rose-500 text-sm">₫{{ number_format($total, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500">{{ __('0cfbfbcb-f656-4923-bd32-4766dd6625a4') }}:</span>
                            <span class="font-mono font-bold text-blue-600">{{ $currentBookingCode }}</span>
                        </div>
                    </div>

                    <div class="border-t border-gray-200 pt-2"></div>

                    <div class="space-y-1">
                        <div class="flex justify-between">
                            <span class="text-gray-500">{{ __('270c530f-6603-4035-b50e-26c1000e8108') }}:</span>
                            <span class="font-bold text-gray-800">{{ settings()->bank_name }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500">{{ __('fc9dba6a-48c3-4adc-a132-260f7d237f1c') }}:</span>
                            <span class="font-bold text-gray-800">{{ settings()->bank_account_name }}</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-500">{{ __('f657fe3b-d5df-4d93-999e-82d6fe8e03b5') }}:</span>
                            <span class="font-mono font-bold text-black select-all cursor-pointer"
                                onclick="navigator.clipboard.writeText('{{ settings()->bank_account_number }}')">
                                {{ settings()->bank_account_number }}
                                <i class="heroicon-o-clipboard text-blue-500 ml-1"></i>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-center gap-3 text-sm text-amber-600 bg-amber-50 border border-amber-100 py-3 px-4 rounded-xl">
                    <i class="fa-solid fa-circle-notch fa-spin text-base"></i>
                    <span class="font-medium animate-pulse">{{ __('be5a2690-e03c-4c65-aa72-051d0f88e0e6') }}</span>
                </div>

                <p class="text-[11px] text-gray-400 italic">
                    {{ __('4b16ecac-5ac8-49b9-93bc-4af956e4444e') }}
                </p>
            </div>
        </div>
    @endif
</div>
