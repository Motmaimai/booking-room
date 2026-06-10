<x-app-layout>
    @push('meta_seo')
        {{-- 1. Tiêu đề hiển thị trên Tab trình duyệt --}}
        <title>Quản lý đơn đặt phòng | CheckinNao</title>

        {{-- 2. Chỉ thị bảo mật tối đa: KHÔNG index, KHÔNG theo dấu và KHÔNG lưu cache trang quản trị --}}
        <meta name="robots" content="noindex, nofollow, noarchive">

        {{-- 3. Cấu hình OpenGraph cơ bản phòng trường hợp liên kết nội bộ bị lộ ra ngoài --}}
        <meta property="og:type" content="website">
        <meta property="og:title" content="Hệ thống quản lý đặt phòng - CheckinNao">
        <meta property="og:description" content="Khu vực xử lý, tiếp nhận và điều phối danh sách đơn đặt phòng dành cho đối tác khách sạn của CheckinNao.">
        <meta property="og:image" content="{{ asset('images/default-dashboard-banner.jpg') }}">
        <meta property="og:url" content="{{ request()->url() }}">
        <meta property="og:site_name" content="CheckinNao">

        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="Quản lý đơn đặt phòng | CheckinNao">
    @endpush
    <livewire:hotel.booking-manager />
</x-app-layout>
