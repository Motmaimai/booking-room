# Checkin Nào

**Checkin Nào** là dự án nền tảng du lịch hướng tới việc kết nối khám
phá địa điểm, chia sẻ trải nghiệm, xây dựng lịch trình và đặt phòng trực
tuyến. Định hướng sản phẩm kết hợp các mô hình **Travel Community**,
**OTA (Online Travel Agency)** và **Hotel Management**.

> **Lưu ý về trạng thái tính năng:** Tài liệu này mô tả phạm vi và định
> hướng của dự án. Không nên hiểu mọi module được liệt kê đều đã hoàn
> thiện. Hãy kiểm tra source code, routes, migrations và tests để xác
> định trạng thái triển khai thực tế.

## Mục tiêu sản phẩm

-   Giúp người dùng khám phá địa điểm du lịch tại Việt Nam.
-   Hỗ trợ chia sẻ trải nghiệm và hình ảnh check-in.
-   Cho phép xây dựng, lưu và tham khảo lịch trình du lịch.
-   Hướng tới hỗ trợ đặt phòng và quản lý booking.
-   Cung cấp khu vực quản lý dành cho chủ khách sạn.
-   Phát triển cộng đồng du lịch trên cùng một nền tảng.

## Công nghệ

Các công nghệ được định hướng/sử dụng theo README hiện tại:

-   **Backend:** Laravel, PHP
-   **View/UI:** Blade, Tailwind CSS
-   **Tương tác giao diện:** Livewire nếu module hiện tại đang sử dụng
-   **App mobile:** React Native (Expo) trong `mobile/`, gọi API `/api/v1`
-   **Database:** MySQL hoặc MariaDB
-   **Routing:** Laravel routes
-   **Authentication/Authorization:** Laravel Auth, middleware và cơ chế
    phân quyền phù hợp với codebase
-   **SEO:** URL thân thiện, sitemap và các trang chính sách

Phiên bản chính xác của PHP, Laravel, Livewire và các package phải được
xác định từ `composer.json` và `composer.lock`, không suy đoán từ tài
liệu này.

## Phạm vi chức năng

### Website công khai

-   Trang chủ, nội dung và địa điểm nổi bật
-   Bản đồ khám phá địa điểm check-in trên trang chủ (MapLibre + OpenFreeMap,
    tải theo khung nhìn, lọc theo tỉnh / danh mục, "Gần tôi"); quản trị tọa
    độ và geocoding trong admin. Xem `docs/interactive-map.md`.
-   Danh sách và chi tiết khách sạn
-   Danh sách và chi tiết địa điểm
-   Khám phá hành trình du lịch
-   Các trang chính sách và thông tin

### App mobile cho khách check-in

-   Bảng tin, bản đồ, đăng địa điểm, bình luận, theo dõi
-   Đóng dấu bằng GPS, sổ lưu bút, hộ chiếu 63 tỉnh thành, bộ sưu tập
-   Không phục vụ chủ khách sạn (quản lý booking trên web)
-   Cách chạy, giới hạn và phần chưa làm: `docs/mobile-app.md`

### Tài khoản người dùng

-   Đăng ký, đăng nhập và quản lý hồ sơ
-   Dashboard cá nhân
-   Quản lý booking khi module booking được triển khai
-   Tạo/quản lý địa điểm và hành trình theo quyền được cấp
-   Thông báo nếu có hỗ trợ trong codebase

### Khu vực chủ khách sạn

-   Dashboard
-   Quản lý thông tin khách sạn
-   Theo dõi và quản lý booking
-   Cập nhật thông tin theo quyền được cấp

### Booking

Luồng nghiệp vụ mục tiêu có thể bao gồm:

1.  Người dùng chọn khách sạn và thông tin lưu trú.
2.  Hệ thống kiểm tra điều kiện và tình trạng phòng.
3.  Tạo booking.
4.  Xử lý thanh toán nếu cổng thanh toán đã được tích hợp.
5.  Cập nhật trạng thái booking.
6.  Hỗ trợ quy trình check-in/check-out nếu có triển khai.

Không giả định thanh toán, kiểm tra tồn phòng hoặc các bước trên đã hoạt
động nếu chưa xác minh trong source code.

## Kiến trúc ứng dụng

Dự án cần duy trì sự phân tách trách nhiệm rõ ràng giữa giao diện,
nghiệp vụ và truy cập dữ liệu.

``` text
app/
├── Http/
│   ├── Controllers/       # Điều phối HTTP request/response
│   └── Requests/          # Validation cho HTTP endpoints
├── Livewire/              # UI state và tương tác người dùng (nếu sử dụng)
├── Models/                # Eloquent models, relationships, casts, scopes
├── Services/              # Business logic và workflow theo domain
├── Policies/              # Authorization policies
├── Jobs/                  # Tác vụ nền (khi cần)
├── Events/                # Sự kiện nghiệp vụ (khi cần)
└── Listeners/             # Xử lý sự kiện (khi cần)

resources/
├── views/                 # Blade views
└── css/                   # Tailwind CSS và tài nguyên giao diện

routes/
├── web.php
└── api.php                # Bản đồ trang chủ và API v1 cho app mobile

mobile/                    # App React Native (Expo), xem docs/mobile-app.md

tests/
├── Feature/
└── Unit/
```

Đây là cấu trúc định hướng, không phải yêu cầu tạo tất cả thư mục bất kể
nhu cầu. Tôn trọng cấu trúc hiện tại của dự án và phiên bản framework
đang dùng.

### Quy tắc phân tầng

-   **Controller:** nhận request, gọi validation/authorization phù hợp,
    gọi Service và trả response.
