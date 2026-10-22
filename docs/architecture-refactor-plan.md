# Kế hoạch refactor kiến trúc — Service Layer

> Trạng thái: **hoàn thành** (các module trong mục 4). Kiến trúc đích: [`architecture.md`](architecture.md).

## 1. Baseline

| Hạng mục | Giá trị |
|---|---|
| PHP | 8.3 (composer yêu cầu `^8.2`) |
| Laravel | 12.x |
| Livewire | 4.x — component **single-file** đặt tại `resources/views/components/**/⚡*.blade.php` (không có `app/Livewire/`) |
| Admin | Filament 5 (`app/Filament`) |
| Phân quyền | spatie/laravel-permission (`role:` middleware, `Gate::before` cho `super_admin`) — chưa có Policy nào |
| Test | PHPUnit 11, `php artisan test`, SQLite `:memory:` |
| Lint | Laravel Pint có trong `require-dev` nhưng chưa có `pint.json`; không có static analysis |

**Test suite trước refactor:** 25 test → **24 lỗi** vì `migrate:fresh` không chạy được trên SQLite:
`2026_06_02_101527_add_phone_and_bio_to_users_table` thêm lại cột `phone` đã có trong migration tạo bảng `users`.

Không được sửa migration/schema, nên giải pháp cho môi trường test là **schema snapshot**
`database/schema/sqlite-schema.sql` (cơ chế chuẩn của Laravel: `RefreshDatabase` nạp file này trước rồi chỉ chạy các
migration chưa có trong bảng `migrations`). Snapshot chỉ áp dụng cho connection `sqlite`; MySQL production không bị ảnh
hưởng. Kèm theo: thư mục `database/settings/` (spatie/laravel-settings yêu cầu tồn tại) và các dòng mặc định của bảng
`settings`.

Sau khi có snapshot: **18 pass / 7 fail**. 7 test lỗi có sẵn, không liên quan refactor (test Breeze mặc định đã lệch với ứng dụng):

| Test | Nguyên nhân |
|---|---|
| `AuthenticationTest::users_can_authenticate…`, `EmailVerificationTest::email_can_be_verified` | route `dashboard` không tồn tại (ứng dụng dùng `user.dashboard`) |
| `PasswordResetTest` ×3 | test chờ notification `ResetPassword` mặc định, ứng dụng gửi `ResetPasswordMail` riêng |
| `RegistrationTest::new_users_can_register` | form đăng ký bắt buộc trường `role` |
| `ExampleTest` | trang chủ truy vấn DB nhưng test không dùng `RefreshDatabase` |

## 2. Vấn đề phát hiện

### 2.1 Business logic nằm ở tầng UI
Toàn bộ workflow nghiệp vụ nằm trong Livewire SFC và vài Controller:

- **Đặt phòng** (`⚡booking-room`): tính giá theo ngày trong tuần, phí nền tảng, thuế, tạo booking, khoá ký quỹ, gửi mail — tất cả trong component. Giá được lấy từ **public property** (`subtotal`, `serviceFee`, `total`…) nên client có thể sửa giá trước khi lưu.
- **Đổi trạng thái đơn** (`hotel/⚡booking-manager`, `hotel/⚡pending-orders`): mỗi nơi một cách, giải ngân ký quỹ nằm trong component.
- **Rút tiền** (`hotel/⚡dashboard`): kiểm tra số dư rồi trừ tiền ở 2 bước tách rời (race condition).
- **Huỷ đơn của khách** (`user/⚡booking-history`).
- **Like / lưu / bình luận + thông báo gộp** lặp lại ở 6 component (`⚡place-list`, `common/⚡place-card`, `⚡place-detail`, `⚡itinerary-list`, `⚡itinerary-detail`) với các biến thể khác nhau.
- **Tạo / sửa / xoá địa điểm, lịch trình** (`user/⚡place-create`, `common/⚡place-edit-modal`, `user/⚡itinerary-create`, `common/⚡itinerary-edit-modal`, `user/⚡place-list`, `user/⚡profile-place-list`, `user/⚡itinerary-list`, `user/⚡profile-itinerary-list`).
- **Quản lý khách sạn** (`hotel/⚡info-manager`, `⚡amenities-manager`, `⚡image-manager`, `⚡room-type-manager`).
- **Đăng ký** (`RegisteredUserController`): tạo user + gán role + tạo khách sạn trong controller.
- **Hồ sơ** (`ProfileController`, `user/⚡dashboard`): upload avatar/ảnh bìa ở 2 nơi, cách xử lý file cũ khác nhau.

