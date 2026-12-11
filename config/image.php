<?php

return [
    'browser_checkin_optimization' => (bool) env('CHECKIN_BROWSER_IMAGE_OPTIMIZATION', true),
    'metrics_enabled' => (bool) env('IMAGE_UPLOAD_METRICS', false),
    'max_pixels' => 24_000_000,
    'max_batch_files' => 30,
    'max_dimension' => 8192,
    'max_frames' => 120,
    'max_animation_pixels' => 120_000_000,
    'profiles' => [
        'checkin' => ['directory' => 'places', 'edge' => 1920, 'quality' => 88, 'kib' => 5120],
        'itinerary_cover' => ['directory' => 'itineraries', 'edge' => 1920, 'quality' => 88, 'kib' => 1024],
        'itinerary_activity' => ['directory' => 'itineraries', 'edge' => 1920, 'quality' => 88, 'kib' => 5120],
        'avatar' => ['directory' => 'avatars', 'edge' => 512, 'quality' => 85, 'kib' => 2048],
        'cover' => ['directory' => 'covers', 'edge' => 1920, 'quality' => 85, 'kib' => 5120],
        'hotel' => ['directory' => 'hotels', 'edge' => 2560, 'quality' => 90, 'kib' => 5120],
        'room' => ['directory' => 'room-types', 'edge' => 2560, 'quality' => 90, 'kib' => 2048],
        'review' => ['directory' => 'reviews', 'edge' => 1600, 'quality' => 85, 'kib' => 2048],
        'logo' => ['directory' => 'settings', 'edge' => 512, 'quality' => 100, 'kib' => 12288, 'lossless' => true],
        'banner' => ['directory' => 'blog-posts', 'edge' => 2560, 'quality' => 90, 'kib' => 12288],
        'author' => ['directory' => 'blog-authors', 'edge' => 512, 'quality' => 85, 'kib' => 12288],
        'attachment' => ['directory' => 'blog-attachments', 'edge' => 1920, 'quality' => 88, 'kib' => 12288],
    ],
];
