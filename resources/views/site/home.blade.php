<x-app-layout>

    @push('meta_seo')
        <title>CheckinNao - Nền Tảng Đặt Phòng & Khám Phá Địa Điểm Check-in Du Lịch</title>

        <meta name="description" content="Checkinnao giúp bạn tìm kiếm, đặt phòng khách sạn, homestay giá tốt và khám phá những địa điểm check-in du lịch, sống ảo cực hot từ cộng đồng xê dịch.">

        <meta name="keywords" content="checkinnao, đặt phòng khách sạn, đặt homestay giá rẻ, địa điểm checkin, bản đồ du lịch, kinh nghiệm du lịch, check in việt nam">

        <meta property="og:type" content="website">
        <meta property="og:title" content="CheckinNao - Nền Tảng Đặt Phòng & Khám Phá Địa Điểm Check-in Du Lịch">
        <meta property="og:description" content="Tìm phòng khách sạn, homestay ưng ý và bỏ túi hàng trăm tọa độ check-in sống ảo siêu đẹp cùng CheckinNao.">
        <meta property="og:image" content="{{ asset('images/home-banner.jpg') }}">
        <meta property="og:url" content="{{ request()->url() }}">
        <meta property="og:site_name" content="CheckinNao">

        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="CheckinNao - Nền Tảng Đặt Phòng & Khám Phá Địa Điểm Check-in Du Lịch">
        <meta name="twitter:description" content="Tìm phòng khách sạn giá tốt và khám phá các địa điểm check-in hot nhất ngay hôm nay.">
        <meta name="twitter:image" content="{{ asset('images/home-banner.jpg') }}">
    @endpush

    <!-- MAIN CONTAINER: Nền sáng nhạt, đổ gradient dải mờ hồng Rose nhận diện thương hiệu -->
    <div class="relative min-h-screen font-sans text-slate-800 pt-6 pb-12 overflow-hidden">

        <!-- Background Effects -->
        <div class="absolute inset-0 overflow-hidden opacity-40 pointer-events-none">
            <div class="absolute top-[-10%] left-[-5%] w-[40%] h-[40%] bg-rose-200/50 rounded-full blur-[120px]"></div>
            <div class="absolute top-[30%] right-[-10%] w-[50%] h-[50%] bg-pink-100/60 rounded-full blur-[140px]"></div>
            <div class="absolute inset-0 bg-[linear-gradient(to_right,#00000003_1px,transparent_1px),linear-gradient(to_bottom,#00000003_1px,transparent_1px)] bg-[size:32px_32px]"></div>
        </div>

        <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 w-full">

            <!-- TIÊU ĐỀ CHÍNH SÁNG SỦA, TINH TẾ -->
            <div class="mb-6 space-y-2 flex flex-col md:flex-row md:items-end md:justify-between border-b border-slate-200/60 pb-5">
                <div>
                    <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-rose-50 border border-rose-100 text-rose-600 text-xs font-semibold mb-2">
                        <span class="flex h-2 w-2 relative">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-rose-500"></span>
                        </span>
                        Mạng xã hội xu hướng lữ hành Việt Nam
                    </div>
                    <h1 class="text-2xl md:text-4xl font-black tracking-tight uppercase italic text-slate-950 leading-tight md:leading-snug text-center md:text-left">
                        <span class="block">
                            Ghi dấu <span class="text-transparent bg-clip-text bg-gradient-to-r from-rose-500 to-pink-600">Hành trình Chinh Phục</span>
                        </span>
                    </h1>
                </div>
                <div class="text-xs text-slate-500 font-medium pt-2 md:pt-0">
                    <div x-data="{
                            onlineCount: 1204,
                            init() {
                                // Cứ mỗi 4 đến 7 giây sẽ tự động cập nhật số một lần
                                setInterval(() => {
                                    // Tạo một biến ngẫu nhiên tăng hoặc giảm từ -3 đến +4 đơn vị
                                    let change = Math.floor(Math.random() * 8) - 3;
                                    this.onlineCount += change;

                                    // Giữ con số ổn định trong khoảng đẹp (ví dụ: 1150 đến 1280)
                                    if (this.onlineCount < 999) this.onlineCount = 999;
                                    if (this.onlineCount > 1999) this.onlineCount = 1999;
                                }, Math.floor(Math.random() * 3000) + 4000);
                            }
                        }"
                        class="inline-flex items-center gap-2.5 px-4 py-2 bg-emerald-500/10 border border-emerald-500/20 rounded-full backdrop-blur-md select-none">

                        <!-- Chấm tròn LED nhấp nháy real-time -->
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                        </span>

                        <!-- Nội dung hiển thị tự động cập nhật số -->
                        <p class="text-xs md:text-sm text-emerald-700 font-medium tracking-wide">
                            <span class="font-bold text-emerald-600">
                                <!-- Hàm .toLocaleString() để tự động thêm dấu phẩy hàng nghìn (1,204) -->
                                <span x-text="onlineCount.toLocaleString('en-US')">1,204</span> phượt thủ
                            </span>
                            đang online chia sẻ tọa độ
                        </p>
                    </div>
                </div>
            </div>

            <!-- BENTO GRID SYSTEM: Ép chiều cao các cột bằng nhau trên giao diện Desktop thông qua items-stretch -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">

                <!-- =============== CỘT TRÁI (4 CỘT): ĐĂNG BÀI & KHÁM PHÁ NHIỀU NHẤT =============== -->
                <!-- Sử dụng flex flex-col h-full để ép các phần tử con tự chia đều không gian -->
                <div class="lg:col-span-4 flex flex-col justify-between space-y-6">

                    <!-- BOX 1: Hộp đăng bài chia sẻ nhanh -->
                    <div class="w-full bg-white border border-slate-200/80 rounded-2xl p-4 shadow-sm transition-all duration-300 hover:border-rose-300 flex-shrink-0">
                        <div class="flex items-start gap-3">
                            <div class="w-9 h-9 rounded-full bg-rose-100 flex items-center justify-center font-bold text-rose-600 flex-shrink-0 overflow-hidden border border-rose-200">
                                @if (auth()->check())
                                    <img src="{{ Auth::user()->avatar_url }}" class="w-full h-full object-cover">
                                @else
                                    <span class="text-sm">📸</span>
                                @endif
                            </div>

                            <div class="flex-1 space-y-3">
                                <a href="{{ route('user.places.create') }}" class="block w-full bg-slate-50 border border-slate-200 hover:border-slate-300 rounded-xl px-3.5 py-2 text-left transition-colors cursor-pointer">
                                    <span class="text-xs font-medium text-slate-400">Bạn vừa khám phá vùng đất mới nào?...</span>
                                </a>

                                <div class="flex items-center justify-between pt-0.5 flex-wrap gap-2">
                                    <div class="flex items-center gap-3">
                                        <a href="{{ route('user.places.create') }}" class="flex items-center gap-1 text-[11px] font-bold text-slate-500 hover:text-rose-600 transition-colors">
                                            <span>🖼️</span> Ảnh/Video
                                        </a>
                                        <a href="{{ route('user.places.create') }}" class="flex items-center gap-1 text-[11px] font-bold text-slate-500 hover:text-rose-600 transition-colors">
                                            <span>📍</span> Vị trí
                                        </a>
                                    </div>

                                    <a href="{{ route('user.places.create') }}" class="px-3 py-1 bg-rose-500 hover:bg-rose-600 text-white text-xs font-bold rounded-lg shadow-sm transition-all transform active:scale-95">
                                        Đăng bài 🚀
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- BOX 2: Khám phá nhiều nhất (Dãn cách chiều cao linh hoạt để vừa vặn với Cột Phải) -->
                    <div class="w-full bg-white border border-slate-200/80 rounded-2xl p-1 shadow-sm overflow-hidden flex-1 flex flex-col">
                        <div class="p-3 bg-gradient-to-r from-rose-50 to-pink-50 text-rose-700 font-bold text-xs uppercase tracking-wider rounded-t-xl flex items-center gap-1.5 flex-shrink-0">
                            🔥 Khám phá nhiều nhất
                        </div>
                        <div class="p-2 flex-1 overflow-hidden">
                            <livewire:top-trending-hero />
                        </div>
                    </div>

                </div>

                <!-- =============== CỘT PHẢI (8 CỘT): TÂM ĐIỂM TIẾN TRÌNH & BẢN ĐỒ VIỆT NAM =============== -->
                <!-- Chiều cao của khối này sẽ làm chuẩn thước đo cho Cột Trái -->
                <div class="lg:col-span-8 flex flex-col justify-between overflow-hidden">

                    <div class="space-y-1.5 mb-4 bg-white border border-slate-200/80 rounded-2xl p-4 shadow-sm ">
                        <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2">
                            <span class="text-rose-500">📍</span> Tiến Trình Hoạt Động & Bản Đồ Tương Tác
                        </h2>
                        <p class="text-xs text-slate-400 leading-relaxed">
                            Xem tiến trình tích lũy danh hiệu cá nhân và chọn các tỉnh thành trên bản đồ để cập nhật dòng bản tin.
                        </p>
                    </div>

                    <!-- Nơi chứa component bản đồ xử lý dữ liệu lớn -->
                    <div class="w-full flex-1 flex items-center justify-center relative z-0 min-h-[450px]">
                        <livewire:travel-map-progress />
                    </div>

                </div>

            </div>

        </div>

    </div>

    <livewire:new-places />

    <livewire:trending-places />
</x-app-layout>
