# Telegram Notification — CheckinNao

Telegram là kênh giám sát hoạt động của CheckinNao: người dùng mới, check-in, lịch trình, khách sạn, booking,
dòng tiền nội bộ và cảnh báo kỹ thuật được đẩy về Telegram của quản trị viên.

---

## 1. Kết quả audit (tóm tắt)

| Hạng mục | Thực tế trong source code |
|---|---|
| Nền tảng | Laravel 12, PHP 8.3, Livewire 4 (component single-file `resources/views/components/**/⚡*.blade.php`), Filament 5 (`/admin-checkinnao`), spatie/laravel-permission |
| Queue | `QUEUE_CONNECTION=database`; đã có job `SendInactivityReminderJob`, lệnh gửi mail theo lịch (`routes/console.php`) |
| Thông báo có sẵn | Thông báo trong app (`notifications` + OneSignal), email (`app/Mail`) |
| Social / check-in | **Check-in = bài đăng địa điểm (`Place`) kèm ảnh**, đăng là hiển thị ngay (`is_published=true`, admin ẩn được). **Bài viết dài = Lịch trình (`Itinerary`)**. Có thích / bình luận / lưu (`place_likes`, `place_comments`, `favorite_places`, `itinerary_likes`, `itinerary_comments`, `favorite_itineraries`) |
| Không tồn tại | Theo dõi người dùng, chia sẻ phía server (chỉ là modal copy link), **báo cáo vi phạm**, video, đánh giá địa điểm (chỉ có đánh giá khách sạn) |
| Khách sạn | Chủ khách sạn đăng ký kèm khách sạn ở trạng thái `is_active=false`; quản trị viên bật `is_active` trong Filament = **duyệt**. Hạng phòng (`room_types`), giá theo thứ (`room_type_prices`), tiện ích, ảnh, đánh giá (`reviews`) |
| Booking | Trạng thái: `pending` (chờ xác nhận), `confirmed`, `checked_in`, `checked_out`, `cancelled`. **Không có trạng thái "từ chối", "no-show", "hoàn tất" riêng**. Giá lưu snapshot (`subtotal`, `platform_fee`, `tax_amount`, `hotel_amount`, `total_price`) |
| Thanh toán | Phương thức `platform` (VietQR + ký quỹ trong ví nội bộ) hoặc `hotel` (trả tại khách sạn). **Không có cổng thanh toán / webhook**: `paid_at` không được ghi ở đâu; xác nhận chuyển khoản là thao tác thủ công (chủ khách sạn / admin chuyển đơn sang "Đã xác nhận") |
| Tài chính | Trả phòng qua trang quản lý khách sạn → giải ngân ký quỹ (giao dịch `payout` + `platform_fee`). Chủ khách sạn rút tiền → giao dịch `payout` chờ xử lý. Hoàn tiền chỉ có thể ghi tay (giao dịch `refund`); **chưa có quy trình hoàn tiền tự động khi huỷ đơn** |

## 2. Kiến trúc

```
Model event (created / updated)                     Lệnh theo lịch (telegram:*)       Lỗi hệ thống / Queue::failing
        │                                                   │                                  │
        ▼                                                   ▼                                  ▼
app/Observers/Telegram/*Observer  ── chụp thay đổi ──►  app/Services/Telegram/Messages/*  (dựng tin HTML, escape, nút)
        │   DB::afterCommit (rollback ⇒ huỷ)                         │
        └──────────────────────────────────────────────────────────►  TelegramNotificationService::send()
                                                                         • công tắc tổng / từng nhóm
                                                                         • chống trùng (cache, dedupeKey)
                                                                         • chọn Chat ID theo nhóm
                                                                         ▼
                                                     Job SendTelegramMessage (queue "telegram", afterCommit)
                                                                         • retry + backoff, tôn trọng 429 retry_after
                                                                         • lỗi 4xx: dừng, ghi log
                                                                         ▼
                                                     TelegramClient → Telegram Bot API (sendMessage, parse_mode=HTML)
```

