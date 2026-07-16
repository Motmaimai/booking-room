<x-app-layout>
    @push('meta_seo')
        {{-- 1. Tiêu đề hiển thị trên Tab trình duyệt (Cá nhân hóa theo tên User) --}}
        <title>Lịch sử đặt phòng của {{ Auth::user()->name }} | CheckinNao</title>

        {{-- 2. Chỉ thị cho Google tuyệt đối KHÔNG index và KHÔNG đi theo các link trong trang này vì đây là trang cá nhân bí mật --}}
        <meta name="robots" content="noindex, nofollow">

        {{-- 3. Cấu hình OpenGraph cơ bản phòng trường hợp link dashboard bị lộ hoặc chia sẻ --}}
        <meta property="og:type" content="website">
        <meta property="og:title" content="Lịch sử đặt phòng của {{ Auth::user()->name }} - CheckinNao">
        <meta property="og:description" content="Quản lý lịch sử đặt phòng, theo dõi các kỳ nghỉ và khoảnh khắc du lịch tuyệt vời của bạn tại CheckinNao.">
        {{-- Sử dụng ảnh đại diện/bìa hoặc ảnh mặc định hệ thống --}}
        <meta property="og:image" content="{{ data_get(Auth::user(), 'cover_photo') ? asset('storage/' . Auth::user()->cover_photo) : asset('images/default-dashboard-banner.jpg') }}">
        <meta property="og:url" content="{{ request()->url() }}">
        <meta property="og:site_name" content="CheckinNao">

        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="Lịch sử đặt phòng của {{ Auth::user()->name }} | CheckinNao">
    @endpush

    <div class="max-w-7xl mx-auto px-6 py-16">
        <div class="mb-12 flex justify-between items-center">
            <div class="flex items-center gap-4">
                <a href="{{ route('user.dashboard') }}"
                class="w-12 h-12 rounded-2xl bg-white border border-slate-200 flex items-center justify-center text-slate-500 hover:text-rose-500 hover:border-rose-200 transition-all shadow-sm">
                    <i class="fa-solid fa-arrow-left"></i>
                </a>

                <div>
                    <h1 class="text-4xl font-black text-gray-900 uppercase tracking-tighter leading-tight">
                        {{ __('3c0e2d78-4e05-415b-8c06-4ef1a8b4762c') }}
                    </h1>
                    <p class="text-gray-400 font-bold italic text-sm mt-2">
                        {{ __('53bab64b-23f1-4b5f-98bd-d5f405c14b54') }}
                    </p>
                </div>
            </div>

            <div class="w-12 h-12 rounded-2xl bg-gray-900 text-white flex items-center justify-center shadow-lg">
                <i class="fa-solid fa-clock-rotate-left"></i>
            </div>
        </div>

        {{-- CẤU TRÚC LƯỚI MỚI --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-10">

            {{-- Cột trái: Danh sách đặt phòng (chiếm 2/3 không gian) --}}
            <div class="lg:col-span-2 space-y-6">
                <livewire:user.booking-history />
            </div>

            {{-- Cột phải: Thông tin Ví & Giao dịch (chiếm 1/3 không gian) --}}
            <div class="lg:col-span-1 space-y-6">
                <livewire:user.wallet-stats />
                <livewire:user.transaction-history />
            </div>

        </div>
    </div>
</x-app-layout>
