<x-app-layout>
    <div class="min-h-[80vh] flex items-center justify-center px-6 py-12">
        <div class="max-w-[600px] w-full bg-white p-12 rounded-[3rem] shadow-2xl shadow-gray-200/50 border border-gray-100 text-center animate-fade-in">

            {{-- Success Icon Animation --}}
            <div class="w-24 h-24 bg-green-50 text-green-500 rounded-[2rem] flex items-center justify-center mx-auto mb-8 text-4xl shadow-inner animate-bounce">
                <i class="fa-solid fa-check-double"></i>
            </div>

            <h1 class="text-4xl font-black text-gray-900 uppercase tracking-tighter mb-4">
                Đặt phòng thành công!
            </h1>

            <p class="text-gray-500 font-bold italic text-sm mb-10 leading-relaxed">
                Cảm ơn Nhất, yêu cầu đặt phòng của bạn đã được hệ thống ghi nhận. <br>
                Thông tin chi tiết đã được gửi đến email cá nhân.
            </p>

            {{-- Booking Summary Card --}}
            <div class="bg-gray-50 rounded-[2.5rem] p-8 mb-10 border border-gray-100 text-left">
                <div class="space-y-4">
                    <div class="flex justify-between items-center border-b border-dashed border-gray-200 pb-4">
                        <span class="text-[10px] font-black uppercase text-gray-400 tracking-widest">Mã đặt phòng</span>
                        <span class="text-sm font-black text-rose-500">#{{ $booking->booking_code ?? 'BK-'.rand(1000,9999) }}</span>
                    </div>

                    <div class="flex justify-between items-center border-b border-dashed border-gray-200 pb-4">
                        <span class="text-[10px] font-black uppercase text-gray-400 tracking-widest">Khách sạn</span>
                        <span class="text-sm font-bold text-gray-900">{{ $booking->hotel->name ?? 'Grand Hotel' }}</span>
                    </div>

                    <div class="flex justify-between items-center border-b border-dashed border-gray-200 pb-4">
                        <span class="text-[10px] font-black uppercase text-gray-400 tracking-widest">Loại phòng</span>
                        <span class="text-sm font-bold text-gray-900">{{ $booking->roomType->name ?? 'Standard Room' }}</span>
                    </div>

                    <div class="flex justify-between items-center">
                        <span class="text-[10px] font-black uppercase text-gray-400 tracking-widest">Tổng thanh toán</span>
                        <span class="text-lg font-black text-gray-900">₫{{ number_format($booking->total_price ?? 0, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>

            {{-- Action Buttons --}}
            <div class="grid grid-cols-1 gap-4">
                <a href="{{ route('home') }}"
                   class="py-5 bg-gray-900 text-white font-black uppercase tracking-[0.2em] rounded-2xl hover:bg-black transition-all shadow-xl shadow-gray-200 text-xs">
                    Quay về trang chủ
                </a>

                <a href="{{ route('user.my-bookings') }}"
                   class="py-5 bg-white text-gray-400 font-black uppercase tracking-[0.2em] rounded-2xl border-2 border-gray-50 hover:bg-gray-50 transition-all text-xs">
                    Xem lịch sử đặt phòng
                </a>
            </div>

            <p class="mt-8 text-[10px] text-gray-300 font-bold uppercase tracking-widest flex items-center justify-center gap-2">
                <i class="fa-solid fa-shield-halved"></i> Giao dịch bảo mật 100%
            </p>
        </div>
    </div>
</x-app-layout>