Nguyên tắc:

- **Không gọi Telegram trong request**: mọi tin đi qua queue; controller / component không biết Telegram tồn tại.
- **Chỉ gửi sau khi transaction commit**: observer chụp dữ liệu thay đổi ngay khi sự kiện xảy ra, còn việc dựng & xếp hàng chạy trong `DB::afterCommit`; job cũng được dispatch với `afterCommit()`.
- **Không ảnh hưởng nghiệp vụ**: mọi lỗi trong observer / service đều bị chặn và ghi log; Telegram không tham gia xác nhận đơn, giữ phòng hay thanh toán.
- **Bảo mật**: không log bot token (kể cả trong lỗi kết nối), Chat ID luôn được che khi hiển thị, nội dung được `htmlspecialchars`, cảnh báo lỗi không chứa thông điệp exception / SQL / stack trace, không gửi dữ liệu thẻ / OTP (hệ thống cũng không lưu).
- **Nút bấm** chỉ là link xem tới trang thật (Filament có phân quyền riêng hoặc trang công khai); không có thao tác xác nhận / thanh toán qua Telegram, không đưa token vào URL. Link nội bộ (localhost, IP LAN, `*.test`) bị bỏ vì Telegram không chấp nhận.

### File chính

| File | Vai trò |
|---|---|
| `config/telegram.php` | Toàn bộ cấu hình (đọc từ `.env`) |
| `app/Services/Telegram/TelegramNotificationService.php` | Điểm vào: kiểm tra bật/tắt, chống trùng, chọn chat, xếp hàng, lịch sử |
| `app/Services/Telegram/TelegramClient.php` | Gọi Bot API (`sendMessage`, `getMe`), timeout |
| `app/Jobs/SendTelegramMessage.php` | Job gửi tin, retry / backoff / xử lý 429 |
| `app/Services/Telegram/Messages/*` | Mẫu tin: `BookingMessages`, `FinanceMessages`, `CommunityMessages`, `HotelMessages`, `UserMessages`, `SystemMessages` |
| `app/Services/Telegram/{TelegramFormat,TelegramLinks,ActorResolver,TelegramMessage,TelegramChannel}.php` | Escape & định dạng, link quản trị thật, xác định người thao tác, value object, danh sách nhóm |
| `app/Observers/Telegram/*` | Nghe sự kiện model |
| `app/Console/Commands/Telegram/*` | `telegram:test`, `telegram:community-digest`, `telegram:pending-bookings` |
| `app/Filament/Pages/TelegramNotifications.php` | Trang quản trị **Hệ thống → Thông báo Telegram** |

## 3. Danh sách sự kiện

