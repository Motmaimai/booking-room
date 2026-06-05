<nav x-data="{ open: false }" class="bg-white border-b border-gray-100 sticky top-0 z-50">
    <div class="max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-16">
        <div class="flex justify-between h-16 lg:h-20">
            <!-- Logo -->
            <div class="flex items-center">
                <a href="/" class="group flex items-center gap-2 font-bold transition-all duration-300 hover:scale-105">
                    <div class="relative flex h-10 w-10 lg:h-12 lg:w-12 items-center justify-center rounded-full bg-rose-500 text-white shadow-lg group-hover:bg-rose-600">
                        <i class="fa-solid fa-location-dot text-xl lg:text-2xl "></i>
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-rose-400 opacity-75"></span>
                    </div>

                    <div class="flex flex-col leading-none">
                        <span class="text-[10px] lg:text-xs uppercase tracking-[0.1em] lg:tracking-[0.2em] text-slate-500">Du lịch</span>
                        <div class="flex items-center text-lg lg:text-2xl tracking-tighter">
                            <span class="text-slate-800">CheckIn</span>
                            <span class="ml-1 rounded-lg bg-rose-500 px-1.5 py-0.5 text-white shadow-sm transition-colors group-hover:bg-slate-900">Nào!</span>
                        </div>
                    </div>
                </a>
            </div>

            <!-- Search Component -->
            <livewire:common.header-search />

            <!-- Right Actions Area -->
            <div class="flex items-center gap-2 lg:gap-4">

                <!-- [NEW] Language Switcher for Desktop -->
                <div class="hidden sm:flex items-center">
                    @if(app()->getLocale() == 'en')
                        <a href="{{ route('change-language', 'vi') }}" class="flex items-center gap-2 px-3 py-1.5 rounded-full border border-gray-200 hover:bg-gray-50 transition text-sm font-medium text-gray-700 shadow-sm" title="Chuyển sang Tiếng Việt">
                            <span class="text-base">🇻🇳</span> <span class="hidden lg:inline">VI</span>
                        </a>
                    @else
                        <a href="{{ route('change-language', 'en') }}" class="flex items-center gap-2 px-3 py-1.5 rounded-full border border-gray-200 hover:bg-gray-50 transition text-sm font-medium text-gray-700 shadow-sm" title="Switch to English">
                            <span class="text-base">🇬🇧</span> <span class="hidden lg:inline">EN</span>
                        </a>
                    @endif
                </div>

                <!-- User Dropdown Menu (Desktop) -->
                <div class="hidden sm:flex sm:items-center">
                    <x-dropdown align="right" width="48">
                        <x-slot name="trigger">
                            <button class="flex items-center border border-gray-300 rounded-full p-2 gap-3 hover:shadow-md transition bg-white">
                                <i class="fa-solid fa-bars ml-1 text-gray-600"></i>
                                <div class="bg-gray-500 text-white rounded-full w-8 h-8 flex items-center justify-center overflow-hidden">
                                    @auth
                                        <img src="{{ auth()->user()->avatar_url }}" class="w-8 h-8 rounded-2xl object-cover shrink-0 shadow-sm">
                                    @else
                                        <i class="fa-solid fa-user text-sm"></i>
                                    @endauth
                                </div>
                            </button>
                        </x-slot>
                        <x-slot name="content">
                             @auth
                                <div class="px-4 py-2 text-xs text-gray-400">Chào, {{ Auth::user()->name }}</div>
                                <x-dropdown-link :href="route(Auth::user()->hasRole('hotel_owner') ? 'hotel.dashboard' : 'user.dashboard')">Bảng điều khiển</x-dropdown-link>
                                @if (Auth::user()->hasRole('user'))
                                <x-dropdown-link :href="route('user.my-bookings')">Booking</x-dropdown-link>
                                @endif
                                <x-dropdown-link :href="route('profile.edit')">Hồ sơ</x-dropdown-link>
                                <hr class="my-1">
                                <form method="POST" action="{{ route('logout') }}">@csrf<x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">Đăng xuất</x-dropdown-link></form>
                            @else
                                <x-dropdown-link :href="route('login')" class="font-bold">Đăng nhập</x-dropdown-link>
                                <x-dropdown-link :href="route('register')">Đăng ký</x-dropdown-link>
                            @endauth
                        </x-slot>
                    </x-dropdown>
                </div>

                <!-- Hamburger Button (Mobile) -->
                <div class="flex items-center sm:hidden">
                    <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-full text-gray-500 bg-gray-100 hover:bg-rose-500 hover:text-white transition-colors">
                        <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                            <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                            <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Mobile Responsive Menu -->
    <div x-show="open"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         class="sm:hidden bg-white border-t border-gray-100 pb-6 shadow-xl">

        <livewire:common.header-search-mobile />

        <div class="px-2 space-y-1">
            <x-responsive-nav-link :href="route('place.index')" class="flex items-center gap-3 py-3">
                <i class="fa-solid fa-map-location-dot w-5"></i> Địa điểm vui chơi
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('hotel.index')" class="flex items-center gap-3 py-3">
                <i class="fa-solid fa-hotel w-5"></i> Nhà nghỉ - Khách sạn
            </x-responsive-nav-link>
        </div>

        <!-- User Authentication Section (Mobile) -->
        <div class="pt-4 mt-4 border-t border-gray-100">
            @auth
                <div class="px-4 mb-3">
                    <div class="font-bold text-base text-rose-600">{{ Auth::user()->name }}</div>
                    <div class="text-sm text-gray-500">{{ Auth::user()->email }}</div>
                </div>
                <div class="space-y-1">
                    <x-responsive-nav-link :href="route(Auth::user()->hasRole('hotel_owner') ? 'hotel.dashboard' : 'user.dashboard')">Bảng điều khiển</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('profile.edit')">Hồ sơ cá nhân</x-responsive-nav-link>
                    @if (Auth::user()->hasRole('user'))
                    <x-responsive-nav-link :href="route('user.my-bookings')">Booking</x-responsive-nav-link>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-responsive-nav-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();" class="text-red-600">Đăng xuất</x-responsive-nav-link>
                    </form>
                </div>
            @else
                <div class="grid grid-cols-2 gap-2 px-4">
                    <a href="{{ route('login') }}" class="flex justify-center items-center py-2 bg-gray-100 rounded-xl font-bold text-gray-700">Đăng nhập</a>
                    <a href="{{ route('register') }}" class="flex justify-center items-center py-2 bg-rose-500 rounded-xl font-bold text-white">Đăng ký</a>
                </div>
            @endauth
        </div>

        <!-- [NEW] Language Switcher Section (Mobile) -->
        <div class="pt-4 mt-4 border-t border-gray-100 px-4">
            <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider block mb-2">Ngôn ngữ / Language</span>
            @if(app()->getLocale() == 'en')
                <a href="{{ route('change-language', 'vi') }}" class="flex items-center gap-3 py-2.5 px-3 rounded-xl bg-gray-50 border border-gray-200 text-sm font-medium text-gray-700 active:bg-gray-100">
                    <span>🇻🇳</span> Tiếng Việt (VI)
                </a>
            @else
                <a href="{{ route('change-language', 'en') }}" class="flex items-center gap-3 py-2.5 px-3 rounded-xl bg-gray-50 border border-gray-200 text-sm font-medium text-gray-700 active:bg-gray-100">
                    <span>🇬🇧</span> English (EN)
                </a>
            @endif
        </div>

    </div>
</nav>
