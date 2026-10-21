<x-app-layout>
    @push('meta_seo')
        @php
            $seoHotelImage = $hotel->primaryImage ? asset(Storage::url($hotel->primaryImage->image)) : asset('og-image.png');

            $seoHotelDescription = Str::limit(strip_tags($hotel->description), 150, '...');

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
    <div class="ck-paper -mx-4 md:mx-0 -mt-4 min-h-screen px-4 md:px-6 lg:px-8 pt-6 md:pt-10 pb-14">

        <livewire:hotel-detail :hotel="$hotel" />

        <div class="max-w-7xl mx-auto">
            <livewire:hotel-room-type-list :hotel="$hotel" />

            <section id="review-section" aria-labelledby="hd-reviews-title" class="mt-14 md:mt-20 scroll-mt-24">
                <div class="mb-8 max-w-2xl space-y-2">
                    <span class="ck-eyebrow">{{ __('681adc5e-2bba-4a12-9ea1-ff7d29e96bba') }}</span>
                    <h2 id="hd-reviews-title" class="ck-heading text-2xl md:text-4xl">{{ __('4d2db870-4aae-46fc-b8fa-2ce6c6af4aec') }}</h2>
                    <p class="text-sm leading-relaxed text-ink/60">{{ __('3c80eb28-44a6-421f-8f3f-b4e861b1ef2c') }}</p>
                </div>

                <div class="grid grid-cols-1 gap-10 lg:grid-cols-5 lg:gap-12">
                    <div class="lg:col-span-3">
                        <livewire:hotel-reviews-list :hotel="$hotel" />
                    </div>
                    <div class="lg:col-span-2">
                        <div class="lg:sticky lg:top-24">
                            <livewire:hotel-reviews :hotel="$hotel" />
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
