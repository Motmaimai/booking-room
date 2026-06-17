<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-[#0b0f19]">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }} - Hành Trình Check-in Việt Nam</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,600,800&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
        @livewireScripts
    </head>
    <body class="font-sans antialiased h-full text-slate-200 overflow-hidden relative">

        <!-- [NEW] Floating Language Switcher for Auth Layout -->
        <div class="absolute top-4 right-4 z-50 sm:top-6 sm:right-6">
            @if(app()->getLocale() == 'en')
                <a href="{{ route('change-language', 'vi') }}"
                   class="flex items-center gap-2 px-3 py-1.5 rounded-xl border border-slate-700 bg-slate-900/60 text-slate-300 hover:bg-slate-800 hover:text-white transition-all duration-200 text-sm font-medium backdrop-blur-md shadow-lg shadow-black/20"
                   title="Chuyển sang Tiếng Việt">
                    <span class="text-base">🇻🇳</span>
                    <span class="tracking-wider">VI</span>
                </a>
            @else
                <a href="{{ route('change-language', 'en') }}"
                   class="flex items-center gap-2 px-3 py-1.5 rounded-xl border border-slate-700 bg-slate-900/60 text-slate-300 hover:bg-slate-800 hover:text-white transition-all duration-200 text-sm font-medium backdrop-blur-md shadow-lg shadow-black/20"
                   title="Switch to English">
                    <span class="text-base">🇬🇧</span>
                    <span class="tracking-wider">EN</span>
                </a>
            @endif
        </div>

        {{ $slot }}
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