| Event | Module | Nhóm | Kích hoạt bởi | Implemented | Tested |
|---|---|---|---|---|---|
| User Registered | User | social (chủ KS → hotel) | `User` created (sau commit, đã có vai trò) | ✅ | ✅ |
| Tài khoản bị khoá / mở khoá | User | admin (chủ KS → hotel) | `User.status` đổi | ✅ | — |
| New Check-in (= New Location) | Social | social | `Place` created — kèm số ảnh, khu vực, nút xem | ✅ | ✅ |
| New Post (lịch trình) | Social | social | `Itinerary` created — chỉ gửi tóm tắt | ✅ | ✅ |
| Nội dung bị ẩn / hiện lại bởi admin | Moderation | social | `Place.is_published` đổi | ✅ | ✅ |
| Tổng hợp tương tác (thích, bình luận, lưu) | Social | social | Lệnh `telegram:community-digest` mỗi giờ — **không báo từng lượt** | ✅ | ✅ |
| Content Reported | Moderation | — | Hệ thống **chưa có chức năng báo cáo** | ❌ | — |
| New Hotel | Hotel | hotel | `Hotel` created (trạng thái "Chờ duyệt") | ✅ | ✅ |
| Hotel Approved / tạm ngừng | Hotel | hotel | `Hotel.is_active` đổi | ✅ | ✅ |
| Khách sạn đổi thông tin quan trọng | Hotel | hotel | Tên, địa chỉ, tỉnh, điện thoại, email, hạng sao, giờ nhận / trả phòng | ✅ | — |
| Hạng phòng mới / đổi giá, số lượng, mở bán | Hotel | hotel | `RoomType` created / updated | ✅ | ✅ |
| Giá theo ngày trong tuần đổi | Hotel | hotel | `RoomTypePrice` (gom 1 tin / hạng phòng / 2 phút, bỏ qua dòng giá mặc định) | ✅ | ✅ |
| Đánh giá khách sạn mới (≤ 2 sao được đánh dấu) | Hotel | hotel | `Review` created | ✅ | ✅ |
| New Booking | Booking | booking | `Booking` created — dữ liệu snapshot, nút xem / quản trị | ✅ | ✅ |
| Booking Confirmed | Booking | booking | status → `confirmed` (ghi rõ người xác nhận) | ✅ | ✅ |
| Booking Rejected | Booking | booking | Chủ KS huỷ đơn đang **chờ xác nhận** (hệ thống không có trạng thái từ chối riêng) | ✅ | ✅ |
| Booking Cancelled | Booking | booking | status → `cancelled`; phân biệt Khách hàng / Chủ KS / Quản trị viên / Hệ thống; kèm lý do và cảnh báo ký quỹ chưa hoàn | ✅ | ✅ |
| Customer Check-in | Booking | booking | status → `checked_in` | ✅ | ✅ |
| Customer Check-out | Booking | booking | status → `checked_out` | ✅ | ✅ |
| Booking chờ xác nhận quá hạn | Booking | booking | Lệnh `telegram:pending-bookings` mỗi giờ (`TELEGRAM_PENDING_BOOKING_HOURS`) | ✅ | ✅ |
| Payment requested (VietQR) | Payment | booking | Nằm trong tin "Booking mới" khi phương thức là `platform` | ✅ | ✅ |
| Payment Success / Failed / Webhook | Payment | — | **Không có cổng thanh toán / webhook** — không thể xác định tự động | ❌ | — |
| Giải ngân ký quỹ + hoa hồng nền tảng | Payment | booking | `Booking.escrow_released_at` được ghi | ✅ | ✅ |
| Yêu cầu rút tiền của khách sạn / kết quả chi trả | Payment | booking | `Transaction` payout (không gắn booking) created / đổi trạng thái | ✅ | ✅ |
| Refund | Payment | booking | `Transaction` loại `refund` được tạo | ✅ | ✅ |
| Lỗi gửi email xác nhận booking | System | system | `BookingNotifier` | ✅ | ✅ |
| Queue job thất bại | System | system | `Queue::failing` (gom theo job + loại lỗi) | ✅ | ✅ |
| System Error | System | system | Exception được report (gom theo loại + vị trí, mặc định 15 phút) | ✅ | ✅ |
| Telegram gửi thất bại | System | — | Ghi log + lịch sử trên trang quản trị (không thể báo qua chính Telegram) | ✅ | ✅ |

## 4. Tạo bot & lấy Chat ID

1. Mở Telegram, chat với **@BotFather** → `/newbot` → đặt tên và username (kết thúc bằng `bot`).
2. BotFather trả về **token** dạng `123456789:AA...` → đây là `TELEGRAM_BOT_TOKEN`. Giữ bí mật.
3. Tạo group (hoặc nhiều group cho từng nhóm thông báo), thêm bot vào group. Nếu muốn bot đọc được tin để lấy ID, tắt *Group Privacy* (`/setprivacy` với BotFather) hoặc gửi một tin nhắc tên bot.
4. Lấy Chat ID: gửi một tin bất kỳ trong group rồi mở
   `https://api.telegram.org/bot<TOKEN>/getUpdates` → tìm `"chat":{"id":-100...}`. Group / supergroup có ID âm (thường `-100...`). Chat riêng với bot dùng ID dương của bạn.
