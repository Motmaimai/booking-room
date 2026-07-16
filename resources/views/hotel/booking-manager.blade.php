<x-app-layout>
    @push('meta_seo')
        <title>Quản lý đơn đặt phòng | CheckinNao</title>

        <meta name="robots" content="noindex, nofollow, noarchive">

        <meta property="og:type" content="website">
        <meta property="og:title" content="Hệ thống quản lý đặt phòng - CheckinNao">
        <meta property="og:description" content="Khu vực xử lý, tiếp nhận và điều phối danh sách đơn đặt phòng dành cho đối tác khách sạn của CheckinNao.">
        <meta property="og:image" content="{{ asset('og-image.png') }}">
        <meta property="og:url" content="{{ request()->url() }}">
        <meta property="og:site_name" content="CheckinNao">

        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="Quản lý đơn đặt phòng | CheckinNao">
    @endpush
    <livewire:hotel.booking-manager />
</x-app-layout>
