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
    <body class="antialiased text-[#222222]">

        <div id="global-page-loader" class="fixed inset-0 z-[9999] flex flex-col items-center justify-center bg-white/95 dark:bg-zinc-950/95 backdrop-blur-md transition-opacity duration-300">
            <div class="flex items-center gap-3 animate-pulse">
                <div class="relative flex items-center justify-center w-12 h-12 rounded-full bg-rose-500/10 text-rose-500">
                    <div class="absolute inset-0 rounded-full bg-rose-500/20 animate-ping"></div>
                    <i class="fa-solid fa-location-dot text-xl relative z-10"></i>
                </div>

                <div class="flex flex-col leading-none">
                    <span class="text-[10px] lg:text-xs uppercase tracking-[0.1em] lg:tracking-[0.2em] text-slate-500 font-medium">
                        {{ __('7866f2bb-c4c0-4e9f-97e2-0a4ec4426739') }}
                    </span>
                    <div class="flex items-center text-lg lg:text-2xl tracking-tighter font-bold mt-1">
                        <span class="text-slate-800 dark:text-white">CheckIn</span>
                        <span class="ml-1 rounded-lg bg-rose-500 px-1.5 py-0.5 text-white shadow-sm">Nào!</span>
                    </div>
                </div>
            </div>
        </div>


        <div class="min-h-screen">
            @include('layouts.navigation')

            <main class="px-4 md:px-0">
                {{ $slot }}
            </main>

            <div x-data="{
                            show: false,
                            message: '',
                            type: 'success',
                            init() {
                                window.addEventListener('notify', event => {
                                    const detail = event.detail[0] || event.detail;
                                    this.message = detail.message;
                                    this.type = detail.type || 'success';
                                    this.show = true;

                                    setTimeout(() => { this.show = false; }, 4000);
                                });
                            }
                        }"
                        x-show="show"
                        x-transition:enter="transition ease-out duration-300 transform"
                        x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-2 sm:translate-x-4"
                        x-transition:enter-end="opacity-100 translate-y-0 sm:translate-x-0"
                        x-transition:leave="transition ease-in duration-200"
                        x-transition:leave-start="opacity-100"
                        x-transition:leave-end="opacity-0"
                        class="fixed top-5 left-4 right-4 sm:left-auto sm:right-5 sm:max-w-sm z-50 font-sans pointer-events-auto overflow-hidden rounded-2xl border backdrop-blur-xl shadow-2xl p-4 flex items-center gap-3 transition-all"
                        :class="{
                            'bg-rose-950 border-rose-500/30 text-rose-200': type === 'error',
                            'bg-emerald-950/80 border-emerald-500/30 text-emerald-200': type === 'success',
                            'bg-slate-900/80 border-slate-700 text-slate-200': type === 'info'
                        }"
                        style="display: none;">

                <div class="flex-shrink-0 text-xl">
                    <template x-if="type === 'error'"><span>🚫</span></template>
                    <template x-if="type === 'success'"><span>✅</span></template>
                    <template x-if="type === 'info'"><span>ℹ️</span></template>
                </div>

                <div class="flex-1 min-w-0">
                    <p class="text-xs font-black uppercase tracking-wider opacity-60 mb-0.5 truncate"
                    :class="{ 'text-rose-400': type === 'error', 'text-emerald-400': type === 'success' }">
                        {{ __('f807ada9-fbf2-4503-9076-607105ee82a1') }}
                    </p>
                    <p class="text-sm font-semibold leading-snug break-words" x-text="message"></p>
                </div>

                <button @click="show = false" class="text-slate-400 hover:text-white transition-colors text-xs p-1 shrink-0">
                    ✕
                </button>
            </div>

            @include('layouts.footer')
        </div>

        @if(!(auth()->check() && auth()->user()->hasRole('hotel_owner')) && !request()->routeIs('user.places.create', 'user.itinerary.create'))
            <div class="hidden sm:flex fixed bottom-8 left-1/2 -translate-x-1/2 sm:left-auto sm:right-24 sm:translate-x-0 z-50">
                <a href="{{ route('user.places.create') }}" class="group relative flex items-center justify-center gap-2.5 sm:gap-2 px-8 sm:px-6 py-5 sm:py-3.5 bg-gradient-to-r from-rose-500 to-pink-600 hover:from-rose-600 hover:to-pink-700 text-white font-semibold sm:font-medium text-lg sm:text-sm rounded-full shadow-2xl sm:shadow-xl shadow-rose-500/50 sm:shadow-rose-500/30 hover:scale-105 transition-all duration-300 animate-pulse-subtle">
                    <span class="absolute -inset-2 rounded-full bg-rose-500/30 animate-ping-slow"></span>
                    <i class="fa-solid fa-plus sm:fa-camera-retro text-xl sm:text-sm transition-transform group-hover:rotate-12"></i>
                    <span>Đăng bài <span class="hidden sm:inline">ngay</span></span>
                </a>
            </div>

            <style>
                @keyframes ping-slow {
                    75%, 100% { transform: scale(1.6); opacity: 0; }
                }
                .animate-ping-slow {
                    animation: ping-slow 2s cubic-bezier(0, 0, 0.2, 1) infinite;
                }

                @keyframes pulse-subtle {
                    0%, 100% { transform: scale(1); }
                    50% { transform: scale(1.03); }
                }
                .animate-pulse-subtle {
                    animation: pulse-subtle 2s ease-in-out infinite;
                }
            </style>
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
