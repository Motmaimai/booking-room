<nav x-data="{ open: false, sidebarOpen: false }" class="bg-white border-b border-gray-100 sticky top-0 z-50 mb-4">
    <div class="max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-16">
        <div class="flex justify-between h-16 lg:h-20">
            <div class="flex items-center">
                <a href="/" class="group flex items-center gap-2 font-bold transition-all duration-300 hover:scale-105">
                    <div class="relative flex h-10 w-10 lg:h-12 lg:w-12 items-center justify-center rounded-full bg-rose-500 text-white shadow-lg group-hover:bg-rose-600">
                        <i class="fa-solid fa-location-dot text-xl lg:text-2xl "></i>
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-rose-400 opacity-75"></span>
                    </div>

                    <div class="flex flex-col leading-none">
                        <span class="text-[10px] lg:text-xs uppercase tracking-[0.1em] lg:tracking-[0.2em] text-slate-500">{{ __('7866f2bb-c4c0-4e9f-97e2-0a4ec4426739') }}</span>
                        <div class="flex items-center text-lg lg:text-2xl tracking-tighter">
                            <span class="text-slate-800">CheckIn</span>
                            <span class="ml-1 rounded-lg bg-rose-500 px-1.5 py-0.5 text-white shadow-sm transition-colors group-hover:bg-slate-900">Nào!</span>
                        </div>
                    </div>
                </a>
            </div>

            <livewire:common.header-search />

            <div class="flex items-center gap-2 lg:gap-4">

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
                @if(!auth()->check() || !auth()->user()->hasRole('hotel_owner'))
                <livewire:common.favorite-badge-icon />
                @endif

                <div class="hidden sm:flex sm:items-center" x-data="{ sidebarOpen: false }">

                    <livewire:common.avatar-notification-button />

                    <template x-teleport="body">
                        <div x-show="sidebarOpen" class="fixed inset-0 z-[100] overflow-hidden" aria-labelledby="slide-over-title" role="dialog" aria-modal="true" style="display: none;">
                            <div class="absolute inset-0 overflow-hidden">

                                <div x-show="sidebarOpen"
                                    x-transition:enter="ease-in-out duration-300"
                                    x-transition:enter-start="opacity-0"
                                    x-transition:enter-end="opacity-100"
                                    x-transition:leave="ease-in-out duration-300"
                                    x-transition:leave-start="opacity-100"
                                    x-transition:leave-end="opacity-0"
                                    @click="sidebarOpen = false"
                                    class="absolute inset-0 bg-slate-950/40 backdrop-blur-sm transition-opacity"></div>

                                <div class="pointer-events-none fixed inset-y-0 right-0 flex max-w-full pl-10">
                                    <div x-show="sidebarOpen"
                                        x-transition:enter="transform transition ease-in-out duration-300 sm:duration-400"
                                        x-transition:enter-start="translate-x-full"
                                        x-transition:enter-end="translate-x-0"
                                        x-transition:leave="transform transition ease-in-out duration-300 sm:duration-400"
                                        x-transition:leave-start="translate-x-0"
                                        x-transition:leave-end="translate-x-full"
                                        class="pointer-events-auto w-screen max-w-sm bg-white shadow-2xl flex flex-col justify-between border-l border-slate-100">

                                        <div class="flex-1 overflow-y-auto py-6 px-4 sm:px-6 scrollbar-none">
                                            <div class="flex items-center justify-between pb-6 border-b border-slate-100">
                                                <h2 class="text-sm font-black text-slate-800 uppercase tracking-wider" id="slide-over-title">{{ __('4f49e408-5286-45a1-899c-4d6f7cff0f7f') }}</h2>
                                                <button @click="sidebarOpen = false" class="w-8 h-8 rounded-full bg-slate-50 hover:bg-rose-50 hover:text-rose-500 text-slate-400 flex items-center justify-center transition-colors">
                                                    <i class="fa-solid fa-xmark text-sm"></i>
                                                </button>
                                            </div>

                                            @auth
                                                <div class="mt-6 p-4 bg-gradient-to-br from-slate-900 to-slate-950 text-white rounded-2xl shadow-lg relative overflow-hidden group">
                                                    <div class="absolute -right-6 -bottom-6 w-24 h-24 bg-rose-500/10 rounded-full blur-2xl"></div>
                                                    <div class="flex items-center gap-4 relative z-10">
                                                        <img src="{{ auth()->user()->avatar_url }}" class="w-12 h-12 rounded-xl object-cover border border-white/10 shadow-md">
                                                        <div class="overflow-hidden">
                                                            <div class="text-xs font-black uppercase text-rose-400 tracking-widest">{{ __('46a49e97-b236-423c-8a5f-0b6c6469772a') }}</div>
                                                            <div class="text-sm font-black truncate text-slate-100">{{ Auth::user()->name }}</div>
                                                            <div class="text-[11px] text-slate-400 truncate mt-0.5">{{ Auth::user()->email }}</div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="mt-8 space-y-1.5">
                                                    <span class="text-[10px] font-black uppercase text-slate-400 tracking-wider block px-3 mb-2">{{ __('4f35678e-15bd-4b6a-88a2-1cf935965e35') }}</span>

                                                    <a href="{{ route(Auth::user()->hasRole('hotel_owner') ? 'hotel.dashboard' : 'user.dashboard') }}"
                                                    class="flex items-center justify-between px-4 py-3 text-xs font-bold text-slate-600 hover:text-rose-600 rounded-xl hover:bg-rose-50/50 transition-all duration-200 group">
                                                        <div class="flex items-center gap-3">
                                                            <i class="fa-solid fa-chart-pie text-slate-400 group-hover:text-rose-500 text-sm w-5 text-center"></i>
                                                            <span>{{ __('4524adcc-452f-4540-b8a8-b8e10e8208bb') }}</span>
                                                        </div>
                                                        <i class="fa-solid fa-chevron-right text-[10px] text-slate-300 group-hover:translate-x-0.5 transition-transform"></i>
                                                    </a>

                                                    @if (Auth::user()->hasRole('user'))
                                                    <a href="{{ route('user.my-bookings') }}"
                                                    class="flex items-center justify-between px-4 py-3 text-xs font-bold text-slate-600 hover:text-rose-600 rounded-xl hover:bg-rose-50/50 transition-all duration-200 group">
                                                        <div class="flex items-center gap-3">
                                                            <i class="fa-solid fa-suitcase-rolling text-slate-400 group-hover:text-rose-500 text-sm w-5 text-center"></i>
                                                            <span>{{ __('682d8e2e-6d41-45d4-97b8-4efd9f3b2458') }}</span>
                                                        </div>
                                                        <i class="fa-solid fa-chevron-right text-[10px] text-slate-300 group-hover:translate-x-0.5 transition-transform"></i>
                                                    </a>
                                                    @endif

                                                    <a href="{{ route('profile.edit') }}"
                                                    class="flex items-center justify-between px-4 py-3 text-xs font-bold text-slate-600 hover:text-rose-600 rounded-xl hover:bg-rose-50/50 transition-all duration-200 group">
                                                        <div class="flex items-center gap-3">
                                                            <i class="fa-solid fa-circle-user text-slate-400 group-hover:text-rose-500 text-sm w-5 text-center"></i>
                                                            <span>{{ __('e40283f3-cd60-4d32-927b-710fc3046492') }}</span>
                                                        </div>
                                                        <i class="fa-solid fa-chevron-right text-[10px] text-slate-300 group-hover:translate-x-0.5 transition-transform"></i>
                                                    </a>
                                                </div>

                                                <livewire:common.system-notifications />
                                            @else
                                                <div class="mt-8 space-y-3 px-2">
                                                    <div class="text-center py-6 bg-slate-50 rounded-2xl border border-dashed border-slate-200 mb-4">
                                                        <div class="w-10 h-10 bg-white text-slate-400 rounded-full flex items-center justify-center mx-auto mb-2 shadow-sm">
                                                            <i class="fa-solid fa-passport text-base"></i>
                                                        </div>
                                                        <p class="text-xs text-slate-500 font-medium px-4">{{ __('4f241107-d0ca-44dd-8987-ffb269639247') }}</p>
                                                    </div>
                                                    <a href="{{ route('login') }}" class="flex justify-center items-center py-3 bg-slate-900 hover:bg-slate-950 text-white rounded-xl font-black text-xs uppercase tracking-wider transition-colors shadow-md">
                                                        {{ __('503e15b0-e293-4079-b82c-49990b3ca255') }}
                                                    </a>
                                                    <a href="{{ route('register') }}" class="flex justify-center items-center py-3 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-xl font-bold text-xs uppercase tracking-wider transition-colors">
                                                        {{ __('0c549285-8430-4a63-ab96-0c6be136e938') }}
                                                    </a>
                                                </div>
                                            @endauth

                                        </div>

                                        @auth
                                            <div class="border-t border-slate-100 p-4 bg-slate-50/50">
                                                <form method="POST" action="{{ route('logout') }}">
                                                    @csrf
                                                    <button type="submit" onclick="event.preventDefault(); this.closest('form').submit();"
                                                            class="w-full flex items-center justify-center gap-2 py-3 px-4 bg-white border border-slate-200 hover:bg-rose-50 text-rose-600 rounded-xl font-black text-xs uppercase tracking-wider transition-all duration-200 shadow-sm hover:border-rose-100">
                                                        <i class="fa-solid fa-arrow-right-from-bracket"></i>
                                                        <span>{{ __('32a25118-6576-4744-bbb4-a5169b8c88eb') }}</span>
                                                    </button>
                                                </form>
                                            </div>
                                        @endauth

                                    </div>
                                </div>

                            </div>
                        </div>
                    </template>
                </div>

                <div class="flex items-center sm:hidden">
                    <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-full text-gray-500 bg-gray-100 hover:bg-rose-500 hover:text-white transition-colors">
                        <i class="fa-solid fa-bars text-lg w-6 h-6 flex items-center justify-center"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div x-show="open"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         @click.away="open = false"
         class="sm:hidden absolute top-16 left-0 right-0 bg-white border-b border-gray-100 pb-6 shadow-xl z-50 max-h-[calc(100vh-4rem)] overflow-y-auto">

        <div class="p-4">
            <livewire:common.header-search-mobile />
        </div>

        <div class="px-2 space-y-1">
            <x-responsive-nav-link :href="route('place.index')" class="flex items-center gap-3 py-3">
                <i class="fa-solid fa-map-location-dot w-5 text-rose-500"></i> {{ __('cfd5cc57-e98d-47f7-b2ba-bc280f93ecec') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('itinerary.index')" class="flex items-center gap-3 py-3">
                <i class="fa-solid fa-calendar-days w-5 text-rose-500"></i> Lịch trình du lịch
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('hotel.index')" class="flex items-center gap-3 py-3">
                <i class="fa-solid fa-hotel w-5 text-rose-500"></i> {{ __('2eabda72-0bb7-40c0-91b8-ccd12b28bef7') }}
            </x-responsive-nav-link>
        </div>

        @auth
            <div class="pt-4 mt-4 border-t border-gray-100 px-4">
                <div class="p-3 bg-gradient-to-br from-slate-900 to-slate-950 text-white rounded-xl shadow-md flex items-center gap-3 mb-3">
                    <img src="{{ auth()->user()->avatar_url }}" class="w-10 h-10 rounded-lg object-cover border border-white/10">
                    <div class="overflow-hidden">
                        <div class="text-[10px] font-black uppercase text-rose-400 tracking-wider">Tài khoản</div>
                        <div class="text-xs font-black truncate text-slate-100">{{ Auth::user()->name }}</div>
                    </div>
                </div>

                <div class="space-y-1">
                    <a href="{{ route(Auth::user()->hasRole('hotel_owner') ? 'hotel.dashboard' : 'user.dashboard') }}" class="flex items-center gap-3 py-2.5 px-3 rounded-xl text-xs font-bold text-slate-600 hover:bg-rose-50 hover:text-rose-600">
                        <i class="fa-solid fa-chart-pie w-5 text-slate-400"></i> {{ __('4524adcc-452f-4540-b8a8-b8e10e8208bb') }}
                    </a>
                    @if (Auth::user()->hasRole('user'))
                    <a href="{{ route('user.my-bookings') }}" class="flex items-center gap-3 py-2.5 px-3 rounded-xl text-xs font-bold text-slate-600 hover:bg-rose-50 hover:text-rose-600">
                        <i class="fa-solid fa-suitcase-rolling w-5 text-slate-400"></i> {{ __('682d8e2e-6d41-45d4-97b8-4efd9f3b2458') }}
                    </a>
                    @endif
                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 py-2.5 px-3 rounded-xl text-xs font-bold text-slate-600 hover:bg-rose-50 hover:text-rose-600">
                        <i class="fa-solid fa-circle-user w-5 text-slate-400"></i> {{ __('e40283f3-cd60-4d32-927b-710fc3046492') }}
                    </a>
                </div>
            </div>
        @endauth

        <div class="pt-4 mt-4 border-t border-gray-100 px-4">
            <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider block mb-2">Ngôn ngữ / Language</span>
            @if(app()->getLocale() == 'en')
                <a href="{{ route('change-language', 'vi') }}" class="flex items-center gap-3 py-2.5 px-3 rounded-xl bg-gray-50 border border-gray-200 text-sm font-medium text-gray-700">
                    <span>🇻🇳</span> Tiếng Việt (VI)
                </a>
            @else
                <a href="{{ route('change-language', 'en') }}" class="flex items-center gap-3 py-2.5 px-3 rounded-xl bg-gray-50 border border-gray-200 text-sm font-medium text-gray-700">
                    <span>🇬🇧</span> English (EN)
                </a>
            @endif
        </div>

        @auth
            <div class="pt-4 mt-4 border-t border-gray-100 px-4">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" onclick="event.preventDefault(); this.closest('form').submit();"
                            class="w-full flex items-center justify-center gap-2 py-3 px-4 bg-rose-50 border border-rose-100 text-rose-600 rounded-xl font-black text-xs uppercase tracking-wider transition-all shadow-2xs">
                        <i class="fa-solid fa-arrow-right-from-bracket"></i>
                        <span>{{ __('32a25118-6576-4744-bbb4-a5169b8c88eb') }}</span>
                    </button>
                </form>
            </div>
        @else
            <div class="pt-4 mt-4 border-t border-gray-100 px-4 grid grid-cols-2 gap-2">
                <a href="{{ route('login') }}" class="flex justify-center items-center py-3 bg-slate-900 text-white rounded-xl font-black text-xs uppercase tracking-wider shadow-sm">
                    {{ __('503e15b0-e293-4079-b82c-49990b3ca255') }}
                </a>
                <a href="{{ route('register') }}" class="flex justify-center items-center py-3 bg-white border border-slate-200 text-slate-700 rounded-xl font-bold text-xs uppercase tracking-wider">
                    {{ __('0c549285-8430-4a63-ab96-0c6be136e938') }}
                </a>
            </div>
        @endauth
    </div>
</nav>

<!-- ========================================== -->
<!-- MOBILE APP-LIKE BOTTOM NAVIGATION BAR      -->
<!-- ========================================== -->
<div class="sm:hidden fixed bottom-0 left-0 right-0 z-40 bg-white/95 backdrop-blur-md border-t border-gray-200 shadow-[0_-4px_20px_rgba(0,0,0,0.06)] px-3 py-2">
    <div class="flex items-center justify-around relative">

        <a href="/" class="flex flex-col items-center justify-center w-12 py-1 text-gray-500 hover:text-rose-500 transition-colors {{ request()->routeIs('home') ? 'text-rose-500 font-bold' : '' }}">
            <i class="fa-solid fa-house text-lg mb-1"></i>
            <span class="text-[10px] tracking-tight">Trang chủ</span>
        </a>

        <a href="{{ route('place.index') }}" class="flex flex-col items-center justify-center w-12 py-1 text-gray-500 hover:text-rose-500 transition-colors {{ request()->routeIs('place.*') ? 'text-rose-500 font-bold' : '' }}">
            <i class="fa-solid fa-compass text-lg mb-1"></i>
            <span class="text-[10px] tracking-tight">Khám phá</span>
        </a>

        <div class="flex items-center justify-center -mt-6">
            <a href="{{ route('user.places.create') }}" class="flex items-center justify-center w-14 h-14 rounded-full bg-gradient-to-tr from-rose-600 to-pink-500 text-white shadow-lg shadow-rose-500/40 hover:scale-105 active:scale-95 transition-all duration-200 border-4 border-white">
                <i class="fa-solid fa-plus text-xl"></i>
            </a>
        </div>

        <a href="{{ route('itinerary.index') }}" class="flex flex-col items-center justify-center w-12 py-1 text-gray-500 hover:text-rose-500 transition-colors {{ request()->routeIs('itinerary.*') ? 'text-rose-500 font-bold' : '' }}">
            <i class="fa-solid fa-calendar-days text-lg mb-1"></i>
            <span class="text-[10px] tracking-tight">Lịch trình</span>
        </a>

        @auth
            <a href="{{ route(Auth::user()->hasRole('hotel_owner') ? 'hotel.dashboard' : 'user.dashboard') }}" class="flex flex-col items-center justify-center w-12 py-1 text-gray-500 hover:text-rose-500 transition-colors">
                <img src="{{ auth()->user()->avatar_url }}" class="w-5 h-5 rounded-full object-cover mb-1 border border-gray-200">
                <span class="text-[10px] tracking-tight">Cá nhân</span>
            </a>
        @else
            <a href="{{ route('login') }}" class="flex flex-col items-center justify-center w-14 py-1 text-gray-500 hover:text-rose-500 transition-colors">
                <i class="fa-solid fa-user text-lg mb-1"></i>
                <span class="text-[10px] tracking-tight">Đăng nhập</span>
            </a>
        @endauth

    </div>
</div>
