# Benchmark nén ảnh

Chạy trên ảnh thật trong public local bằng `php docs/tools/image-audit.php storage/app/public --benchmark`. Script chọn file lớn nhất theo thư mục, định dạng và hướng ảnh, giới hạn mẫu ở 16 MP. PHP 8.4.25 và GD encode vào bộ nhớ một lượt cho mỗi cấu hình, giữ tỉ lệ và chỉ thu nhỏ. Benchmark này chưa áp dụng EXIF/ICC, chưa đo SSIM, chưa đánh giá ảnh cạnh nhau và chưa đo qua HTTP. Thời gian Windows CLI gồm nhiễu từ máy chạy.

| Mẫu | Nguồn → output | Gốc B | WebP 82 B | WebP 88 B | WebP 90 B | JPEG 88 B | Giảm ở WebP 88 |
|---|---|---:|---:|---:|---:|---:|---:|
| Check-in PNG ngang | 1672×941 | 2.462.303 | 289.988 | 365.558 | 403.700 | — | 85,2% |
| Check-in PNG dọc | 1199×1312 | 2.053.642 | 163.292 | 208.622 | 233.820 | — | 89,8% |
| Check-in JPEG ngang | 2048×1152 → 1920×1080 | 747.679 | 476.570 | 622.926 | 689.952 | 674.044 | 16,7% |
| Check-in JPEG dọc | 1080×1350 | 392.035 | 385.132 | 468.174 | 507.870 | 490.348 | tăng 19,4% |
| Check-in WebP dọc | 640×800 | 130.354 | 131.494 | 152.908 | 151.062 | — | tăng 17,3% |
| Hotel JPEG ngang | 1500×1000 | 683.127 | 291.412 | 374.686 | 414.920 | 462.267 | 45,2% |
| Hotel PNG ngang | 1408×768 | 2.397.052 | 196.344 | 255.820 | 288.296 | — | 89,3% |
| Room PNG ngang | 800×600 | 898.496 | 50.838 | 68.288 | 77.314 | — | 92,4% |
| Itinerary PNG ngang | 1376×768 | 2.655.645 | 291.900 | 367.608 | 397.758 | — | 86,2% |
| Itinerary JPEG ngang | 2000×1269 | 1.015.780 | 665.320 | 850.382 | 943.354 | 934.125 | 16,3% |
| Logo/settings PNG | 300×360 | 8.493 | 5.632 | 6.104 | 6.488 | — | 28,1% |

Với check-in PNG ngang, decode + resize mất 131,3 ms, WebP 88 mất thêm 191,5 ms. JPEG ngang mất 275,3 + 289,4 ms. Hotel JPEG mất 100,6 + 183,6 ms, trong khi encode JPEG 88 mất 33,5 ms. Mức peak PHP được báo là khoảng 4–46 MiB trên các mẫu (allocator PHP, không gồm toàn bộ GD native/RSS). Cần mức giới hạn theo peak worker thực tế.

Bảy dòng ảnh check-in và hotel trong bảng cộng khoảng 8,87 MB gốc. Dùng output WebP 88 khi nhỏ hơn cho tổng khoảng 2,35 MB, giảm khoảng **73,5%** trên nhóm đã chọn. Đây là mô phỏng dung lượng, chưa xác minh tùy chọn giữ nguồn đáp ứng kiểm tra metadata hoặc chất lượng. Kho local có 52 PNG chiếm 48,3% byte, nhưng gồm ảnh cần alpha/độ sắc nét và mẫu được chọn thiên về file lớn. Chưa đủ dữ liệu để dự báo giảm 70–95% cho toàn bộ kho hoặc production.

Dùng 88 cho thử nghiệm check-in và 90 cho hotel/room trước khi duyệt ảnh thực tế. WebP phù hợp với một số PNG dạng ảnh chụp, WebP nhỏ sẵn nên tránh encode lặp. Logo và ảnh đồ họa chỉ thử PNG đã sanitize hoặc lossless WebP. Cần bổ sung ảnh mobile có EXIF, HEIC/HDR, ảnh tối, ảnh alpha thật, GIF/WebP động, screenshot có chữ và codec AVIF trước khi chọn cấu hình chính thức. Duyệt ảnh 100% và cỡ hiển thị, theo dõi chi tiết, màu da, độ chuyển sắc, chữ và viền alpha.
