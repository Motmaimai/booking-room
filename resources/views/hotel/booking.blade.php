<x-app-layout>
    @push('meta_seo')
        {{-- 1. Tiêu đề hiển thị trên Tab trình duyệt --}}
        <title>Nhập thông tin đặt phòng | CheckinNao</title>

        {{-- 2. Chỉ thị bảo mật tối đa: KHÔNG index, KHÔNG theo dấu và KHÔNG lưu cache trang biểu mẫu checkout --}}
        <meta name="robots" content="noindex, nofollow, noarchive">

        {{-- 3. Cấu hình OpenGraph cơ bản phòng trường hợp liên kết thanh toán bị lộ --}}
        <meta property="og:type" content="website">
        <meta property="og:title" content="Tiến hành đặt phòng - CheckinNao">
        <meta property="og:description" content="Hoàn tất thông tin đặt phòng nghỉ, thời gian lưu trú và phương thức thanh toán an toàn tại CheckinNao.">
        <meta property="og:image" content="{{ asset('images/default-dashboard-banner.jpg') }}">
        <meta property="og:url" content="{{ request()->url() }}">
        <meta property="og:site_name" content="CheckinNao">

        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="Nhập thông tin đặt phòng | CheckinNao">
    @endpush
    <div class="max-w-7xl mx-auto px-4 py-10 lg:px-8">
        <livewire:booking-room :hotel="$hotel" :roomType="$roomType" />
    </div>
</x-app-layout>
