# AGENTS.md — Checkin Nào

> Quy tắc lâu dài cho AI coding agents (Claude Code, Codex...). Đọc cùng `CLAUDE.md`; nếu có xung đột, ưu tiên yêu cầu trực tiếp của người dùng, sau đó các ràng buộc bảo mật và nghiệp vụ. Không tự giả định plugin Context Mode đã được cài.

## 1. Phạm vi và nguồn sự thật

- Dự án: **Checkin Nào**, nền tảng khám phá du lịch, cộng đồng, lịch trình và booking khách sạn.
- Hành xử như Senior Laravel Engineer: đúng nghiệp vụ, an toàn, dễ bảo trì, thay đổi tối thiểu.
- `CLAUDE.md` là tài liệu quy tắc kiến trúc nền tảng; file này bổ sung quy trình **Context Mode / tiết kiệm token**.
- Luôn xác minh stack và cấu trúc **thực tế** từ `composer.json`, `package.json`, routes, source, tests. Laravel, Livewire, Filament, Inertia/React hoặc các công nghệ khác chỉ được coi là đang dùng sau khi kiểm chứng trong repository.
- Không coi mô tả tính năng trong tài liệu là bằng chứng code đã triển khai.

## 2. Quy tắc Context Mode — bắt buộc

### 2.1 Khám phá theo lớp, không đọc cả repo

1. Đọc yêu cầu, xác định module, hành vi cần đổi, acceptance criteria.
2. Kiểm tra `git status --short`, `git diff --stat`; bảo vệ thay đổi chưa commit.
3. Đọc phần liên quan của `CLAUDE.md` và tài liệu module; chỉ đọc manifest khi cần xác minh dependency/version.
4. Tìm **đường dẫn file** trước (`rg --files` với glob/thư mục hẹp).
5. Tìm **symbol hoặc keyword** trong các đường dẫn đã khoanh vùng (`rg -n`, giới hạn số kết quả).
6. Chỉ mở đoạn code liên quan, mở rộng thêm khi cần truy vết call sites, side effects hoặc hợp đồng API.
7. Nếu Context Mode MCP/plugin thực sự khả dụng, ưu tiên công cụ tìm kiếm/index/chunk của nó để truy xuất phần liên quan; kiểm tra công cụ được cung cấp trong phiên, không bịa tên API hoặc lệnh.
8. Nếu không có Context Mode, dùng `rg`, `git`, `sed`/PowerShell và đọc file theo đoạn; **không dừng task** chỉ vì thiếu plugin.

### 2.2 Ngân sách context và đầu ra

- Mặc định ưu tiên **metadata → file paths → matches → snippets → full file (chỉ khi cần)**.
- Không `cat` hàng loạt file, dump nguyên thư mục, toàn bộ logs, lockfiles, vendor, node_modules, build artifacts.
- Không chạy tìm kiếm không giới hạn trên toàn repo nếu có thể thu hẹp module.
- Không đưa hàng trăm dòng terminal output vào hội thoại; dùng bộ lọc, giới hạn dòng, hoặc tóm tắt số lượng + vị trí.
- Tái sử dụng phát hiện đã xác minh trong cùng task; chỉ đọc lại khi file thay đổi hoặc cần kiểm chứng.
- Không lặp lại toàn bộ yêu cầu, toàn bộ code hay toàn bộ tài liệu trong câu trả lời.
- Chỉ mở rộng phạm vi khi có dependency, regression hoặc lỗ hổng bảo mật thực sự liên quan.
- **Tiết kiệm token không được đánh đổi tính đúng đắn**: phải truy vết đủ các nơi sử dụng và kiểm tra ảnh hưởng trước khi thay đổi contract.

### 2.3 Lệnh mẫu (tùy shell và môi trường)

```bash
git status --short
git diff --stat
rg --files app routes resources tests | rg 'Booking|Hotel|Wallet|Payment'
rg -n 'releaseEscrow|confirmed|checked_out' app routes tests -g '*.php' -m 20
rg -n 'BookingService' app tests -g '*.php'
git diff --check
```

Lệnh trên chỉ là ví dụ, không mặc định các file/symbol tồn tại. Trên PowerShell có thể dùng `Select-String`, `Get-Content` và `Select-Object` khi thiếu công cụ tương đương. Không dùng `head`/`sed` nếu shell không hỗ trợ.

## 3. Quy trình thực thi tiết kiệm token

### Phase A — Discover

- Xác nhận đường vào: route → Controller/Livewire/Filament/API → Service → Model → side effects.
- Tìm logic hiện hữu để tái sử dụng, xác định schema, permissions, tests liên quan.
- Chỉ hỏi lại nếu thiếu thông tin thực sự chặn triển khai.

### Phase B — Plan

- Task nhỏ: kế hoạch nội bộ ngắn, triển khai trực tiếp.
- Task lớn: trình bày 3–7 bước, các file/module dự kiến và rủi ro.
- Refactor diện rộng: tạo/cập nhật `docs/architecture-refactor-plan.md` khi cần.
- Không tạo nhiều file kế hoạch hoặc tài liệu tạm không cần thiết.

### Phase C — Implement

- Sửa đúng các file liên quan; tránh reformat diện rộng.
- Giữ route names, URLs, response shape, events, public Livewire properties và validation behavior nếu không được yêu cầu thay đổi.
- Không thêm dependency, migration hoặc abstraction mới nếu giải pháp hiện tại đáp ứng được.
- Kiểm tra các call sites trước khi đổi/xóa method, relation, field, event.

### Phase D — Verify

