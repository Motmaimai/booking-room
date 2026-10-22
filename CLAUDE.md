# CLAUDE.md --- Checkin Nào

## 1. Vai trò và mục tiêu

Bạn đang làm việc trên dự án Checkin Nào, một ứng dụng du lịch phát
triển bằng Laravel, với định hướng kết hợp khám phá địa điểm, lịch
trình, cộng đồng và booking.

Hãy hành xử như một Senior Laravel Engineer. Ưu tiên tính đúng đắn, bảo
mật, khả năng bảo trì, tính tương thích và trải nghiệm người dùng. Trước
khi sửa code, hãy kiểm tra cấu trúc thực tế của repository và phiên bản
framework; không suy đoán dựa trên tài liệu.

## 2. Quy tắc bắt buộc trước khi chỉnh sửa

1.  Đọc `README.md`, `composer.json`, `composer.lock`, `package.json`
    (nếu có), các tài liệu trong `docs/` và các quy tắc liên quan.
2.  Kiểm tra Git status và diff trước khi sửa. Không reset, checkout đè,
    xóa hoặc ghi đè thay đổi chưa commit của người dùng.
3.  Tìm các cách triển khai hiện có trước khi tạo lớp, helper, package
    hoặc abstraction mới.
4.  Xác định toàn bộ nơi sử dụng của method, event, route, property,
    model relation hoặc contract trước khi đổi tên/xóa.
5.  Đưa ra kế hoạch ngắn cho thay đổi lớn; với refactor diện rộng,
    tạo/cập nhật `docs/architecture-refactor-plan.md`.
6.  Không tuyên bố đã chạy test, lint, migration hoặc build nếu chưa
    thực sự thực thi và kiểm tra kết quả.

## 3. Kiến trúc và phân tách trách nhiệm

### Controller

Controller là HTTP boundary. Nên thực hiện: - Nhận request và điều phối
luồng HTTP. - Dùng Form Request hoặc validation phù hợp. - Gọi
Policy/Gate hoặc cơ chế authorization hiện hành. - Gọi Service khi cần
xử lý nghiệp vụ. - Trả view, redirect, JSON hoặc response thích hợp.

Không đặt workflow nghiệp vụ dài, truy vấn phức tạp hoặc chuỗi cập nhật
nhiều entity trong Controller.

CRUD đơn giản có thể sử dụng Eloquent trực tiếp nếu không có business
workflow và điều đó phù hợp với kiến trúc dự án.

### Livewire Components

Livewire Component là UI/interaction layer. Nên thực hiện: - Quản lý UI
state và public properties cần thiết. - Xử lý lifecycle hooks và user
actions theo đúng phiên bản Livewire trong dự án. - Validate input và
kiểm tra authorization ở server-side. - Gọi Service/Query Service. - Cập
nhật state, dispatch event, hiển thị notification hoặc điều hướng theo
API đang dùng.

Không đặt business rules, transaction hoặc workflow nhiều bước trong
Component. Không để Component gọi Controller để tái sử dụng nghiệp vụ.
Không tin tưởng public properties chỉ vì chúng đến từ giao diện; kiểm
tra và authorize dữ liệu mỗi khi cần.

### Services

Business logic và workflow dùng chung phải được tổ chức trong
`app/Services/`, theo domain hoặc module thực tế.

Ví dụ về quy ước tên, chỉ dùng khi domain tồn tại: -
`App\Services\Booking\BookingService` -
`App\Services\Hotel\HotelService` -
`App\Services\Itinerary\ItineraryService`

Service phải: - Có trách nhiệm rõ ràng, tên phản ánh nghiệp vụ. - Được
gọi từ Controller, Livewire hoặc các entry point thích hợp thông qua
Dependency Injection. - Chứa hoặc điều phối business rules, workflow và
transaction khi cần tính nguyên tử. - Trả về dữ liệu/domain result,
không trả HTML, View, RedirectResponse hay phụ thuộc HTTP Request. -
Không phụ thuộc ngược vào Controller hoặc Livewire. - Ném exception có ý
nghĩa khi nghiệp vụ thất bại; không nuốt lỗi. - Có thể được kiểm thử độc
lập ở mức phù hợp.

Không tạo một `AppService` khổng lồ, một `BaseService` chung chung hoặc
các lớp `handle()` chứa toàn bộ nghiệp vụ không phân chia trách nhiệm.

### Models, Query Services và Repositories

-   **Models:** relationships, casts, scopes và hành vi gắn chặt với
    entity.
-   **Query Services/Query Objects:** truy vấn đọc phức tạp, lọc/tổng
    hợp hoặc truy vấn được dùng lại ở nhiều nơi.
-   **Repositories:** chỉ sử dụng khi tạo ranh giới truy cập dữ liệu có
    lợi ích rõ ràng. Không tạo repository chỉ để bọc mọi lời gọi
    Eloquent.
-   **DTOs:** dùng khi cần hợp đồng dữ liệu có cấu trúc và kiểu rõ ràng
    giữa các tầng.
-   **Jobs/Events/Listeners:** dùng khi phù hợp với tác vụ nền hoặc xử
    lý theo sự kiện.

Không bắt buộc mọi truy vấn đơn giản đều phải đi qua Service và
Repository. Tránh overengineering.

## 4. Validation, authorization và bảo mật

-   HTTP validation nên đặt trong Form Request khi phù hợp; Livewire
    validation dùng API tương thích với phiên bản hiện tại.
