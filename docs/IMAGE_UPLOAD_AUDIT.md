# Kiểm toán tải ảnh Checkin Nào

Ảnh tham chiếu tương ứng với trang tạo check-in và modal sửa từ dashboard. Route ở `routes/web.php:43–44`, view tạo ở `resources/views/user/places-create.blade.php:17`. Luồng hiện hành dùng Laravel 12.53.0, Blade, Livewire 4 (`^4.2`), Filament 5 (`^5.0`) và Laravel Filesystem. Hai giao diện check-in không phải React/Inertia.

## Đường ghi ảnh và vòng đời

Các đường dẫn Livewire dưới đây tính từ `resources/views/components/`. Kích thước là giới hạn tại bước lưu, tính theo KiB. Các luồng trực tiếp dùng tên băm ngẫu nhiên của Laravel và giữ định dạng nguồn. Không tìm thấy chính sách kích thước pixel, nén hoặc variants chung cho các luồng này.

| Entry point | Quy tắc hiện tại | Đích, tham chiếu và vòng đời |
|---|---|---|
| `user/⚡place-create.blade.php:103,204` | JPEG/PNG/GIF/WebP, 5.120 KiB, tối đa 5 ảnh | `PlaceService.php:23,87–91`, public `places/`, `place_images.image`, ảnh đầu làm ảnh bìa. Livewire upload ảnh gốc và đã có callback tiến độ. |
| `common/⚡place-edit-modal.blade.php:30–41,84–114,273–282` | Giao diện giới hạn 5 và nhận `image/*`. Bộ rules khi lưu thiếu `newImages`, MIME và dung lượng ảnh bổ sung. | Cùng `PlaceService`, kiểm quyền update. Gỡ ảnh và xóa địa điểm chỉ xóa bản ghi, xem `PlaceService.php:74–83`. |
| `user/⚡dashboard.blade.php:92,110` và `app/Http/Requests/ProfileUpdateRequest.php:31–32` | Avatar 2.048 KiB, bìa 5.120 KiB. Dashboard JPEG/PNG/WebP. Request HTTP liệt kê JPEG/PNG/GIF và SVG cho avatar, WebP cho bìa. Rule `image` mặc định loại SVG. | `app/Services/User/ProfileService.php:21–58,72–84`, public `avatars/`, `covers/`, `users.avatar/cover_photo`. Xóa ảnh cũ trước khi hoàn tất ghi ảnh/tham chiếu mới. |
| `hotel/⚡image-manager.blade.php:30–36` | `image`, 5.120 KiB | `HotelImageService.php:19–25,42–52`, public `hotels/`, `hotel_images.image`. Xóa file trước khi xóa bản ghi. |
| `hotel/⚡room-type-manager.blade.php:102–104` | `image`, 2.048 KiB | `RoomTypeService.php:30–42,61–72,96–101`, public `room-types/`, `room_type_images.image`. Xóa file trước bản ghi. |
| `⚡hotel-reviews.blade.php:48–54` | `image`, 2.048 KiB | `ReviewService.php:22–41`, public `reviews/`, `review_images.image`. Ghi file trong DB transaction, thiếu cơ chế bù trừ file khi rollback. |
| `user/⚡itinerary-create.blade.php:82–98,189,322` và `common/⚡itinerary-edit-modal.blade.php:74–96,137,202` | Ảnh bìa tạo mới `image|max:1024`. MIME được gợi ý bằng `accept` cho ảnh hoạt động và modal sửa nhưng chưa có kiểm tra ảnh tương đương tại các điểm lưu. | `ItineraryService.php:24–31,53–69,86–104`, public `itineraries/`, `itineraries.thumbnail`, `itinerary_days.activities[*].thumbnail`. Ảnh hoạt động ghi trước khi lưu form; bỏ form hoặc thay/xóa có thể để dư file. |
| `app/Filament/Pages/Settings.php:117–122,228–248` | Filament `image()->imageEditor()`, mặc định framework về dung lượng. | public `settings/`, cấu hình `general.logo`. Có nhánh ghi trực tiếp khi state còn là file tạm. |
| `app/Filament/Resources/BlogPosts/Schemas/BlogPostForm.php:95–100` | Filament `image()->imageEditor()`, mặc định framework về dung lượng. | public `blog-posts/`, `blog_posts.banner`. Cần kiểm tra ảnh cũ khi thay/xóa. |
| `app/Filament/Resources/BlogAuthors/Schemas/BlogAuthorForm.php:57–61` | Filament `image()->imageEditor()` | Disk mặc định Filament, `blog-authors/`, `blog_authors.photo`. Cần kiểm tra disk runtime và ảnh cũ khi thay/xóa. |
| RichEditor tại `BlogPostForm.php:68` và `BlogCategoryForm.php:56` | Kiểm tra toolbar thực tế; Filament đăng ký `attachFiles` mặc định trong `vendor/filament/forms/src/Components/RichEditor.php:781`. Form chưa khai báo profile chung cho attachment. | Tham chiếu nhúng trong content/description khi toolbar cho phép. Disk và vòng đời theo cấu hình Filament. |