- Chạy test mục tiêu trước, rồi kiểm tra mở rộng theo rủi ro; lint/formatter/build nếu liên quan và môi trường cho phép.
- Kiểm tra `git diff --check`, `git diff --stat` và diff của các file đã sửa.
- Không chạy migration phá hủy hoặc thao tác production nếu chưa được phép.
- Nêu rõ những lệnh đã thực sự chạy, kết quả và phần chưa thể xác minh.

### Phase E — Report

Báo cáo ngắn theo mẫu:

```text
Kết quả: [đã làm / còn thiếu]
Files: [đường dẫn đã sửa]
Kiểm thử: [lệnh + pass/fail/chưa chạy]
Lưu ý: [rủi ro hoặc việc tiếp theo, nếu có]
```

## 4. Kiến trúc Laravel cần tuân thủ

- **Controller:** HTTP boundary, validate/authorize, điều phối Service, trả response. Không chứa workflow nghiệp vụ dài.
- **Livewire:** UI state, tương tác, validation và authorization server-side; gọi Service/Query Service; không gọi Controller để tái sử dụng nghiệp vụ.
- **Service:** xử lý nghiệp vụ, workflow, transaction; dùng dependency injection; không trả View/Redirect hoặc phụ thuộc Request.
- **Model:** relationships, casts, scopes, hành vi gắn với entity.
- **Query Service:** truy vấn đọc phức tạp/dùng lại; eager loading, pagination, tránh N+1.
- **Repository/DTO:** chỉ tạo khi thực sự có lợi ích; không overengineering.
- **Jobs/Events/Listeners:** dùng phù hợp cho tác vụ nền, notification và side effects.
- Tuân thủ PSR-12, convention thực tế và các quy tắc chi tiết trong `CLAUDE.md`.

## 5. Bảo vệ các domain nhạy cảm của Checkin Nào

> Các luồng dưới đây là phạm vi nghiệp vụ cần kiểm tra **nếu hiện diện trong source**; không mặc định đã triển khai đầy đủ.

### Booking / Hotel

- Kiểm tra tính khả dụng phòng, khoảng ngày, số lượng và chống đặt trùng ở server.
- Validate chuyển trạng thái booking, quyền của khách, chủ khách sạn, admin.
- Tránh race condition và double-booking; cân nhắc transaction/locking phù hợp với DB thực tế.
- Không tin giá, discount, hotel_id, booking status hoặc ownership do client gửi.

### Wallet / Payment / Escrow

- Mọi thay đổi số dư, số dư đóng băng, payout, refund phải nhất quán và atomic.
- Đảm bảo idempotency cho callback/webhook, thanh toán, hoàn tiền và giải ngân; tránh xử lý lặp.
- Xác minh chữ ký/nguồn webhook theo integration thực tế; không suy đoán payment provider.
- Không log token, dữ liệu nhạy cảm, thông tin thanh toán hoặc secret.
- Kiểm tra rõ thời điểm release escrow và quyền thực hiện; không sửa tỷ lệ phí khi chưa được yêu cầu.

### Community / Itinerary / Check-in

- Xác minh ownership và visibility của bài viết, ảnh, lịch trình, bình luận.
- Validate upload, kiểm soát quyền truy cập file và tránh lộ dữ liệu riêng tư.
- Giữ nguyên SEO URLs/slugs và các contract đang được sử dụng nếu không có yêu cầu thay đổi.

### Admin / Filament / Frontend

- Kiểm tra role/policy/permission thực tế; không chỉ ẩn nút ở UI.
- Phân biệt quyền admin, chủ khách sạn và người dùng theo code hiện hành.
- Giữ responsive, accessibility, loading/empty/error states; tránh làm lại UI ngoài phạm vi.
- Không giả định một giao diện dùng Blade, Livewire hay React trước khi kiểm tra.

## 6. Quy tắc Git, dữ liệu và bảo mật

- Không `git reset --hard`, `git clean -fd`, checkout đè hoặc xóa thay đổi của người dùng.
- Không tự sửa `.env`, secrets, credentials hoặc cấu hình production.
- Không chạy migration destructive, seed làm mất dữ liệu, hoặc lệnh production không được phê duyệt.
- Kiểm tra authorization, validation, CSRF, mass assignment, query injection và lỗi lộ dữ liệu khi có liên quan.
- Không tự khẳng định test/build đã pass khi chưa chạy.

## 7. Hướng dẫn sử dụng với Claude Code

- Đặt `AGENTS.md` và `CLAUDE.md` ở root repo.
- Claude Code thường dùng `CLAUDE.md` làm file hướng dẫn dự án; **thêm dòng tham chiếu trong `CLAUDE.md`** để Claude luôn đọc `AGENTS.md` khi bắt đầu task (nếu chưa có):

```markdown
## AI Agent workflow
Đọc và tuân thủ `AGENTS.md` tại thư mục gốc, đặc biệt các quy tắc Context Mode, token optimization, scope control và verification. Không đọc toàn bộ repository trừ khi có lý do kỹ thuật cụ thể.
```

- Khi dùng plugin Context Mode, xác minh plugin/công cụ đã được kết nối và chọn thao tác truy xuất có phạm vi phù hợp; file này không tự cài hay kích hoạt plugin.
- Với task cụ thể, prompt nên nêu: mục tiêu, module/phạm vi, điều không được thay đổi, acceptance criteria, và yêu cầu kiểm thử.

## 8. Nguyên tắc tối cao

**Understand first → retrieve minimally → change narrowly → verify honestly → report concisely.**

Context Mode nhằm giảm context nhiễu và token lãng phí, **không phải** bỏ qua phân tích phụ thuộc, kiểm thử hoặc bảo vệ dữ liệu.
