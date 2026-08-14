<x-app-layout>

    @push('meta_seo')
        <title>CheckinNao - Đặt Phòng Khách Sạn & Khám Phá Địa Điểm Check-in Đẹp</title>
        <meta name="description" content="CheckinNao: Nền tảng đặt phòng khách sạn, homestay giá tốt và bản đồ du lịch khám phá các tọa độ check-in, sống ảo cực hot tại Việt Nam. Trải nghiệm ngay!">
        <meta name="keywords" content="CheckinNao, đặt phòng khách sạn, đặt homestay, địa điểm checkin, bản đồ du lịch, kinh nghiệm du lịch, check in Việt Nam, homestay giá rẻ">

        <meta property="og:type" content="website">
        <meta property="og:title" content="CheckinNao - Đặt Phòng Khách Sạn & Khám Phá Địa Điểm Check-in Đẹp">
        <meta property="og:description" content="Tìm phòng khách sạn, homestay giá tốt và bỏ túi hàng trăm tọa độ check-in sống ảo siêu đẹp cùng cộng đồng xê dịch tại CheckinNao.">
        <meta property="og:image" content="{{ asset('og-image.png') }}">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="og:site_name" content="CheckinNao">

        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="CheckinNao - Đặt Phòng Khách Sạn & Khám Phá Địa Điểm Check-in Đẹp">
        <meta name="twitter:description" content="Nền tảng đặt phòng giá tốt và khám phá hàng ngàn địa điểm check-in lý tưởng.">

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

    <div class="py-4 md:py-8 max-w-7xl mx-auto">
        <div class="mb-4 md:mb-6 space-y-3 flex flex-col md:flex-row md:items-end md:justify-between border-b border-slate-200/60 pb-4 md:pb-5">
            <div class="space-y-2">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-rose-50 border border-rose-100 text-rose-600 text-[11px] md:text-xs font-semibold shadow-2xs">
                    <span class="flex h-2 w-2 relative">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-rose-500"></span>
                    </span>
                    {{ __('5f5de211-d59a-40c9-9f7c-66910aa24dcc') }}
                </div>
                <h1 class="text-xl sm:text-2xl md:text-4xl font-black tracking-tight uppercase italic text-slate-950 leading-tight md:leading-snug text-left">
                    <span class="block">
                        {{ __('f3bb45ab-f516-42ac-8037-11243f76628d') }} <span class="text-transparent bg-clip-text bg-gradient-to-r from-rose-500 to-pink-600">{{ __('8b3b619d-2f50-4817-a62c-ae1099063416') }}</span>
                    </span>
                </h1>
            </div>

            <div class="w-full md:w-auto flex justify-start md:justify-end pt-1">
                <livewire:common.online-counter />
            </div>
        </div>

        <div class="space-y-6 md:space-y-10">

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

                    <div class="lg:col-span-4 flex flex-col justify-between space-y-4 md:space-y-6">

                        <livewire:common.weather-widget />

                        <div class="hidden w-full bg-white border border-slate-200/80 rounded-2xl p-1 shadow-sm overflow-hidden flex-1 lg:flex flex-col">
                            <div class="p-3 bg-gradient-to-r from-rose-50 to-pink-50 text-rose-700 font-bold text-xs uppercase tracking-wider rounded-t-xl flex items-center gap-1.5 flex-shrink-0">
                                🔥 {{ __('34f70454-82e7-43ea-b724-e4eef44a64b1') }}
                            </div>
                            <div class="p-2 flex-1 overflow-hidden">
                                <livewire:top-trending-hero />
                            </div>
                        </div>

                    </div>

                    <div class="hidden lg:col-span-8 lg:flex flex-col justify-between overflow-hidden">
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

    <div class="space-y-6 mt-2">
        <livewire:new-places />
        <livewire:trending-places />
    </div>

    <livewire:common.share-modal />

</x-app-layout>