-   **Livewire Component:** quản lý UI state, xử lý tương tác, validate
    input theo API Livewire hiện tại, gọi Service và cập nhật dữ liệu
    hiển thị.
-   **Service:** điều phối workflow và chứa business rules; không phụ
    thuộc Controller, Request, Livewire hoặc HTTP Response.
-   **Model:** quản lý quan hệ dữ liệu, casts, scopes và hành vi gắn
    chặt với entity.
-   **Query Service/Query Object:** dành cho truy vấn đọc phức tạp hoặc
    được tái sử dụng.
-   **Repository:** chỉ thêm khi có lý do cụ thể; không bọc Eloquent một
    cách máy móc.
-   **Form Request:** validation cho HTTP Controller.
-   **Policy/Gate:** kiểm soát quyền truy cập.
-   **Jobs/Events/Listeners:** dùng khi phù hợp với tác vụ nền hoặc xử
    lý theo sự kiện.

Không ép mọi thao tác CRUD đơn giản qua nhiều tầng. Ưu tiên ranh giới rõ
ràng, dễ kiểm thử và dễ bảo trì.

## Phân quyền và bảo mật

Các vai trò được mô tả trong phạm vi sản phẩm gồm:

-   **Guest:** truy cập nội dung công khai.
-   **User:** sử dụng chức năng dành cho tài khoản cá nhân.
-   **Hotel Owner:** quản lý khách sạn và booking thuộc phạm vi được cấp
    quyền.
-   **Administrator:** quản trị hệ thống nếu module quản trị được triển
    khai.

Tên role, middleware và cơ chế phân quyền thực tế phải khớp với source
code. Mọi thao tác nhạy cảm cần kiểm tra authorization ở phía server;
không tin tưởng dữ liệu public properties hoặc input từ trình duyệt.

## SEO và đa ngôn ngữ

Định hướng SEO có thể gồm:

-   URL thân thiện
-   Sitemap XML
-   Metadata phù hợp cho từng trang
-   Privacy Policy, Terms of Service và Cookies Policy

README cũ mô tả endpoint chuyển ngôn ngữ theo dạng `/lang/{locale}`. Hãy
xác minh route thực tế trước khi sử dụng endpoint này trong tài liệu
hoặc tích hợp.

## Cài đặt và chạy dự án

Vì phiên bản runtime và package có thể khác nhau giữa các nhánh, hãy
kiểm tra `composer.json`, `.env.example` và cấu hình hiện có trước khi
chạy. Quy trình Laravel thông thường:

``` bash
# Cài đặt PHP dependencies
composer install

# Tạo file môi trường nếu chưa có
cp .env.example .env

# Tạo application key
php artisan key:generate

# Cấu hình DB_* trong .env trước khi chạy migration
php artisan migrate

# Cài đặt frontend dependencies nếu dự án có package.json
npm install
npm run build

# Chạy ứng dụng local
php artisan serve
```

Trên Windows PowerShell, có thể sao chép `.env.example` bằng:

``` powershell
Copy-Item .env.example .env
```

Lưu ý: - Không ghi thông tin bí mật vào Git. - Chỉ chạy migration sau
khi đã cấu hình đúng database và hiểu tác động lên môi trường hiện
tại. - Nếu dự án có seeders, storage link, queue hoặc các bước cài đặt
riêng, hãy làm theo hướng dẫn thực tế trong repository. - Nếu
`npm run build` không tồn tại, kiểm tra `package.json` thay vì tự tạo
script không cần thiết. - Bổ sung tọa độ cho địa điểm cần worker cho queue `geocoding`
(`php artisan queue:work --queue=geocoding`), xem `docs/interactive-map.md`.

## Kiểm thử và chất lượng code

Trước khi merge thay đổi, hãy chạy các lệnh phù hợp với repository:

``` bash
php artisan test
```

Nếu dự án chưa có test hoặc test cần dịch vụ ngoài, ghi rõ phần chưa
được kiểm chứng. Có thể bổ sung formatter/static analysis nếu dự án đã
cấu hình hoặc có kế hoạch áp dụng rõ ràng.

## Roadmap định hướng

Các hạng mục dưới đây là ý tưởng phát triển, không mặc định đã hoàn
thành:

1.  **Nền tảng cốt lõi:** website công khai, địa điểm, khách sạn và hành
    trình.
2.  **Booking:** đặt phòng, quản lý booking và công cụ dành cho chủ
    khách sạn.
3.  **Cộng đồng:** feed, bình luận, like và theo dõi.
4.  **Mở rộng:** gợi ý địa điểm bằng AI, lập lịch trình bằng AI; đưa app
    mobile lên App Store và Google Play.
5.  **Tích hợp tùy nhu cầu:** cổng thanh toán, notification center,
    analytics và API booking.

## Đóng góp và quy tắc phát triển

-   Đọc `CLAUDE.md` trước khi dùng Claude Code để sửa dự án.
-   Kiểm tra Git status trước khi thay đổi; không ghi đè thay đổi chưa
    commit.
-   Ưu tiên thay đổi nhỏ, có kiểm thử và giữ tương thích ngược.
-   Không tự ý thay đổi schema, package, route hoặc nghiệp vụ ngoài phạm
    vi yêu cầu.
-   Cập nhật tài liệu khi thay đổi kiến trúc hoặc quy trình vận hành.

## Tầm nhìn

**Checkin Nào** hướng tới một hệ sinh thái du lịch số giúp người dùng
**Khám phá -- Chia sẻ -- Lên kế hoạch -- Đặt phòng -- Kết nối cộng
đồng** trên một nền tảng.

## License

Copyright © Checkin Nào. All rights reserved.

Vui lòng bổ sung hoặc xác nhận giấy phép sử dụng trước khi phân phối
source code công khai.
