<x-app-layout>
    @push('meta_seo')
        <title>Đặt phòng thành công 🎉 | CheckinNao</title>

        <meta name="robots" content="noindex, nofollow, noarchive">

        <meta property="og:type" content="website">
        <meta property="og:title" content="Đặt phòng thành công tại CheckinNao">
        <meta property="og:description" content="Yêu cầu đặt phòng của bạn đã được hệ thống ghi nhận thành công. Chuẩn bị sẵn sàng cho chuyến hành trình khám phá tuyệt vời tiếp theo cùng CheckinNao!">
        <meta property="og:image" content="{{ asset('og-image.png') }}">
        <meta property="og:url" content="{{ request()->url() }}">
        <meta property="og:site_name" content="CheckinNao">

        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="Đặt phòng thành công 🎉 | CheckinNao">
    @endpush
    @php
        $hotel = $booking->hotel;
        $room = $booking->roomType;
        $hotelImage = $hotel?->images->sortByDesc('is_primary')->first();
        $nights = $booking->check_in_date && $booking->check_out_date ? $booking->check_in_date->diffInDays($booking->check_out_date) : null;
        $isPlatform = $booking->payment_method === 'platform';
        $statusTone = [
            'pending' => 'bg-amber-50 text-amber-700 ring-amber-200',
            'confirmed' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            'checked_in' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            'checked_out' => 'bg-teal-50 text-stamp-teal ring-teal-200',
            'cancelled' => 'bg-rose-50 text-rose-600 ring-rose-200',
        ][$booking->status] ?? 'bg-paper-100 text-ink/60 ring-paper-300';
        $address = collect([$hotel?->address, $hotel?->district, $hotel?->province?->name])->filter()->implode(', ');
        $mapUrl = $hotel && $hotel->lat && $hotel->lng
            ? 'https://www.google.com/maps/search/?api=1&query=' . $hotel->lat . ',' . $hotel->lng
            : ($address ? 'https://www.google.com/maps/search/?api=1&query=' . urlencode(($hotel?->name ? $hotel->name . ', ' : '') . $address) : null);
    @endphp

    <div class="ck-paper -mx-4 md:mx-0 -mt-4 min-h-screen px-4 md:px-6 lg:px-8 pt-8 md:pt-14 pb-16">
        <div class="mx-auto max-w-4xl">

            {{-- ============ LỜI CHÚC ============ --}}
            <header class="relative mb-8 text-center md:mb-10">
                <span class="ck-postmark mx-auto mb-5 flex h-24 w-24 border-emerald-500 bg-white/70 text-emerald-600 ck-motion-safe animate-[pulse_2s_ease-in-out_1]" aria-hidden="true">
                    <i class="fa-solid fa-check-double text-xl"></i>
                    <span class="mt-1 text-[8px] tracking-widest">Booked</span>
                    <span class="mt-0.5 text-[7px] tracking-widest">{{ $booking->created_at?->format('d.m.Y') }}</span>
                </span>
                <span class="ck-eyebrow justify-center">{{ __('dc459438-bd36-4aab-9d68-22fa2e327dd7') }}</span>
                <h1 class="ck-heading mt-2 text-[2.2rem] sm:text-5xl">{{ __('05b9f300-611a-4e66-9cd9-af3c517f83a1') }}</h1>
                <p class="mx-auto mt-3 max-w-xl text-sm leading-relaxed text-ink/60 md:text-base">
                    {{ __('9aa51c49-ae0b-4e9a-b2f0-3cf66fef755a', ['name' => $booking->customer_name]) }}
                    @if($booking->customer_email)
                        <br class="hidden sm:block">
                        {{ __('b3554b74-c820-4372-b627-059c1dd67115') }} <span class="font-semibold text-ink">{{ $booking->customer_email }}</span>.
                    @endif
                </p>
                <p class="mt-2 font-hand text-2xl text-rose-500 -rotate-1">{{ __('8d22ad8a-9bc4-4664-ab9d-8da01ea34738') }} ✈</p>
            </header>

            {{-- ============ THẺ LÊN ĐƯỜNG ============ --}}
            <article aria-labelledby="bs-pass-title" class="drop-shadow-[0_26px_40px_rgba(20,33,61,0.18)]">
                <div class="ck-ticket-v grid grid-cols-1 overflow-hidden rounded-[2rem] bg-white md:grid-cols-[1fr_15rem] max-md:[mask:none] max-md:[-webkit-mask:none]"
                    style="--ck-notch-x: calc(100% - 15rem)">

                    {{-- Thân vé --}}
                    <div class="min-w-0">
                        <div class="relative h-40 overflow-hidden bg-paper-100 md:h-48">
                            @if($hotelImage)
                                <x-common.responsive-image :path="$hotelImage->image" sizes="(min-width: 768px) 50vw, 100vw" class="h-full w-full object-cover" onerror="this.remove()" />
                            @else
                                <span class="absolute inset-0 flex items-center justify-center text-5xl text-ink/10" aria-hidden="true"><i class="fa-solid fa-hotel"></i></span>
                            @endif
                            <div class="absolute inset-0 bg-gradient-to-t from-ink/80 via-ink/20 to-transparent" aria-hidden="true"></div>
                            <div class="absolute inset-x-5 bottom-4 text-white md:inset-x-7">
                                <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-white/70">{{ __('e09d3358-6a84-40e6-883f-005d8b62a3af') }}</p>
                                <h2 id="bs-pass-title" class="truncate font-display text-2xl font-semibold md:text-3xl">{{ $hotel?->name ?? '—' }}</h2>
                                @if($address)
                                    <p class="truncate text-xs text-white/80"><i class="fa-solid fa-location-dot mr-1 text-rose-300" aria-hidden="true"></i>{{ $address }}</p>
                                @endif
                            </div>
                        </div>

                        <div class="space-y-5 px-5 py-6 md:px-7">
                            {{-- Nhận → trả phòng --}}
                            <div class="flex items-center gap-3">
                                <div class="min-w-0">
                                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-ink/40">{{ __('759a9401-765b-4097-bebe-a16a8e067f45') }}</p>
                                    <p class="font-display text-2xl font-semibold text-ink md:text-3xl">{{ $booking->check_in_date?->format('d/m') }}</p>
                                    <p class="text-xs text-ink/50">{{ \Illuminate\Support\Str::ucfirst($booking->check_in_date?->translatedFormat('l') ?? '') }}@if($hotel?->checkin_time) · {{ substr($hotel->checkin_time, 0, 5) }}@endif</p>
                                </div>
                                <div class="flex flex-1 flex-col items-center gap-1 text-rose-400" aria-hidden="true">
                                    <span class="flex w-full items-center gap-2">
                                        <span class="h-px flex-1 border-t-2 border-dashed border-paper-300"></span>
                                        <i class="fa-solid fa-plane text-sm"></i>
                                        <span class="h-px flex-1 border-t-2 border-dashed border-paper-300"></span>
                                    </span>
                                    @if($nights)
                                        <span class="text-[11px] font-bold text-ink/50">{{ $nights }} {{ __('bd55ba56-ad54-4373-81b5-ead79ff0b801') }}</span>
                                    @endif
                                </div>
                                <div class="min-w-0 text-right">
                                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-ink/40">{{ __('cb82f836-087f-4652-b7c4-fc8326e621be') }}</p>
                                    <p class="font-display text-2xl font-semibold text-ink md:text-3xl">{{ $booking->check_out_date?->format('d/m') }}</p>
                                    <p class="text-xs text-ink/50">{{ \Illuminate\Support\Str::ucfirst($booking->check_out_date?->translatedFormat('l') ?? '') }}@if($hotel?->checkout_time) · {{ substr($hotel->checkout_time, 0, 5) }}@endif</p>
                                </div>
                            </div>

                            <dl class="grid grid-cols-2 gap-x-4 gap-y-4 border-t border-dashed border-paper-300 pt-5 text-sm sm:grid-cols-3">
                                <div>
                                    <dt class="text-[10px] font-bold uppercase tracking-[0.18em] text-ink/40">{{ __('d0d7a100-1fbf-4556-96c2-07108b663377') }}</dt>
                                    <dd class="mt-0.5 truncate font-semibold text-ink">{{ $booking->customer_name }}</dd>
                                </div>
                                <div>
                                    <dt class="text-[10px] font-bold uppercase tracking-[0.18em] text-ink/40">{{ __('bed606f4-442b-4b60-8463-da578536869b') }}</dt>
                                    <dd class="mt-0.5 truncate font-semibold text-ink">{{ $room?->name ?? '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-[10px] font-bold uppercase tracking-[0.18em] text-ink/40">{{ __('6c7ec629-09cd-4b85-9d60-85810e2d3382') }}</dt>
                                    <dd class="mt-0.5 font-semibold text-ink">
                                        {{ $booking->adults }} {{ __('c5747c91-ce07-47e8-9fdb-729ec506b0b2') }}@if($booking->children), {{ $booking->children }} {{ __('8159a2a0-3960-4c63-87ad-5ab05309a5f1') }}@endif
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-[10px] font-bold uppercase tracking-[0.18em] text-ink/40">{{ __('b0129051-0f09-4493-acb8-751d3515dfaa') }}</dt>
                                    <dd class="mt-0.5 font-semibold text-ink">{{ $isPlatform ? __('52b49738-d7b9-41c0-b332-16553b4b78ff') : __('f5fc443c-5246-473d-9f87-b8880f301ad5') }}</dd>
                                </div>
                                <div>
                                    <dt class="text-[10px] font-bold uppercase tracking-[0.18em] text-ink/40">{{ __('9c1b1f59-614e-4bc8-8bde-04433ebd9cf0') }}</dt>
                                    <dd class="mt-1"><span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold ring-1 {{ $statusTone }}">{{ $booking->status_title }}</span></dd>
                                </div>
                                @if($booking->customer_phone)
                                    <div>
                                        <dt class="text-[10px] font-bold uppercase tracking-[0.18em] text-ink/40">{{ __('9499e4b2-6307-4487-8d04-672b96186023') }}</dt>
                                        <dd class="mt-0.5 font-semibold tabular-nums text-ink">{{ $booking->customer_phone }}</dd>
                                    </div>
                                @endif
                            </dl>

                            @if($booking->note)
                                <p class="rounded-xl bg-paper-50 px-4 py-3 font-hand text-xl leading-snug text-ink/70 ring-1 ring-paper-300">“{{ $booking->note }}”</p>
                            @endif
                        </div>
                    </div>

                    {{-- Cuống vé --}}
                    <div class="flex flex-col justify-between gap-5 border-t-2 border-dashed border-paper-300 bg-paper-50 px-5 py-6 md:border-l-2 md:border-t-0 md:px-6"
                        x-data="{ copied: false }">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-ink/40">{{ __('e242610a-d761-4c4f-a287-8232cb9a91a9') }}</p>
                            <div class="mt-1 flex items-center gap-2">
                                <p class="font-mono text-xl font-bold tracking-wider text-rose-600">{{ $booking->booking_code ?? '—' }}</p>
                                @if($booking->booking_code)
                                    <button type="button" aria-label="{{ __('ed221e95-ed7c-4b1e-a602-7bc60252cb84') }}"
                                        x-on:click="navigator.clipboard?.writeText(@js($booking->booking_code)).then(() => { copied = true; setTimeout(() => copied = false, 1500) }).catch(() => {})"
                                        class="ck-focus flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-white text-ink/50 ring-1 ring-paper-300 transition hover:bg-ink hover:text-white print:hidden">
                                        <i class="fa-regular text-xs" :class="copied ? 'fa-circle-check text-emerald-600' : 'fa-copy'" aria-hidden="true"></i>
                                    </button>
                                @endif
                            </div>
                            <p class="mt-1 text-[11px] text-ink/50" x-show="copied" x-transition role="status">{{ __('ac55adda-02e5-4be7-93ef-70f5cb3d6246') }}</p>
                        </div>

                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-ink/40">{{ __('d841ab04-ae6f-4b91-b708-601aaf8d0cda') }}</p>
                            <p class="font-display text-3xl font-semibold tabular-nums text-ink">₫{{ number_format($booking->total_price ?? 0, 0, ',', '.') }}</p>
                            <p class="mt-1 text-[11px] leading-relaxed text-ink/50">{{ $isPlatform ? __('a4843ef0-1674-4590-8852-8c5751966281') : __('2a2405ab-db3f-480e-9842-5f1659fd4a14') }}</p>
                        </div>

                        <span class="ck-barcode block h-12 w-full text-ink/70" aria-hidden="true"></span>
                    </div>
                </div>
            </article>

            {{-- ============ HÀNH ĐỘNG ============ --}}
            <nav aria-label="{{ __('64411426-8a5e-45d3-af2e-725a9b0e6a87') }}" class="mt-8 grid grid-cols-1 gap-3 sm:grid-cols-2 print:hidden">
                <a href="{{ route('user.my-bookings') }}"
                    class="ck-focus flex items-center justify-center gap-2 rounded-2xl bg-rose-500 px-5 py-4 text-sm font-bold text-white shadow-lg shadow-rose-500/25 transition hover:bg-rose-600">
                    <i class="fa-solid fa-ticket" aria-hidden="true"></i> {{ __('7f37ecdf-f0e1-4a66-a13c-1ebdc150a84a') }}
                </a>
                <a href="{{ route('home') }}"
                    class="ck-focus flex items-center justify-center gap-2 rounded-2xl bg-ink px-5 py-4 text-sm font-bold text-white transition hover:bg-ink/90">
                    <i class="fa-solid fa-house" aria-hidden="true"></i> {{ __('3c311e99-a4ba-4141-8de5-e965192b4e52') }}
                </a>
            </nav>
            <div class="mt-3 flex flex-wrap items-center justify-center gap-2 text-xs font-bold print:hidden">
                @if($mapUrl)
                    <a href="{{ $mapUrl }}" target="_blank" rel="noopener" class="ck-focus inline-flex items-center gap-1.5 rounded-full bg-white px-4 py-2 text-ink/70 shadow-sm ring-1 ring-paper-300 transition hover:text-rose-600">
                        <i class="fa-solid fa-route text-rose-500" aria-hidden="true"></i> {{ __('efd0b062-5151-403a-897e-6f8acc5679c7') }}
                    </a>
                @endif
                @if($hotel?->phone)
                    <a href="tel:{{ $hotel->phone }}" class="ck-focus inline-flex items-center gap-1.5 rounded-full bg-white px-4 py-2 text-ink/70 shadow-sm ring-1 ring-paper-300 transition hover:text-rose-600">
                        <i class="fa-solid fa-phone text-rose-500" aria-hidden="true"></i> {{ __('08dc907b-0cde-4af5-b504-1e646be0d935') }}
                    </a>
                @endif
                @if($hotel?->slug)
                    <a href="{{ route('hotel.detail', $hotel->slug) }}" class="ck-focus inline-flex items-center gap-1.5 rounded-full bg-white px-4 py-2 text-ink/70 shadow-sm ring-1 ring-paper-300 transition hover:text-rose-600">
                        <i class="fa-solid fa-hotel text-rose-500" aria-hidden="true"></i> {{ __('d11a6a68-ed9a-43c5-8338-411cb6fe843c') }}
                    </a>
                @endif
                <button type="button" onclick="window.print()" class="ck-focus inline-flex items-center gap-1.5 rounded-full bg-white px-4 py-2 text-ink/70 shadow-sm ring-1 ring-paper-300 transition hover:text-rose-600">
                    <i class="fa-solid fa-print text-rose-500" aria-hidden="true"></i> {{ __('eb96f890-05c7-4c8b-b5a2-0bb5deac059a') }}
                </button>
            </div>

            {{-- ============ GHI NHỚ TRƯỚC CHUYẾN ĐI ============ --}}
            <aside aria-labelledby="bs-tips-title" class="ck-tape relative mx-auto mt-12 max-w-2xl rotate-[0.5deg] bg-amber-100 px-6 pb-6 pt-8 shadow-[0_12px_24px_-16px_rgba(120,80,10,0.6)] md:px-8">
                <h2 id="bs-tips-title" class="font-hand text-3xl text-amber-900">{{ __('7d796808-d59c-46e6-bede-ec065a8424f0') }}</h2>
                <ul class="mt-3 space-y-2 text-sm text-amber-900/90">
                    <li class="flex gap-2"><i class="fa-solid fa-id-card mt-0.5 text-amber-700" aria-hidden="true"></i> {{ __('79957ab4-ecbc-4434-b193-550c145808ca') }}</li>
                    <li class="flex gap-2"><i class="fa-solid fa-clock mt-0.5 text-amber-700" aria-hidden="true"></i>
                        {{ __('9a9170fd-e756-4e24-95b7-9a2dc36ded06') }}@if($hotel?->checkin_time) <strong>{{ substr($hotel->checkin_time, 0, 5) }}</strong>@endif
                    </li>
                    <li class="flex gap-2"><i class="fa-solid fa-ticket mt-0.5 text-amber-700" aria-hidden="true"></i> {{ __('dfc8a273-22b4-4f92-996b-174cfee826a6') }}</li>
                    <li class="flex gap-2"><i class="fa-solid fa-camera-retro mt-0.5 text-amber-700" aria-hidden="true"></i> {{ __('2db476a1-64fb-4ba6-a731-0d97290bacf3') }}</li>
                </ul>
            </aside>

            <p class="mt-8 flex items-center justify-center gap-2 text-[11px] font-semibold text-ink/40">
                <i class="fa-solid fa-shield-halved" aria-hidden="true"></i> {{ __('d211bdbd-5d80-4c31-9a7c-2930757cf010') }}
            </p>
        </div>
    </div>
</x-app-layout>