5. Có thể đưa nhiều Chat ID vào một biến, phân cách bằng dấu phẩy.

## 5. Biến môi trường

```dotenv
TELEGRAM_NOTIFICATION_ENABLED=true
TELEGRAM_BOT_TOKEN=123456789:AA...
TELEGRAM_CHAT_ID=-1001111111111            # nhóm "admin" — nhận mọi nhóm chưa cấu hình riêng

# Tuỳ chọn: tách nhóm nhận (để trống = dùng TELEGRAM_CHAT_ID)
TELEGRAM_CHAT_ID_BOOKING=-1002222222222    # booking & thanh toán
TELEGRAM_CHAT_ID_SOCIAL=                   # check-in, lịch trình, tương tác
TELEGRAM_CHAT_ID_HOTEL=                    # khách sạn, chủ khách sạn, hạng phòng, đánh giá
TELEGRAM_CHAT_ID_SYSTEM=                   # cảnh báo kỹ thuật

# Tuỳ chọn: bật / tắt từng nhóm
TELEGRAM_NOTIFY_ADMIN=true
TELEGRAM_NOTIFY_BOOKING=true
TELEGRAM_NOTIFY_SOCIAL=true
TELEGRAM_NOTIFY_HOTEL=true
TELEGRAM_NOTIFY_SYSTEM=true

# Tuỳ chọn khác (giá trị mặc định)
TELEGRAM_REPORT_EXCEPTIONS=true            # báo lỗi hệ thống nghiêm trọng
TELEGRAM_SYSTEM_ALERT_THROTTLE=900         # giây — cùng một lỗi chỉ báo 1 lần
TELEGRAM_PENDING_BOOKING_HOURS=12          # nhắc đơn chờ xác nhận quá N giờ
TELEGRAM_QUEUE=telegram                    # tên hàng đợi
TELEGRAM_QUEUE_CONNECTION=                 # để trống = QUEUE_CONNECTION
TELEGRAM_TIMEOUT=10                        # giây
TELEGRAM_CONNECT_TIMEOUT=5
TELEGRAM_RETRY_TIMES=5
TELEGRAM_DEDUPE_TTL=86400
TELEGRAM_PUBLIC_URLS_ONLY=true             # bỏ nút có link localhost / IP nội bộ
```

Sau khi sửa `.env` trên production: `php artisan config:cache` và khởi động lại worker (`php artisan queue:restart`).

## 6. Kiểm tra kết nối

```bash
php artisan telegram:test --check              # chỉ kiểm tra token (getMe)
php artisan telegram:test                      # gửi tin thử tới mọi nhóm
php artisan telegram:test --channel=booking    # một nhóm
```

Hoặc trong admin: **Hệ thống → Thông báo Telegram** → *Kiểm tra bot* / *Gửi tin thử*. Trang này cũng hiển thị nhóm nào đang bật, Chat ID (đã che) và 50 lần gửi gần nhất.

## 7. Chạy queue

Tin Telegram nằm ở hàng đợi riêng `telegram` để không bị job khác chặn:

```bash
php artisan queue:work --queue=telegram,default --tries=1
```

(`--tries` của job do chính job quyết định — 5 lần với backoff 10s, 30s, 60s, 180s; lỗi 429 dùng `retry_after` của Telegram.)

Lệnh theo lịch đã khai báo trong `routes/console.php` — cần cron của Laravel:

```cron
* * * * * cd /path/to/checkinnao && php artisan schedule:run >> /dev/null 2>&1
```

## 8. Triển khai production

