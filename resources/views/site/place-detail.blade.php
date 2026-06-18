<x-app-layout>
    @push('meta_seo')
        @php
            // Lấy ảnh đại diện chính của địa điểm, nếu không có thì lấy ảnh đầu tiên, fallback về ảnh mặc định
            $seoImage = Storage::url($place->primaryImage->image);

            // Giới hạn mô tả dưới 160 ký tự sạch (bỏ hết thẻ html nếu có) cho thẻ description
            $seoDescription = Str::limit(strip_tags($place->description), 150, '...');
        @endphp

        <title>{{ $place->title }} - Kinh Nghiệm Check-in {{ $place->city }} | CheckinNao</title>
        <meta name="description" content="Khám phá ngay {{ $place->title }} tại {{ __(config('locations.vne_provinces.' . $place->city, $place->city)) }}. {{ $seoDescription }} Xem vị trí, hình ảnh và review chi tiết từ cộng đồng CheckinNao.">
        <meta name="keywords" content="{{ $place->title }}, checkin {{ __(config('locations.vne_provinces.' . $place->city, $place->city)) }}, địa điểm sống ảo {{ __(config('locations.vne_provinces.' . $place->city, $place->city)) }}, tọa độ du lịch, kinh nghiệm checkinnao">

        <meta property="og:type" content="article"> <meta property="og:title" content="{{ $place->title }} - Toạ độ check-in cực hot tại {{ __(config('locations.vne_provinces.' . $place->city, $place->city)) }}">
        <meta property="og:description" content="{{ $seoDescription }}">
        <meta property="og:image" content="{{ $seoImage }}">
        <meta property="og:url" content="{{ request()->url() }}">
        <meta property="og:site_name" content="CheckinNao">

        <meta property="article:section" content="{{ $place->category ?? 'Địa điểm du lịch' }}">
        @if($place->updated_at)
            <meta property="article:modified_time" content="{{ $place->updated_at->toIso8601String() }}">
        @endif

        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="{{ $place->title }} - Tọa độ sống ảo cực hot">
        <meta name="twitter:description" content="{{ $seoDescription }}">
        <meta name="twitter:image" content="{{ $seoImage }}">
    @endpush
    <livewire:place-detail :place="$place" />
</x-app-layout>
