<x-app-layout>
    @push('meta_seo')
        @php
            $seoImage = $itinerary->thumbnail ? url('storage/'.$itinerary->thumbnail) : url('og-image.png');
            $seoDescription = Str::limit(strip_tags($itinerary->description), 150, '...');
        @endphp

        <title>{{ $itinerary->title }} - Lịch trình du lịch {{ $itinerary->days->count() }} ngày | CheckinNao</title>
        <meta name="description" content="{{ $seoDescription }}">
        <meta name="keywords" content="{{ $itinerary->title }}, lịch trình du lịch, kinh nghiệm du lịch, hướng dẫn di chuyển, CheckinNao, {{ $itinerary->user->name }}">
        <link rel="canonical" href="{{ url()->current() }}">

        <!-- Open Graph -->
        <meta property="og:type" content="article">
        <meta property="og:title" content="{{ $itinerary->title }} - Lịch trình khám phá cực chất">
        <meta property="og:description" content="{{ $seoDescription }}">
        <meta property="og:image" content="{{ $seoImage }}">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="og:site_name" content="CheckinNao">
        <meta property="article:author" content="{{ $itinerary->user->name }}">
        @if($itinerary->updated_at)
            <meta property="article:modified_time" content="{{ $itinerary->updated_at->toIso8601String() }}">
        @endif

        <!-- Schema Markup: TravelItinerary -->
        <script type="application/ld+json">
            {
                "@@context": "https://schema.org",
                "@@type": "CreativeWork",
                "headline": "{{ addslashes($itinerary->title) }}",
                "description": "{{ addslashes($seoDescription) }}",
                "image": "{{ $seoImage }}",
                "author": {
                    "@@type": "Person",
                    "name": "{{ addslashes($itinerary->user->name) }}"
                },
                "datePublished": "{{ $itinerary->created_at->toIso8601String() }}",
                "dateModified": "{{ $itinerary->updated_at->toIso8601String() }}",
                "publisher": {
                    "@@type": "Organization",
                    "name": "CheckinNao",
                    "url": "{{ url('/') }}"
                }
            }
        </script>
    @endpush

    <livewire:itinerary-detail :itinerary="$itinerary" />
</x-app-layout>