1. Deploy code, chạy `composer install --no-dev -o`, `php artisan migrate --force` (module này **không** thêm migration).
2. Thêm biến môi trường mục 5, `php artisan config:cache`.
3. Cấu hình worker bằng Supervisor, ví dụ:

   ```ini
   [program:checkinnao-worker]
   command=php /var/www/checkinnao/artisan queue:work --queue=telegram,default --sleep=3 --max-time=3600
   numprocs=1
   autostart=true
   autorestart=true
   stopwaitsecs=60
   user=www-data
   redirect_stderr=true
   stdout_logfile=/var/www/checkinnao/storage/logs/worker.log
   ```
4. Đảm bảo cron `schedule:run` đang chạy.
5. `php artisan telegram:test` để xác nhận.
6. Mỗi lần deploy: `php artisan queue:restart`.

`APP_URL` phải là domain public (`https://checkinnao.com`) để nút bấm trỏ đúng trang.

## 9. Log & xử lý lỗi

- Log ứng dụng: `storage/logs/laravel.log` — tìm `Telegram:`. Mỗi lần gửi ghi `event` và Chat ID đã che; **không bao giờ** ghi token.
- Job thất bại hẳn: `php artisan queue:failed`, gửi lại bằng `php artisan queue:retry <id>`.
- Lịch sử gửi gần đây: trang **Thông báo Telegram** trong admin.

| Triệu chứng | Nguyên nhân thường gặp |
|---|---|
| Không có tin nào | `TELEGRAM_NOTIFICATION_ENABLED` chưa bật, chưa có token / chat id, worker không chạy hàng đợi `telegram`, quên `config:cache` |
| `Bad Request: chat not found` | Chat ID sai, bot chưa được thêm vào group, group đã nâng cấp thành supergroup (ID đổi sang `-100...`) |
| `Forbidden: bot was blocked` / `kicked` | Bot bị chặn hoặc bị xoá khỏi group |
| `Unauthorized` | Token sai hoặc đã bị thu hồi (`/revoke` với BotFather) |
| `Too Many Requests` | Bị giới hạn tần suất — job tự chờ theo `retry_after` |
| Tin không có nút | `APP_URL` là localhost / IP nội bộ (Telegram từ chối loại link này) |

## 10. Kiểm thử

```bash
php artisan test tests/Feature/Telegram
```

36 test (`TelegramNotificationTest`, `SendTelegramMessageJobTest`, `TelegramAdminPageTest`) dùng `Queue::fake` / `Http::fake`, không gọi Telegram thật. Bao gồm: tắt thông báo, tắt từng nhóm, fallback Chat ID, chống trùng, **rollback không gửi**, escape HTML, từng sự kiện ở mục 3, gom tương tác, nhắc đơn quá hạn không lặp, cảnh báo exception được gom, queue job lỗi, lỗi mail không làm hỏng booking, retry khi lỗi tạm thời / timeout, 429, lỗi vĩnh viễn không retry, không lộ token, cắt tin quá dài, trang admin không lộ token / chat id.

## 11. Việc cần làm tiếp

- **Cổng thanh toán / webhook** (SePay, VNPay…): khi tích hợp, gửi "Thanh toán thành công / thất bại" từ handler webhook **sau khi xác thực chữ ký và commit**, dùng `dedupeKey` theo mã giao dịch của cổng để chống webhook gửi lại.
- **Chức năng báo cáo vi phạm**: khi có bảng báo cáo, thêm observer + mẫu tin `🚨 NỘI DUNG BỊ BÁO CÁO` (đếm số lượt báo cáo, nút xem nội dung / quản trị).
- **Hoàn tiền khi huỷ đơn đã ký quỹ**: tin huỷ đơn đã cảnh báo "ký quỹ chưa hoàn"; khi có quy trình hoàn tiền, giao dịch `refund` sẽ tự được báo.
- **Bật / tắt từng nhóm trên giao diện**: hiện cấu hình bằng `.env` (không cần schema mới). Nếu cần sửa trực tiếp trên admin, có thể chuyển sang `spatie/laravel-settings` (cần migration settings).
