# Bản đồ khám phá trên trang chủ

Trang chủ hiển thị bản đồ tương tác các địa điểm check-in thay cho danh sách bưu thiếp (`<livewire:new-places />` vẫn được giữ trong mã nguồn nhưng không còn render ở trang chủ).

## 1. Nhà cung cấp

| Thành phần | Lựa chọn | Lý do |
|---|---|---|
| Thư viện bản đồ | **MapLibre GL JS 6.19** (BSD-3-Clause, npm `maplibre-gl`) | Vector tile, mã nguồn mở, không phụ thuộc nhà cung cấp; tải lazy (chunk riêng ~300 KB gzip) chỉ khi bản đồ sắp vào màn hình. |
| Bản đồ nền | **OpenFreeMap** – style `liberty` (dữ liệu OpenStreetMap, schema OpenMapTiles) | Không cần API key, có trường `name:vi`; attribution do style tự khai báo ("OpenFreeMap © OpenMapTiles Data from OpenStreetMap"). |
| Geocoding | **Nominatim** (OSM) qua interface `App\Services\Map\Geocoding\Geocoder` | Không cần key; tuân thủ chính sách 1 request/giây bằng rate limiter + cache. |

Đổi nhà cung cấp:
- **Bản đồ nền:** đặt `MAP_STYLE_URL` tới một style MapLibre khác, ví dụ VIETMAP hoặc MapTiler (cần key của họ). Không phải sửa code.
- **Geocoding:** viết một lớp implement `Geocoder`, rồi bind trong `AppServiceProvider::register()`. Có thể chọn qua `GEOCODING_DRIVER`.

**Chưa xác minh được:**
- Bảng giá / hạn mức của VIETMAP, GMap Cloud, và cam kết SLA của OpenFreeMap. Môi trường phát triển không truy cập được trang tài liệu của họ.
- Nominatim công cộng có chính sách sử dụng hợp lý: tối đa 1 req/s, không dùng cho geocoding hàng loạt lớn.

Trước khi chạy production quy mô lớn, nên:
- tự host Nominatim / tile (OpenFreeMap cho phép tự host), hoặc
- chuyển sang nhà cung cấp trả phí có SLA.

## 2. Hoàng Sa / Trường Sa

Đã kiểm tra thực tế trên tile OpenFreeMap (giải mã `.pbf` z5–z10) và ảnh chụp trình duyệt.

- **Hình học:** các đảo, đá, bãi của hai quần đảo đều có trong tile (lớp `landcover` / `place`).
- **Nhãn:**
  - Nhiều đối tượng có `name:vi`, ví dụ "Đảo Nam Yết", "Đảo Sinh Tồn Đông", "Đá Cô Lin", "Bãi Tân Mê". Một số không có.
  - Tile không có nhãn cấp quần đảo.
  - Trường `name` mặc định của nhiều đối tượng ở Hoàng Sa là tiếng Trung.
- **Cách xử lý:** chỉ đổi cách hiển thị bằng biểu thức style phía client. Không sửa dữ liệu tile.
  1. Mọi nhãn dùng `coalesce(name:vi, name:latin, name:en)` (`resources/js/maps/basemap.js`).
  2. Trong khung bao hai quần đảo (`maps.archipelago_label_zones`), chỉ hiển thị nhãn đảo / đá / bãi có `name:vi`. Ẩn nhãn đơn vị hành chính OSM gán cho quần đảo, như "Tam Sa" hay "Yongle Qundao".
  3. Thêm hai nhãn "Quần đảo Hoàng Sa" và "Quần đảo Trường Sa" (`public/maps/vietnam-archipelagos.geojson`). Toạ độ nhãn là điểm đại diện của quan hệ OSM 17296617 / 17296618 (ODbL, tra ngày 2026-11-20). Đây là điểm đặt nhãn, không phải polygon hay đường biên.
- **Không tự vẽ đường biên / polygon chủ quyền.** Style `liberty` lọc bỏ ranh giới biển. Ranh giới trên bản đồ là của dữ liệu OSM.
- Cùng logic nhãn được dùng cho bản đồ chọn vị trí trong admin.

## 3. API

| Route | Mô tả |
|---|---|
| `GET /api/discovery/map/places?bbox=w,s,e,n&zoom=&province_id=&category_id=&q=` | GeoJSON `FeatureCollection`, toạ độ `[lng, lat]`. |
| `GET /api/discovery/map/places/{place}` | Thông tin popup, tải lazy khi bấm marker. |
| `GET /api/discovery/map/provinces/{province}/bounds` | Khung nhìn của tỉnh. |

Quy tắc chung:
- Middleware `throttle:map` (120 lần/phút/IP).
- `bbox` được kiểm tra hợp lệ và cắt theo vùng phục vụ.
- Chỉ trả địa điểm `is_published` có toạ độ hợp lệ và trạng thái vị trí `null | verified | auto`.
- Chọn cột tối thiểu, ảnh đại diện lấy bằng subquery (không N+1), tối đa `MAP_MAX_FEATURES`. Khi bị cắt bớt thì `meta.truncated = true`.
- Zoom < 9 và hơn `MAP_GRID_THRESHOLD` điểm → server gom lưới (`properties.cell = true, count`).
- Cache theo phiên bản (`MapCache`), tự làm mới khi Place / PlaceImage thay đổi.

## 4. Toạ độ thiếu / sai

Cột mới trên `places`: `location_source`, `location_status`, `geocode_candidate`, `geocode_attempts`, `location_checked_at`, cùng index `(is_published, lat, lng)` và `location_status`.

