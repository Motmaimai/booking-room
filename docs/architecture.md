# Kiến trúc ứng dụng CheckinNao

Tài liệu mô tả cách tổ chức code sau đợt refactor Service Layer (xem lịch sử ở
[`architecture-refactor-plan.md`](architecture-refactor-plan.md)).

## 1. Các tầng và trách nhiệm

```
                ┌──────────────────────────┐
 HTTP request ─►│ Controller + Form Request│─┐
                └──────────────────────────┘ │      ┌─────────────┐
                ┌──────────────────────────┐ ├─────►│  Service    │──► Model / DB, Storage, Mail
 Livewire SFC ─►│ Component (UI state)     │─┘      │  Query      │
                └──────────────────────────┘        └─────────────┘
                         │  authorize()                    ▲
                         └──────► Policy / Gate            │ exceptions (BusinessException…)
```

| Tầng | Vị trí | Được làm | Không được làm |
|---|---|---|---|
| **Controller** | `app/Http/Controllers` | Nhận request, validate qua Form Request, `Gate::authorize`, gọi Service, trả view / redirect / JSON | Workflow nghiệp vụ, transaction, chuỗi query phức tạp |
| **Form Request** | `app/Http/Requests` | Validation & thông báo lỗi của HTTP endpoint | Quy tắc nghiệp vụ (số dư, trạng thái đơn…) |
| **Livewire component** | `resources/views/components/**/⚡*.blade.php` (single-file) | Public property cho UI state, `validate()`, `authorize()`, gọi Service, `dispatch()` thông báo, điều hướng | Tạo / sửa nhiều entity, transaction, tính tiền, gửi mail |
| **Service** | `app/Services/<Domain>` | Business rules, workflow, transaction, side effect (file, mail, thông báo) | Phụ thuộc Request / Livewire / Response, trả HTML hay redirect |
| **Query** | `app/Services/<Domain>/*Query.php`, `*Report.php` | Đọc phức tạp: lọc, phân trang, thống kê, báo cáo | Ghi dữ liệu |
| **Policy** | `app/Policies` | Ai được làm gì với model (tự động phát hiện theo tên) | Truy vấn nghiệp vụ |
| **Model** | `app/Models` | Quan hệ, casts, scopes, accessor gắn với entity | Workflow nhiều bước |

`super_admin` được cho qua mọi Policy nhờ `Gate::before` trong `AppServiceProvider`.
Filament (`app/Filament`) là tầng giao diện quản trị riêng; widget thống kê dùng `App\Services\AdminMetrics`.

## 2. Bản đồ Service theo domain

| Domain | Lớp | Trách nhiệm |
|---|---|---|
| Booking | `BookingPricingService`, `PriceQuote` | Giá theo thứ trong tuần, phí nền tảng, thuế |
| | `BookingService` | Tạo đơn (giá tính lại ở server) + khoá ký quỹ trong cùng transaction |
| | `BookingStatusService` | Chủ khách sạn đổi trạng thái (giải ngân khi trả phòng); khách tự check-in / check-out |
| | `BookingCancellationService` | Khách huỷ đơn đang chờ xác nhận |
| | `BookingNotifier` | Mail xác nhận cho khách & khách sạn (lỗi được `report()`) |
| | `HotelBookingQuery`, `RoomOccupancyReport` | Danh sách / thống kê đơn của chủ khách sạn, sơ đồ phòng theo tháng |
| Payment | `BookingPaymentService`, `WalletService`, `TransactionService` | Ký quỹ, giải ngân, ghi giao dịch (có từ trước) |
| Wallet | `WithdrawalService` | Rút tiền: khoá dòng ví, kiểm tra số dư, tạo giao dịch chi trả |
| Hotel | `HotelProfileService`, `HotelImageService`, `HotelAmenityService`, `RoomTypeService` | Chủ khách sạn tự quản lý hồ sơ, ảnh, tiện ích, hạng phòng — luôn giới hạn trong khách sạn được truyền vào |
| Community | `PlaceEngagementService`, `ItineraryEngagementService`, `ActivityNotifier` | Thích / lưu / bình luận, thông báo gộp cho chủ bài viết |
| | `PlaceVisitService`, `FollowService` | App mobile: đóng dấu bằng GPS + sổ lưu bút, theo dõi người dùng |
| Passport | `PassportQuery`, `LeaderboardQuery` | App mobile: con dấu tỉnh, chuỗi tuần, bộ sưu tập, bảng xếp hạng — xem [`mobile-app.md`](mobile-app.md) |
| Place | `PlaceService`, `PlaceFeedQuery`, `HomeFeedQuery`, `ProvinceLocator` | Vòng đời bài check-in, bảng tin, xác định tỉnh từ GPS |
| | `MobileFeedQuery` | Bảng tin, quanh đây và gợi ý điểm đến cho app mobile |
| Itinerary | `ItineraryService` | Tạo / sửa (đồng bộ ngày) / xoá lịch trình, lưu ảnh hoạt động |
| Review | `ReviewService` | Gửi đánh giá khách sạn |
| Notification | `UserNotificationService` | Hộp thư thông báo (riêng + hệ thống), đánh dấu đã đọc |
| User | `RegistrationService`, `ProfileService` | Đăng ký (kèm khách sạn chờ duyệt), hồ sơ, avatar, ngôn ngữ |
| | `MobileSessionService` | Đăng nhập app mobile bằng Sanctum token, từ chối chủ khách sạn |
| Telegram | `Telegram/TelegramNotificationService` + `Observers/Telegram/*` | Thông báo giám sát cho quản trị viên qua queue, chỉ sau commit — xem [`TELEGRAM_NOTIFICATION.md`](../TELEGRAM_NOTIFICATION.md). Service nghiệp vụ **không** gọi Telegram; sự kiện được bắt bằng observer |

