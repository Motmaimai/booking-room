<x-app-layout>
    @push('meta_seo')
        @php
            // 1. Xử lý ảnh đại diện của khách sạn
            $seoHotelImage = Storage::url($hotel->primaryImage->image);

            // 2. Làm sạch và giới hạn chuỗi mô tả (bỏ thẻ html)
            $seoHotelDescription = Str::limit(strip_tags($hotel->description), 150, '...');

            // 3. Lấy giá thấp nhất từ danh sách phòng để làm highlight SEO (nếu có)
            $minPrice = $hotel->roomTypes->where('is_active', true)->min('price');
            $priceText = $minPrice ? 'Giá chỉ từ ' . number_format($minPrice) . 'đ/đêm.' : '';
        @endphp

        <title>Đặt Phòng {{ $hotel->name }} {{ $hotel->city }} Giá Tốt Nhất | CheckinNao</title>
        <meta name="description" content="Đặt phòng {{ $hotel->name }} tại {{ $hotel->city }} nhận ngay ưu đãi giá tốt nhất. {{ $priceText }} {{ $seoHotelDescription }} Giữ phòng nhanh chóng, an toàn tại CheckinNao.">
        <meta name="keywords" content="{{ $hotel->name }}, đặt phòng {{ $hotel->name }}, homestay {{ $hotel->city }}, khách sạn {{ $hotel->city }}, giá phòng {{ $hotel->name }}, checkinnao booking">

        <meta property="og:type" content="website">
        <meta property="og:title" content="Đặt Phòng {{ $hotel->name }} - View Đẹp, Giá Tốt Tại {{ $hotel->city }}">
        <meta property="og:description" content="{{ $priceText }} {{ $seoHotelDescription }}">
        <meta property="og:image" content="{{ $seoHotelImage }}">
        <meta property="og:url" content="{{ request()->url() }}">
        <meta property="og:site_name" content="CheckinNao">

        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="Đặt Phòng {{ $hotel->name }} - {{ $hotel->city }}">
        <meta name="twitter:description" content="{{ $priceText }} {{ $seoHotelDescription }}">
        <meta name="twitter:image" content="{{ $seoHotelImage }}">

        <script type="application/ld+json">
        {
          "@@context": "https://schema.org",
          "@@type": "Hotel",
          "name": "{{ $hotel->name }}",
          "description": "{{ $seoHotelDescription }}",
          "address": {
            "@@type": "PostalAddress",
            "streetAddress": "{{ $hotel->address }}",
            "addressLocality": "{{ $hotel->city }}",
            "addressCountry": "VN"
          },
          "image": "{{ $seoHotelImage }}",
          "url": "{{ request()->url() }}"
          @if($minPrice),
          "priceRange": "{{ number_format($minPrice) }} VND"
          @endif
        }
        </script>
    @endpush
    <div class="max-w-[1200px] mx-auto px-6 py-8">

        <livewire:hotel-detail :hotel="$hotel" />

        <livewire:hotel-room-type-list :hotel="$hotel" />

        <section id="review-section" class="mt-16 border-t pt-16">
            <div class="max-w-7xl mx-auto px-4">
                <h2 class="text-3xl font-bold mb-8">{{ __('4d2db870-4aae-46fc-b8fa-2ce6c6af4aec') }}</h2>
                <livewire:hotel-reviews :hotel="$hotel" />

                <div class="mt-20">
                    <livewire:hotel-reviews-list :hotel="$hotel" />
                </div>
            </div>
        </section>
    </div>
</x-app-layout>
