<?php

use Livewire\Component;
use App\Models\Hotel;
use App\Models\RoomType;
use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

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

            session()->flash('success', 'Đặt phòng thành công! Mã đơn hàng của bạn là: ' . $booking->booking_code);

            // Chuyển hướng đến trang danh sách đơn hàng hoặc trang thành công
            return redirect()->route('dashboard');

        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('error', 'Có lỗi xảy ra: ' . $e->getMessage());
        }
    }
}; ?>

<div class="flex flex-col lg:flex-row gap-10">
    <div class="lg:w-2/3 space-y-8">
        <div class="flex items-center gap-4">
            <a href="{{ route('hotels.show', $hotel->slug) }}" class="p-2 hover:bg-gray-100 rounded-full transition">
                <i class="fa-solid fa-chevron-left"></i>
            </a>
            <h1 class="text-3xl font-bold text-gray-900">Xác nhận đặt phòng</h1>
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
                    <p class="text-[10px] font-bold text-rose-500 uppercase tracking-widest">Loại phòng đang chọn</p>
                    <h2 class="text-2xl font-bold text-gray-900">{{ $roomType->name }}</h2>

                    <div class="flex flex-wrap gap-x-6 gap-y-2 mt-3 text-sm text-gray-600">
                        <span class="flex items-center gap-2">
                            <i class="fa-solid fa-user-group text-gray-400"></i>
                            Tối đa {{ $roomType->max_adults }} người lớn
                        </span>
                        <span class="flex items-center gap-2">
                            <i class="fa-solid fa-child text-gray-400"></i>
                            {{ $roomType->max_children }} trẻ em
                        </span>
                        <span class="flex items-center gap-2">
                            <i class="fa-solid fa-bed text-gray-400"></i>
                            {{ $roomType->beds }} giường
                        </span>
                        <span class="flex items-center gap-2">
                            <i class="fa-solid fa-maximize text-gray-400"></i>
                            {{ $roomType->room_size }} m²
                        </span>
                    </div>
                </div>

                <div class="mt-4 flex gap-2">
                    <span class="text-[10px] bg-green-50 text-green-700 px-2 py-1 rounded-md border border-green-100 font-bold uppercase">
                        <i class="fa-solid fa-check mr-1"></i> Còn phòng
                    </span>
                    <span class="text-[10px] bg-blue-50 text-blue-700 px-2 py-1 rounded-md border border-blue-100 font-bold uppercase">
                        <i class="fa-solid fa-bolt mr-1"></i> Xác nhận ngay
                    </span>
                </div>
            </div>
        </section>

        <section class="space-y-6 pt-4 bg-gray-50 p-6 rounded-2xl border border-dashed border-gray-300">
            <h3 class="text-xl font-semibold italic">Chỉnh sửa chuyến đi của bạn</h3>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-[10px] font-bold uppercase text-gray-400">Ngày nhận phòng</label>
                    <input type="date" wire:model.live="checkin" class="w-full border-gray-300 rounded-xl mt-1 focus:ring-rose-500">
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-gray-400">Ngày trả phòng</label>
                    <input type="date" wire:model.live="checkout" class="w-full border-gray-300 rounded-xl mt-1 focus:ring-rose-500">
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-gray-400">Người lớn</label>
                    <select wire:model.live="adults" class="w-full border-gray-300 rounded-xl mt-1">
                        @for($i=1; $i<=$roomType->max_adults; $i++)
                            <option value="{{ $i }}">{{ $i }} người lớn</option>
                        @endfor
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-gray-400">Trẻ em</label>
                    <select wire:model.live="children" class="w-full border-gray-300 rounded-xl mt-1">
                        @for($i=0; $i<=4; $i++)
                            <option value="{{ $i }}">{{ $i }} trẻ em</option>
                        @endfor
                    </select>
                </div>
            </div>
        </section>

        <section class="border-t pt-8">
            <h3 class="text-xl font-semibold mb-6">Phương thức thanh toán</h3>
            <div class="grid grid-cols-1 gap-3">
                <button class="flex items-center justify-between p-5 border-2 border-rose-500 bg-rose-50 rounded-2xl">
                    <div class="flex items-center gap-4 text-left">
                        <i class="fa-solid fa-credit-card text-rose-500 text-xl"></i>
                        <div>
                            <p class="font-bold text-sm">Thanh toán ngay</p>
                            <p class="text-xs text-gray-500">Sử dụng Thẻ tín dụng/Ghi nợ hoặc Chuyển khoản</p>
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
                <h3 class="text-lg font-bold">Chi tiết giá</h3>
                <div class="flex justify-between text-sm text-gray-600">
                    <span class="underline">₫{{ number_format($roomType->base_price, 0, ',', '.') }} x {{ $days }} đêm</span>
                    <span>₫{{ number_format($subtotal, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-sm text-gray-600">
                    <span class="underline">Phí dịch vụ (5%)</span>
                    <span>₫{{ number_format($serviceFee, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-sm text-gray-600">
                    <span class="underline">Thuế VAT (8%)</span>
                    <span>₫{{ number_format($tax, 0, ',', '.') }}</span>
                </div>
            </div>

            <div class="pt-6 border-t flex justify-between items-center">
                <span class="text-lg font-extrabold text-gray-900">Tổng cộng</span>
                <span class="text-2xl font-black text-rose-500">₫{{ number_format($total, 0, ',', '.') }}</span>
            </div>

            <section class="border-t pt-8 space-y-4">
                <h3 class="text-xl font-semibold">Thông tin khách hàng</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase">Họ và tên</label>
                        <input type="text" wire:model="customer_name" class="w-full border-gray-300 rounded-xl mt-1 focus:ring-rose-500">
                        @error('customer_name') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase">Số điện thoại</label>
                        <input type="text" wire:model="customer_phone" class="w-full border-gray-300 rounded-xl mt-1 focus:ring-rose-500">
                        @error('customer_phone') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-gray-500 uppercase">Email nhận thông báo</label>
                        <input type="email" wire:model="customer_email" class="w-full border-gray-300 rounded-xl mt-1 focus:ring-rose-500">
                        @error('customer_email') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-gray-500 uppercase">Ghi chú thêm</label>
                        <textarea wire:model="note" rows="3" class="w-full border-gray-300 rounded-xl mt-1 focus:ring-rose-500" placeholder="Yêu cầu đặc biệt (ví dụ: tầng cao, phòng không hút thuốc...)"></textarea>
                    </div>
                </div>
            </section>

            <button wire:click="confirmBooking" wire:loading.attr="disabled"
                class="w-full py-4 bg-rose-500 text-white font-black rounded-2xl hover:bg-rose-600 transition-all text-lg shadow-lg flex justify-center items-center gap-2">
                <span wire:loading wire:target="confirmBooking"><i class="fa-solid fa-spinner fa-spin"></i></span>
                Hoàn tất đặt phòng
            </button>
        </div>
    </div>
</div>
