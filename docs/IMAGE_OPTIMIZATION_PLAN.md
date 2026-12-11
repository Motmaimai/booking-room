# Kế hoạch tối ưu ảnh

1. **Chặn ghi ảnh không hợp lệ.** Đặt một ranh giới kiểm tra ở service ghi ảnh, tái sử dụng rules tại HTTP, Livewire và Filament để hiện lỗi tại form. Áp vào modal và trang tạo check-in cùng lúc. Giữ quyền update/ownership, thứ tự ảnh bìa và kiểm giới hạn 5 sau khi khóa bản ghi để tính số ảnh hiện tại và ảnh mới. Dùng hạn mức byte theo module, MIME thực + signature + decoder, chiều tối đa, pixel và frame. Dùng hạn mức cho mỗi request/người dùng, thời gian xử lý và độ đồng thời theo memory budget.
2. **Tập trung xử lý và ghi file.** Dùng một service, cấu hình profile trong `config/image.php` và kết quả gồm disk/path/MIME/kích thước/checksum/variants. Chuẩn hóa EXIF 1–8, xem ICC/HDR trước khi chuyển màu, giữ alpha, encode và xác minh output trước khi ghi path ngẫu nhiên. Thiếu máy giải mã HEIC/AVIF thì báo lỗi rõ hoặc dùng decoder đã kiểm chứng. Với ảnh động áp frame/pixel tổng ở decoder phù hợp, giữ animation hoặc báo từ chối theo profile. Cấm SVG cho upload công khai. Với JPEG/WebP nhỏ, tránh encode lại bằng cách dùng đầu ra đã được kiểm chứng về metadata, codec và kích thước. Ưu tiên giữ nguồn đã phù hợp nếu output lớn hơn, sau khi kiểm chứng quyền riêng tư.
3. **Giữ nhất quán giữa DB và disk.** Ghi bằng Laravel Filesystem với key immutable, xác minh stream/kích thước/checksum rồi mới gắn record. Local dùng ghi tạm và chuyển tên trong cùng filesystem khi cần tính nguyên tử. Object storage publish key riêng sau khi upload xong, không dựa vào rename. Bù trừ file mới nếu transaction thất bại. Dọn file cũ sau commit, kiểm mọi tham chiếu, bao gồm các bản ghi soft-delete được khôi phục. Không dedup vật lý đồng thời với refactor nếu chưa có catalog và cơ chế khóa tham chiếu.
4. **Tích hợp theo module và variant cần dùng.** Sau check-in, triển khai ở itinerary, profile, hotel/room, review rồi Filament, gồm rich-text attachments đang bật. Thử thumbnail 320px cho card và picker, biến thể trung gian 768px khi số đo frontend cần. Dùng URL từ disk resolver có fallback cho path cũ, `srcset/sizes`, aspect ratio và width/height. Đánh dấu ưu tiên ảnh LCP đã đo, lazy-load dưới fold. Giữ original path công khai cho dữ liệu legacy.
5. **Giảm tải phía người dùng và máy chủ.** Dùng một adapter client cho nơi có lợi, ưu tiên JPEG quá cỡ. Giới hạn concurrency ở 1–2, xử lý trong worker khi browser hỗ trợ, đọc orientation và fallback file gốc khi có lỗi. Nối callback Livewire hiện có để hiển thị kích thước, tiến độ, hủy và retry. Server luôn kiểm lại. Trên shared hosting bắt đầu đồng bộ với giới hạn phù hợp web SAPI. Khi xác nhận worker, dùng queue `images` và storage staging private, khóa idempotency theo media/profile version, timeout nhỏ hơn `retry_after`, cleanup/retry và chỉ publish trạng thái ready khi đủ các variant.
6. **Kiểm thử, đo và rollout.** Bao phủ fake MIME, byte/pixel, EXIF, alpha, HEIC vắng decoder, ảnh động, lỗi disk/DB, route/policy, quota album đồng thời, legacy URLs, queue retry và hai storage adapters. Chạy nhóm kiểm thử Livewire thực tế rồi smoke test bằng ảnh thật trên mobile. Kiểm p95 upload, decode, encode, RSS, LCP và hit rate. Bật theo module và dùng số liệu trước khi quyết định thêm dashboard Filament hoặc catalog media.

| Profile | Cạnh dài đề xuất ban đầu | Codec/chất lượng thử nghiệm |
|---|---:|---|
| Avatar | 512 | WebP 85 |
| Cover | 1920 | WebP 85 |
| Check-in | 1920 | WebP 88 |
| Hotel và room | 2560 | WebP 90 |
| Review | 1600 | WebP 85 |
| Banner | 2560 | WebP 90 |
| Thumbnail | 320 | WebP 80 |
| Logo | 512 | PNG hoặc WebP lossless |

PHP GD + EXIF là ứng viên baseline với ảnh SDR phổ biến. Việc chuyển ICC, giữ HDR, xử lý HEIC và ảnh động phụ thuộc vào codec thực tế. Dùng Imagick chỉ sau khi xác minh giới hạn tài nguyên, delegates và policy trên môi trường triển khai. Kiểm tra dependency S3 adapter trước khi hỗ trợ S3/R2. Ưu tiên giữ schema hiện hành trong đợt đầu. Bảng media chỉ cần khi yêu cầu trạng thái bất đồng bộ, tham chiếu chia sẻ hoặc inventory variants không thể đáp ứng bằng contract hiện tại.
