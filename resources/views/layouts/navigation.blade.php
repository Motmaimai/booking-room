<nav x-data="{ open: false }" class="bg-white border-b border-gray-100 sticky top-0 z-50">
    <div class="max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-16">
        <div class="flex justify-between h-20">
            <div class="flex items-center">
                <a href="/" class="text-rose-500 font-bold text-2xl flex items-center gap-1">
                    <i class="fa-solid fa-umbrella-beach text-3xl"></i>
                    <span class="hidden md:block tracking-tighter">Beach Go</span>
                </a>
            </div>

            <div class="hidden lg:flex items-center" x-data="{ openSearch: false }">
                <div class="flex items-center border border-gray-300 rounded-full p-2 shadow-sm hover:shadow-md transition cursor-pointer bg-white">

                    <a href="{{ route('place.index') }}" class="px-5 py-2 font-semibold text-sm text-[#222222] hover:bg-gray-100 rounded-full transition-colors">
                        Địa điểm vui chơi
                    </a>
                    <div class="h-6 w-[1px] bg-gray-200"></div>

                    <a href="{{ route('hotel.index') }}" class="px-5 py-2 font-semibold text-sm text-[#222222] hover:bg-gray-100 rounded-full transition-colors">
                        Nhà nghỉ - Khách sạn
                    </a>

                    <div class="h-6 w-[1px] bg-gray-200"></div>

                    <div @click="openSearch = true" class="flex items-center pl-4 pr-1 gap-3 group">
                        <span class="text-gray-500 text-sm group-hover:text-black transition-colors">Tìm kiếm...</span>
                        <div class="bg-rose-500 p-2.5 rounded-full text-white group-hover:bg-rose-600 transition-colors">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </div>
                    </div>
                </div>

                <div x-show="openSearch"
                    x-transition:enter="transition ease-out duration-300"
                    x-transition:enter-start="opacity-0 scale-95"
                    x-transition:enter-end="opacity-100 scale-100"
                    x-transition:leave="transition ease-in duration-200"
                    x-transition:leave-start="opacity-100 scale-100"
                    x-transition:leave-end="opacity-0 scale-95"
                    class="fixed inset-0 z-[100] flex items-start justify-center pt-20 bg-black/50 backdrop-blur-sm"
                    style="display: none;">

                    <div @click.away="openSearch = false" class="bg-white w-full max-w-2xl rounded-3xl shadow-2xl overflow-hidden">
                        <div class="p-6">
                            <div class="flex items-center gap-4 border-b-2 border-rose-500 pb-2">
                                <i class="fa-solid fa-magnifying-glass text-gray-400"></i>
                                <input type="text"
                                    placeholder="Bạn muốn đi đâu?"
                                    class="w-full border-none focus:ring-0 text-lg font-medium"
                                    wire:model.live.debounce.500ms="search"
                                    x-init="$el.focus()">
                                <button @click="openSearch = false" class="text-gray-400 hover:text-black">
                                    <i class="fa-solid fa-xmark text-xl"></i>
                                </button>
                            </div>

                            <div class="mt-4">
                                <p class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-3">Gợi ý tìm kiếm</p>
                                <div class="flex flex-wrap gap-2">
                                    <button class="px-4 py-2 bg-gray-100 hover:bg-gray-200 rounded-lg text-sm transition">Đà Lạt</button>
                                    <button class="px-4 py-2 bg-gray-100 hover:bg-gray-200 rounded-lg text-sm transition">Phú Quốc</button>
                                    <button class="px-4 py-2 bg-gray-100 hover:bg-gray-200 rounded-lg text-sm transition">Vũng Tàu</button>
                                </div>
                            </div>
                        </div>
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
                                @if(Auth::user()->role === 'hotel_owner')
                                    <x-dropdown-link :href="route('hotel.dashboard')">
                                        {{ __('Bảng điều khiển Chủ khách sạn') }}
                                    </x-dropdown-link>
                                @else
                                    <x-dropdown-link :href="route('user.dashboard')">
                                        {{ __('Bảng điều khiển của tôi') }}
                                    </x-dropdown-link>
                                @endif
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
                    @if(Auth::user()->role === 'hotel_owner')
                    <x-responsive-nav-link :href="route('hotel.dashboard')">
                        {{ __('Bảng điều khiển Chủ khách sạn') }}
                    </x-responsive-nav-link>
                    @else
                    <x-responsive-nav-link :href="route('user.dashboard')">
                        {{ __('Bảng điều khiển của tôi') }}
                    </x-responsive-nav-link>
                    @endif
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
