<x-app-layout>
    @push('meta_seo')
        {{-- 1. Tiêu đề hiển thị trên Tab trình duyệt --}}
        <title>Thiết lập Khách sạn & Phòng | CheckinNao</title>

        {{-- 2. Chỉ thị bảo mật tối đa: KHÔNG index và KHÔNG lưu cache trang quản trị này --}}
        <meta name="robots" content="noindex, nofollow, noarchive">

        {{-- 3. Cấu hình OpenGraph cơ bản phòng trường hợp liên kết nội bộ bị lộ --}}
        <meta property="og:type" content="website">
        <meta property="og:title" content="Hệ thống quản lý đối tác - CheckinNao">
        <meta property="og:description" content="Khu vực cấu hình thông tin khách sạn, phòng nghỉ và tiện ích dành cho đối tác doanh nghiệp của CheckinNao.">
        <meta property="og:image" content="{{ asset('og-image.png') }}">
        <meta property="og:url" content="{{ request()->url() }}">
        <meta property="og:site_name" content="CheckinNao">

        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="Thiết lập Khách sạn & Phòng | CheckinNao">
    @endpush
    <div class="min-h-screen bg-[#f7f7f7] py-12">
        <div class="max-w-5xl mx-auto px-6">
            <div class="flex justify-between items-end mb-8">
                <div>
                    <h1 class="text-3xl font-semibold text-[#222222]">{{ __('610361e3-9179-4668-b7c4-7c2128d74cb3') }}</h1>
                    <p class="text-gray-500 mt-2">{{ __('9cf2f4ae-5162-47de-a216-fa4935a8b1c6') }}</p>
                </div>
                <span class="text-sm font-medium bg-blue-100 text-blue-700 px-3 py-1 rounded-full">{{ __('389f5b09-6f18-41b8-9cbc-cce1e2125a03') }}</span>
            </div>

            <div class="space-y-8">
                <livewire:hotel.info-manager :hotel="$hotel" />

                 <livewire:hotel.image-manager :hotel="$hotel" />

                <livewire:hotel.room-type-manager :hotel="$hotel" />

                <livewire:hotel.amenities-manager :hotel="$hotel" />

            </div>
        </div>
    </div>

</x-app-layout>
