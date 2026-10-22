<x-app-layout>
    @push('meta_seo')
        <title>Chính Sách Bảo Mật - CheckinNao | An Toàn Dữ Liệu Riêng Tư</title>
        <meta name="description" content="Chính sách bảo mật tại CheckinNao. Cam kết bảo vệ an toàn thông tin cá nhân, quyền truy cập máy ảnh, thư viện ảnh và dữ liệu vị trí GPS của phượt thủ.">
        <meta name="keywords" content="chính sách bảo mật checkinnao, bảo mật thông tin du lịch, bảo mật vị trí gps, quyền riêng tư checkinnao, xóa tài khoản checkinnao">
        <meta name="robots" content="index, follow">
        <link rel="canonical" href="{{ request()->url() }}">

        <meta property="og:type" content="article">
        <meta property="og:url" content="{{ request()->url() }}">
        <meta property="og:title" content="Chính Sách Bảo Mật - CheckinNao | An Toàn Dữ Liệu Riêng Tư">
        <meta property="og:description" content="Tìm hiểu cách CheckinNao thu thập, bảo vệ thông tin vị trí và quản lý quyền riêng tư hình ảnh của bạn trên bản đồ số hóa.">
        <meta property="og:image" content="{{ url('og-image.png') }}">
        <meta property="og:image:secure_url" content="{{ url('og-image.png') }}">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta property="og:site_name" content="CheckinNao">
        <meta property="og:locale" content="vi_VN">

        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:url" content="{{ request()->url() }}">
        <meta name="twitter:title" content="Chính Sách Bảo Mật - CheckinNao | An Toàn Dữ Liệu Riêng Tư">
        <meta name="twitter:description" content="Cam kết minh bạch về quyền an toàn vị trí GPS, thư viện hình ảnh và quyền kiểm soát dữ liệu cá nhân của bạn tại CheckinNao.">
        <meta name="twitter:image" content="{{ url('og-image.png') }}">
    @endpush
    <x-legal.page current="privacy" icon="fa-shield-halved" updated="22/10/2026"
        eyebrow="Két sắt hành lý"
        title="Chính sách bảo mật"
        intro="Quyền riêng tư của bạn quan trọng như hộ chiếu trong chuyến đi. Chính sách này giải thích CheckIn Nào thu thập dữ liệu gì, dùng để làm gì, chia sẻ với ai và bạn có những quyền nào."
        :toc="[
            ['pham-vi', 'Phạm vi & cơ sở pháp lý'],
            ['du-lieu-thu-thap', 'Dữ liệu chúng tôi thu thập'],
            ['vi-tri-hinh-anh', 'Vị trí & hình ảnh'],
            ['muc-dich', 'Mục đích sử dụng'],
            ['chia-se', 'Chia sẻ dữ liệu'],
            ['luu-tru-bao-mat', 'Lưu trữ & bảo mật'],
            ['quyen-cua-ban', 'Quyền của bạn'],
            ['xoa-tai-khoan', 'Xoá tài khoản'],
            ['tre-em', 'Dữ liệu của trẻ em'],
            ['lien-he', 'Liên hệ & cập nhật'],
        ]">

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            @foreach([
                ['fa-ban', 'Không bán dữ liệu', 'Chúng tôi không bán hay cho thuê dữ liệu cá nhân của bạn.'],
                ['fa-location-crosshairs', 'GPS do bạn bật', 'Vị trí chỉ được dùng khi bạn chủ động cho phép.'],
                ['fa-user-shield', 'Bạn nắm quyền', 'Xem, sửa, rút đồng ý hoặc xoá dữ liệu bất cứ lúc nào.'],
            ] as [$icon, $t, $d])
                <div class="rounded-2xl bg-paper-50 px-4 py-4 ring-1 ring-paper-300">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-rose-50 text-rose-500" aria-hidden="true"><i class="fa-solid {{ $icon }} text-sm"></i></span>
                    <p class="mt-2 text-sm font-semibold text-ink">{{ $t }}</p>
                    <p class="mt-0.5 text-xs leading-relaxed text-ink/60">{{ $d }}</p>
                </div>
            @endforeach
        </div>

        <x-legal.section id="pham-vi" no="1" title="Phạm vi & cơ sở pháp lý">
            <p>Chính sách áp dụng cho website và các dịch vụ của <strong>CheckIn Nào</strong>. Chúng tôi xử lý dữ liệu cá nhân theo Luật Bảo vệ dữ liệu cá nhân (Luật số 91/2025/QH15, hiệu lực từ 01/01/2026), các văn bản hướng dẫn liên quan và quy định về thương mại điện tử của Việt Nam.</p>
            <p>Bằng việc đăng ký tài khoản, đặt phòng hoặc bật các quyền như vị trí, thông báo, bạn đồng ý cho chúng tôi xử lý dữ liệu theo các mục đích nêu trong chính sách này. Bạn có thể rút lại sự đồng ý như hướng dẫn tại mục “Quyền của bạn”.</p>
        </x-legal.section>

        <x-legal.section id="du-lieu-thu-thap" no="2" title="Dữ liệu chúng tôi thu thập">
            <ul>
                <li><strong>Thông tin tài khoản:</strong> tên hiển thị, email, mật khẩu (được mã hoá một chiều), số điện thoại, ảnh đại diện và phần giới thiệu nếu bạn cung cấp.</li>
                <li><strong>Nội dung bạn đăng:</strong> địa điểm check-in, ảnh, lịch trình, bình luận, lượt thích, đánh giá và danh sách đã lưu.</li>
                <li><strong>Thông tin đặt phòng:</strong> họ tên, số điện thoại, email, ngày nhận/trả phòng, số khách, ghi chú, phương thức và trạng thái thanh toán. Chúng tôi không thu thập hay lưu số thẻ ngân hàng.</li>
                <li><strong>Thông tin đối tác:</strong> thông tin cơ sở lưu trú, số điện thoại liên hệ, số dư ví và lịch sử giao dịch rút tiền.</li>
                <li><strong>Dữ liệu kỹ thuật:</strong> địa chỉ IP, loại trình duyệt, thiết bị, nhật ký truy cập và mã đăng ký nhận thông báo đẩy (nếu bạn bật thông báo).</li>
            </ul>
        </x-legal.section>

        <x-legal.section id="vi-tri-hinh-anh" no="3" title="Vị trí & hình ảnh">
            <ul>
                <li><strong>Vị trí (GPS):</strong> chỉ được lấy khi bạn chủ động cho phép trình duyệt, ví dụ khi ghim địa điểm mới hoặc khi đối tác bật “Dùng GPS” để điền địa chỉ khách sạn. Toạ độ được gửi tới dịch vụ bản đồ OpenStreetMap (Nominatim) để chuyển thành địa chỉ. Bạn có thể tắt quyền vị trí trong cài đặt trình duyệt bất cứ lúc nào.</li>
                <li><strong>Hình ảnh:</strong> ảnh bạn tải lên ở chế độ công khai sẽ hiển thị cho mọi người. Ảnh chụp từ điện thoại có thể chứa thông tin ẩn (như toạ độ nơi chụp); hãy kiểm tra hoặc tắt lưu vị trí trong ứng dụng máy ảnh trước khi đăng nếu bạn không muốn chia sẻ.</li>
            </ul>
        </x-legal.section>

        <x-legal.section id="muc-dich" no="4" title="Mục đích sử dụng dữ liệu">
            <ul>
                <li>Tạo và quản lý tài khoản, hiển thị hồ sơ và nội dung bạn chia sẻ.</li>
                <li>Xử lý đặt phòng, thanh toán, ký quỹ, hoàn tiền và hỗ trợ khi có sự cố.</li>
                <li>Gửi thông báo cần thiết: xác nhận đặt phòng, bình luận mới, cập nhật hệ thống (qua email hoặc thông báo đẩy).</li>
                <li>Gợi ý địa điểm, lịch trình, chỗ nghỉ phù hợp và thống kê ẩn danh để cải thiện sản phẩm.</li>
                <li>Phát hiện, ngăn chặn gian lận, spam, tấn công hệ thống và thực hiện nghĩa vụ theo yêu cầu của pháp luật.</li>
            </ul>
        </x-legal.section>

        <x-legal.section id="chia-se" no="5" title="Chia sẻ dữ liệu với ai?">
            <p><strong>Nguyên tắc:</strong> CheckIn Nào <strong>không bán, không cho thuê</strong> dữ liệu cá nhân. Dữ liệu chỉ được chia sẻ trong các trường hợp cần thiết sau:</p>
            <ul>
                <li><strong>Cơ sở lưu trú bạn đặt:</strong> nhận họ tên, số điện thoại, email, ngày lưu trú, số khách và ghi chú để chuẩn bị phòng và liên hệ với bạn.</li>
                <li><strong>Nhà cung cấp dịch vụ kỹ thuật:</strong> dịch vụ gửi email, thông báo đẩy (OneSignal), phân tích truy cập (Google Analytics), bản đồ (OpenStreetMap) và tạo mã QR chuyển khoản (VietQR — chỉ nhận số tiền và mã đặt phòng). Các bên này chỉ được xử lý dữ liệu trong phạm vi dịch vụ cung cấp cho chúng tôi.</li>
                <li><strong>Cơ quan nhà nước có thẩm quyền:</strong> khi có yêu cầu hợp pháp theo quy định của pháp luật Việt Nam.</li>
            </ul>
        </x-legal.section>

        <x-legal.section id="luu-tru-bao-mat" no="6" title="Lưu trữ & bảo mật">
            <ul>
                <li>Dữ liệu truyền giữa thiết bị của bạn và máy chủ được mã hoá bằng HTTPS; mật khẩu được băm và không ai, kể cả quản trị viên, đọc được.</li>
                <li>Quyền truy cập dữ liệu nội bộ được giới hạn theo vai trò; đối tác chỉ xem được thông tin của các đơn đặt tại cơ sở mình.</li>
                <li>Dữ liệu được lưu trong thời gian tài khoản còn hoạt động. Một số chứng từ giao dịch có thể được lưu lâu hơn khi pháp luật về kế toán, thuế hoặc giải quyết tranh chấp yêu cầu.</li>
                <li>Nếu xảy ra sự cố lộ lọt dữ liệu, chúng tôi sẽ khắc phục và thông báo cho cơ quan chức năng và người bị ảnh hưởng theo thời hạn pháp luật quy định.</li>
            </ul>
        </x-legal.section>

        <x-legal.section id="quyen-cua-ban" no="7" title="Quyền của bạn với dữ liệu cá nhân">
            <p>Theo Luật Bảo vệ dữ liệu cá nhân, bạn có quyền:</p>
            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                @foreach([
                    ['fa-eye', 'Được biết', 'về hoạt động xử lý dữ liệu của mình.'],
                    ['fa-hand', 'Đồng ý hoặc rút lại đồng ý', 'đối với việc xử lý dữ liệu.'],
                    ['fa-pen-to-square', 'Xem và chỉnh sửa', 'thông tin trong trang Hồ sơ cá nhân.'],
                    ['fa-download', 'Yêu cầu cung cấp', 'bản sao dữ liệu của bạn.'],
                    ['fa-trash-can', 'Yêu cầu xoá, hạn chế xử lý', 'dữ liệu khi không còn cần thiết.'],
                    ['fa-scale-balanced', 'Phản đối, khiếu nại, khởi kiện', 'và yêu cầu bồi thường theo luật.'],
                ] as [$icon, $t, $d])
                    <div class="flex gap-3 rounded-2xl bg-paper-50 px-3 py-3 ring-1 ring-paper-300">
                        <i class="fa-solid {{ $icon }} mt-1 w-4 text-center text-rose-500" aria-hidden="true"></i>
                        <p class="text-sm leading-snug"><strong>{{ $t }}</strong> <span class="text-ink/60">{{ $d }}</span></p>
                    </div>
                @endforeach
            </div>
            <p>Để thực hiện các quyền ngoài những gì bạn tự làm được trong tài khoản, hãy gửi yêu cầu tới <a href="mailto:vietnamcong.it@gmail.com">vietnamcong.it@gmail.com</a>. Chúng tôi có thể cần xác minh danh tính trước khi xử lý.</p>
        </x-legal.section>

        <x-legal.section id="xoa-tai-khoan" no="8" title="Xoá tài khoản">
            <p>Bạn có thể tự xoá tài khoản tại <a href="{{ route('profile.edit') }}">Hồ sơ cá nhân</a> → <strong>Xoá tài khoản</strong> sau khi nhập lại mật khẩu để xác nhận.</p>
            <blockquote class="rounded-r-2xl border-l-4 border-amber-400 bg-amber-50 px-4 py-3 text-sm">
                <strong>Lưu ý:</strong> việc xoá được thực hiện <strong>ngay lập tức và không thể khôi phục</strong>. Hãy lưu lại ảnh và nội dung bạn muốn giữ trước khi xoá. Các chứng từ giao dịch mà pháp luật yêu cầu lưu giữ (nếu có) sẽ được xử lý theo mục “Lưu trữ & bảo mật”.
            </blockquote>
        </x-legal.section>

        <x-legal.section id="tre-em" no="9" title="Dữ liệu của trẻ em">
            <p>Nền tảng không hướng tới trẻ em dưới 16 tuổi. Việc trẻ em sử dụng và cung cấp dữ liệu cần có sự đồng ý của cha mẹ hoặc người giám hộ. Nếu phát hiện dữ liệu của trẻ em được cung cấp khi chưa có sự đồng ý này, hãy liên hệ để chúng tôi xoá.</p>
        </x-legal.section>

        <x-legal.section id="lien-he" no="10" title="Liên hệ & cập nhật chính sách">
            <p>Mọi câu hỏi về quyền riêng tư, yêu cầu về dữ liệu hoặc báo cáo sự cố bảo mật, vui lòng gửi tới <a href="mailto:vietnamcong.it@gmail.com">vietnamcong.it@gmail.com</a>.</p>
            <p>Chúng tôi có thể cập nhật chính sách khi bổ sung tính năng hoặc khi quy định pháp luật thay đổi. Ngày cập nhật được ghi ở đầu trang; với thay đổi quan trọng, chúng tôi sẽ thông báo trên nền tảng hoặc qua email.</p>
        </x-legal.section>
    </x-legal.page>
</x-app-layout>
