<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <link rel="shortcut icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">

        <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
        <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">

        <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">

        <link rel="manifest" href="/site.webmanifest">

        @stack('meta_seo')

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
        <link href="https://fonts.googleapis.com/css2?family=Caveat:wght@600;700&family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @stack('scripts')

        <style>
            body { font-family: 'Inter', sans-serif; }
        </style>
    </head>
    <body class="bg-white text-ink antialiased">

        <div id="global-page-loader" class="ck-paper fixed inset-0 z-[9999] flex flex-col items-center justify-center gap-4 transition-opacity duration-300" role="status" aria-live="polite">
            <span class="ck-postmark h-24 w-24 border-rose-400 bg-white/70 text-rose-500 motion-safe:animate-pulse" aria-hidden="true">
                <i class="fa-solid fa-location-dot text-2xl"></i>
                <span class="mt-1 text-[8px] tracking-widest">Check-in</span>
            </span>
            <div class="flex flex-col items-center leading-none">
                <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-ink/50">{{ __('7866f2bb-c4c0-4e9f-97e2-0a4ec4426739') }}</span>
                <span class="mt-1 flex items-center font-display text-2xl font-semibold tracking-tight text-ink">
                    CheckIn <span class="ml-1 -rotate-3 rounded-md bg-rose-500 px-1.5 py-0.5 font-sans text-lg font-bold text-white">Nào!</span>
                </span>
            </div>
            <span class="sr-only">{{ __('9abdeef4-db2a-4445-be08-f18da556e4fe') }}</span>
        </div>

        <div class="min-h-screen">
            @include('layouts.navigation')

            <main id="main-content" tabindex="-1" class="px-4 focus:outline-none md:px-0">
                {{ $slot }}
            </main>

            <div x-data="{
                            show: false,
                            message: '',
                            type: 'success',
                            timer: null,
                            init() {
                                window.addEventListener('notify', event => {
                                    const detail = event.detail[0] || event.detail;
                                    this.message = detail.message;
                                    this.type = detail.type || 'success';
                                    this.show = true;

                                    clearTimeout(this.timer);
                                    this.timer = setTimeout(() => { this.show = false; }, 4000);
                                });
                            }
                        }"
                        x-show="show"
                        x-transition:enter="transition ease-out duration-300 transform"
                        x-transition:enter-start="opacity-0 -translate-y-3"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        x-transition:leave="transition ease-in duration-200"
                        x-transition:leave-start="opacity-100"
                        x-transition:leave-end="opacity-0"
                        role="status" aria-live="polite"
                        class="ck-ticket fixed left-4 right-4 top-4 z-[150] flex items-center gap-3 rounded-2xl bg-white py-3.5 pl-4 pr-3 shadow-2xl ring-1 ring-ink/10 sm:left-auto sm:right-5 sm:top-5 sm:w-96"
                        style="display: none; --ck-notch: 50%;">

                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl"
                    :class="{ 'bg-rose-50 text-rose-500': type === 'error', 'bg-emerald-50 text-emerald-600': type === 'success', 'bg-sky-50 text-sky-600': type !== 'error' && type !== 'success' }" aria-hidden="true">
                    <i class="fa-solid" :class="{ 'fa-circle-exclamation': type === 'error', 'fa-circle-check': type === 'success', 'fa-circle-info': type !== 'error' && type !== 'success' }"></i>
                </span>

                <span class="h-10 w-px shrink-0 border-l-2 border-dashed border-paper-300" aria-hidden="true"></span>

                <div class="min-w-0 flex-1">
                    <p class="text-[10px] font-bold uppercase tracking-[0.18em]"
                        :class="{ 'text-rose-500': type === 'error', 'text-emerald-600': type === 'success', 'text-sky-600': type !== 'error' && type !== 'success' }">
                        {{ __('f807ada9-fbf2-4503-9076-607105ee82a1') }}
                    </p>
                    <p class="break-words text-sm font-semibold leading-snug text-ink" x-text="message"></p>
                </div>

                <button type="button" x-on:click="show = false" aria-label="{{ __('d794d686-c98a-4c88-824d-da0d1ca5cb0f') }}"
                    class="ck-focus flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-ink/40 transition hover:bg-paper-100 hover:text-ink">
                    <i class="fa-solid fa-xmark text-xs" aria-hidden="true"></i>
                </button>
            </div>

            @include('layouts.footer')
        </div>

        @if(!(auth()->check() && auth()->user()->hasRole('hotel_owner')) && !request()->routeIs('user.places.create', 'user.itinerary.create', 'hotel.booking', 'hotel.booking.success'))
            <a href="{{ route('user.places.create') }}"
                class="ck-focus group fixed bottom-6 right-6 z-40 hidden items-center gap-2 rounded-full bg-rose-500 py-3 pl-4 pr-5 text-sm font-bold text-white shadow-xl shadow-rose-500/30 ring-4 ring-white/70 transition hover:-translate-y-0.5 hover:bg-rose-600 sm:flex">
                <span class="flex h-7 w-7 items-center justify-center rounded-full bg-white/20 transition-transform group-hover:rotate-12" aria-hidden="true">
                    <i class="fa-solid fa-camera-retro text-xs"></i>
                </span>
                {{ __('02f3cb2f-38e7-4400-ba58-e0c96dc17968') }}
            </a>
        @endif

    </body>
    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-SK7WQX4SER"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());

        gtag('config', 'G-SK7WQX4SER');
    </script>
    <script src="https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.page.js" defer></script>
    <script>
        window.OneSignalDeferred = window.OneSignalDeferred || [];
        OneSignalDeferred.push(async function(OneSignal) {
            await OneSignal.init({
            appId: "336353c6-8d96-4268-acd8-23c9fe4d7512",
            safari_web_id: "web.onesignal.auto.48c84a0b-cc60-468f-93c1-13b193c27b88",
            notifyButton: {
                enable: true,
            },
            });
        });
    </script>
    <script>
        window.OneSignalDeferred = window.OneSignalDeferred || [];
        window.OneSignalDeferred.push(async function(OneSignal) {
            if (OneSignal.User.PushSubscription.optedIn) {
                const playerId = await OneSignal.User.PushSubscription.id;

                if (playerId) {
                    const syncedPlayerId = localStorage.getItem('synced_onesignal_id');

                    if (syncedPlayerId !== playerId) {
                        fetch('/update-onesignal-id', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                            },
                            credentials: 'include',
                            body: JSON.stringify({ onesignal_id: playerId })
                        })
                        .then(res => res.json())
                        .then(data => {
                            if (data.success) {
                                localStorage.setItem('synced_onesignal_id', playerId);
                                console.log('Đồng bộ OneSignal ID thành công!');
                            }
                        })
                        .catch(err => console.error('Lỗi cập nhật OneSignal ID:', err));
                    }
                }
            }
        });
    </script>
</html>
