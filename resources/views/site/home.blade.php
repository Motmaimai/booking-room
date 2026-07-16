<x-app-layout>

    @push('meta_seo')
        <title>CheckinNao - Đặt Phòng Khách Sạn & Khám Phá Địa Điểm Check-in Đẹp</title>
        <meta name="description" content="CheckinNao: Nền tảng đặt phòng khách sạn, homestay giá tốt và bản đồ du lịch khám phá các tọa độ check-in, sống ảo cực hot tại Việt Nam. Trải nghiệm ngay!">
        <meta name="keywords" content="CheckinNao, đặt phòng khách sạn, đặt homestay, địa điểm checkin, bản đồ du lịch, kinh nghiệm du lịch, check in Việt Nam, homestay giá rẻ">

        <!-- Open Graph / Facebook -->
        <meta property="og:type" content="website">
        <meta property="og:title" content="CheckinNao - Đặt Phòng Khách Sạn & Khám Phá Địa Điểm Check-in Đẹp">
        <meta property="og:description" content="Tìm phòng khách sạn, homestay giá tốt và bỏ túi hàng trăm tọa độ check-in sống ảo siêu đẹp cùng cộng đồng xê dịch tại CheckinNao.">
        <meta property="og:image" content="{{ asset('og-image.png') }}">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="og:site_name" content="CheckinNao">

        <!-- Twitter -->
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="CheckinNao - Đặt Phòng Khách Sạn & Khám Phá Địa Điểm Check-in Đẹp">
        <meta name="twitter:description" content="Nền tảng đặt phòng giá tốt và khám phá hàng ngàn địa điểm check-in lý tưởng.">

        <!-- Canonical -->
        <link rel="canonical" href="{{ url()->current() }}">

        <script type="application/ld+json">
        {
            "@@context": "https://schema.org",
            "@@type": "WebSite",
            "name": "CheckinNao",
            "url": "{{ url('/') }}",
            "potentialAction": {
                "@@type": "SearchAction",
                "target": "{{ url('/') }}/search?q={search_term_string}",
                "query-input": "required name=search_term_string"
            }
        }
        </script>
        <script type="application/ld+json">
        {
            "@@context": "https://schema.org",
            "@@type": "Organization",
            "name": "CheckinNao",
            "url": "{{ url('/') }}",
            "logo": "{{ asset('logo.png') }}",
            "description": "Nền tảng đặt phòng khách sạn và khám phá địa điểm du lịch, check-in sống ảo tại Việt Nam."
        }
        </script>
    @endpush

    <div class="px-4 py-8 max-w-7xl mx-auto">
        <!-- TIÊU ĐỀ CHÍNH SÁNG SỦA, TINH TẾ -->
        <div class="mb-6 space-y-2 flex flex-col md:flex-row md:items-end md:justify-between border-b border-slate-200/60 pb-5">
            <div>
                <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-rose-50 border border-rose-100 text-rose-600 text-xs font-semibold mb-2">
                    <span class="flex h-2 w-2 relative">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-rose-500"></span>
                    </span>
                    {{ __('5f5de211-d59a-40c9-9f7c-66910aa24dcc') }}
                </div>
                <h1 class="text-2xl md:text-4xl font-black tracking-tight uppercase italic text-slate-950 leading-tight md:leading-snug text-center md:text-left">
                    <span class="block">
                        {{ __('f3bb45ab-f516-42ac-8037-11243f76628d') }} <span class="text-transparent bg-clip-text bg-gradient-to-r from-rose-500 to-pink-600">{{ __('8b3b619d-2f50-4817-a62c-ae1099063416') }}</span>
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
                            <span x-text="onlineCount.toLocaleString('en-US')">1,204</span> {{ __('629473ed-37eb-4714-bd15-fc0cb6795086') }}
                        </span>
                        {{ __('2cb91417-b580-44ea-a2fb-fda296a5d8d0') }}
                    </p>
                </div>
            </div>
        </div>
        <div class="space-y-10">

            @if(auth()->check() && auth()->user()->hasRole('hotel_owner'))
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                    <div class="lg:col-span-4 space-y-6">
                        <livewire:hotel.today-stats />

                        <livewire:hotel.pending-orders />
                    </div>

                    <div class="lg:col-span-8 space-y-4">
                        <div class="space-y-1.5 bg-white border border-slate-200/80 rounded-2xl p-4 shadow-sm">
                            <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2">
                                <span class="text-rose-500">🏨</span> {{ __('1e00a596-7143-4731-a603-d0c0d58fb8c2') }}
                            </h2>
                            <p class="text-xs text-slate-400 leading-relaxed">
                                {{ __('0b28ca80-3f0d-432b-b540-c4e445adeb00') }}
                            </p>
                        </div>

                        <livewire:hotel.room-occupancy />
                    </div>

                </div>

            @else
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">

                    <div class="lg:col-span-4 flex flex-col justify-between space-y-6">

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
                                        <span class="text-xs font-medium text-slate-400">{{ __('ecd0c523-33b8-4076-8922-a85da59c1125') }}</span>
                                    </a>

                                    <div class="flex items-center justify-between pt-0.5 flex-wrap gap-2">
                                        <div class="flex items-center gap-3">
                                            <a href="{{ route('user.places.create') }}" class="flex items-center gap-1 text-[11px] font-bold text-slate-500 hover:text-rose-600 transition-colors">
                                                <span>🖼️</span> {{ __('17e4ebad-96df-4b6d-bf3c-d1e95cac4f48') }}
                                            </a>
                                            <a href="{{ route('user.places.create') }}" class="flex items-center gap-1 text-[11px] font-bold text-slate-500 hover:text-rose-600 transition-colors">
                                                <span>📍</span> {{ __('3d8e099f-4690-483d-bed3-6c7a23fe6b9a') }}
                                            </a>
                                        </div>

                                        <a href="{{ route('user.places.create') }}" class="px-3 py-1 bg-rose-500 hover:bg-rose-600 text-white text-xs font-bold rounded-lg shadow-sm transition-all transform active:scale-95">
                                            {{ __('153c6ec9-ae50-4807-81ed-e1a0ac9d04dc') }} 🚀
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="w-full bg-white border border-slate-200/80 rounded-2xl p-1 shadow-sm overflow-hidden flex-1 flex flex-col">
                            <div class="p-3 bg-gradient-to-r from-rose-50 to-pink-50 text-rose-700 font-bold text-xs uppercase tracking-wider rounded-t-xl flex items-center gap-1.5 flex-shrink-0">
                                🔥 {{ __('34f70454-82e7-43ea-b724-e4eef44a64b1') }}
                            </div>
                            <div class="p-2 flex-1 overflow-hidden">
                                <livewire:top-trending-hero />
                            </div>
                        </div>

                    </div>

                    <div class="lg:col-span-8 flex flex-col justify-between overflow-hidden">

                        <div class="space-y-1.5 mb-4 bg-white border border-slate-200/80 rounded-2xl p-4 shadow-sm">
                            <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2">
                                <span class="text-rose-500">📍</span> {{ __('52d8e211-9f19-49b6-b49d-2556949412cf') }}
                            </h2>
                            <p class="text-xs text-slate-400 leading-relaxed">
                                {{ __('e6561793-4143-42a7-953e-fb80f28e749e') }}
                            </p>
                        </div>

                        <div class="w-full flex-1 flex items-center justify-center relative z-0 min-h-[450px]">
                            <livewire:travel-map-progress />
                        </div>

                    </div>
                </div>
            @endif

        </div>

    </div>

    <livewire:new-places />
    <livewire:trending-places />

</x-app-layout>
