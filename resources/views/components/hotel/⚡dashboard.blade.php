<?php

use Livewire\Component;
use App\Models\Hotel;
use App\Models\Booking;
use Illuminate\Support\Facades\Auth;

new class extends Component {
    public function with(): array
    {
        $userId = Auth::id();

        // Lấy thông tin khách sạn của chủ sở hữu
        $hotel = Hotel::where('owner_id', $userId)->with(['roomTypes', 'reviews'])->first();

        if (!$hotel) {
            return ['hotel' => null];
        }

        // Thống kê Booking
        $bookings = Booking::where('hotel_id', $hotel->id)->latest();

        return [
            'hotel' => $hotel,
            'stats' => [
                'total_revenue' => $bookings->clone()->where('status', 'completed')->sum('total_price'),
                'pending_bookings' => $bookings->clone()->where('status', 'pending')->count(),
                'total_bookings' => $bookings->clone()->count(),
                'avg_rating' => $hotel->average_rating,
            ],
            'recentBookings' => $bookings->clone()->take(5)->get(),
        ];
    }
}; ?>

<div class="min-h-screen bg-[#fdfdfd] pb-12">
    @if(!$hotel)
        <div class="max-w-7xl mx-auto px-8 pt-20 text-center">
            <div class="inline-flex items-center justify-center w-20 h-20 bg-amber-50 text-amber-500 rounded-3xl mb-6">
                <i class="fa-solid fa-hotel text-3xl"></i>
            </div>
            <h2 class="text-2xl font-black text-gray-900 uppercase">Bạn chưa đăng ký khách sạn</h2>
            <p class="text-gray-500 mt-2">Hãy bắt đầu kinh doanh bằng cách tạo hồ sơ khách sạn của bạn.</p>
            <a href="/hotels/create" class="inline-block mt-8 px-8 py-4 bg-gray-900 text-white rounded-2xl font-bold uppercase tracking-widest text-xs">Đăng ký ngay</a>
        </div>
    @else
        <div class="max-w-7xl mx-auto px-4 md:px-8 pt-10">
            {{-- Header --}}
            <div class="flex flex-col md:flex-row justify-between items-start mb-10 gap-6">
                <div>
                    <h1 class="text-3xl font-black text-gray-900 tracking-tighter uppercase leading-none">
                        Quản trị Khách sạn
                    </h1>
                    <div class="flex items-center gap-3 mt-3">
                        <span class="px-3 py-1 bg-emerald-50 text-emerald-600 text-[10px] font-black uppercase rounded-lg">
                            {{ $hotel->name }}
                        </span>
                        <span class="text-gray-400 text-xs font-bold uppercase tracking-widest italic">
                            ID: {{ substr($hotel->id, 0, 8) }}
                        </span>
                    </div>
                </div>
                <div class="flex gap-3">
                    <a href="{{ route('hotel.info') }}" class="px-6 py-3 bg-white border border-gray-100 text-gray-900 rounded-xl font-bold text-xs uppercase tracking-widest shadow-sm hover:bg-gray-50 transition-all">
                        Cài đặt phòng
                    </a>
                    <button class="px-6 py-3 bg-gray-900 text-white rounded-xl font-bold text-xs uppercase tracking-widest shadow-xl shadow-gray-200 hover:bg-black transition-all">
                        Xem báo cáo
                    </button>
                </div>
            </div>

            {{-- Bento Stats --}}
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-10">
                <div class="bg-white p-6 rounded-[2rem] border border-gray-100 shadow-sm transition-all hover:shadow-md">
                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-4">Doanh thu tháng</p>
                    <div class="flex items-end justify-between">
                        <span class="text-2xl font-black text-gray-900">VND {{ number_format($stats['total_revenue'], 0) }}</span>
                        <div class="text-emerald-500 text-xs font-bold">+12% <i class="fa-solid fa-arrow-trend-up"></i></div>
                    </div>
                </div>

                <div class="bg-white p-6 rounded-[2rem] border border-gray-100 shadow-sm transition-all hover:shadow-md">
                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-4">Đơn hàng mới</p>
                    <div class="flex items-end justify-between">
                        <span class="text-2xl font-black text-gray-900">{{ $stats['pending_bookings'] }}</span>
                        <span class="w-8 h-8 bg-rose-50 text-rose-500 rounded-lg flex items-center justify-center text-xs">
                            <i class="fa-solid fa-bell animate-swing"></i>
                        </span>
                    </div>
                </div>

                <div class="bg-white p-6 rounded-[2rem] border border-gray-100 shadow-sm transition-all hover:shadow-md">
                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-4">Tổng lượt đặt</p>
                    <div class="flex items-end justify-between">
                        <span class="text-2xl font-black text-gray-900">{{ $stats['total_bookings'] }}</span>
                        <i class="fa-solid fa-calendar-check text-gray-100 text-3xl"></i>
                    </div>
                </div>

                <div class="bg-white p-6 rounded-[2rem] border border-gray-100 shadow-sm transition-all hover:shadow-md">
                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-4">Đánh giá</p>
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
                        <h3 class="text-sm font-black text-gray-900 uppercase tracking-[0.2em]">Danh sách đặt phòng gần đây</h3>
                        <a href="{{ route('hotel.booking.manager') }}" class="text-[10px] font-black text-rose-500 uppercase tracking-widest">Tất cả đơn</a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-gray-50/50">
                                    <th class="px-8 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest">Khách hàng</th>
                                    <th class="px-8 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest">Mã/Ngày</th>
                                    <th class="px-8 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest">Trạng thái</th>
                                    <th class="px-8 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest text-right">Giá</th>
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
                                                {{ $booking->status }}
                                            </span>
                                        </td>
                                        <td class="px-8 py-5 text-right font-black text-gray-900 text-sm">
                                            VND {{ number_format($booking->total_price, 0) }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-8 py-20 text-center text-gray-400 font-bold text-xs uppercase tracking-widest">
                                            Chưa có đơn đặt phòng nào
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
                        <h4 class="text-xs font-black uppercase tracking-[0.3em] text-gray-400 mb-6 italic">Thông tin cơ sở</h4>

                        <div class="space-y-6 relative z-10">
                            <div>
                                <p class="text-[9px] font-black text-gray-500 uppercase tracking-[0.2em] mb-1">Địa chỉ</p>
                                <p class="text-sm font-bold leading-relaxed text-gray-200">
                                    {{ $hotel->address }}, {{ $hotel->district }}, {{ $hotel->city }}
                                </p>
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <p class="text-[9px] font-black text-gray-500 uppercase tracking-[0.2em] mb-1">Giờ Check-in</p>
                                    <p class="text-sm font-black text-white italic">{{ $hotel->checkin_time }}</p>
                                </div>
                                <div>
                                    <p class="text-[9px] font-black text-gray-500 uppercase tracking-[0.2em] mb-1">Giờ Check-out</p>
                                    <p class="text-sm font-black text-white italic">{{ $hotel->checkout_time }}</p>
                                </div>
                            </div>
                            <div class="pt-6 border-t border-white/10">
                                <p class="text-[9px] font-black text-gray-500 uppercase tracking-[0.2em] mb-3">Loại phòng đang có</p>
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
                            <span class="text-[10px] font-black uppercase tracking-widest text-amber-700">Mẹo vận hành</span>
                        </div>
                        <p class="text-xs font-medium text-amber-800 leading-relaxed italic">
                            "Phản hồi các review mới trong vòng 24h sẽ giúp điểm Star Rating của khách sạn tăng đáng kể bro!"
                        </p>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
