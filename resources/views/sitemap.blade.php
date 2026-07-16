<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <!-- Trang tĩnh -->
    <url><loc>{{ url('/') }}</loc><changefreq>daily</changefreq></url>
    <url><loc>{{ url('/hotels') }}</loc><changefreq>daily</changefreq></url>
    <url><loc>{{ url('/places') }}</loc><changefreq>daily</changefreq></url>
    <url><loc>{{ url('/itineraries') }}</loc><changefreq>daily</changefreq></url>

    <!-- Trang động: Địa điểm -->
    @foreach ($places as $place)
    <url>
        <loc>{{ route('place.detail', $place->slug) }}</loc>
        <lastmod>{{ $place->updated_at->format('Y-m-d') }}</lastmod>
    </url>
    @endforeach

    <!-- Trang động: Khách sạn -->
    @foreach ($hotels as $hotel)
    <url>
        <loc>{{ route('hotel.detail', $hotel->slug) }}</loc>
        <lastmod>{{ $hotel->updated_at->format('Y-m-d') }}</lastmod>
    </url>
    @endforeach

    <!-- Trang động: Lịch trình -->
    @foreach ($itineraries as $itinerary)
    <url>
        <loc>{{ route('itinerary.detail', $itinerary->slug) }}</loc>
        <lastmod>{{ $itinerary->updated_at->format('Y-m-d') }}</lastmod>
    </url>
    @endforeach
</urlset>
