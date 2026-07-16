<x-app-layout>
    @push('meta_seo')
        <title>Nhập thông tin đặt phòng | CheckinNao</title>

        <meta name="robots" content="noindex, nofollow, noarchive">

        <meta property="og:type" content="website">
        <meta property="og:title" content="Tiến hành đặt phòng - CheckinNao">
        <meta property="og:description" content="Hoàn tất thông tin đặt phòng nghỉ, thời gian lưu trú và phương thức thanh toán an toàn tại CheckinNao.">
        <meta property="og:image" content="{{ asset('og-image.png') }}">
        <meta property="og:url" content="{{ request()->url() }}">
        <meta property="og:site_name" content="CheckinNao">

        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="Nhập thông tin đặt phòng | CheckinNao">
    @endpush
    <div class="max-w-7xl mx-auto px-4 py-10 lg:px-8">
        <livewire:booking-room :hotel="$hotel" :roomType="$roomType" />
    </div>
</x-app-layout>
