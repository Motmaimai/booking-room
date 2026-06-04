<x-app-layout>
    @push('meta_seo')
        <title>Top Địa Điểm Check-in Du Lịch Cực Hot & Tọa Độ Sống Ảo - CheckinNao</title>

        <meta name="description" content="Khám phá danh sách các địa điểm check-in du lịch hot nhất, những tọa độ chụp ảnh sống ảo siêu đẹp được cộng đồng xê dịch chia sẻ và review chi tiết tại CheckinNao.">

        <meta name="keywords" content="địa điểm checkin, tọa độ sống ảo, địa điểm du lịch hot, chụp ảnh đẹp, CheckinNao places, review du lịch, kinh nghiệm checkin">

        <meta property="og:type" content="website">
        <meta property="og:title" content="Top Địa Điểm Check-in Du Lịch Cực Hot & Tọa Độ Sống Ảo - CheckinNao">
        <meta property="og:description" content="Bỏ túi ngay hàng trăm tọa độ check-in siêu lung linh và các địa điểm du lịch không thể bỏ qua cùng cộng đồng CheckinNao.">
        <meta property="og:image" content="{{ asset('images/places-banner.jpg') }}">
        <meta property="og:url" content="{{ request()->url() }}">
        <meta property="og:site_name" content="CheckinNao">

        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="Top Địa Điểm Check-in Du Lịch Cực Hot & Tọa Độ Sống Ảo - CheckinNao">
        <meta name="twitter:description" content="Khám phá những tọa độ check-in du lịch, sống ảo siêu đẹp đang dẫn đầu xu hướng hiện nay.">
        <meta name="twitter:image" content="{{ asset('images/places-banner.jpg') }}">
    @endpush

    <livewire:place-list />
</x-app-layout>
