# Hướng dẫn chuẩn bị migration ảnh cũ

## Kiểm kê hiện tại

Chạy `php docs/tools/image-audit.php storage/app/public` và `php docs/tools/image-audit.php storage/app/private`. Với MySQL local trên loopback, thêm `--local-db` vào lần chạy public để đối chiếu các trường path đã biết. Cho snapshot các môi trường khác, dùng manifest mỗi dòng một path disk-relative với `--references=<file>`. Bổ sung references trong RichEditor, HTML/JSON, soft-deleted records, disk khác và các URL đã phát hành trước khi dùng số lượng ứng viên để quyết định. Đối với S3/R2, xuất inventory bằng read-only credentials và đối chiếu offline theo cùng disk/key.

## Chạy thử

| Lệnh dự kiến | Hành vi |
|---|---|
| `php artisan images:optimize --dry-run --profile=checkin --limit=100` | Chỉ đọc. Encode trong RAM bằng pipeline thật, báo dung lượng gồm biến thể và lý do bỏ qua. Dùng `--after=<path>` để chạy tiếp, `--disk=<disk>` để chọn disk. |
| `php docs/tools/image-audit.php storage/app/public --verify` | Kiểm header ảnh cục bộ và file 320/768 của ảnh check-in mới. Báo lỗi khi thiếu hoặc sai định dạng/kích thước. |
| `php docs/tools/image-audit.php storage/app/public --references=<file>` | Đối chiếu path trong manifest để rà ứng viên trước khi dọn kho. |

Trên staging, khôi phục snapshot DB/kho ảnh và thử một batch. Lệnh hiện tại chỉ có chế độ dry-run. Trước khi triển khai ghi dữ liệu, cần khóa theo disk/profile, cursor ổn định và manifest chứa ID tham chiếu, key cũ/mới, checksum, version, thời điểm và trạng thái. Chạy lại phải tái sử dụng output đã xác minh và xử lý được bản ghi đang thay đổi. Khi chạy thật, ghi output vào key mới, xác minh rồi đổi refs có điều kiện theo giá trị cũ. Giữ file cũ và URL legacy. Dừng batch khi tăng lỗi decode, thiếu variant hoặc mismatch tham chiếu.

## Triển khai và rollback

- Kiểm tra GD, Fileinfo, EXIF và WebP trên PHP web SAPI. Build bundle bằng `npm run build`, cập nhật cache cấu hình trong quy trình release rồi xác nhận quyền ghi disk và link public storage trên staging.
- Cân đối `upload_max_filesize`, `post_max_size`, `max_file_uploads` và giới hạn body web server. Album check-in 5 × 5 MiB có thể cần trên 25 MiB cho cả multipart. Cấu hình PHP CLI cục bộ 20 MiB chỉ cho phép batch nhỏ hơn mức lý thuyết nếu web SAPI dùng cùng giới hạn.
- Đo giới hạn worker, free space, cache/CDN và lưu lượng ảnh trước khi bật. Đặt media directory ở nơi web server chỉ phục vụ file tĩnh. Các key ảnh mới có thể cache dài vì path đổi khi thay ảnh.
- Tắt rollout và dừng batch khi gặp lỗi. Dùng manifest để đổi lại từng ref theo điều kiện ref vẫn trỏ key mới. Kiểm URL cũ, bìa, gallery và các trang có ảnh rich text. Giữ cả hai bộ file tới khi xác nhận hết tham chiếu và có phê duyệt riêng cho việc dọn kho.

## Lệnh chuyển đổi ảnh cũ (12/2026)

`images:migrate` thay cho phần ghi dữ liệu được mô tả là dự kiến ở trên. Lệnh đọc ảnh theo tham chiếu trong DB (check-in, lịch trình, hotel, phòng, review, ảnh bìa, avatar), tạo file mới có biến thể rồi đổi đường dẫn trong DB. File gốc luôn được giữ.

| Lệnh | Hành vi |
|---|---|
| `php artisan images:migrate` | Xem trước, không thay đổi gì |
| `php artisan images:migrate --write --limit=200` | Chuyển tối đa 200 ảnh. Chạy lại để làm tiếp, ảnh đã xong được bỏ qua |
| `php artisan images:migrate --write --profile=hotel` | Chỉ chuyển một loại ảnh |
| `php artisan images:migrate --rollback=<tên>` | Trả đường dẫn cũ theo manifest và xóa file mới không còn dùng |

Trên production: triển khai code của đợt hiển thị ảnh trước, sao lưu DB, xem trước, chạy một batch nhỏ, kiểm tra trang rồi mới chạy hết. Mỗi lần ghi tạo một manifest trong `storage/app/private/image-migrations/`, cần giữ lại để hoàn tác. Ảnh người dùng đã thay sau khi chuyển sẽ không bị hoàn tác. Ảnh blog, logo và ảnh trong rich text không thuộc phạm vi lệnh. Lệnh chưa có bước dọn file gốc, nên dung lượng đĩa tăng cho tới khi có quyết định riêng.
