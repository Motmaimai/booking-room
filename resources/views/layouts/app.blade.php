<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <!-- Cho trình duyệt cũ và hệ thống mặc định -->
        <link rel="shortcut icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">

        <!-- Cho trình duyệt hiện đại (Tối ưu kích thước) -->
        <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
        <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">

        <!-- Cho thiết bị Apple (iOS) -->
        <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">

        <!-- Cho Android / Web App Manifest -->
        <link rel="manifest" href="/site.webmanifest">

        @stack('meta_seo')

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @stack('scripts')

        <style>
            body { font-family: 'Inter', sans-serif; }
        </style>
    </head>
    <body class="antialiased text-[#222222]">
        <div class="min-h-screen bg-white">
            @include('layouts.navigation')

            <main>
                {{ $slot }}
            </main>

            <div x-data="{
                    show: false,
                    message: '',
                    type: 'success',
                    init() {
                        window.addEventListener('notify', event => {
                            // Hỗ trợ cả cấu trúc data của Livewire v2 và v3
                            const detail = event.detail[0] || event.detail;
                            this.message = detail.message;
                            this.type = detail.type || 'success';
                            this.show = true;

                            // Tự động ẩn sau 4 giây
                            setTimeout(() => { this.show = false; }, 4000);
                        });
                    }
                }"
                x-show="show"
                x-transition:enter="transition ease-out duration-300 transform"
                x-transition:enter-start="opacity-0 translate-y-2 sm:translate-y-0 sm:translate-x-4"
                x-transition:enter-end="opacity-100 translate-y-0 sm:translate-x-0"
                x-transition:leave="transition ease-in duration-200"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="fixed bottom-5 right-5 z-50 max-w-sm w-full font-sans pointer-events-auto overflow-hidden rounded-2xl border backdrop-blur-xl shadow-2xl p-4 flex items-center gap-3 transition-all"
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

                <div class="flex-1">
                    <p class="text-xs font-black uppercase tracking-wider opacity-60 mb-0.5"
                    :class="{ 'text-rose-400': type === 'error', 'text-emerald-400': type === 'success' }">
                        {{ __('f807ada9-fbf2-4503-9076-607105ee82a1') }}
                    </p>
                    <p class="text-sm font-semibold leading-snug" x-text="message"></p>
                </div>

                <button @click="show = false" class="text-slate-400 hover:text-white transition-colors text-xs p-1">
                    ✕
                </button>
            </div>

            @include('layouts.footer')
        </div>
    </body>
    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-SK7WQX4SER"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());

        gtag('config', 'G-SK7WQX4SER');
    </script>
</html>
