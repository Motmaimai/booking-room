<x-app-layout>
    @push('meta_seo')
        {{-- 1. Tiêu đề hiển thị trên Tab trình duyệt (Cá nhân hóa theo tên User) --}}
        <title>Dashboard của {{ Auth::user()->name }} | CheckinNao</title>

        {{-- 2. Chỉ thị cho Google tuyệt đối KHÔNG index và KHÔNG đi theo các link trong trang này --}}
        <meta name="robots" content="noindex, nofollow">

        {{-- 3. Cấu hình OpenGraph cơ bản phòng trường hợp link dashboard bị lộ hoặc chia sẻ (Bot vẫn không xem được nhưng cấu trúc chuẩn) --}}
        <meta property="og:type" content="website">
        <meta property="og:title" content="Không gian sáng tạo của {{ Auth::user()->name }} - CheckinNao">
        <meta property="og:description" content="Quản lý những dấu chân, hình ảnh check-in và khoảnh khắc du lịch tuyệt vời của bạn tại CheckinNao.">
        {{-- Sử dụng chính ảnh cover của user làm ảnh share link nếu có --}}
        <meta property="og:image" content="{{ Auth::user()->cover_photo ? asset('storage/' . Auth::user()->cover_photo_url) : asset('images/default-dashboard-banner.jpg') }}">
        <meta property="og:url" content="{{ request()->url() }}">
        <meta property="og:site_name" content="CheckinNao">

        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="Dashboard của {{ Auth::user()->name }} | CheckinNao">
    @endpush
    <livewire:user.dashboard />
</x-app-layout>
