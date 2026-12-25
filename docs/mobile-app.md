# App mobile Checkin Nào

App React Native (Expo) trong thư mục `mobile/`, dùng chung backend và database với web.
Chỉ phục vụ **khách check-in**. Tài khoản chủ khách sạn không đăng nhập được trên app và được hướng dẫn sang web.

## 1. Vì sao phải dùng Checkin Nào khi đã có Facebook, X, Threads?

> Facebook lưu lời bạn kể. Checkin Nào lưu nơi bạn đã thật sự đến.

Mọi tính năng mới của app nên trả lời được câu hỏi trên. Nếu Facebook làm được y hệt thì không cần làm.

| Câu hỏi của người dùng | Mạng xã hội khác | Checkin Nào |
|---|---|---|
| Đi xong còn lại gì? | Bài trôi mất sau vài ngày | Con dấu nằm mãi trong **hộ chiếu 63 tỉnh thành** |
| Có tin được không? | Ai cũng viết được | **Sổ lưu bút** chỉ người đã đứng tại chỗ (GPS) viết được |
| Đăng để làm gì? | Đếm lượt thích | Đếm **số người đã đến tận nơi vì bạn** |
| Cuối tuần đi đâu? | Cuộn vô tận | **"Đi đâu giờ?"** rút 3 nơi gần bạn mà bạn chưa đến |
| Mở app để làm gì? | Ở lại càng lâu càng tốt | Bảng tin có điểm dừng: "Hết bưu thiếp rồi. Ra ngoài đi thôi!" |

### Điều giữ khách quay lại

1. **Bản đồ tem còn ô trống:** nhìn thấy mình thiếu tỉnh nào.
2. **Bộ sưu tập theo vùng** (`config/passport.php`): gom đủ con dấu của các tỉnh để hoàn thành.
3. **Chuỗi tuần xê dịch:** tính theo tuần, vì không ai đi chơi mỗi ngày.
4. **Thông báo "Có người vừa đến nơi bạn giới thiệu":** phần thưởng mà lượt thích không có.
5. **Bảng xếp hạng và "Thổ địa" từng tỉnh:** tính bằng nơi đã đăng và đã đến, không tính lượt thích.
6. **Ảnh hộ chiếu để khoe** trên chính Facebook, Zalo, Threads: vừa là niềm vui, vừa kéo người mới về app.

## 2. Đã có gì

| Màn hình | File trong `mobile/src/app` |
|---|---|
| Bảng tin: mới nhất, gần tôi, đang theo dõi, lọc tỉnh / loại, tìm kiếm | `(tabs)/index.tsx` |
| Bản đồ địa điểm (MapLibre + OpenFreeMap) | `(tabs)/map.tsx` |
| Thử thách: chuỗi tuần, bộ sưu tập, bảng xếp hạng | `(tabs)/quests.tsx` |
| Hộ chiếu của tôi và của người khác | `(tabs)/passport.tsx`, `traveler/[id].tsx` |
| Địa điểm: ảnh, chỉ đường, đóng dấu, sổ lưu bút, bình luận | `place/[slug].tsx` |
| Đăng địa điểm (tối đa 5 ảnh, ghim GPS tự nhận tỉnh) | `post.tsx` |
| Đi đâu giờ? | `go.tsx` |
| Lịch trình của mọi người (xem, thích, lưu) | `itineraries.tsx`, `itinerary/[slug].tsx` |
| Đăng nhập / đăng ký, nơi muốn đi, thông báo, cài đặt, xóa tài khoản | `auth.tsx`, `saved.tsx`, `notifications.tsx`, `settings.tsx` |

Khách chưa đăng nhập vẫn xem được bảng tin, bản đồ, địa điểm và lịch trình.

## 3. Chạy trên máy

Lần đầu, chạy migration (thêm hai bảng `place_visits`, `user_follows` và đổi cột `personal_access_tokens.tokenable_id` sang ULID để lưu được token đăng nhập):

