<x-app-layout>
    @push('meta_seo')
        <title>Bảng điều khiển Khách sạn | CheckinNao</title>

        <meta name="robots" content="noindex, nofollow, noarchive">

        <meta property="og:type" content="website">
        <meta property="og:title" content="Bảng điều khiển đối tác - CheckinNao">
        <meta property="og:description" content="Hệ thống quản lý thống kê, doanh thu, đơn đặt phòng và vận hành khách sạn dành cho đối tác doanh nghiệp CheckinNao.">
        <meta property="og:image" content="{{ asset('og-image.png') }}">
        <meta property="og:url" content="{{ request()->url() }}">
        <meta property="og:site_name" content="CheckinNao">

        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="Bảng điều khiển Khách sạn | CheckinNao">
    @endpush
    <livewire:hotel.dashboard />
</x-app-layout>
