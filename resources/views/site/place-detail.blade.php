<x-app-layout>
    @push('meta_seo')
        @php
            $seoImage = $place->primaryImage ? url(Storage::url($place->primaryImage->image)) : url('og-image.png');
            $seoDescription = Str::limit(strip_tags($place->description), 150, '...');
            $cityName = $place->province ? $place->province->name : '';
        @endphp

        <title>{{ $place->title }} - Kinh Nghiệm Check-in {{ $cityName }} | CheckinNao</title>
        <meta name="description" content="Khám phá ngay {{ $place->title }} tại {{ $cityName }}. {{ $seoDescription }} Xem vị trí, hình ảnh và review chi tiết từ cộng đồng CheckinNao.">
        <meta name="keywords" content="{{ $place->title }}, checkin {{ $cityName }}, địa điểm sống ảo {{ $cityName }}, tọa độ du lịch, kinh nghiệm checkinnao">
        <link rel="canonical" href="{{ url()->current() }}">

        <meta property="og:type" content="article">
        <meta property="og:title" content="{{ $place->title }} - Toạ độ check-in cực hot tại {{ $cityName }}">
        <meta property="og:description" content="{{ $seoDescription }}">
        <meta property="og:image" content="{{ $seoImage }}">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="article:section" content="{{ $place->category?->name ?? 'Địa điểm du lịch' }}">
        @if($place->updated_at)
            <meta property="article:modified_time" content="{{ $place->updated_at->toIso8601String() }}">
        @endif

        <script type="application/ld+json">
        {
            "@@context": "https://schema.org",
            "@@type": "TouristDestination",
            "name": "{{ addslashes($place->title) }}",
            "description": "{{ addslashes($seoDescription) }}",
            "image": "{{ $seoImage }}",
            "url": "{{ url()->current() }}",
            "address": {
                "@@type": "PostalAddress",
                "addressLocality": "{{ addslashes($cityName) }}",
                "addressCountry": "VN"
            },
            "publisher": {
                "@@type": "Organization",
                "name": "CheckinNao",
                "url": "{{ url('/') }}"
            }
        }
        </script>
    @endpush
    <livewire:place-detail :place="$place" />
    <livewire:common.share-modal />
</x-app-layout>