Với rule Laravel `image` không kèm `mimes`, tập mặc định gồm JPEG, PNG, BMP, GIF và WebP. Livewire package mặc định dùng disk filesystem, `livewire-tmp`, `required|file|max:12288` và `throttle:60,1` (`FileUploadConfiguration.php:36,65,104,116`). Upload tạm hợp lệ vẫn cần kiểm tra riêng trước khi công khai. Không thấy đường lưu ảnh độc lập cho comment, uploader React/Inertia, import ảnh từ URL/base64 hoặc bulk image import trong source đã rà.

## Rủi ro

| Mức | Phát hiện |
|---|---|
| Critical | Chưa xác nhận điều kiện thực thi mã hay ghi ảnh trái quyền. Cấu hình phục vụ media trên production cần kiểm chứng. |
| High | Modal sửa check-in và ảnh hoạt động lịch trình thiếu kiểm tra ảnh ở bước ghi public. Đặt validation tại ranh giới service, giữ kiểm tra quyền và giới hạn album trên server. |
| High | Thứ tự xóa file ở profile, hotel và room có thể làm hỏng URL đang tham chiếu nếu DB lỗi hoặc nếu nhiều record chia sẻ cùng path. File ghi trong transaction DB có thể còn lại khi rollback. |
| Medium | Tải toàn ảnh nguồn, thiếu trần pixel/frame và chuẩn hóa EXIF. `common/⚡place-card.blade.php:102` trỏ ảnh gốc qua `asset('storage/...')` và lazy-load mọi card. Modal và gallery cần biến thể theo kích thước render, gồm kiểm tra ảnh LCP. |
| Low | Thiếu số liệu theo profile và codec, chưa có inventory biến thể đáng tin cậy. |

## Hạ tầng và dữ liệu đo

- Herd CLI PHP 8.4.25, GD có JPEG/PNG/GIF/WebP/AVIF, EXIF bật. GD không cung cấp HEIF/HEIC và PHP CLI không nạp Imagick. CLI báo 512 MiB memory, upload 20 MiB, POST 20 MiB, execution time 0, upload temp dùng mặc định PHP.
- Laravel local báo MySQL và queue database. `config/filesystems.php:30–77` khai báo local private, public và S3. Adapter `league/flysystem-aws-s3-v3` chưa có trong vendor local. Chưa xác minh kết nối object storage, nginx request cap, worker trực, cache CDN, dung lượng trống hoặc giá trị PHP web SAPI trên production.
- Public local có **180 ảnh, 88.292.532 byte**. Mean 490.514 B, median 227.176 B, p95 2.053.642 B, max 2.655.645 B. 20 ảnh lớn hơn 1 MiB, 0 ảnh lớn hơn 5/10/20 MiB. 8 ảnh vượt long edge theo profile kiểm toán. Các nhóm cạnh dài ≤512, 513–1920, 1921–2560 và >2560 lần lượt là 35, 106, 38 và 1.
- JPG 100 ảnh/38.236.604 B, PNG 52/42.641.864 B, WebP 28/7.414.064 B. Theo thư mục, avatars 12/1.312.674 B, covers 8/3.212.456 B, hotels 11/8.529.929 B, itineraries 64/45.978.561 B, places 50/23.669.690 B, reviews 11/1.285.191 B, room-types 22/4.287.045 B, settings 2/16.986 B.
- Public có 28 nhóm SHA-256 trùng tương ứng 75 file dư về nội dung và 40.903.932 byte lặp. Đây là số byte lặp lý thuyết, chưa trừ file cần giữ cho tham chiếu hoặc URL cũ. 0 tên file khớp mẫu thumbnail/variant. Private local có 20 file tạm, gồm 10 ảnh/16.341.985 B. Tuổi trên 24 giờ là 0 tại lúc quét. Tuổi file chỉ là tín hiệu để kiểm tra, không cho biết file còn được form sử dụng hay không.
- Đối chiếu MySQL local bằng `--local-db` tìm thấy 109 path khác nhau trong các trường đã liệt kê, cả 109 đều có file. 71 file public chưa khớp tập tham chiếu này. Cần đối chiếu cả rich text và URL đã phát hành trước khi kết luận file mồ côi.

Chạy lại bằng `php docs/tools/image-audit.php storage/app/public` và `php docs/tools/image-audit.php storage/app/private`. Dùng `--local-db` với thư mục public để đối chiếu các cột đã biết trên MySQL loopback; dùng `--references=<file>` cho manifest path tương đối của disk tương ứng. Kết quả là ứng viên vì manifest có thể thiếu ảnh nhúng rich text, URL bên ngoài hoặc tham chiếu gián tiếp. Quét ảnh tĩnh đóng gói trong `public/` không nằm trong thống kê upload. Chưa chạy trên object storage hay tính perceptual hash.
