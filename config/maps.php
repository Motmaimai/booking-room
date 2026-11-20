<?php

/*
|--------------------------------------------------------------------------
| Bản đồ & định vị (xem docs/interactive-map.md)
|--------------------------------------------------------------------------
| Nhà cung cấp bản đồ nền và geocoding được cấu hình tại đây để có thể thay đổi
| mà không sửa code frontend / service.
*/

return [

    // Bản đồ nền (MapLibre style JSON). Mặc định: OpenFreeMap (không cần API key, dữ liệu OpenStreetMap).
    'style_url' => env('MAP_STYLE_URL', 'https://tiles.openfreemap.org/styles/liberty'),

    // Hiển thị thêm cho attribution của style (style OpenFreeMap đã tự khai báo attribution).
    'attribution' => env('MAP_ATTRIBUTION'),

    // Thứ tự ưu tiên trường tên khi hiển thị nhãn bản đồ (schema OpenMapTiles).
    'label_fields' => ['name:vi', 'name:latin', 'name:en'],

    /*
     | Vùng phục vụ của CheckinNao (Việt Nam gồm quần đảo Hoàng Sa và Trường Sa).
     | Nguồn: bounding box của các quan hệ OpenStreetMap (ODbL), tra qua Nominatim ngày 2026-11-20:
     |   - Việt Nam, relation 49915:  lat 7.6920852–23.3926918, lon 102.1438643–114.8572578
     |   - Quần đảo Hoàng Sa, relation 17296617: lat 15.5735889–17.3178567, lon 110.9808749–112.9534055
     |   - Quần đảo Trường Sa, relation 17296618: lat 7.1782225–11.6548095, lon 111.4717312–116.6950202
     | Giá trị dưới đây là hợp của ba khung trên (chỉ dùng để kiểm tra hợp lệ & khung nhìn mặc định,
     | không phải đường biên giới).
     */
    'service_region' => [
        'south' => 7.1782225,
        'north' => 23.3926918,
        'west' => 102.1438643,
        'east' => 116.6950202,
    ],

    /*
     | Khung bao hai quần đảo (cùng nguồn OSM ở trên) — trên bản đồ nền, trong hai vùng này chỉ hiển thị
     | nhãn đảo / đá / bãi có tên tiếng Việt (name:vi); ẩn nhãn đơn vị hành chính mà dữ liệu OSM gán cho
     | các quần đảo. Đây là vùng lọc nhãn, không phải đường ranh giới. [west, south, east, north]
     */
    'archipelago_label_zones' => [
        'hoang_sa' => [110.9808749, 15.5735889, 112.9534055, 17.3178567],
        'truong_sa' => [111.4717312, 7.1782225, 116.6950202, 11.6548095],
    ],

    // Khung nhìn mặc định khi chưa có vị trí: phần đất liền + hai quần đảo.
    'default_bounds' => [102.1438643, 7.1782225, 116.6950202, 23.3926918],

    // Lớp nhãn bổ sung cho hai quần đảo (OpenFreeMap không có nhãn cấp quần đảo).
    'island_labels_url' => 'maps/vietnam-archipelagos.geojson',

    'api' => [
        'max_features' => (int) env('MAP_MAX_FEATURES', 2000),
        // Dưới mức zoom này và khi có hơn grid_threshold địa điểm trong khung: gom cụm phía server
        'grid_below_zoom' => 9,
        'grid_threshold' => (int) env('MAP_GRID_THRESHOLD', 500),
        'cache_seconds' => (int) env('MAP_CACHE_SECONDS', 120),
        // Làm tròn bbox (độ) để các yêu cầu gần giống nhau dùng chung cache
        'bbox_precision' => 2,
    ],

    'geocoding' => [
        'driver' => env('GEOCODING_DRIVER', 'nominatim'),

        'nominatim' => [
            'base_url' => env('NOMINATIM_BASE_URL', 'https://nominatim.openstreetmap.org'),
            // Chính sách Nominatim yêu cầu User-Agent nhận diện được ứng dụng
            'user_agent' => env('NOMINATIM_USER_AGENT', 'CheckinNao/1.0 (+https://checkinnao.com)'),
            'email' => env('NOMINATIM_EMAIL'),
        ],

        'timeout' => (int) env('GEOCODING_TIMEOUT', 10),
        // Tối đa số yêu cầu / giây tới nhà cung cấp (Nominatim công cộng: 1 req/s)
        'per_second' => (int) env('GEOCODING_RATE_PER_SECOND', 1),
        'max_attempts' => (int) env('GEOCODING_MAX_ATTEMPTS', 3),
        // Ngưỡng "importance" tối thiểu (0–1) để tự lưu kết quả cho địa chỉ đầy đủ
        'min_confidence' => (float) env('GEOCODING_MIN_CONFIDENCE', 0.3),
        'cache_days' => 30,
        'batch_limit' => (int) env('GEOCODING_BATCH_LIMIT', 50),
    ],
];
