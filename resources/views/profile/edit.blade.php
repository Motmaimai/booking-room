<x-app-layout>
    @push('meta_seo')
        <title>Thiết lập tài khoản | CheckinNao</title>

        <meta name="robots" content="noindex, nofollow, noarchive">

        <meta property="og:type" content="website">
        <meta property="og:title" content="Cài đặt tài khoản cá nhân - CheckinNao">
        <meta property="og:description" content="Quản lý và cập nhật thông tin cá nhân, bảo mật mật khẩu và thiết lập tài khoản của bạn trên hệ thống CheckinNao.">
        <meta property="og:image" content="{{ asset('og-image.png') }}">
        <meta property="og:url" content="{{ request()->url() }}">
        <meta property="og:site_name" content="CheckinNao">

        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="Thiết lập tài khoản | CheckinNao">
    @endpush
    <div class="min-h-screen bg-[#f7f7f7] py-12 text-slate-100 relative overflow-hidden">

        <div class="absolute top-20 left-10 w-96 h-96 bg-rose-500/5 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute top-1/2 right-10 w-80 h-80 bg-pink-500/5 rounded-full blur-3xl pointer-events-none"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

                @if(Auth::user()->hasRole('user'))
                    <div class="lg:col-span-4 lg:sticky lg:top-6 space-y-6">
                        <livewire:user-profile-card />
                        <livewire:travel-map :user="Auth::user()" />
                    </div>
                @endif
                <div class="{{ Auth::user()->hasRole('user') ? 'lg:col-span-8' : 'lg:col-span-12 max-w-4xl mx-auto w-full' }} space-y-8">

                    <div class="transition-all duration-300 hover:shadow-rose-500/5">
                        @include('profile.partials.update-profile-information-form')
                    </div>

                    <div class="transition-all duration-300 hover:shadow-rose-500/5">
                        @include('profile.partials.update-password-form')
                    </div>

                    <div class="opacity-80 hover:opacity-100 transition-opacity duration-300">
                        @include('profile.partials.delete-user-form')
                    </div>

                </div>

            </div>
        </div>
    </div>
</x-app-layout>