### 2.2 Lỗ hổng phân quyền (IDOR) do tin tưởng tham số từ client
| Vị trí | Vấn đề |
|---|---|
| `common/⚡place-edit-modal` | mở / sửa / xoá ảnh / đặt ảnh chính của **bất kỳ** địa điểm nào |
| `common/⚡itinerary-edit-modal` | sửa **bất kỳ** lịch trình nào |
| `hotel/⚡room-type-manager` | `RoomType::find($data['id'])`, xoá / đặt ảnh chính theo id bất kỳ |
| `hotel/⚡image-manager` | xoá / đặt ảnh chính của khách sạn khác |
| `hotel/⚡amenities-manager` | xoá tiện ích theo id bất kỳ |
| `user/⚡booking-history` | xem chi tiết đơn của người khác |
| `HotelController::bookingSuccess` | xem trang thành công (thông tin khách) của đơn bất kỳ |
| `hotel/⚡today-stats` | đếm check-in hôm nay của **toàn hệ thống** thay vì của khách sạn đang đăng nhập |

### 2.3 Lỗi kỹ thuật khác
- `ProfileController` dùng `Storage` nhưng không import → lỗi 500 khi upload avatar/ảnh bìa; `cover_photo` không được validate.
- `hotel/⚡room-grid-report` dùng `DATEDIFF()` (chỉ MySQL) trong `orderByRaw`.
- `⚡booking-room`: booking được commit **trước** khi khoá ký quỹ → nếu khoá ký quỹ lỗi sẽ còn đơn không có giao dịch.
- `hotel/⚡booking-manager::with()` tải toàn bộ đơn của khách sạn vào biến không dùng.
- Validation tại HTTP endpoint viết inline trong controller (đăng ký, hồ sơ, cập nhật khách sạn, OneSignal) dù `ProfileUpdateRequest` đã tồn tại.

## 3. Thiết kế mục tiêu

```
HTTP Controller ─┐                       ┌─ Policy / Gate (authorization)
                 ├─► Service (nghiệp vụ, transaction, side effect) ─► Model / DB
Livewire SFC ────┘        │
                          └─► Query (đọc phức tạp, thống kê, báo cáo)
```

| Domain | Lớp mới / cập nhật |
|---|---|
| Booking | `Booking/BookingPricingService`, `Booking/BookingService`, `Booking/BookingStatusService`, `Booking/BookingCancellationService`, `Booking/BookingNotifier`, `Booking/HotelBookingQuery`, `Booking/RoomOccupancyReport`, `Booking/PriceQuote` (value object) |
| Payment / Wallet | `Wallet/WithdrawalService` (dùng `WalletService`, `TransactionService` có sẵn); `BookingPaymentService` giữ nguyên vị trí & API |
| Hotel | `Hotel/HotelProfileService`, `Hotel/HotelImageService`, `Hotel/HotelAmenityService`, `Hotel/RoomTypeService` |
| Community | `Community/PlaceEngagementService`, `Community/ItineraryEngagementService`, `Community/ActivityNotifier` |
| Place | `Place/PlaceService`, `Place/PlaceFeedQuery`, `Place/ProvinceLocator` |
| Itinerary | `Itinerary/ItineraryService` |
| Review | `Review/ReviewService` |
| Notification | `Notification/UserNotificationService` |
| User | `User/RegistrationService`, `User/ProfileService` |
| Exceptions | `App\Exceptions\BusinessException` (thông báo nghiệp vụ hiển thị được cho người dùng) |
| Policies | `PlacePolicy`, `ItineraryPolicy`, `BookingPolicy` |
| Form Requests | `Auth/RegisterUserRequest`, `ProfileUpdateRequest` (cập nhật), `Hotel/UpdateHotelRequest`, `UpdateOneSignalIdRequest` |

Không tạo Repository: các truy vấn đọc phức tạp được gom vào Query class; CRUD đơn giản dùng Eloquent trực tiếp.

## 4. Thứ tự thực hiện & tiến độ

| # | Module | Rủi ro | Tiến độ |
|---|---|---|---|
| 0 | Baseline test (schema snapshot) | Thấp | ✅ |
| 1 | Notification (đánh dấu đã đọc, danh sách) | Thấp | ✅ `2ca3a36` |
| 2 | Community engagement (like / lưu / bình luận) + feed | Trung bình | ✅ `87906ed` |
| 3 | Place (tạo / sửa / xoá / ảnh) | Trung bình | ✅ `b5a1c89` |
| 4 | Itinerary (tạo / sửa / xoá) | Trung bình | ✅ `b5a1c89` |
| 5 | Review | Thấp | ✅ `3077179` |
| 6 | User (đăng ký, hồ sơ, ngôn ngữ, OneSignal) | Trung bình | ✅ `3077179`, `b7eaf19` |
| 7 | Hotel management (thông tin, ảnh, tiện ích, hạng phòng) | Trung bình | ✅ `84f938f` |
| 8 | Booking (giá, tạo đơn, trạng thái, huỷ, rút tiền, báo cáo) | **Cao** (tiền) | ✅ `9e21716` |
| 9 | Tài liệu `docs/architecture.md` (repo không có `CLAUDE.md`) | — | ✅ |

