<x-app-layout>
    @push('meta_seo')
        <title>{{ __('d4dcbff9-d945-4ba8-a735-516f7f9b17b5') }}</title>

        <meta name="robots" content="noindex, nofollow">

        <meta property="og:type" content="website">
        <meta property="og:title" content="Chia sẻ địa điểm check-in mới của bạn - CheckinNao">
        <meta property="og:description" content="Khám phá và đóng góp những tọa độ du lịch, khách sạn và khoảnh khắc trải nghiệm tuyệt vời cùng cộng đồng CheckinNao.">
        <meta property="og:image" content="{{ asset('og-image.png') }}">
        <meta property="og:url" content="{{ request()->url() }}">
        <meta property="og:site_name" content="CheckinNao">

        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="{{ __('d4dcbff9-d945-4ba8-a735-516f7f9b17b5') }}">
    @endpush

    <livewire:user.itinerary-create />

</x-app-layout>