| Case | Điều kiện | Xử lý |
|---|---|---|
| A | Có toạ độ | Kiểm tra kiểu, phạm vi, `0,0`, đảo lat/lng, ngoài vùng, độ chính xác thấp, trùng lặp. Bất thường → `needs_review` qua `places:audit-coordinates --flag`. |
| B | Địa chỉ đầy đủ | Geocode. Chỉ tự lưu (`auto`) khi có một kết quả khớp tỉnh, đủ `GEOCODING_MIN_CONFIDENCE` và không có kết quả cạnh tranh ở xa. Còn lại → `needs_review`. |
| C | Địa chỉ sơ sài | Chỉ ghi gợi ý, không bao giờ tự lưu. |
| D | Không có thông tin | `failed`, không gọi API, không tạo marker. |

- Toạ độ `verified` không bao giờ bị ghi đè.
- Job `GeocodePlace` chạy trên queue `geocoding`:
  - unique theo địa điểm, tối đa 5 lần thử;
  - 429 / timeout → release theo `Retry-After`;
  - cache kết quả 30 ngày.

```bash
php artisan places:audit-coordinates            # báo cáo (thêm --json, --flag)
php artisan places:geocode-missing --dry-run    # xem trước
php artisan places:geocode-missing --limit=50   # xếp hàng job
php artisan queue:work --queue=geocoding        # worker (1 req/s)
```

## 5. Admin (Filament → Địa điểm check-in)

**Danh sách địa điểm:**
- Cột "Vị trí" hiển thị trạng thái.
- Bộ lọc "Vị trí": có / thiếu / không hợp lệ / chờ xác minh / thất bại / tự động / đã xác minh.

**Nhóm thao tác "Vị trí":**
- Cập nhật vị trí:
  - Bản đồ chọn điểm, ghim kéo thả được, tìm theo địa chỉ, nhập lat/lng thủ công.
  - Tuỳ chọn đánh dấu đã xác minh.
- Tìm vị trí theo địa chỉ: một truy vấn, chỉ lưu gợi ý.
- Chấp nhận gợi ý.
- Xác minh toạ độ hiện tại.

**Thao tác hàng loạt "Đưa vào hàng đợi geocoding":**
- Chỉ dispatch job, không gọi API trong request.
- Đặt lại số lượt thử cho các địa điểm thất bại.

**Trang xem chi tiết:** có cùng các thao tác và phần thông tin nguồn / trạng thái toạ độ.

## 6. Cấu hình (`config/maps.php`)

`MAP_STYLE_URL`, `MAP_ATTRIBUTION`, `MAP_MAX_FEATURES`, `MAP_GRID_THRESHOLD`, `MAP_CACHE_SECONDS`, `GEOCODING_DRIVER`, `NOMINATIM_BASE_URL`, `NOMINATIM_USER_AGENT`, `NOMINATIM_EMAIL`, `GEOCODING_TIMEOUT`, `GEOCODING_RATE_PER_SECOND`, `GEOCODING_MAX_ATTEMPTS`, `GEOCODING_MIN_CONFIDENCE`, `GEOCODING_BATCH_LIMIT`.

**Triển khai:**
- Web server phải trả file `.mjs` (worker của MapLibre trong `public/build/assets`) với MIME `text/javascript`.
- Cần chạy worker cho queue `geocoding`.

## 7. Frontend

**Mã nguồn:**
- `resources/js/maps/discovery-map.js`: component Alpine giữ trạng thái giao diện.
- `map-engine.js`: lõi MapLibre, import động.
- `basemap.js`: nhãn dùng chung với admin.
- `admin-location-picker.js`: bản đồ chọn vị trí trong admin.

**Hành vi:**
- Ba chế độ tách bạch:
  - **Tỉnh:** lọc `province_id`.
  - **Khu vực đang xem.**
  - **Gần tôi:** chỉ hỏi GPS khi người dùng bấm.
- Tỉnh khởi tạo lấy từ session `user_province`. Kéo bản đồ ra ngoài tỉnh chỉ hiện nút "Tìm kiếm khu vực này", không tự đổi tỉnh.
- Khung nhìn và bộ lọc được lưu trong `sessionStorage` để khôi phục khi quay lại trang.
- Tải dữ liệu:
  - debounce 250 ms;
  - `AbortController` huỷ request cũ;
  - bỏ qua phản hồi lỗi thời;
  - cache LRU 30 khung;
  - bỏ qua khi khung nhìn đã được bao phủ.
- Trên mobile:
  - popup thành bottom sheet;
  - cử chỉ hai ngón (`cooperativeGestures`) để không chặn cuộn trang.

## 8. Kiểm thử & benchmark

**Test tự động:**
- `tests/Feature/Map/*`: 37 test, dùng `Http::fake`, không dùng key thật.
- E2E Playwright chạy thủ công (không nằm trong repo): lưới / cụm, popup, chọn tỉnh, kéo ra ngoài tỉnh, trạng thái trống, lỗi API + thử lại, lỗi tile, mobile bottom sheet, nhãn quần đảo, admin lưu vị trí + thao tác hàng loạt.

**Benchmark** trên dữ liệu tổng hợp 5 000 địa điểm (SQLite, máy phát triển):

| Khung nhìn | Trước | Sau |
|---|---|---|
| Toàn quốc (z≈5) | 1,00 s · 755 KB (2 000 điểm, bị cắt) | 0,054 s lần đầu / 0,034 s cache · 1,6 KB (12 ô lưới) |
| Thành phố (z11) | 0,122 s · 172 KB | 0,142 s lần đầu / 0,044 s cache · 136 KB (13 KB gzip) |
