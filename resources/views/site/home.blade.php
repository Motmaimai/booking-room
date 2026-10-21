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
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Caveat:wght@600;700&family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&display=swap" rel="stylesheet">
    @endpush

    @php $isHotelOwner = auth()->check() && auth()->user()->hasRole('hotel_owner'); @endphp

    {{-- Nền giấy kraft phủ toàn bộ trang chủ --}}
    <div class="ck-paper -mx-4 md:mx-0 -mt-4 px-4 md:px-6 lg:px-8 pt-6 md:pt-10 pb-4">

        {{-- ============ 01 · KHỞI HÀNH (HERO) ============ --}}
        <section aria-labelledby="home-hero-title" class="max-w-7xl mx-auto">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">

                <div class="lg:col-span-7 space-y-5 md:space-y-7">
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="ck-eyebrow">01 — {{ __('8452436b-f02e-4e87-a51b-e6ca3ea95a0e') }}</span>
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-rose-200 bg-white/70 px-3 py-1 text-[11px] font-semibold text-rose-600">
                            <i class="fa-solid fa-passport text-[10px]" aria-hidden="true"></i>
                            {{ __('681a7f61-76c6-4705-bda2-55b266243904') }}
                        </span>
                    </div>

                    <h1 id="home-hero-title" class="ck-heading text-[2.4rem] sm:text-5xl lg:text-[4.1rem]">
                        {{ __('f3bb45ab-f516-42ac-8037-11243f76628d') }}
                        <span class="relative inline-block italic text-rose-500">
                            {{ __('8b3b619d-2f50-4817-a62c-ae1099063416') }}
                            {{-- nét bút gạch chân --}}
                            <svg class="absolute -bottom-2 left-0 w-full h-3 text-stamp-gold" viewBox="0 0 300 12" preserveAspectRatio="none" aria-hidden="true">
                                <path d="M2 9 C 60 2, 140 2, 298 7" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round"/>
                            </svg>
                        </span>
                    </h1>

                    <p class="max-w-xl text-sm md:text-base leading-relaxed text-ink/70">
                        {{ __('8293df65-f79d-4cdd-a9b5-2f4a8033aeba') }}
                    </p>

                    {{-- Thẻ lên đường: lối tắt tới các khu vực chính --}}
                    <div class="drop-shadow-[0_18px_30px_rgba(20,33,61,0.14)]">
                        <div class="ck-ticket bg-white rounded-3xl" style="--ck-notch: 78px">
                            <div class="flex items-center justify-between gap-3 sm:gap-4 px-5 md:px-7 pt-4 pb-3">
                                <div class="min-w-0">
                                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-ink/40">{{ __('85c50f9a-4d57-4113-89a6-538dcf111537') }}</p>
                                    <p class="font-display text-base sm:text-lg md:text-xl font-semibold text-ink truncate">{{ __('327b15e1-1692-4f73-bbe4-35c7c3acc880') }}</p>
                                </div>
                                <div class="flex flex-1 items-center gap-1.5 sm:gap-2 text-rose-500 min-w-[24px]" aria-hidden="true">
                                    <span class="hidden sm:block h-px flex-1 border-t-2 border-dashed border-paper-300"></span>
                                    <i class="fa-solid fa-plane text-sm"></i>
                                    <span class="hidden sm:block h-px flex-1 border-t-2 border-dashed border-paper-300"></span>
                                </div>
                                <div class="min-w-0 text-right">
                                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-ink/40">{{ __('5cff775a-d660-4c9e-a992-0d0d69f7969f') }}</p>
                                    <p class="font-display text-base sm:text-lg md:text-xl font-semibold text-ink truncate">{{ __('d4920848-cd9e-445b-bc6c-e706774dd1e5') }}</p>
                                </div>
                            </div>

                            <div class="ck-perforation mx-6" aria-hidden="true"></div>

                            <nav aria-label="{{ __('a0c19fb0-3df9-4d03-81ae-06f4713187b4') }}" class="grid grid-cols-1 sm:grid-cols-3 p-2 md:p-3 gap-1">
                                @foreach([
                                    ['route' => 'place.index', 'icon' => 'fa-camera-retro', 'tone' => 'bg-rose-50 text-rose-500', 'title' => 'ddf74543-5bf7-40f5-aa9b-c9098e84a871', 'desc' => 'b7b6dcbb-9819-4601-a1ac-1f02adf097fe'],
                                    ['route' => 'itinerary.index', 'icon' => 'fa-route', 'tone' => 'bg-teal-50 text-stamp-teal', 'title' => 'c36d7669-d1ca-484f-86c6-f622f1afc2d1', 'desc' => 'b73ee956-0910-4fb8-a17b-a69b6244e86d'],
                                    ['route' => 'hotel.index', 'icon' => 'fa-bed', 'tone' => 'bg-amber-50 text-amber-600', 'title' => '5801d3a8-dc45-40eb-a8a1-3aa18728e60d', 'desc' => '5edb2bf0-959f-4d42-996d-8ea165706596'],
                                ] as $gate)
                                    <a href="{{ route($gate['route']) }}" class="ck-focus group flex items-center gap-3 rounded-2xl px-3 py-3 transition-colors hover:bg-paper-100">
                                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $gate['tone'] }} transition-transform group-hover:-rotate-6">
                                            <i class="fa-solid {{ $gate['icon'] }}" aria-hidden="true"></i>
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block text-sm font-bold text-ink">{{ __($gate['title']) }}</span>
                                            <span class="block text-[11px] text-ink/50 truncate">{{ __($gate['desc']) }}</span>
                                        </span>
                                        <i class="fa-solid fa-arrow-right text-xs text-ink/30 transition-all group-hover:translate-x-0.5 group-hover:text-rose-500" aria-hidden="true"></i>
                                    </a>
                                @endforeach
                            </nav>
                        </div>
                    </div>

                    <livewire:common.online-counter />
                </div>

                {{-- Tường polaroid: địa điểm được ghé nhiều nhất --}}
                <div class="lg:col-span-5 relative">
                    <div class="absolute -top-3 right-2 z-30 ck-postmark h-20 w-20 border-rose-400 text-rose-500 bg-paper/80 backdrop-blur-sm" aria-hidden="true">
                        <span class="text-[8px] tracking-widest">Top</span>
                        <span class="font-display text-xl normal-case">10</span>
                        <span class="text-[7px] tracking-widest">Check-in</span>
                    </div>
                    <p class="font-hand text-2xl text-ink/70 mb-2 -rotate-2">
                        🔥 {{ __('34f70454-82e7-43ea-b724-e4eef44a64b1') }}
                    </p>
                    <livewire:top-trending-hero />
                </div>
            </div>
        </section>

        {{-- ============ 02 · HỘ CHIẾU / BẢNG ĐIỀU HÀNH ============ --}}
        <section aria-labelledby="home-passport-title" class="max-w-7xl mx-auto mt-14 md:mt-20">
            @if($isHotelOwner)
                <div class="mb-6 md:mb-8 max-w-2xl space-y-2">
                    <span class="ck-eyebrow">02 — {{ __('3b659393-6ad5-4beb-8b41-41a3b42cc71b') }}</span>
                    <h2 id="home-passport-title" class="ck-heading text-2xl md:text-4xl">{{ __('1e00a596-7143-4731-a603-d0c0d58fb8c2') }}</h2>
                    <p class="text-sm text-ink/60 leading-relaxed">{{ __('0b28ca80-3f0d-432b-b540-c4e445adeb00') }}</p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                    <div class="lg:col-span-4 space-y-6">
                        <livewire:hotel.today-stats />
                        <livewire:hotel.pending-orders />
                    </div>
                    <div class="lg:col-span-8">
                        <livewire:hotel.room-occupancy />
                    </div>
                </div>
            @else
                <div class="mb-6 md:mb-8 max-w-2xl space-y-2">
                    <span class="ck-eyebrow">02 — {{ __('65ef1b61-26aa-4f7a-a3f7-7c8f4b4b4d78') }}</span>
                    <h2 id="home-passport-title" class="ck-heading text-2xl md:text-4xl">{{ __('52d8e211-9f19-49b6-b49d-2556949412cf') }}</h2>
                    <p class="text-sm text-ink/60 leading-relaxed">{{ __('11313fc3-463e-4830-bdc9-f7820b0d00a0') }}</p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
                    <div class="lg:col-span-8 order-1">
                        <livewire:travel-map-progress />
                    </div>
                    <div class="lg:col-span-4 order-2 flex">
                        <livewire:common.weather-widget />
                    </div>
                </div>
            @endif
        </section>
    </div>

    {{-- ============ 03 · BƯU THIẾP & 04 · BỘ SƯU TẬP ============ --}}
    <div class="ck-paper -mx-4 md:mx-0 px-4 md:px-6 lg:px-8 pt-14 md:pt-20">
        <livewire:new-places />
    </div>

    <div class="-mx-4 md:mx-0 bg-white">
        <livewire:trending-places />
    </div>

    <livewire:common.share-modal />

</x-app-layout>
