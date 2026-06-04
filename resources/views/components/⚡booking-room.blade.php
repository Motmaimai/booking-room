<?php

use Livewire\Component;
use App\Models\Hotel;
use App\Models\RoomType;
use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use App\Mail\CustomerBookingConfirmedMail;
use App\Mail\HotelNewBookingMail;

new class extends Component {
    public Hotel $hotel;
    public RoomType $roomType;

    // Dữ liệu đặt phòng
    public $checkin;
    public $checkout;
    public $adults = 2;
    public $children = 0;

    // Thuộc tính tính toán
    public $days = 1;
    public $subtotal = 0;
    public $serviceFee = 0;
    public $tax = 0;
    public $total = 0;

    public $customer_name;
    public $customer_email;
    public $customer_phone;
    public $note;

    public function mount($hotel, $roomType)
    {
        $this->hotel = $hotel;
        $this->roomType = $roomType;

        // Mặc định là ngày mai và ngày kia
        $this->checkin = Carbon::tomorrow()->format('Y-m-d');
        $this->checkout = Carbon::tomorrow()->addDay()->format('Y-m-d');

        $this->calculatePrice();
    }

    // Tự động tính lại khi có bất kỳ dữ liệu nào thay đổi
    public function updated($propertyName)
    {
        $this->calculatePrice();
    }

    public function calculatePrice()
    {
        $start = Carbon::parse($this->checkin);
        $end = Carbon::parse($this->checkout);

        // Đảm bảo số ngày ít nhất là 1
        $this->days = $start->diffInDays($end) ?: 1;
        if ($end->isBefore($start)) {
            $this->checkout = $start->addDay()->format('Y-m-d');
            $this->days = 1;
        }

        $baseAmount = $this->roomType->base_price * $this->days;
        $this->subtotal = $baseAmount;
        $this->serviceFee = $baseAmount * 0.05; // 5% phí dịch vụ
        $this->tax = $baseAmount * 0.08;        // 8% thuế
        $this->total = $this->subtotal + $this->serviceFee + $this->tax;
    }

    public function confirmBooking()
    {
        // 1. Validate dữ liệu
        $this->validate([
            'customer_name' => 'required|string|max:255',
            'customer_email' => 'required|email',
            'customer_phone' => 'required|string|max:20',
            'checkin' => 'required|date|after_or_equal:today',
            'checkout' => 'required|date|after:checkin',
        ]);

        try {
            DB::beginTransaction();

            // 2. Tạo Booking mới dựa trên Model Booking
            $booking = Booking::create([
                'hotel_id' => $this->hotel->id,
                'room_type_id' => $this->roomType->id,
                'user_id' => Auth::id(), // null nếu khách vãng lai
                'booking_code' => 'BK-' . strtoupper(Str::random(8)),
                'customer_name' => $this->customer_name,
                'customer_email' => $this->customer_email,
                'customer_phone' => $this->customer_phone,
                'check_in_date' => $this->checkin,
                'check_out_date' => $this->checkout,
                'adults' => $this->adults,
                'children' => $this->children,
                'rooms' => 1, // Mặc định đặt 1 phòng
                'total_price' => $this->total,
                'status' => 'pending', // Trạng thái chờ xác nhận/thanh toán
                'note' => $this->note,
            ]);

            DB::commit();

            Mail::to($booking->customer_email)
                ->send(new CustomerBookingConfirmedMail($booking));

            // Mail 2: Gửi cho khách sạn tương ứng (Giả định Model Hotel có trường email hoặc hotline_email)
            if ($this->hotel->email) {
                Mail::to($this->hotel->email)
                    ->send(new HotelNewBookingMail($booking));
            }

            // Chuyển hướng đến trang danh sách đơn hàng hoặc trang thành công
            return redirect()->route('hotel.booking.success', ['id' => $booking->id]);

        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('error', __( '8c59f719-e8c3-4815-ad70-2946b157a093' ) . $e->getMessage());
        }
    }
}; ?>

<div class="flex flex-col lg:flex-row gap-10">
    <div class="lg:w-2/3 space-y-8">
        <div class="flex items-center gap-4">
            <a href="{{ route('hotel.detail', $hotel->slug) }}" class="p-2 hover:bg-gray-100 rounded-full transition">
                <i class="fa-solid fa-chevron-left"></i>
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
                <div>
                    <label class="block text-[10px] font-bold uppercase text-gray-400">{{ __('a4063f2a-b1e5-44cb-8943-9736a1c099fa') }}</label>
                    <input type="date" wire:model.live="checkin" class="w-full border-gray-300 rounded-xl mt-1 focus:ring-rose-500">
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-gray-400">{{ __('48b26774-875f-491c-a6b5-ee28e09705d3') }}</label>
                    <input type="date" wire:model.live="checkout" class="w-full border-gray-300 rounded-xl mt-1 focus:ring-rose-500">
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-gray-400">{{ __('6a6bfa5a-af73-439b-9ddb-f9fc90002bbb') }}</label>
                    <select wire:model.live="adults" class="w-full border-gray-300 rounded-xl mt-1">
                        @for($i=1; $i<=$roomType->max_adults; $i++)
                            <option value="{{ $i }}">{{ $i }} {{ __('345bcc67-d3db-49b5-9d8c-789107e5d757') }}</option>
                        @endfor
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-gray-400">{{ __('829aa7bd-7cb2-4241-84ad-5e602820dd18') }}</label>
                    <select wire:model.live="children" class="w-full border-gray-300 rounded-xl mt-1">
                        @for($i=0; $i<=4; $i++)
                            <option value="{{ $i }}">{{ $i }} {{ __('13c73aeb-a02a-4759-927f-ae75d08e2945') }}</option>
                        @endfor
                    </select>
                </div>
            </div>
        </section>

        <section class="border-t pt-8">
            <h3 class="text-xl font-semibold mb-6">{{ __('1e33a344-ed7f-4a6d-9d19-fbd2768cc707') }}</h3>
            <div class="grid grid-cols-1 gap-3">
                <button class="flex items-center justify-between p-5 border-2 border-rose-500 bg-rose-50 rounded-2xl">
                    <div class="flex items-center gap-4 text-left">
                        <i class="fa-solid fa-credit-card text-rose-500 text-xl"></i>
                        <div>
                            <p class="font-bold text-sm">{{ __('3e105f11-fd4e-4a59-a58e-e373d86f7690') }}</p>
                            <p class="text-xs text-gray-500">{{ __('3d141702-2921-4c2c-b3cf-8006024ffe0e') }}</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-circle-check text-rose-500"></i>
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
                <div class="flex justify-between text-sm text-gray-600">
                    <span class="underline">₫{{ number_format($roomType->base_price, 0, ',', '.') }} x {{ $days }} đêm</span>
                    <span>₫{{ number_format($subtotal, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-sm text-gray-600">
                    <span class="underline">{{ __('6de9497f-3526-41c3-98c1-52a11d216696') }}</span>
                    <span>₫{{ number_format($serviceFee, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-sm text-gray-600">
                    <span class="underline">{{ __('cf82ef47-9249-410f-8eed-0abada9e4a33') }}</span>
                    <span>₫{{ number_format($tax, 0, ',', '.') }}</span>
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
</div>
