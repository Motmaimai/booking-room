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
        'checkin' => ['directory' => 'places', 'edge' => 1920, 'quality' => 82, 'kib' => 5120, 'variants' => true],
        'itinerary_cover' => ['directory' => 'itineraries', 'edge' => 1920, 'quality' => 82, 'kib' => 1024, 'variants' => true],
        'itinerary_activity' => ['directory' => 'itineraries', 'edge' => 1920, 'quality' => 82, 'kib' => 5120, 'variants' => true],
        'avatar' => ['directory' => 'avatars', 'edge' => 512, 'quality' => 85, 'kib' => 2048, 'variants' => true],
        'cover' => ['directory' => 'covers', 'edge' => 1920, 'quality' => 82, 'kib' => 5120, 'variants' => true],
        'hotel' => ['directory' => 'hotels', 'edge' => 2560, 'quality' => 85, 'kib' => 5120, 'variants' => true],
        'room' => ['directory' => 'room-types', 'edge' => 2560, 'quality' => 85, 'kib' => 2048, 'variants' => true],
        'review' => ['directory' => 'reviews', 'edge' => 1600, 'quality' => 82, 'kib' => 2048, 'variants' => true],
        'logo' => ['directory' => 'settings', 'edge' => 512, 'quality' => 100, 'kib' => 12288, 'lossless' => true],
        'banner' => ['directory' => 'blog-posts', 'edge' => 2560, 'quality' => 85, 'kib' => 12288],
        'author' => ['directory' => 'blog-authors', 'edge' => 512, 'quality' => 85, 'kib' => 12288],
        'attachment' => ['directory' => 'blog-attachments', 'edge' => 1920, 'quality' => 82, 'kib' => 12288],
    ],
];