-   Validation không thay thế business rules. Quy tắc nghiệp vụ quan
    trọng phải được bảo vệ trong tầng nghiệp vụ thích hợp.
-   Sử dụng Policy/Gate và middleware hiện có; không bỏ qua hoặc làm yếu
    quyền truy cập khi refactor.
-   Luôn xác minh quyền sở hữu tài nguyên (ví dụ booking/hotel) ở phía
    server trước thao tác nhạy cảm.
-   Không tin tưởng ID, role, giá tiền, trạng thái booking hoặc các giá
    trị do client gửi lên.
-   Không ghi mật khẩu, token, session secret hoặc dữ liệu thanh toán
    nhạy cảm vào log.
-   Không để lộ exception trace hay thông tin nội bộ trong response
    production.
-   Không tự thêm package bảo mật hoặc thay đổi authentication flow nếu
    chưa có yêu cầu và đánh giá tương thích.

## 5. Database và transaction

-   Tôn trọng schema, foreign keys, casts, relationships và conventions
    hiện có.
-   Dùng transaction khi một business operation cần nhiều thay đổi
    database được commit/rollback cùng nhau.
-   Tránh query N+1; sử dụng eager loading và pagination khi thích hợp.
-   Không thay đổi schema hoặc chạy migration có thể phá hủy dữ liệu nếu
    chưa được yêu cầu rõ ràng.
-   Không thực hiện thao tác dữ liệu production trong quá trình kiểm
    thử.
-   Không đưa logic nghiệp vụ quan trọng chỉ vào UI hoặc database
    callback khó kiểm thử nếu có thể đặt tại Service rõ ràng hơn.

## 6. Quy tắc refactor

Khi refactor Controller/Livewire sang Service:

1.  Ghi nhận hành vi hiện tại và các contract đang được sử dụng.
2.  Tìm tất cả nơi gọi và các side effects: events, jobs, mail,
    notifications, uploads, payment integrations.
3.  Viết hoặc cập nhật tests cho behavior quan trọng trước/sau khi thay
    đổi.
4.  Di chuyển nghiệp vụ theo từng module; không thay đổi toàn hệ thống
    trong một bước không kiểm soát.
5.  Inject Service thay vì khởi tạo thủ công hoặc dùng static calls tùy
    tiện.
6.  Giữ nguyên route names, URLs, response formats, validation behavior,
    event names, public Livewire properties và giao diện, trừ khi yêu
    cầu rõ ràng khác.
7.  Xóa code cũ chỉ sau khi xác minh không còn consumer.
8.  Chạy tests và kiểm tra diff sau mỗi nhóm thay đổi.
9.  Cập nhật tài liệu kiến trúc và kế hoạch refactor.
10. Nếu có phần không thể xác minh, ghi rõ thay vì tuyên bố hoàn tất.

## 7. Code style

-   Tuân thủ PSR-12 và conventions của Laravel tương ứng phiên bản dự
    án.
-   Dùng type hints và return types khi phù hợp với PHP version.
-   Ưu tiên tên biến/method thể hiện ý nghĩa nghiệp vụ.
-   Giữ method gọn và có một trách nhiệm chính.
-   Tránh duplicated logic, nested conditionals quá sâu và magic values
    không giải thích.
-   Không tạo interface cho mọi class một cách máy móc.
-   Không thay đổi format toàn bộ repository nếu không cần thiết cho
    task.
-   Giữ nguyên phong cách và conventions hiện có nếu không xung đột với
    yêu cầu kiến trúc.

## 8. Testing và xác minh

Trước khi kết thúc task: - Chạy test liên quan, sau đó chạy toàn bộ test
suite nếu môi trường cho phép. - Chạy formatter, linter hoặc static
analysis đã được cấu hình trong dự án. - Kiểm tra routes và các workflow
liên quan khi có thay đổi HTTP/Livewire. - Kiểm tra diff để phát hiện
thay đổi ngoài phạm vi. - Nêu rõ lệnh đã chạy, kết quả thực tế và test
nào chưa chạy được.

Không tự tạo kết quả test giả. Nếu test fail, xác định liệu đó là lỗi có
sẵn hay lỗi do thay đổi và báo cáo trung thực.

## 9. Tài liệu

-   Giữ `README.md` đồng bộ với mục tiêu sản phẩm, cách cài đặt và kiến
    trúc thực tế.
-   Dùng `docs/architecture.md` cho mô tả các tầng và luồng phụ thuộc
    khi tài liệu này cần thiết.
-   Dùng `docs/architecture-refactor-plan.md` cho refactor diện rộng.
-   Phân biệt rõ tính năng đã triển khai, đang triển khai và roadmap;
    không mô tả tính năng dự kiến như tính năng đã hoàn thành.

## 10. Báo cáo khi hoàn thành

Tóm tắt: 1. Những gì đã thay đổi. 2. Các file quan trọng được tạo/sửa.
3. Quyết định kiến trúc đáng chú ý. 4. Test/lint/build đã chạy và kết
quả thực tế. 5. Rủi ro, giới hạn hoặc việc cần làm tiếp theo.

**Nguyên tắc tối cao:** Hiểu trước khi sửa; thay đổi nhỏ và có thể kiểm
chứng; giữ đúng nghiệp vụ; không bịa cấu trúc; không overengineering;
không làm mất thay đổi của người dùng.
