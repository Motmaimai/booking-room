<x-app-layout>
    @push('meta_seo')
        <title>{{ $user->name }} - Hồ Sơ Phượt Thủ Bậc Thầy | CheckinNao</title>

        <meta name="description" content="Xem bản đồ hành trình xê dịch và danh sách {{ $user->places()->count() }} tọa độ check-in siêu đỉnh của {{ $user->name }} trên mạng xã hội du lịch CheckinNao.">

        <meta name="keywords" content="{{ Str::slug($user->name, ' ') }}, hồ sơ phượt thủ, bản đồ hành trình, địa điểm checkin {{ Str::slug($user->name, ' ') }}, checkinnao, kinh nghiệm du lịch">

        <meta property="og:type" content="profile">
        <meta property="og:profile:username" content="{{ $user->username ?? Str::slug($user->name, '') }}">
        <meta property="og:title" content="Khám phá bản đồ xê dịch của {{ $user->name }} 🎒">
        <meta property="og:description" content="{{ $user->bio ?? 'Ghé thăm trang cá nhân CheckinNao để xem những tọa độ sống ảo cực chill và hành trình chinh phục các tỉnh thành Việt Nam!' }}">

        <meta property="og:image" content="{{ $user->cover_photo ? $user->cover_photo_url : ($user->avatar ? $user->avatar_url : asset('images/default-profile-share.jpg')) }}">
        <meta property="og:url" content="{{ request()->url() }}">
        <meta property="og:site_name" content="CheckinNao">

        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="Hồ Sơ Hành Trình Của {{ $user->name }} | CheckinNao">
        <meta name="twitter:description" content="Khám phá ngay bộ sưu tập điểm đến và tiến trình chinh phục bản đồ Việt Nam của {{ $user->name }}.">
        <meta name="twitter:image" content="{{ $user->cover_photo ? Storage::url($user->cover_photo) : ($user->avatar ? $user->avatar_url : asset('images/default-profile-share.jpg')) }}">
    @endpush
    <div class="ck-paper -mx-4 md:mx-0 -mt-4 min-h-screen px-4 md:px-6 lg:px-8 pt-4 md:pt-6 pb-16">

        <livewire:user.profile-header :user="$user" />

        <div class="max-w-7xl mx-auto mt-10" x-data="{ activeTab: 'places' }">
            <div role="tablist" aria-label="{{ __('f461abb9-4bbd-4c89-8f1d-9b89c0bba270') }}" class="mx-2 mb-6 inline-flex gap-1 rounded-2xl bg-white p-1.5 shadow-sm ring-1 ring-ink/5 sm:mx-6 md:mx-10">
                <button type="button" role="tab" id="profile-tab-places" aria-controls="profile-panel-places"
                        :aria-selected="(activeTab === 'places').toString()" :tabindex="activeTab === 'places' ? 0 : -1"
                        @click="activeTab = 'places'" @keydown.arrow-right.prevent="activeTab = 'itineraries'; $nextTick(() => $refs.tabItins.focus())"
                        x-ref="tabPlaces"
                        :class="activeTab === 'places' ? 'bg-ink text-white shadow' : 'text-ink/60 hover:bg-paper-100 hover:text-ink'"
                        class="ck-focus flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-bold transition">
                    <i class="fa-solid fa-camera-retro" aria-hidden="true"></i> {{ __('b4e3c0c6-bd61-4e8c-8e05-90c882a9a4c8') }}
                    <span class="rounded-full px-2 py-0.5 text-[11px] tabular-nums" :class="activeTab === 'places' ? 'bg-white/15' : 'bg-paper-100'">{{ $user->places()->count() }}</span>
                </button>
                <button type="button" role="tab" id="profile-tab-itins" aria-controls="profile-panel-itins"
                        :aria-selected="(activeTab === 'itineraries').toString()" :tabindex="activeTab === 'itineraries' ? 0 : -1"
                        @click="activeTab = 'itineraries'" @keydown.arrow-left.prevent="activeTab = 'places'; $nextTick(() => $refs.tabPlaces.focus())"
                        x-ref="tabItins"
                        :class="activeTab === 'itineraries' ? 'bg-ink text-white shadow' : 'text-ink/60 hover:bg-paper-100 hover:text-ink'"
                        class="ck-focus flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-bold transition">
                    <i class="fa-solid fa-book-open" aria-hidden="true"></i> {{ __('738c0bd1-fbcd-481c-921f-e3dfb4abb4ad') }}
                    <span class="rounded-full px-2 py-0.5 text-[11px] tabular-nums" :class="activeTab === 'itineraries' ? 'bg-white/15' : 'bg-paper-100'">{{ $user->itineraries()->count() }}</span>
                </button>
            </div>

            <div id="profile-panel-places" role="tabpanel" aria-labelledby="profile-tab-places" x-show="activeTab === 'places'" class="mx-2 sm:mx-6 md:mx-10">
                <livewire:user.profile-place-list :user="$user" />
            </div>

            <div id="profile-panel-itins" role="tabpanel" aria-labelledby="profile-tab-itins" x-show="activeTab === 'itineraries'" style="display: none;" class="mx-2 sm:mx-6 md:mx-10">
                <livewire:user.profile-itinerary-list :user="$user" />
            </div>
        </div>

    </div>
</x-app-layout>
