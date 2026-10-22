<x-app-layout>
    @push('meta_seo')
        <title>Danh Sách Yêu Thích - Địa Điểm & Lịch Trình Đã Lưu | CheckinNao</title>
        <meta name="description" content="Quản lý và xem lại các không gian check-in, quán xá và lịch trình du lịch cá nhân mà bro đã lưu lại trên CheckinNao.">
        <meta name="robots" content="noindex, nofollow">

        <link rel="canonical" href="{{ url()->current() }}">

        <meta property="og:type" content="website">
        <meta property="og:title" content="Danh Sách Yêu Thích | CheckinNao">
        <meta property="og:description" content="Quản lý các địa điểm và lịch trình du lịch cá nhân đã lưu.">
        <meta property="og:image" content="{{ asset('og-image.png') }}">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="og:site_name" content="CheckinNao">
    @endpush

    <div class="ck-paper -mx-4 md:mx-0 -mt-4 min-h-screen px-4 md:px-6 lg:px-8 pt-6 md:pt-10 pb-16"
        x-data="{
            activeTab: ['places', 'itineraries'].includes(location.hash.slice(1)) ? location.hash.slice(1) : 'places',
            select(tab) { this.activeTab = tab; history.replaceState(null, '', '#' + tab); },
            move(dir) { this.select(this.activeTab === 'places' ? 'itineraries' : 'places'); this.$nextTick(() => document.getElementById('fav-tab-' + this.activeTab)?.focus()); }
        }">
        <div class="mx-auto max-w-7xl">

            <header class="mb-6 flex flex-col gap-5 md:mb-8 md:flex-row md:items-end md:justify-between">
                <div class="max-w-2xl space-y-2">
                    <span class="ck-eyebrow">{{ __('590a407d-fa26-4bbe-92ec-e61975385159') }}</span>
                    <h1 class="ck-heading text-[2rem] sm:text-4xl lg:text-5xl">
                        {{ __('f186fe42-2428-469c-8415-76dae2c745db') }}
                        <span class="relative inline-block italic text-rose-500">{{ __('1b22e816-2c2d-40af-b9a1-0654f153c798') }}
                            <svg class="absolute -bottom-2 left-0 h-3 w-full text-stamp-gold" viewBox="0 0 300 12" preserveAspectRatio="none" aria-hidden="true">
                                <path d="M2 9 C 60 2, 140 2, 298 7" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round"/>
                            </svg>
                        </span>
                    </h1>
                    <p class="text-sm leading-relaxed text-ink/60 md:text-base">{{ __('5fda0dca-8130-4af0-862b-c06aecb90cfa') }}</p>
                </div>

                <div role="tablist" aria-label="{{ __('158be586-677f-4564-b457-60d16372585b') }}" class="grid grid-cols-2 gap-1 rounded-full bg-white p-1.5 shadow-sm ring-1 ring-paper-300 sm:w-fit"
                    x-on:keydown.arrow-right.prevent="move(1)" x-on:keydown.arrow-left.prevent="move(-1)">
                    <button type="button" role="tab" id="fav-tab-places" aria-controls="fav-panel-places"
                        :aria-selected="(activeTab === 'places').toString()" :tabindex="activeTab === 'places' ? 0 : -1"
                        x-on:click="select('places')"
                        :class="activeTab === 'places' ? 'bg-ink text-white shadow' : 'text-ink/60 hover:text-ink'"
                        class="ck-focus flex items-center justify-center gap-2 rounded-full px-5 py-2.5 text-sm font-bold transition">
                        <i class="fa-solid fa-camera-retro" :class="activeTab === 'places' ? 'text-rose-300' : 'text-rose-500'" aria-hidden="true"></i>
                        {{ __('6d08b397-6771-472a-85a0-e6046948f553') }}
                    </button>
                    <button type="button" role="tab" id="fav-tab-itineraries" aria-controls="fav-panel-itineraries"
                        :aria-selected="(activeTab === 'itineraries').toString()" :tabindex="activeTab === 'itineraries' ? 0 : -1"
                        x-on:click="select('itineraries')"
                        :class="activeTab === 'itineraries' ? 'bg-ink text-white shadow' : 'text-ink/60 hover:text-ink'"
                        class="ck-focus flex items-center justify-center gap-2 rounded-full px-5 py-2.5 text-sm font-bold transition">
                        <i class="fa-solid fa-route" :class="activeTab === 'itineraries' ? 'text-teal-300' : 'text-stamp-teal'" aria-hidden="true"></i>
                        {{ __('1e95cc48-45fd-4ff9-8f86-364be2632529') }}
                    </button>
                </div>
            </header>

            <div id="fav-panel-places" role="tabpanel" aria-labelledby="fav-tab-places" x-show="activeTab === 'places'" x-transition.opacity>
                <livewire:user.favorite-places />
            </div>

            <div id="fav-panel-itineraries" role="tabpanel" aria-labelledby="fav-tab-itineraries" x-show="activeTab === 'itineraries'" x-transition.opacity style="display: none;">
                <livewire:user.favorite-itinerary />
            </div>
        </div>
    </div>
</x-app-layout>
