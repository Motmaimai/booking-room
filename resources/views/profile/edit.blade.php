<x-app-layout>
    @push('meta_seo')
        {{-- 1. Tiêu đề hiển thị trên Tab trình duyệt --}}
        <title>Thiết lập tài khoản | CheckinNao</title>

        {{-- 2. Chỉ thị cho Google TUYỆT ĐỐI KHÔNG index và KHÔNG đi theo link trong trang cấu hình này --}}
        <meta name="robots" content="noindex, nofollow, noarchive">

        {{-- 3. Cấu hình OpenGraph cơ bản phòng trường hợp link nội bộ này bị chia sẻ (Bot vẫn chặn không xem được) --}}
        <meta property="og:type" content="website">
        <meta property="og:title" content="Cài đặt tài khoản cá nhân - CheckinNao">
        <meta property="og:description" content="Quản lý và cập nhật thông tin cá nhân, bảo mật mật khẩu và thiết lập tài khoản của bạn trên hệ thống CheckinNao.">
        <meta property="og:image" content="{{ asset('images/default-dashboard-banner.jpg') }}">
        <meta property="og:url" content="{{ request()->url() }}">
        <meta property="og:site_name" content="CheckinNao">

        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="Thiết lập tài khoản | CheckinNao">
    @endpush
    <!-- Thiết lập background tối đồng bộ với hệ thống kính mờ -->
    <div class="min-h-screen bg-[#070a13] py-12 text-slate-100 relative overflow-hidden">

        <!-- Các dải đèn Neon định hình không gian mạng xã hội viễn tưởng -->
        <div class="absolute top-20 left-10 w-96 h-96 bg-rose-500/5 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute top-1/2 right-10 w-80 h-80 bg-pink-500/5 rounded-full blur-3xl pointer-events-none"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">

            <!-- BỐ CỤC LAYOUT 2 CỘT MẠNG XÃ HỘI (BENTO GRID) -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

                <!-- ================= CỘT TRÁI (4 COLUMNS): COMPONENT LIVEWIRE GAMER PROFILE ================= -->
                @if(Auth::user()->hasRole('user'))
                    <!-- ================= CỘT TRÁI (4 COLUMNS): CHỈ HIỂN THỊ CHO PHƯỢT THỦ (USER) ================= -->
                    <div class="lg:col-span-4 lg:sticky lg:top-6 space-y-6">
                        <livewire:user-profile-card />
                        <livewire:travel-map :user="Auth::user()" />
                    </div>
                @endif
                <!-- ================= CỘT PHẢI (8 COLUMNS): BIỂU MẪU CẤU HÌNH CHI TIẾT ================= -->
                <div class="{{ Auth::user()->hasRole('user') ? 'lg:col-span-8' : 'lg:col-span-12 max-w-4xl mx-auto w-full' }} space-y-8">

                    <!-- Khối 1: Cập nhật thông tin cá nhân & Avatar -->
                    <div class="transition-all duration-300 hover:shadow-rose-500/5">
                        @include('profile.partials.update-profile-information-form')
                    </div>

                    <!-- Khối 2: Cấu hình mật mã an toàn -->
                    <div class="transition-all duration-300 hover:shadow-rose-500/5">
                        @include('profile.partials.update-password-form')
                    </div>

                    <!-- Khối 3: Vùng nguy hiểm / Xóa tài khoản (Làm nhỏ gọn, tinh giản lại) -->
                    <div class="opacity-80 hover:opacity-100 transition-opacity duration-300">
                        @include('profile.partials.delete-user-form')
                    </div>

                </div>

            </div>
        </div>
    </div>
</x-app-layout>
