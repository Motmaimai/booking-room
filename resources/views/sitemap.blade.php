<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url><loc>{{ route('home') }}</loc><changefreq>daily</changefreq></url>
    <url><loc>{{ route('hotel.index') }}</loc><changefreq>daily</changefreq></url>
    <url><loc>{{ route('place.index') }}</loc><changefreq>daily</changefreq></url>
    <url><loc>{{ route('itinerary.index') }}</loc><changefreq>daily</changefreq></url>

    @foreach ($places as $place)
    <url>
        <loc>{{ route('place.detail', $place->slug) }}</loc>
        <lastmod>{{ $place->updated_at->format('Y-m-d') }}</lastmod>
    </url>
    @endforeach

    @foreach ($hotels as $hotel)
    <url>
        <loc>{{ route('hotel.detail', $hotel->slug) }}</loc>
        <lastmod>{{ $hotel->updated_at->format('Y-m-d') }}</lastmod>
    </url>
    @endforeach

    @foreach ($itineraries as $itinerary)
    <url>
        <loc>{{ route('itinerary.detail', $itinerary->slug) }}</loc>
        <lastmod>{{ $itinerary->updated_at->format('Y-m-d') }}</lastmod>
    </url>
    @endforeach
</urlset>
