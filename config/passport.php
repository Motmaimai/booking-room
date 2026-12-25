<?php

/*
|--------------------------------------------------------------------------
| Hộ chiếu xê dịch trên app mobile (xem docs/mobile-app.md)
|--------------------------------------------------------------------------
*/

return [

    // Khoảng cách tối đa (mét) giữa GPS của người dùng và địa điểm để được đóng dấu.
    'visit_radius_m' => (int) env('PASSPORT_VISIT_RADIUS_M', 300),

    // GPS sai số lớn hơn mức này (mét) thì không đủ tin cậy để đóng dấu.
    'max_accuracy_m' => (int) env('PASSPORT_MAX_ACCURACY_M', 200),

    // Điểm xê dịch dùng cho bảng xếp hạng và danh hiệu "Thổ địa".
    'points' => ['place' => 3, 'visit' => 1],

    // Số điểm tối thiểu trong một tỉnh để được phong "Thổ địa" của tỉnh đó.
    'local_guide_min_points' => 5,

    // Phiên đăng nhập trên app (ngày).
    'token_days' => 180,

    // Bộ sưu tập: gom đủ con dấu của các tỉnh (theo slug) để hoàn thành.
    'collections' => [
        'bon-cuc' => ['name' => 'Bốn cực Tổ quốc', 'icon' => '🧭', 'tagline' => 'Bắc – Nam – Tây – Đông trên đất liền', 'provinces' => ['hagiang', 'camau', 'dienbien', 'khanhhoa']],
        'dong-bac' => ['name' => 'Cung đường Đông Bắc', 'icon' => '⛰️', 'tagline' => 'Đèo dốc, đá tai mèo và thác biên giới', 'provinces' => ['hagiang', 'caobang', 'backan', 'langson', 'tuyenquang']],
        'tay-bac' => ['name' => 'Tây Bắc mây ngàn', 'icon' => '🌾', 'tagline' => 'Ruộng bậc thang và biển mây', 'provinces' => ['hoabinh', 'sonla', 'dienbien', 'laichau', 'laocai', 'yenbai']],
        'di-san' => ['name' => 'Con đường di sản', 'icon' => '🏯', 'tagline' => 'Hang động, cố đô và phố cổ miền Trung', 'provinces' => ['quangbinh', 'quangtri', 'hue', 'danang', 'quangnam']],
        'tay-nguyen' => ['name' => 'Đại ngàn Tây Nguyên', 'icon' => '☕', 'tagline' => 'Cồng chiêng, cà phê và rừng thông', 'provinces' => ['kontum', 'gialai', 'daklak', 'daknong', 'dalat']],
        'bien-xanh' => ['name' => 'Biển xanh cát trắng', 'icon' => '🏖️', 'tagline' => 'Dọc bờ biển Nam Trung Bộ', 'provinces' => ['quangngai', 'binhdinh', 'phuyen', 'khanhhoa', 'ninhthuan', 'binhthuan']],
        'mien-tay' => ['name' => 'Miền Tây sông nước', 'icon' => '🛶', 'tagline' => 'Chợ nổi, vườn trái cây và rừng tràm', 'provinces' => ['tiengiang', 'bentre', 'vinhlong', 'cantho', 'angiang', 'kiengiang', 'camau']],
    ],
];
