<footer class="border-t border-gray-100 bg-[#f7f7f7] py-6">
    <div class="max-w-[1600px] mx-auto px-6 flex flex-col md:flex-row justify-between items-center gap-4 text-sm text-gray-500">

        <!-- Left: Brand & Copyright -->
        <div class="flex flex-col md:flex-row items-center gap-2 md:gap-4 text-center md:text-left">
            <h2 class="text-base font-bold text-rose-500 flex items-center gap-1.5">
                <span>📍</span> CheckIn Nào
            </h2>
            <span class="hidden md:inline text-gray-300">|</span>
            <span>© 2026 <strong>Checkin Nào</strong>. Design by Nhất Dev</span>
        </div>

        <!-- Center: Links (Gom gọn các link quan trọng lại) -->
        <div class="flex flex-wrap justify-center gap-x-6 gap-y-2 text-xs">
            <a href="{{ route('site.terms') }}" class="hover:text-rose-500 transition-colors">{{ __('940d6755-9790-428e-84aa-fdc0545857cf') }}</a>
            <a href="{{ route('site.privacy') }}" class="hover:text-rose-500 transition-colors">{{ __('7dac06e1-1383-4faa-a61a-8f8083e7f6f7') }}</a>
            <a href="{{ route('site.cookies') }}" class="hover:text-rose-500 transition-colors">{{ __('4f2dbb7e-57a7-41f9-9687-ab43a1455c2d') }}</a>
            <a href="mailto:vietnamcong.it@gmail.com" class="hover:text-rose-500 transition-colors">{{ __('c6735b59-b4ba-4317-a390-55796f452cf3') }}</a>
        </div>

        <!-- Right: Social Media Icons -->
        <div class="flex items-center space-x-3">
            <a href="#" class="w-8 h-8 rounded-full bg-white shadow-sm border border-gray-100 flex items-center justify-center text-gray-400 hover:border-rose-500 hover:text-rose-500 hover:shadow-md transition-all">
                <i class="fab fa-facebook-f text-xs"></i>
            </a>
            <a href="#" class="w-8 h-8 rounded-full bg-white shadow-sm border border-gray-100 flex items-center justify-center text-gray-400 hover:border-rose-500 hover:text-rose-500 hover:shadow-md transition-all">
                <i class="fab fa-instagram text-xs"></i>
            </a>
            <a href="#" class="w-8 h-8 rounded-full bg-white shadow-sm border border-gray-100 flex items-center justify-center text-gray-400 hover:border-rose-500 hover:text-rose-500 hover:shadow-md transition-all">
                <i class="fab fa-tiktok text-xs"></i>
            </a>
        </div>

    </div>
</footer>