## 3. Luồng dữ liệu — ví dụ thực tế

### HTTP: đăng ký tài khoản
```php
// app/Http/Controllers/Auth/RegisteredUserController.php
public function store(RegisterUserRequest $request, RegistrationService $registration): RedirectResponse
{
    $user = $registration->register($request->validated()); // transaction: user + role + hotel
    Auth::login($user);

    return redirect()->route('verification.notice')->with('success', '…');
}
```

### Livewire: đặt phòng
```php
// resources/views/components/⚡booking-room.blade.php
public function confirmBooking(BookingService $bookings, BookingNotifier $notifier)
{
    $this->validate([...]);                        // validate input của form

    try {
        $booking = $bookings->create(Auth::user(), $this->roomType, [...]);
    } catch (BusinessException $e) {
        $this->dispatch('notify', message: $e->getMessage(), type: 'error');
        return;
    }
    // … điều hướng / mở modal QR — chỉ là việc của UI
}
```

### Livewire: thao tác trên dữ liệu có chủ sở hữu
```php
// resources/views/components/common/⚡place-edit-modal.blade.php
private function editablePlace(): Place
{
    $place = Place::findOrFail($this->placeId);
    $this->authorize('update', $place);   // placeId là public property → luôn kiểm tra lại
    return $place;
}
```

## 4. Quy tắc khi viết code mới

### Tạo Service
1. Đặt trong `app/Services/<Domain>/`, tên theo trách nhiệm (`…Service`, `…Query`, `…Report`). Một lớp — một trách nhiệm; tách lớp khi Service bắt đầu phục vụ hai nhóm người dùng / hai workflow khác nhau.
2. Nhận phụ thuộc qua constructor (`private readonly`). Không gọi `app()` bên trong Service.
3. Tham số là Model / giá trị thuần / `UploadedFile` — **không** nhận `Request` hay component.
4. Thao tác lên dữ liệu con luôn đi qua quan hệ của cha (`$hotel->images()->whereKey($id)`) để không thể chạm vào dữ liệu của người khác bằng id giả.
5. Không tạo Repository chỉ để bọc Eloquent; không tạo interface khi chỉ có một implementation.

### Gọi Service từ Livewire
- Action dùng một lần: inject vào tham số method — `public function save(PlaceService $places)`.
- Service dùng ở nhiều method / trong `with()` / hook `updated*`: inject trong `boot()` và lưu vào property `protected`.
- Không dùng `app(Service::class)` trong component.
- **Giữ nguyên các dòng `use` mà template Blade tham chiếu** (`Category::all()`, `Carbon::parse()`…): phần template của SFC dùng chung namespace import với khối PHP.

### Truy vấn đọc
- Truy vấn đơn giản phục vụ đúng một màn hình (vd. danh sách bài của chính user) được phép để trong `with()`.
- Truy vấn có lọc / thống kê / dùng lại nhiều nơi → đưa vào lớp `*Query` / `*Report`.
- Tránh hàm SQL riêng của một hệ quản trị (vd. `DATEDIFF`) — test chạy trên SQLite, production chạy MySQL.

### Transaction & exception
- Transaction mở ở Service điều phối workflow (`DB::transaction(fn () => …)`), không mở trong component / controller.
- Vi phạm quy tắc nghiệp vụ → `throw new App\Exceptions\BusinessException('<thông báo cho người dùng>')`; tầng UI bắt và hiển thị.
- Không nuốt lỗi: nếu một side effect được phép thất bại (mail), dùng `report($e)`.
- Không log dữ liệu nhạy cảm (mật khẩu, token, thông tin thanh toán); xem `RegisteredUserController` để biết cách log an toàn.

### Phân quyền
- Quyền theo chủ sở hữu → Policy (`PlacePolicy`, `ItineraryPolicy`, `BookingPolicy`); trong controller dùng `Gate::authorize()`, trong Livewire dùng `$this->authorize()`.
- Mọi action Livewire nhận id từ client phải tự tìm lại bản ghi trong phạm vi người dùng (hoặc gọi Policy) — không tin public property.

## 5. Kiểm thử

```bash
php artisan test                       # toàn bộ
php artisan test tests/Feature/Services # service layer
vendor/bin/pint <files>                # định dạng PSR-12 / Laravel
```

- Test dùng SQLite `:memory:` + `RefreshDatabase`. Schema được nạp từ `database/schema/sqlite-schema.sql`
  (migration gốc không chạy được từ đầu trên SQLite). **Khi thêm migration mới:** migration đó sẽ được chạy thêm sau
  snapshot — không cần cập nhật snapshot trừ khi muốn tăng tốc.
- Chỉ có `UserFactory`; dùng trait `Tests\Concerns\CreatesDomainData` (`makePlace`, `makeHotel`, `makeRoomType`,
  `makeBooking`, `userWithRole`…) để tạo dữ liệu.
- Test Service: gọi trực tiếp qua `app(Service::class)` và kiểm tra DB / Storage / Mail (`Storage::fake`, `Mail::fake`).
- Test Livewire SFC: `Livewire::actingAs($user)->test('user.notifications')->call(...)` — tên component là đường dẫn
  thư mục + tên file bỏ ký tự `⚡`.
- Mỗi lỗ hổng phân quyền đã vá có test "người lạ không làm được" (`OwnershipGuardsTest`, `HotelManagementTest`,
  `BookingWorkflowTest`).
