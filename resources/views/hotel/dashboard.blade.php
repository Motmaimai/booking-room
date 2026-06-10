<x-app-layout>
    @push('meta_seo')
        {{-- 1. Tiêu đề hiển thị trên Tab trình duyệt --}}
        <title>Bảng điều khiển Khách sạn | CheckinNao</title>

        {{-- 2. Chỉ thị bảo mật tối đa: KHÔNG index, KHÔNG theo dấu link và KHÔNG lưu cache trang quản trị --}}
        <meta name="robots" content="noindex, nofollow, noarchive">

        {{-- 3. Cấu hình OpenGraph cơ bản phòng trường hợp liên kết nội bộ bị chia sẻ --}}
        <meta property="og:type" content="website">
        <meta property="og:title" content="Bảng điều khiển đối tác - CheckinNao">
        <meta property="og:description" content="Hệ thống quản lý thống kê, doanh thu, đơn đặt phòng và vận hành khách sạn dành cho đối tác doanh nghiệp CheckinNao.">
        <meta property="og:image" content="{{ asset('images/default-dashboard-banner.jpg') }}">
        <meta property="og:url" content="{{ request()->url() }}">
        <meta property="og:site_name" content="CheckinNao">

        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="Bảng điều khiển Khách sạn | CheckinNao">
    @endpush
    <livewire:hotel.dashboard />
</x-app-layout>
