<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Booking') }}</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

        @vite(['resources/css/app.css', 'resources/js/app.js'])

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

            <footer class="border-t border-gray-200 bg-[#f7f7f7] mt-12 py-8">
                <div class="max-w-[1600px] mx-auto px-6 text-sm text-gray-600">
                    <p>© 2024 Booking Airbnb Clone - Nhất Dev</p>
                </div>
            </footer>
        </div>
    </body>
</html>
