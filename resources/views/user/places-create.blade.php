<x-app-layout>
    @push('meta_seo')
        {{-- 1. Tiêu đề hiển thị trên Tab trình duyệt --}}
        <title>Tạo địa điểm mới | CheckinNao</title>

        {{-- 2. Chỉ thị cho Google tuyệt đối KHÔNG index trang biểu mẫu tạo nội dung này --}}
        <meta name="robots" content="noindex, nofollow">

        {{-- 3. Cấu hình OpenGraph dự phòng trong trường hợp link nội bộ bị chia sẻ --}}
        <meta property="og:type" content="website">
        <meta property="og:title" content="Chia sẻ địa điểm check-in mới của bạn - CheckinNao">
        <meta property="og:description" content="Khám phá và đóng góp những tọa độ du lịch, khách sạn và khoảnh khắc trải nghiệm tuyệt vời cùng cộng đồng CheckinNao.">
        <meta property="og:image" content="{{ asset('images/default-dashboard-banner.jpg') }}">
        <meta property="og:url" content="{{ request()->url() }}">
        <meta property="og:site_name" content="CheckinNao">

        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="Tạo địa điểm mới | CheckinNao">
    @endpush
    <livewire:user.place-create />
</x-app-layout>
