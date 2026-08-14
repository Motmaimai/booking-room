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

    <div class="max-w-7xl mx-auto my-4" x-data="{ activeTab: 'places' }">
        <div class="mb-6 md:mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl md:text-3xl font-black text-slate-900 tracking-tight flex items-center gap-2.5">
                    <span>📌</span> <span>Danh Sách Yêu Thích</span>
                </h1>
                <p class="text-xs md:text-sm font-bold text-slate-400 mt-1">Quản lý các không gian, quán xá và lộ trình du lịch bro đã bookmark lại.</p>
            </div>

            <div class="grid grid-cols-2 sm:flex sm:items-center p-1.5 bg-slate-100 rounded-2xl border border-slate-200/60 shadow-inner w-full sm:w-fit">
                <button @click="activeTab = 'places'"
                    :class="activeTab === 'places' ? 'bg-white text-slate-900 shadow-md font-black sm:scale-105' : 'text-slate-500 font-bold hover:text-slate-800'"
                    class="flex items-center justify-center gap-2 px-4 sm:px-5 py-2.5 rounded-xl text-xs uppercase tracking-wider transition-all duration-300">
                    <i class="fa-solid fa-location-dot text-rose-500"></i>
                    <span>Địa điểm</span>
                </button>

                <button @click="activeTab = 'itineraries'"
                    :class="activeTab === 'itineraries' ? 'bg-white text-slate-900 shadow-md font-black sm:scale-105' : 'text-slate-500 font-bold hover:text-slate-800'"
                    class="flex items-center justify-center gap-2 px-4 sm:px-5 py-2.5 rounded-xl text-xs uppercase tracking-wider transition-all duration-300">
                    <i class="fa-solid fa-map-location-dot text-amber-500"></i>
                    <span>Lịch trình</span>
                </button>
            </div>
        </div>

        <div x-show="activeTab === 'places'" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0">
            <livewire:user.favorite-places />
        </div>

        <div x-show="activeTab === 'itineraries'" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" style="display: none;">
            <livewire:user.favorite-itinerary />
        </div>
    </div>
</x-app-layout>
