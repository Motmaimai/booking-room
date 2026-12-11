# Báo cáo triển khai tối ưu ảnh

Đã rà luồng ghi ảnh, lấy thông số PHP CLI local, quét local private/public và chạy benchmark GD trên ảnh có sẵn. Công cụ kiểm toán đọc file và encode trong bộ nhớ. Hồ sơ, kết quả đo và kế hoạch triển khai nằm tại [IMAGE_UPLOAD_AUDIT.md](IMAGE_UPLOAD_AUDIT.md), [IMAGE_OPTIMIZATION_BENCHMARK.md](IMAGE_OPTIMIZATION_BENCHMARK.md), [IMAGE_OPTIMIZATION_PLAN.md](IMAGE_OPTIMIZATION_PLAN.md) và [IMAGE_MIGRATION_GUIDE.md](IMAGE_MIGRATION_GUIDE.md).

Ưu tiên giai đoạn D là validation nhất quán cho tạo/sửa check-in và ảnh lịch trình, rồi đến vòng đời file khi thay hoặc xóa. Kho local có 180 ảnh public, 88.292.532 B và 28 nhóm nội dung trùng SHA-256. Đối chiếu MySQL local xác nhận cả 109 path ảnh tìm thấy đều có file và còn 71 ứng viên cần rà thêm tham chiếu. Benchmark ghi nhận một số PNG giảm 85–92%, trong khi một số ảnh đã nén sinh output lớn hơn. Các số này dùng để chọn trường hợp cần duyệt hình và xác định khi nào nên giữ file đã đạt yêu cầu.

## Triển khai

- `ImageUploadService` đọc stream theo giới hạn byte, đối chiếu MIME/signature, giới hạn kích thước và animation frames, xử lý ảnh GD, xác minh định dạng/kích thước đầu ra và ghi qua Laravel Filesystem. `config/image.php` đặt profile theo luồng. JPEG SDR thông thường sửa EXIF, ảnh trong suốt giữ alpha và WebP phù hợp tránh nén lại. GD giữ nguyên ảnh động và dữ liệu màu mà nó không thể chuyển đổi chính xác, trong giới hạn tài nguyên. Những trường hợp giữ nguyên này có thể còn metadata nguồn. HEIC, HEIF và AVIF upload hiện bị từ chối với thông báo định dạng hỗ trợ.
- Tạo/sửa check-in dùng chung hạn mức 5 ảnh, đếm từ DB khi sửa và bù trừ file mới nếu lưu thất bại. Ảnh eligible có biến thể WebP 320/768, dùng ở card, modal và gallery. Ảnh cũ tiếp tục dùng path đã lưu. Lightbox dùng ảnh chính.
- Trang tạo check-in có worker thử thu nhỏ JPEG quá cỡ, xử lý lần lượt và giữ file gốc khi browser không hỗ trợ, lỗi hoặc file mới lớn hơn. Form hiện tiến độ, dung lượng gốc/gửi, hủy và thử lại. Cấu hình `CHECKIN_BROWSER_IMAGE_OPTIMIZATION=false` tắt bước client.
- Ảnh lịch trình được giữ dưới dạng upload tạm cho tới khi lưu. Hồ sơ, hotel, room, review, logo, ảnh tác giả, ảnh bìa CMS và rich text dùng cùng pipeline. Luồng replace/delete gắn với thao tác người dùng kiểm các cột tham chiếu ảnh, JSON, rich text và settings trước khi xóa. Rich text có thể ghi attachment trước lúc lưu bài và cần inventory để rà ảnh bỏ dở.
- Processing chạy đồng bộ. Bật `IMAGE_UPLOAD_METRICS=true` để log profile, codec, byte và thời gian xử lý. Hiện chưa có hàng đợi ảnh riêng, dashboard Filament hoặc cơ chế theo dõi tham chiếu ở mức catalog. Các giới hạn request và concurrency của PHP/web server vẫn cần đo trên deployment.

## Kiểm kê và chạy thử

Lệnh `php artisan images:optimize --dry-run --profile=checkin --limit=100` đọc 50 ảnh check-in local. Tổng nguồn 23.669.690 B, tổng output gồm variants 13.570.131 B, giảm 42,7%. Batch ba file ban đầu giảm 78,6%. Lệnh chỉ chạy ở chế độ thử và có cursor `--after`. Kiểm tra variants cục bộ dùng `php docs/tools/image-audit.php storage/app/public --verify`. Dữ liệu legacy trên disk và các URL đã phát hành được kiểm kê riêng trước bất kỳ migration nào.

Chưa có benchmark HTTP, SSIM, xác nhận visual trên mobile hoặc kiểm thử S3/R2 thật. Cần đo PHP web SAPI, worker và cache/CDN trên staging trước khi chọn ngưỡng rollout trên production.

## Kiểm thử local

PHPUnit chạy nhóm xử lý ảnh, check-in và lịch trình, quản lý ảnh hotel/room, quyền Livewire và hồ sơ. Kết quả 33 tests, 99 assertions. `npm run build`, lint PHP/JS, `git diff --check`, kiểm tra variants cục bộ và dry-run với cursor đều hoàn tất.
