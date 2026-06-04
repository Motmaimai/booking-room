<x-app-layout>
    @push('meta_seo')
        <title>Đặt Phòng Khách Sạn, Homestay Giá Tốt & Uy Tín Nhất - CheckinNao</title>

        <meta name="description" content="Tìm và đặt phòng khách sạn, homestay, resort dịch vụ chất lượng với giá ưu đãi cực tốt. Hệ thống giữ phòng nhanh chóng, an toàn và uy tín tại CheckinNao.">

        <meta name="keywords" content="đặt phòng khách sạn, đặt homestay giá rẻ, đặt phòng trực tuyến, khach san gia tot, homestay sống ảo, CheckinNao booking, homestay đẹp">

        <meta property="og:type" content="website">
        <meta property="og:title" content="Đặt Phòng Khách Sạn, Homestay Giá Tốt & Uy Tín Nhất - CheckinNao">
        <meta property="og:description" content="Hàng ngàn lựa chọn khách sạn, homestay view đẹp, giá ưu đãi đang chờ bạn. Đặt phòng nhanh chóng và an toàn cùng CheckinNao ngay!">
        <meta property="og:image" content="{{ asset('images/hotels-banner.jpg') }}">
        <meta property="og:url" content="{{ request()->url() }}">
        <meta property="og:site_name" content="CheckinNao">

        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="Đặt Phòng Khách Sạn, Homestay Giá Tốt & Uy Tín Nhất - CheckinNao">
        <meta name="twitter:description" content="Tìm phòng khách sạn, homestay ưng ý với giá tốt nhất cho chuyến đi tiếp theo của bạn.">
        <meta name="twitter:image" content="{{ asset('images/hotels-banner.jpg') }}">
    @endpush
    <livewire:hotel-list />
</x-app-layout>