```bash
php artisan migrate
```

Mở backend cho điện thoại cùng Wi-Fi truy cập được:

```bash
php artisan serve --host=0.0.0.0 --port=8000
```

Chạy app trong `mobile/`:

```bash
npm install
npx expo start
```

Quét mã QR bằng Expo Go, hoặc bấm `w` để xem nhanh trên trình duyệt. Expo Go phải hỗ trợ đúng SDK ghi trong
`mobile/package.json`.

Khi phát triển, app tự gọi backend ở IP của máy đang chạy Expo, cổng 8000. Muốn trỏ nơi khác, đặt
`EXPO_PUBLIC_API_URL` trong `mobile/.env` (xem `.env.example`). Bản phát hành mặc định gọi `https://checkinnao.com`,
nên server đó phải được triển khai code và migration này trước.

Kiểm tra code app:

```bash
npm run typecheck
npm run lint
```

## 4. Backend

- Route: `routes/api.php`, tiền tố `/api/v1`, tên `api.v1.*`. Controller: `app/Http/Controllers/Api/V1`.
- Đăng nhập bằng Sanctum token, hết hạn sau `passport.token_days` ngày. App cất token trong Secure Store.
- Middleware `mobile.customer` chặn chủ khách sạn và tài khoản không hoạt động ở **mọi** request cần đăng nhập, không chỉ lúc đăng nhập.
- Bảng tin, đăng bài, thích, lưu, bình luận dùng lại Service của web; phần mới nằm ở:

| Lớp | Trách nhiệm |
|---|---|
| `Community\PlaceVisitService` | Quy tắc đóng dấu: khoảng cách, sai số GPS, mỗi người một dấu mỗi nơi |
| `Community\FollowService` | Theo dõi / bỏ theo dõi |
| `Passport\PassportQuery` | Con dấu tỉnh, chuỗi tuần, bộ sưu tập, số người đến vì bạn |
| `Passport\LeaderboardQuery` | Bảng xếp hạng, "Thổ địa" từng tỉnh |
| `Place\MobileFeedQuery` | Bảng tin, quanh đây, gợi ý "Đi đâu giờ?" |
| `User\MobileSessionService` | Đăng nhập, cấp và thu hồi token |

Bán kính đóng dấu, sai số GPS cho phép, điểm và bộ sưu tập chỉnh trong `config/passport.php`.
Tọa độ của người dùng lúc đóng dấu chỉ dùng để tính khoảng cách; database chỉ lưu khoảng cách (mét).

Test: `php artisan test tests/Feature/MobileApi`.

## 5. Giới hạn đã biết

- **Địa điểm thiếu tọa độ** không hiện ở "Gần tôi", bản đồ, "Đi đâu giờ?" và không đóng dấu được. Bổ sung bằng công cụ geocoding trong admin (`docs/interactive-map.md`).
- **GPS giả:** app gửi cờ vị trí giả của Android và server từ chối, nhưng người cố tình sửa app vẫn qua được. Đừng gắn phần thưởng bằng tiền vào con dấu khi chưa có thêm lớp chống gian lận.
- Hộ chiếu trên **web** chưa tính con dấu GPS, nên số tỉnh trên web và app có thể khác nhau.
- Chưa kiểm tra trên điện thoại thật: máy ảnh, GPS, rung, chia sẻ ảnh hộ chiếu, bản đồ trong WebView.

## 6. Chưa làm

- Báo cáo nội dung và chặn người dùng: App Store và Google Play yêu cầu với app có nội dung do người dùng đăng. **Phải có trước khi nộp.**
- Thông báo đẩy (hiện chỉ có hộp thư trong app).
- Tạo và sửa lịch trình trên app (hiện chỉ xem; tạo trên web).
- Đăng nhập Google / Apple, chế độ offline, ngôn ngữ khác tiếng Việt.
