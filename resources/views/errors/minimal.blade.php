<!DOCTYPE html>
<html lang="vi">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>@yield('title') - CheckinNao</title>

        <!-- Sử dụng Tailwind CSS qua CDN để tối ưu giao diện và màu sắc nhanh chóng -->
        <script src="https://cdn.tailwindcss.com"></script>
        <script>
            tailwind.config = {
                theme: {
                    extend: {
                        colors: {
                            rose: {
                                50: '#fff1f2',
                                100: '#ffe4e6',
                                500: '#f43f5e',
                                600: '#e11d48',
                                700: '#be123c',
                            }
                        }
                    }
                }
            }
        </script>

        <style>
            body {
                font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif;
            }
            /* Hiệu ứng máy bay bay nhẹ nhàng */
            @keyframes float {
                0%, 100% { transform: translateY(0) rotate(0deg); }
                50% { transform: translateY(-10px) rotate(3deg); }
            }
            .animate-float {
                animation: float 4s ease-in-out infinite;
            }
        </style>
    </head>
    <body class="antialiased bg-rose-50 text-gray-800 dark:bg-gray-900 dark:text-gray-100">

        <div class="relative flex flex-col items-center justify-center min-h-screen px-4 py-12 sm:px-6 lg:px-8">

            <div class="max-w-md w-full text-center space-y-8">

                <!-- Khu vực Icon Check-in & Máy bay (Biểu tượng du lịch) -->
                <div class="relative flex justify-center items-center">
                    <!-- Icon định vị lớn làm nền phía sau -->
                    <div class="text-rose-100 dark:text-gray-800 absolute transform -translate-y-4">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-44 w-44" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/>
                        </svg>
                    </div>

                    <!-- Icon Mã lỗi bự chảng ở giữa (ví dụ: 404, 500) -->
                    <h1 class="text-9xl font-black text-rose-500 tracking-tight relative z-10 select-none">
                        @yield('code')
                    </h1>

                    <!-- Icon máy bay giấy đang bay lạc -->
                    <div class="absolute right-8 top-0 text-rose-600 dark:text-rose-400 animate-float z-20">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 transform rotate-12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                        </svg>
                    </div>
                </div>

                <!-- Thông báo vui nhộn đúng chất CheckinNao -->
                <div class="space-y-3">
                    <h2 class="text-3xl font-extrabold text-gray-900 dark:text-white sm:text-4xl">
                        Ui da! Bạn đi lạc rồi... 🗺️
                    </h2>
                    <p class="text-base text-gray-600 dark:text-gray-400 max-w-sm mx-auto">
                        Tọa độ này không có địa điểm check-in nào cả. Đừng lo, bản đồ của <span class="font-bold text-rose-500">CheckinNao</span> luôn sẵn sàng đưa bạn trở lại hành trình!
                    </p>

                    <!-- Chi tiết lỗi ẩn bên dưới (dành cho dev khi cần coi qua) -->
                    <div class="inline-block text-xs uppercase tracking-widest text-rose-600 bg-rose-100 dark:bg-rose-950 dark:text-rose-300 px-3 py-1 rounded-full font-semibold mt-2">
                        @yield('message')
                    </div>
                </div>

                <!-- Nút kêu gọi hành động quay về trang chủ để tiếp tục checkin -->
                <div class="pt-4">
                    <a href="{{ url('/') }}" class="inline-flex items-center justify-center px-6 py-3 border border-transparent text-base font-medium rounded-full shadow-md text-white bg-rose-500 hover:bg-rose-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-rose-500 transition-all duration-200 transform hover:scale-105">
                        <!-- Icon La bàn -->
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364-6.364l-.707.707M6.343 17.657l-.707.707m12.728 0l-.707-.707M6.343 6.343l-.707-.707m12.728 6.364A9 9 0 115.636 5.636m12.728 12.728A9 9 0 015.636 5.636z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.121 9.879a3 3 0 11-4.242 4.242 3 3 0 014.242-4.242z" />
                        </svg>
                        Quay lại trang chủ Checkin thôi!
                    </a>
                </div>

            </div>

            <!-- Footer nhỏ xinh dưới chân trang lỗi -->
            <div class="absolute bottom-4 text-center w-full text-xs text-gray-400 dark:text-gray-600">
                &copy; {{ date('Y') }} CheckinNao. All rights reserved.
            </div>

        </div>

    </body>
</html>