## 5. Thay đổi hành vi có chủ đích (chỉ áp dụng cho request không hợp lệ / lỗi)
- Các lỗ hổng ở mục 2.2 được chặn bằng Policy hoặc giới hạn truy vấn theo chủ sở hữu (người dùng hợp lệ không thấy khác biệt).
- Giá đơn đặt phòng được **tính lại ở server** khi lưu; kết quả giống hệt khi client không can thiệp.
- Tạo booking và khoá ký quỹ chạy trong **một transaction**.
- Lỗi gửi mail xác nhận đặt phòng được ghi log (`report()`), không còn làm người dùng thấy lỗi khi đơn đã tạo thành công.
- `ProfileController` import `Storage`; `cover_photo` được validate như ảnh.
- **Thông báo tương tác được thống nhất** (trước đây mỗi component một biến thể):
  - like ở trang chi tiết địa điểm / lịch trình nay cũng gửi thông báo cho chủ bài như ở danh sách;
  - lưu địa điểm từ thẻ (`place-card`) được gộp thông báo trong 24 giờ như ở trang danh sách;
  - bỏ thích / bỏ lưu chỉ gỡ đúng loại thông báo đó (trước đây có nơi xoá cả thông báo bình luận của cùng người);
  - gộp "thích lịch trình" chỉ cập nhật thông báo cùng loại (trước đây có thể ghi đè thông báo "lưu lịch trình");
  - xoá khỏi trang Yêu thích cũng gỡ thông báo "đã lưu" đã gửi.
- Sửa lịch trình cập nhật lại `total_days`; hạng phòng **mới** cũng được gắn tiện ích đã chọn.
- Đặt phòng kiểm tra số người lớn ≤ sức chứa hạng phòng và trẻ em ≤ 4 ở server (trước đây chỉ giới hạn trên giao diện).
- Đánh giá chỉ gắn `booking_id` khi đơn thuộc chính người viết tại khách sạn đó.
- Đổi avatar / ảnh bìa ở dashboard người dùng xoá file cũ (giống trang hồ sơ).
- Khách huỷ / check-in / check-out đơn không còn đúng trạng thái: hiện thông báo lỗi thay vì lỗi 404.

## 6. Không thay đổi (rủi ro dữ liệu production — cần quyết định riêng)
- Filament admin (`LatestBookings`, `BookingsTable`) đổi trạng thái đơn trực tiếp **không giải ngân ký quỹ**, khác với luồng của chủ khách sạn. Định tuyến qua `BookingStatusService` sẽ phát sinh dòng tiền mới → **giữ nguyên**, ghi nhận để quyết định sau.
- Khách huỷ đơn `pending` đã khoá ký quỹ: hiện **không hoàn tiền / mở băng** số dư → giữ nguyên.
- Lệnh artisan (`app/Console/Commands`) đã là entry point gọn, chỉ đọc & gửi mail → không tách.
- Migration trùng cột `phone` → không sửa (ngoài phạm vi, ảnh hưởng schema).
- Hai file `⚡*-edit-modal.blade copy.php` có vẻ là bản sao không dùng → **không xoá** khi chưa có xác nhận.

## 7. Kiểm thử
- Feature/unit test cho từng Service mới (`tests/Unit/Services/**`, `tests/Feature/**`).
- Chạy lại toàn bộ `php artisan test`, `php artisan route:list`, kiểm tra thủ công các luồng chính bằng trình duyệt.

## 8. Kết quả kiểm thử sau refactor

| Lệnh | Kết quả |
|---|---|
| `php artisan test` | **72 pass / 7 fail** — 7 lỗi đúng là 7 test lỗi sẵn ở baseline (mục 1) |
| `php artisan test tests/Feature/Services tests/Feature/Livewire tests/Feature/UserAccountTest.php` | 54 pass (test mới cho service layer, Livewire, phân quyền) |
| `php artisan route:list` | không đổi (route, tên route, method giữ nguyên) |
| `vendor/bin/pint` trên file PHP đã sửa | đã áp dụng |
| Duyệt thực tế 18 trang (khách, user, chủ khách sạn) bằng Chromium | HTTP 200, không lỗi console |

## 9. Việc còn lại / rủi ro
- Quyết định nghiệp vụ cho mục 6 (Filament đổi trạng thái không giải ngân; huỷ đơn đã khoá ký quỹ không hoàn tiền).
- Thông báo hệ thống (`user_id = null`) dùng chung một cột `read_at`: một người đọc là mọi người thấy đã đọc — cần bảng trạng thái đọc theo người dùng (thay đổi schema).
- Một số thông báo lỗi Livewire vẫn nối `$e->getMessage()` vào nội dung hiển thị (giữ nguyên giao diện cũ) — nên thay bằng thông báo chung.
- Lệnh artisan, Filament resource/widget và `GeocodingTrait` (gắn trực tiếp vào property của component) chưa tách thêm.
- 7 test Breeze cũ cần cập nhật theo luồng thật của ứng dụng (route `user.dashboard`, `ResetPasswordMail`, trường `role`).
