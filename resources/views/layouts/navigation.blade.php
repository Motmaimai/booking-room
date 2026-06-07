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

                <!-- User Sidebar Menu (Desktop & Mobile) - Thiết kế Trượt Phải Cao Cấp -->
                <div class="hidden sm:flex sm:items-center" x-data="{ sidebarOpen: false }">

                    {{-- 1. NÚT TRIGGER MỞ SIDEBAR --}}
                    <button @click="sidebarOpen = true" class="flex items-center border border-slate-200 hover:border-rose-300 rounded-full p-1.5 pl-3.5 pr-1.5 gap-3 hover:shadow-lg hover:shadow-rose-500/5 transition-all duration-300 bg-white group select-none">
                        <i class="fa-solid fa-bars text-slate-500 group-hover:text-rose-500 transition-colors duration-300 text-sm"></i>
                        <div class="bg-gradient-to-br from-slate-100 to-slate-200 text-slate-600 rounded-full w-8 h-8 flex items-center justify-center overflow-hidden border border-slate-100 shrink-0 shadow-inner">
                            @auth
                                <img src="{{ auth()->user()->avatar_url }}" class="w-full h-full object-cover shrink-0 group-hover:scale-105 transition-transform duration-300">
                            @else
                                <i class="fa-solid fa-user text-xs"></i>
                            @endauth
                        </div>
                    </button>

                    {{-- 2. TOÀN BỘ KHÔNG GIAN SIDEBAR --}}
                    <template x-teleport="body">
                        <div x-show="sidebarOpen" class="fixed inset-0 z-[100] overflow-hidden" aria-labelledby="slide-over-title" role="dialog" aria-modal="true" style="display: none;">
                            <div class="absolute inset-0 overflow-hidden">

                                {{-- Lớp nền mờ (Overlay Backdrop) làm tối màn hình phía sau --}}
                                <div x-show="sidebarOpen"
                                    x-transition:enter="ease-in-out duration-300"
                                    x-transition:enter-start="opacity-0"
                                    x-transition:enter-end="opacity-100"
                                    x-transition:leave="ease-in-out duration-300"
                                    x-transition:leave-start="opacity-100"
                                    x-transition:leave-end="opacity-0"
                                    @click="sidebarOpen = false"
                                    class="absolute inset-0 bg-slate-950/40 backdrop-blur-sm transition-opacity"></div>

                                {{-- Khung chứa Nội dung Sidebar trượt từ Phải sang --}}
                                <div class="pointer-events-none fixed inset-y-0 right-0 flex max-w-full pl-10">
                                    <div x-show="sidebarOpen"
                                        x-transition:enter="transform transition ease-in-out duration-300 sm:duration-400"
                                        x-transition:enter-start="translate-x-full"
                                        x-transition:enter-end="translate-x-0"
                                        x-transition:leave="transform transition ease-in-out duration-300 sm:duration-400"
                                        x-transition:leave-start="translate-x-0"
                                        x-transition:leave-end="translate-x-full"
                                        class="pointer-events-auto w-screen max-w-sm bg-white shadow-2xl flex flex-col justify-between border-l border-slate-100">

                                        {{-- PHẦN THÂN TRÊN (HEADER & MENU LINKS) --}}
                                        <div class="flex-1 overflow-y-auto py-6 px-4 sm:px-6 scrollbar-none">
                                            {{-- Header của Sidebar: Tiêu đề & Nút Close --}}
                                            <div class="flex items-center justify-between pb-6 border-b border-slate-100">
                                                <h2 class="text-sm font-black text-slate-800 uppercase tracking-wider" id="slide-over-title">Trung tâm tài khoản</h2>
                                                <button @click="sidebarOpen = false" class="w-8 h-8 rounded-full bg-slate-50 hover:bg-rose-50 hover:text-rose-500 text-slate-400 flex items-center justify-center transition-colors">
                                                    <i class="fa-solid fa-xmark text-sm"></i>
                                                </button>
                                            </div>

                                            @auth
                                                {{-- Khu vực User Info: Thiết kế cực kỳ sang xịn mịn (Bento-style) --}}
                                                <div class="mt-6 p-4 bg-gradient-to-br from-slate-900 to-slate-950 text-white rounded-2xl shadow-lg relative overflow-hidden group">
                                                    <div class="absolute -right-6 -bottom-6 w-24 h-24 bg-rose-500/10 rounded-full blur-2xl"></div>
                                                    <div class="flex items-center gap-4 relative z-10">
                                                        <img src="{{ auth()->user()->avatar_url }}" class="w-12 h-12 rounded-xl object-cover border border-white/10 shadow-md">
                                                        <div class="overflow-hidden">
                                                            <div class="text-xs font-black uppercase text-rose-400 tracking-widest">Thành viên</div>
                                                            <div class="text-sm font-black truncate text-slate-100">{{ Auth::user()->name }}</div>
                                                            <div class="text-[11px] text-slate-400 truncate mt-0.5">{{ Auth::user()->email }}</div>
                                                        </div>
                                                    </div>
                                                </div>

                                                {{-- NHÓM MENU ĐIỀU HƯỚNG CHÍNH --}}
                                                <div class="mt-8 space-y-1.5">
                                                    <span class="text-[10px] font-black uppercase text-slate-400 tracking-wider block px-3 mb-2">Hệ thống</span>

                                                    <a href="{{ route(Auth::user()->hasRole('hotel_owner') ? 'hotel.dashboard' : 'user.dashboard') }}"
                                                    class="flex items-center justify-between px-4 py-3 text-xs font-bold text-slate-600 hover:text-rose-600 rounded-xl hover:bg-rose-50/50 transition-all duration-200 group">
                                                        <div class="flex items-center gap-3">
                                                            <i class="fa-solid fa-chart-pie text-slate-400 group-hover:text-rose-500 text-sm w-5 text-center"></i>
                                                            <span>Bảng điều khiển</span>
                                                        </div>
                                                        <i class="fa-solid fa-chevron-right text-[10px] text-slate-300 group-hover:translate-x-0.5 transition-transform"></i>
                                                    </a>

                                                    @if (Auth::user()->hasRole('user'))
                                                    <a href="{{ route('user.my-bookings') }}"
                                                    class="flex items-center justify-between px-4 py-3 text-xs font-bold text-slate-600 hover:text-rose-600 rounded-xl hover:bg-rose-50/50 transition-all duration-200 group">
                                                        <div class="flex items-center gap-3">
                                                            <i class="fa-solid fa-suitcase-rolling text-slate-400 group-hover:text-rose-500 text-sm w-5 text-center"></i>
                                                            <span>Chuyến đi của tôi</span>
                                                        </div>
                                                        <i class="fa-solid fa-chevron-right text-[10px] text-slate-300 group-hover:translate-x-0.5 transition-transform"></i>
                                                    </a>
                                                    @endif

                                                    <a href="{{ route('profile.edit') }}"
                                                    class="flex items-center justify-between px-4 py-3 text-xs font-bold text-slate-600 hover:text-rose-600 rounded-xl hover:bg-rose-50/50 transition-all duration-200 group">
                                                        <div class="flex items-center gap-3">
                                                            <i class="fa-solid fa-circle-user text-slate-400 group-hover:text-rose-500 text-sm w-5 text-center"></i>
                                                            <span>Hồ sơ cá nhân</span>
                                                        </div>
                                                        <i class="fa-solid fa-chevron-right text-[10px] text-slate-300 group-hover:translate-x-0.5 transition-transform"></i>
                                                    </a>
                                                </div>

                                                {{-- [KHÔNG GIAN MỞ RỘNG] - BRO CÓ THỂ THÊM TIỆN ÍCH/MENU Ở ĐÂY --}}
                                                <div class="mt-8 pt-6 border-t border-slate-100 space-y-3">
                                                    <span class="text-[10px] font-black uppercase text-slate-400 tracking-wider block px-3">Tiện ích nhanh</span>

                                                    {{-- Ví dụ: Widget hiển thị nhanh số dư hoặc thông báo ngắn --}}
                                                    <div class="mx-3 p-3.5 bg-amber-50/60 border border-amber-100 rounded-xl flex items-start gap-3">
                                                        <i class="fa-solid fa-gift text-amber-500 mt-0.5"></i>
                                                        <div>
                                                            <h4 class="text-[11px] font-black text-amber-800 uppercase">Ưu đãi độc quyền</h4>
                                                            <p class="text-[11px] text-amber-700 font-medium mt-0.5">Bro đang có 2 mã giảm giá chưa sử dụng trong ví!</p>
                                                        </div>
                                                    </div>
                                                </div>
                                            @else
                                                {{-- Giao diện khi chưa đăng nhập --}}
                                                <div class="mt-8 space-y-3 px-2">
                                                    <div class="text-center py-6 bg-slate-50 rounded-2xl border border-dashed border-slate-200 mb-4">
                                                        <div class="w-10 h-10 bg-white text-slate-400 rounded-full flex items-center justify-center mx-auto mb-2 shadow-sm">
                                                            <i class="fa-solid fa-passport text-base"></i>
                                                        </div>
                                                        <p class="text-xs text-slate-500 font-medium px-4">Đăng nhập để lưu giữ khoảnh khắc du lịch và nhận ưu đãi đặt phòng tốt nhất!</p>
                                                    </div>
                                                    <a href="{{ route('login') }}" class="flex justify-center items-center py-3 bg-slate-900 hover:bg-slate-950 text-white rounded-xl font-black text-xs uppercase tracking-wider transition-colors shadow-md">Đăng nhập</a>
                                                    <a href="{{ route('register') }}" class="flex justify-center items-center py-3 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-xl font-bold text-xs uppercase tracking-wider transition-colors">Đăng ký thành viên</a>
                                                </div>
                                            @endauth

                                        </div>

                                        {{-- PHẦN CHÂN ĐẾ (FOOTER SIDEBAR) - NƠI ĐỂ NÚT ĐĂNG XUẤT HOẶC BẢN QUYỀN --}}
                                        @auth
                                            <div class="border-t border-slate-100 p-4 bg-slate-50/50">
                                                <form method="POST" action="{{ route('logout') }}">
                                                    @csrf
                                                    <button type="submit" onclick="event.preventDefault(); this.closest('form').submit();"
                                                            class="w-full flex items-center justify-center gap-2 py-3 px-4 bg-white border border-slate-200 hover:bg-rose-50 text-rose-600 rounded-xl font-black text-xs uppercase tracking-wider transition-all duration-200 shadow-sm hover:border-rose-100">
                                                        <i class="fa-solid fa-arrow-right-from-bracket"></i>
                                                        <span>Đăng xuất tài khoản</span>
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
