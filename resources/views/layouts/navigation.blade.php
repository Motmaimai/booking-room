<nav x-data="{ open: false }" class="bg-white border-b border-gray-100 sticky top-0 z-50">
    <div class="max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-16">
        <div class="flex justify-between h-20">
            <div class="flex items-center">
                <a href="/" class="text-rose-500 font-bold text-2xl flex items-center gap-1">
                    <i class="fa-brands fa-airbnb text-3xl"></i>
                    <span class="hidden md:block tracking-tighter">booking.vn</span>
                </a>
            </div>

            <div class="hidden lg:flex items-center">
                <div class="flex items-center border border-gray-300 rounded-full py-2 px-4 shadow-sm hover:shadow-md transition cursor-pointer gap-4">
                    <button class="px-4 border-r border-gray-200 font-semibold text-sm text-[#222222]">Địa điểm bất kỳ</button>
                    <button class="px-4 border-r border-gray-200 font-semibold text-sm text-[#222222]">Tuần bất kỳ</button>
                    <button class="px-4 text-gray-500 text-sm">Thêm khách</button>
                    <div class="bg-rose-500 p-2 rounded-full text-white">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="4" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-4">
                <div class="hidden md:block">
                    <a href="#" class="text-sm font-semibold p-3 hover:bg-gray-100 rounded-full transition">Cho thuê chỗ ở qua Booking</a>
                </div>

                <button class="p-3 hover:bg-gray-100 rounded-full transition hidden md:block">
                    <i class="fa-solid fa-globe"></i>
                </button>

                <div class="sm:flex sm:items-center">
                    <x-dropdown align="right" width="48">
                        <x-slot name="trigger">
                            <button class="flex items-center border border-gray-300 rounded-full p-2 gap-3 hover:shadow-md transition bg-white">
                                <i class="fa-solid fa-bars ml-1 text-gray-600"></i>
                                <div class="bg-gray-500 text-white rounded-full w-8 h-8 flex items-center justify-center overflow-hidden">
                                    @auth
                                        <span class="text-xs">{{ substr(Auth::user()->name, 0, 1) }}</span>
                                    @else
                                        <i class="fa-solid fa-user text-sm mt-1"></i>
                                    @endauth
                                </div>
                            </button>
                        </x-slot>

                        <x-slot name="content">
                            @auth
                                <div class="px-4 py-2 text-xs text-gray-400">
                                    Chào, {{ Auth::user()->name }}
                                </div>
                                <x-dropdown-link :href="route('hotel.dashboard')">
                                    {{ __('Bảng điều khiển') }}
                                </x-dropdown-link>
                                <x-dropdown-link :href="route('profile.edit')">
                                    {{ __('Hồ sơ cá nhân') }}
                                </x-dropdown-link>
                                <hr class="my-1">
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <x-dropdown-link :href="route('logout')"
                                            onclick="event.preventDefault(); this.closest('form').submit();">
                                        {{ __('Đăng xuất') }}
                                    </x-dropdown-link>
                                </form>
                            @else
                                <x-dropdown-link :href="route('login')" class="font-bold">
                                    {{ __('Đăng nhập') }}
                                </x-dropdown-link>
                                <x-dropdown-link :href="route('register')">
                                    {{ __('Đăng ký') }}
                                </x-dropdown-link>
                                <hr class="my-1">
                                <x-dropdown-link href="#">
                                    {{ __('Cho thuê nhà') }}
                                </x-dropdown-link>
                                <x-dropdown-link href="#">
                                    {{ __('Trung tâm trợ giúp') }}
                                </x-dropdown-link>
                            @endauth
                        </x-slot>
                    </x-dropdown>
                </div>
            </div>

            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="p-2 rounded-md text-gray-400 hover:bg-gray-100 transition">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden bg-white border-t border-gray-100">
        <div class="pt-4 pb-1 border-t border-gray-200">
            @auth
                <div class="px-4">
                    <div class="font-medium text-base text-gray-800">{{ Auth::user()->name }}</div>
                    <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div>
                </div>
                <div class="mt-3 space-y-1">
                    <x-responsive-nav-link :href="route('hotel.dashboard')">
                        {{ __('Dashboard') }}
                    </x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('profile.edit')">
                        {{ __('Profile') }}
                    </x-responsive-nav-link>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-responsive-nav-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">
                            {{ __('Log Out') }}
                        </x-responsive-nav-link>
                    </form>
                </div>
            @else
                <div class="space-y-1">
                    <x-responsive-nav-link :href="route('login')">Đăng nhập</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('register')">Đăng ký</x-responsive-nav-link>
                </div>
            @endauth
        </div>
    </div>
</nav>
