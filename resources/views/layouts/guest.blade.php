<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-[#0b0f19]">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }} - Hành Trình Check-in Việt Nam</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,600,800&display=swap" rel="stylesheet" />
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Caveat:wght@600;700&family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
        @livewireScripts
    </head>
    <body class="font-sans antialiased min-h-full text-slate-200 relative">

        <div class="absolute top-4 right-4 z-50 sm:top-6 sm:right-6">
            @if(app()->getLocale() == 'en')
                <a href="{{ route('change-language', 'vi') }}" lang="vi" title="Chuyển sang Tiếng Việt"
                   class="flex items-center gap-2 rounded-full bg-white/90 px-3 py-1.5 text-sm font-bold text-ink shadow-sm ring-1 ring-black/10 backdrop-blur-md transition hover:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500">
                    <span aria-hidden="true">🇻🇳</span> VI
                </a>
            @else
                <a href="{{ route('change-language', 'en') }}" lang="en" title="Switch to English"
                   class="flex items-center gap-2 rounded-full bg-white/90 px-3 py-1.5 text-sm font-bold text-ink shadow-sm ring-1 ring-black/10 backdrop-blur-md transition hover:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500">
                    <span aria-hidden="true">🇬🇧</span> EN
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
