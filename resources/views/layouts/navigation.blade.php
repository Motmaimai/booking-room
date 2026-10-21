@php
    $navLinks = [
        ['route' => 'place.index', 'match' => 'place.*', 'icon' => 'fa-camera-retro', 'label' => __('fd16794e-5970-480b-b2bb-5ddc28f71b04')],
        ['route' => 'itinerary.index', 'match' => 'itinerary.*', 'icon' => 'fa-route', 'label' => __('cba5858e-7fd8-463c-8ae0-b61a5107ef4a')],
        ['route' => 'hotel.index', 'match' => 'hotel.index', 'icon' => 'fa-bed', 'label' => __('55cde8bc-3e6d-40c9-9a1c-da5aabfe1290')],
    ];
    $user = auth()->user();
    $isOwner = $user && $user->hasRole('hotel_owner');
    $dashboardRoute = $isOwner ? 'hotel.dashboard' : 'user.dashboard';
@endphp

<a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[200] focus:rounded-full focus:bg-ink focus:px-4 focus:py-2 focus:text-sm focus:font-bold focus:text-white">
    {{ __('ec849edb-c691-490f-9653-11527cef2338') }}
</a>

<nav x-data="{ open: false }" x-on:keydown.escape.window="open = false"
    aria-label="{{ __('30cde3d3-2b5e-4dbc-b9bd-257afc64bbda') }}"
    class="sticky top-0 z-50 mb-4 border-b border-paper-300 bg-paper/90 backdrop-blur-md supports-[backdrop-filter]:bg-paper/80">
    <div class="mx-auto max-w-[1600px] px-4 sm:px-6 lg:px-12">
        <div class="flex h-16 items-center justify-between gap-3 lg:h-[4.5rem]">

            {{-- Logo --}}
            <a href="{{ route('home') }}" class="ck-focus group flex shrink-0 items-center gap-2.5 rounded-2xl" aria-label="CheckIn Nào — {{ __('94ac44cc-aa9d-44b8-917c-49a7d4a93d10') }}">
                <span class="relative flex h-10 w-10 items-center justify-center rounded-full bg-rose-500 text-white shadow-lg shadow-rose-500/30 transition-transform group-hover:-rotate-12 lg:h-11 lg:w-11" aria-hidden="true">
                    <i class="fa-solid fa-location-dot text-lg lg:text-xl"></i>
                    <span class="absolute -inset-1 rounded-full border-2 border-dashed border-rose-300/70"></span>
                </span>
                <span class="flex flex-col leading-none" aria-hidden="true">
                    <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-ink/50">{{ __('7866f2bb-c4c0-4e9f-97e2-0a4ec4426739') }}</span>
                    <span class="mt-0.5 flex items-center font-display text-xl font-semibold tracking-tight text-ink lg:text-2xl">
                        CheckIn
                        <span class="ml-1 -rotate-3 rounded-md bg-rose-500 px-1.5 py-0.5 font-sans text-base font-bold text-white shadow-sm transition-transform group-hover:rotate-0 lg:text-lg">Nào!</span>
                    </span>
                </span>
            </a>

            {{-- Điều hướng chính (desktop) --}}
            <div class="hidden flex-1 justify-center lg:flex">
                <div class="flex items-center gap-1 rounded-full bg-white p-1.5 shadow-sm ring-1 ring-paper-300">
                    @foreach($navLinks as $link)
                        @php $active = request()->routeIs($link['match']); @endphp
                        <a href="{{ route($link['route']) }}" @if($active) aria-current="page" @endif
                            class="ck-focus inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold transition-colors {{ $active ? 'bg-ink text-white' : 'text-ink/70 hover:bg-paper-100 hover:text-ink' }}">
                            <i class="fa-solid {{ $link['icon'] }} text-xs {{ $active ? 'text-rose-300' : 'text-rose-500' }}" aria-hidden="true"></i>
                            {{ $link['label'] }}
                        </a>
                    @endforeach
                    <span class="mx-1 h-6 w-px bg-paper-300" aria-hidden="true"></span>
                    <button type="button" x-on:click="$dispatch('open-search')" aria-haspopup="dialog"
                        class="ck-focus group flex items-center gap-3 rounded-full py-1 pl-3 pr-1 text-sm font-medium text-ink/60 transition-colors hover:text-ink">
                        {{ __('245a2931-7946-4658-acd9-95d0b4f387e6') }}
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-rose-500 text-white transition-colors group-hover:bg-rose-600" aria-hidden="true">
                            <i class="fa-solid fa-magnifying-glass text-xs"></i>
                        </span>
                    </button>
                </div>
            </div>

            <livewire:common.header-search />

            {{-- Hành động bên phải --}}
            <div class="flex items-center gap-2 lg:gap-3">
                {{-- Tìm kiếm nhanh trên tablet --}}
                <button type="button" x-on:click="$dispatch('open-search')" aria-label="{{ __('245a2931-7946-4658-acd9-95d0b4f387e6') }}" aria-haspopup="dialog"
                    class="ck-focus hidden h-10 w-10 items-center justify-center rounded-full bg-white text-ink/60 shadow-sm ring-1 ring-paper-300 transition hover:text-rose-600 sm:flex lg:hidden">
                    <i class="fa-solid fa-magnifying-glass text-sm" aria-hidden="true"></i>
                </button>

                <div class="hidden sm:flex">
                    @if(app()->getLocale() == 'en')
                        <a href="{{ route('change-language', 'vi') }}" lang="vi" title="Chuyển sang Tiếng Việt"
                            class="ck-focus flex h-10 items-center gap-1.5 rounded-full bg-white px-3 text-sm font-bold text-ink/70 shadow-sm ring-1 ring-paper-300 transition hover:text-ink">
                            <span aria-hidden="true">🇻🇳</span> VI
                        </a>
                    @else
                        <a href="{{ route('change-language', 'en') }}" lang="en" title="Switch to English"
                            class="ck-focus flex h-10 items-center gap-1.5 rounded-full bg-white px-3 text-sm font-bold text-ink/70 shadow-sm ring-1 ring-paper-300 transition hover:text-ink">
                            <span aria-hidden="true">🇬🇧</span> EN
                        </a>
                    @endif
                </div>

                @if(!$isOwner)
                    <livewire:common.favorite-badge-icon />
                @endif

                {{-- Nút tài khoản + bảng trượt (desktop/tablet) --}}
                <div class="hidden sm:flex sm:items-center" x-data="{ sidebarOpen: false }" x-on:keydown.escape.window="sidebarOpen = false">

                    <livewire:common.avatar-notification-button />

                    <template x-teleport="body">
                        <div x-show="sidebarOpen" class="fixed inset-0 z-[100] overflow-hidden" aria-labelledby="slide-over-title" role="dialog" aria-modal="true" style="display: none;"
                            x-effect="if (sidebarOpen) $nextTick(() => $refs.sidebarClose?.focus())">
                            <div x-show="sidebarOpen" x-transition.opacity x-on:click="sidebarOpen = false" class="absolute inset-0 bg-ink/40 backdrop-blur-sm" aria-hidden="true"></div>

                            <div class="pointer-events-none fixed inset-y-0 right-0 flex max-w-full pl-10">
                                <div x-show="sidebarOpen"
                                    x-transition:enter="transform transition ease-out duration-300"
                                    x-transition:enter-start="translate-x-full"
                                    x-transition:enter-end="translate-x-0"
                                    x-transition:leave="transform transition ease-in duration-200"
                                    x-transition:leave-start="translate-x-0"
                                    x-transition:leave-end="translate-x-full"
                                    class="ck-paper pointer-events-auto flex w-screen max-w-sm flex-col justify-between border-l border-paper-300 shadow-2xl">

                                    <div class="flex-1 overflow-y-auto px-5 py-6">
                                        <div class="flex items-center justify-between">
                                            <div>
                                                <span class="ck-eyebrow">{{ __('ae97f122-0e07-4372-be66-78ec14121b1b') }}</span>
                                                <h2 class="ck-heading mt-1 text-xl" id="slide-over-title">{{ __('4f49e408-5286-45a1-899c-4d6f7cff0f7f') }}</h2>
                                            </div>
                                            <button type="button" x-ref="sidebarClose" x-on:click="sidebarOpen = false" aria-label="{{ __('d794d686-c98a-4c88-824d-da0d1ca5cb0f') }}"
                                                class="ck-focus flex h-9 w-9 items-center justify-center rounded-full bg-white text-ink/50 ring-1 ring-paper-300 transition hover:bg-rose-500 hover:text-white">
                                                <i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i>
                                            </button>
                                        </div>

                                        @auth
                                            <div class="relative mt-6 overflow-hidden rounded-[1.5rem] bg-ink p-4 text-white shadow-lg">
                                                <span class="ck-postmark absolute -right-3 -top-3 h-20 w-20 border-rose-400/50 text-rose-300/60" aria-hidden="true">
                                                    <i class="fa-solid fa-passport text-base"></i>
                                                </span>
                                                <div class="relative flex items-center gap-4">
                                                    <img src="{{ $user->avatar_url }}" alt="" class="h-12 w-12 rounded-xl border border-white/10 object-cover">
                                                    <div class="min-w-0">
                                                        <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-rose-300">{{ __('46a49e97-b236-423c-8a5f-0b6c6469772a') }}</p>
                                                        <p class="truncate font-display text-lg font-semibold">{{ $user->name }}</p>
                                                        <p class="truncate text-[11px] text-white/50">{{ $user->email }}</p>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="mt-6 space-y-1">
                                                <p class="mb-2 px-3 text-[10px] font-bold uppercase tracking-[0.18em] text-ink/40">{{ __('4f35678e-15bd-4b6a-88a2-1cf935965e35') }}</p>
                                                @foreach(array_filter([
                                                    [$dashboardRoute, 'fa-chart-pie', __('4524adcc-452f-4540-b8a8-b8e10e8208bb')],
                                                    $user->hasRole('user') ? ['user.my-bookings', 'fa-suitcase-rolling', __('682d8e2e-6d41-45d4-97b8-4efd9f3b2458')] : null,
                                                    ['profile.edit', 'fa-circle-user', __('e40283f3-cd60-4d32-927b-710fc3046492')],
                                                ]) as [$r, $icon, $label])
                                                    <a href="{{ route($r) }}" @if(request()->routeIs($r)) aria-current="page" @endif
                                                        class="ck-focus group flex items-center justify-between rounded-2xl px-3 py-3 text-sm font-semibold transition {{ request()->routeIs($r) ? 'bg-white text-rose-600 shadow-sm ring-1 ring-paper-300' : 'text-ink/70 hover:bg-white hover:text-ink' }}">
                                                        <span class="flex items-center gap-3">
                                                            <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-rose-50 text-rose-500" aria-hidden="true"><i class="fa-solid {{ $icon }} text-xs"></i></span>
                                                            {{ $label }}
                                                        </span>
                                                        <i class="fa-solid fa-chevron-right text-[10px] text-ink/25 transition-transform group-hover:translate-x-0.5" aria-hidden="true"></i>
                                                    </a>
                                                @endforeach
                                            </div>

                                            <livewire:common.system-notifications />
                                        @else
                                            <div class="mt-8 space-y-3">
                                                <div class="rounded-[1.5rem] border-2 border-dashed border-paper-300 bg-white/60 px-5 py-6 text-center">
                                                    <span class="ck-postmark mx-auto mb-3 flex h-16 w-16 border-rose-400 text-rose-500" aria-hidden="true">
                                                        <i class="fa-solid fa-passport text-base"></i>
                                                    </span>
                                                    <p class="text-sm text-ink/60">{{ __('4f241107-d0ca-44dd-8987-ffb269639247') }}</p>
                                                </div>
                                                <a href="{{ route('login') }}" class="ck-focus flex items-center justify-center rounded-2xl bg-ink py-3 text-sm font-bold text-white transition hover:bg-rose-500">
                                                    {{ __('503e15b0-e293-4079-b82c-49990b3ca255') }}
                                                </a>
                                                <a href="{{ route('register') }}" class="ck-focus flex items-center justify-center rounded-2xl bg-white py-3 text-sm font-bold text-ink ring-1 ring-paper-300 transition hover:ring-rose-300">
                                                    {{ __('0c549285-8430-4a63-ab96-0c6be136e938') }}
                                                </a>
                                            </div>
                                        @endauth
                                    </div>

                                    @auth
                                        <div class="border-t border-dashed border-paper-300 p-4">
                                            <form method="POST" action="{{ route('logout') }}">
                                                @csrf
                                                <button type="submit"
                                                    class="ck-focus flex w-full items-center justify-center gap-2 rounded-2xl bg-white py-3 text-sm font-bold text-rose-600 ring-1 ring-paper-300 transition hover:bg-rose-50 hover:ring-rose-200">
                                                    <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>
                                                    {{ __('32a25118-6576-4744-bbb4-a5169b8c88eb') }}
                                                </button>
                                            </form>
                                        </div>
                                    @endauth
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Nút menu mobile --}}
                <button type="button" x-on:click="open = !open" :aria-expanded="open.toString()" aria-controls="mobile-menu"
                    :aria-label="open ? @js(__('d794d686-c98a-4c88-824d-da0d1ca5cb0f')) : @js(__('6c03baac-ccef-4931-a537-9ce53cc23837'))"
                    class="ck-focus flex h-10 w-10 items-center justify-center rounded-full bg-white text-ink/70 shadow-sm ring-1 ring-paper-300 transition hover:bg-rose-500 hover:text-white sm:hidden">
                    <i class="fa-solid text-base" :class="open ? 'fa-xmark' : 'fa-bars'" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </div>

    {{-- ============ MENU MOBILE ============ --}}
    <div id="mobile-menu" x-show="open" style="display: none;"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 -translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-on:click.outside="open = false"
        class="ck-paper absolute inset-x-0 top-16 z-50 max-h-[calc(100vh-4rem)] overflow-y-auto border-b border-paper-300 pb-28 shadow-xl sm:hidden">

        <livewire:common.header-search-mobile />

        <ul class="space-y-1 px-4">
            @foreach($navLinks as $link)
                @php $active = request()->routeIs($link['match']); @endphp
                <li>
                    <a href="{{ route($link['route']) }}" @if($active) aria-current="page" @endif
                        class="ck-focus flex items-center gap-3 rounded-2xl px-3 py-3 text-sm font-semibold transition {{ $active ? 'bg-ink text-white' : 'bg-white text-ink ring-1 ring-paper-300' }}">
                        <span class="flex h-8 w-8 items-center justify-center rounded-xl {{ $active ? 'bg-white/10 text-rose-300' : 'bg-rose-50 text-rose-500' }}" aria-hidden="true"><i class="fa-solid {{ $link['icon'] }} text-xs"></i></span>
                        {{ $link['label'] }}
                    </a>
                </li>
            @endforeach
        </ul>

        @auth
            <div class="mx-4 mt-5 border-t border-dashed border-paper-300 pt-5">
                <div class="mb-3 flex items-center gap-3 rounded-2xl bg-ink p-3 text-white">
                    <img src="{{ $user->avatar_url }}" alt="" class="h-10 w-10 rounded-xl border border-white/10 object-cover">
                    <div class="min-w-0">
                        <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-rose-300">{{ __('46a49e97-b236-423c-8a5f-0b6c6469772a') }}</p>
                        <p class="truncate text-sm font-semibold">{{ $user->name }}</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-1">
                    <a href="{{ route($dashboardRoute) }}" class="ck-focus flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-ink/70 hover:bg-white hover:text-ink">
                        <i class="fa-solid fa-chart-pie w-5 text-rose-400" aria-hidden="true"></i> {{ __('4524adcc-452f-4540-b8a8-b8e10e8208bb') }}
                    </a>
                    @if($user->hasRole('user'))
                        <a href="{{ route('user.my-bookings') }}" class="ck-focus flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-ink/70 hover:bg-white hover:text-ink">
                            <i class="fa-solid fa-suitcase-rolling w-5 text-rose-400" aria-hidden="true"></i> {{ __('682d8e2e-6d41-45d4-97b8-4efd9f3b2458') }}
                        </a>
                    @endif
                    <a href="{{ route('profile.edit') }}" class="ck-focus flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-ink/70 hover:bg-white hover:text-ink">
                        <i class="fa-solid fa-circle-user w-5 text-rose-400" aria-hidden="true"></i> {{ __('e40283f3-cd60-4d32-927b-710fc3046492') }}
                    </a>
                </div>
            </div>
        @endauth

        <div class="mx-4 mt-5 border-t border-dashed border-paper-300 pt-5">
            <p class="mb-2 text-[10px] font-bold uppercase tracking-[0.18em] text-ink/40">{{ __('2eb0c898-3331-4522-8bda-afa3610fe248') }}</p>
            @if(app()->getLocale() == 'en')
                <a href="{{ route('change-language', 'vi') }}" lang="vi" class="ck-focus flex items-center gap-3 rounded-2xl bg-white px-3 py-2.5 text-sm font-semibold text-ink ring-1 ring-paper-300">
                    <span aria-hidden="true">🇻🇳</span> Tiếng Việt (VI)
                </a>
            @else
                <a href="{{ route('change-language', 'en') }}" lang="en" class="ck-focus flex items-center gap-3 rounded-2xl bg-white px-3 py-2.5 text-sm font-semibold text-ink ring-1 ring-paper-300">
                    <span aria-hidden="true">🇬🇧</span> English (EN)
                </a>
            @endif
        </div>

        <div class="mx-4 mt-5 border-t border-dashed border-paper-300 pt-5">
            @auth
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="ck-focus flex w-full items-center justify-center gap-2 rounded-2xl bg-white py-3 text-sm font-bold text-rose-600 ring-1 ring-rose-200">
                        <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i> {{ __('32a25118-6576-4744-bbb4-a5169b8c88eb') }}
                    </button>
                </form>
            @else
                <div class="grid grid-cols-2 gap-2">
                    <a href="{{ route('login') }}" class="ck-focus flex items-center justify-center rounded-2xl bg-ink py-3 text-sm font-bold text-white">{{ __('503e15b0-e293-4079-b82c-49990b3ca255') }}</a>
                    <a href="{{ route('register') }}" class="ck-focus flex items-center justify-center rounded-2xl bg-white py-3 text-sm font-bold text-ink ring-1 ring-paper-300">{{ __('0c549285-8430-4a63-ab96-0c6be136e938') }}</a>
                </div>
            @endauth
        </div>
    </div>
</nav>

{{-- ============ THANH ĐIỀU HƯỚNG DƯỚI ĐÁY (MOBILE) ============ --}}
<nav aria-label="{{ __('a6cb7034-eb91-4b32-b7d5-5e868f3c5c3a') }}" class="fixed inset-x-0 bottom-0 z-40 border-t border-paper-300 bg-paper/95 px-2 pb-[max(0.5rem,env(safe-area-inset-bottom))] pt-1.5 shadow-[0_-6px_20px_rgba(20,33,61,0.06)] backdrop-blur-md sm:hidden">
    <div class="relative flex items-end justify-around">
        @foreach([
            ['url' => route('home'), 'active' => request()->routeIs('home'), 'icon' => 'fa-house', 'label' => __('2ac218d5-fbfd-405a-9f28-24b1106f2de8')],
            ['url' => route('place.index'), 'active' => request()->routeIs('place.*'), 'icon' => 'fa-compass', 'label' => __('b5f5a546-459c-4d31-ba3d-3008643281a3')],
        ] as $tab)
            <a href="{{ $tab['url'] }}" @if($tab['active']) aria-current="page" @endif
                class="ck-focus flex w-16 flex-col items-center gap-1 rounded-xl py-1 transition-colors {{ $tab['active'] ? 'text-rose-600' : 'text-ink/50 hover:text-ink' }}">
                <i class="fa-solid {{ $tab['icon'] }} text-lg" aria-hidden="true"></i>
                <span class="text-[10px] font-semibold">{{ $tab['label'] }}</span>
            </a>
        @endforeach

        <a href="{{ route('user.places.create') }}" aria-label="{{ __('02f3cb2f-38e7-4400-ba58-e0c96dc17968') }}"
            class="ck-focus -mt-6 flex h-14 w-14 items-center justify-center rounded-full border-4 border-paper bg-rose-500 text-white shadow-lg shadow-rose-500/40 transition active:scale-95">
            <i class="fa-solid fa-camera-retro text-lg" aria-hidden="true"></i>
        </a>

        <a href="{{ route('itinerary.index') }}" @if(request()->routeIs('itinerary.*')) aria-current="page" @endif
            class="ck-focus flex w-16 flex-col items-center gap-1 rounded-xl py-1 transition-colors {{ request()->routeIs('itinerary.*') ? 'text-rose-600' : 'text-ink/50 hover:text-ink' }}">
            <i class="fa-solid fa-route text-lg" aria-hidden="true"></i>
            <span class="text-[10px] font-semibold">{{ __('19415a89-fb93-46ea-9c84-d527af8e8d98') }}</span>
        </a>

        @auth
            @php $meActive = request()->routeIs($dashboardRoute, 'user.*', 'hotel.dashboard', 'profile.*'); @endphp
            <a href="{{ route($dashboardRoute) }}" @if($meActive) aria-current="page" @endif
                class="ck-focus flex w-16 flex-col items-center gap-1 rounded-xl py-1 transition-colors {{ $meActive ? 'text-rose-600' : 'text-ink/50 hover:text-ink' }}">
                <img src="{{ $user->avatar_url }}" alt="" class="h-[1.15rem] w-[1.15rem] rounded-full object-cover ring-2 {{ $meActive ? 'ring-rose-500' : 'ring-paper-300' }}">
                <span class="text-[10px] font-semibold">{{ __('5bd6aef0-3c14-4ccd-973e-4ceb2f3437da') }}</span>
            </a>
        @else
            <a href="{{ route('login') }}" class="ck-focus flex w-16 flex-col items-center gap-1 rounded-xl py-1 text-ink/50 transition-colors hover:text-ink">
                <i class="fa-solid fa-user text-lg" aria-hidden="true"></i>
                <span class="text-[10px] font-semibold">{{ __('71b451ec-e221-4d46-9929-e82a836819f6') }}</span>
            </a>
        @endauth
    </div>
</nav>
