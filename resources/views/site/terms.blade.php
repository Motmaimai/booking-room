<x-app-layout>
    @push('meta_seo')
        <title>Chính sách điều khoản - CheckinNao | Nền Tảng Đặt Phòng & Khám Phá Địa Điểm Check-in Du Lịch</title>
        <meta name="description" content="CheckinNao giúp bạn tìm kiếm, đặt phòng khách sạn, homestay giá tốt và khám phá những địa điểm check-in du lịch, sống ảo cực hot từ cộng đồng xê dịch.">
        <meta name="keywords" content="checkinnao, đặt phòng khách sạn, đặt homestay giá rẻ, địa điểm checkin, bản đồ du lịch, kinh nghiệm du lịch, check in việt nam">
        <meta name="robots" content="index, follow, max-image-preview:large">
        <link rel="canonical" href="{{ request()->url() }}">

        <meta property="og:type" content="website">
        <meta property="og:url" content="{{ request()->url() }}">
        <meta property="og:title" content="CheckinNao - Nền Tảng Đặt Phòng & Khám Phá Địa Điểm Check-in Du Lịch">
        <meta property="og:description" content="Tìm phòng khách sạn, homestay ưng ý và bỏ túi hàng trăm tọa độ check-in sống ảo siêu đẹp cùng CheckinNao.">
        <meta property="og:image" content="{{ url('og-image.png') }}">
        <meta property="og:image:secure_url" content="{{ url('og-image.png') }}">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta property="og:site_name" content="CheckinNao">
        <meta property="og:locale" content="vi_VN">

        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:url" content="{{ request()->url() }}">
        <meta name="twitter:title" content="CheckinNao - Nền Tảng Đặt Phòng & Khám Phá Địa Điểm Check-in Du Lịch">
        <meta name="twitter:description" content="Tìm phòng khách sạn giá tốt và khám phá các địa điểm check-in hot nhất ngay hôm nay.">
        <meta name="twitter:image" content="{{ url('og-image.png') }}">
    @endpush
    <x-legal.page current="terms" icon="fa-file-signature" updated="22/10/2026"
        eyebrow="Hành trang trước chuyến đi"
        title="Điều khoản dịch vụ"
        intro="Chào mừng bạn đến với CheckIn Nào — nơi cộng đồng xê dịch chia sẻ toạ độ check-in, lịch trình và đặt chỗ nghỉ. Vui lòng đọc kỹ các điều khoản dưới đây trước khi bắt đầu hành trình cùng chúng tôi."
        :toc="[
            ['gioi-thieu', 'Giới thiệu & chấp thuận'],
            ['tai-khoan', 'Tài khoản người dùng'],
            ['noi-dung', 'Nội dung & quyền sở hữu'],
            ['quy-tac-cong-dong', 'Quy tắc cộng đồng'],
            ['dat-phong', 'Đặt phòng & thanh toán'],
            ['huy-hoan-tien', 'Huỷ đơn & hoàn tiền'],
            ['doi-tac', 'Dành cho đối tác lưu trú'],
            ['danh-gia', 'Đánh giá chỗ nghỉ'],
            ['quyen-han', 'Quyền hạn của CheckIn Nào'],
            ['trach-nhiem', 'Giới hạn trách nhiệm'],
            ['khieu-nai', 'Khiếu nại & tranh chấp'],
            ['thay-doi', 'Luật áp dụng & thay đổi'],
        ]">

        <div class="rounded-2xl bg-rose-50/70 px-5 py-4 text-sm leading-relaxed text-ink/75 ring-1 ring-rose-100">
            <p class="font-hand text-2xl text-rose-600">Tóm tắt nhanh</p>
            <p class="mt-1">Chia sẻ trung thực, tôn trọng người khác, đặt phòng đúng thông tin và liên hệ chúng tôi khi có vấn đề. Phần còn lại dưới đây giải thích chi tiết quyền và nghĩa vụ của bạn, của đối tác lưu trú và của CheckIn Nào.</p>
        </div>

        <x-legal.section id="gioi-thieu" no="1" title="Giới thiệu & chấp thuận điều khoản">
            <p><strong>CheckIn Nào</strong> là nền tảng trực tuyến cho phép người dùng chia sẻ địa điểm check-in, lịch trình du lịch, đánh giá và đặt phòng tại các cơ sở lưu trú (khách sạn, nhà nghỉ, homestay) do đối tác đăng tải.</p>
            <p>Khi truy cập, đăng ký tài khoản hoặc sử dụng bất kỳ tính năng nào, bạn xác nhận đã đọc, hiểu và đồng ý với Điều khoản dịch vụ này cùng <a href="{{ route('site.privacy') }}">Chính sách bảo mật</a> và <a href="{{ route('site.cookies') }}">Chính sách cookie</a>. Nếu không đồng ý, vui lòng ngừng sử dụng nền tảng.</p>
        </x-legal.section>

        <x-legal.section id="tai-khoan" no="2" title="Tài khoản người dùng">
            <ul>
                <li>Bạn cam kết cung cấp thông tin chính xác, đầy đủ và cập nhật khi đăng ký và khi đặt phòng.</li>
                <li>Nếu bạn dưới 16 tuổi, việc đăng ký và sử dụng nền tảng cần có sự đồng ý của cha mẹ hoặc người giám hộ hợp pháp.</li>
                <li>Bạn chịu trách nhiệm bảo mật mật khẩu và mọi hoạt động diễn ra dưới tài khoản của mình. Hãy thông báo ngay cho chúng tôi khi phát hiện truy cập trái phép.</li>
                <li>Mỗi người chỉ nên sử dụng một tài khoản; không mua bán, chuyển nhượng hoặc mạo danh tài khoản của người khác.</li>
            </ul>
        </x-legal.section>

        <x-legal.section id="noi-dung" no="3" title="Nội dung & quyền sở hữu hình ảnh">
            <p><strong>Quyền của bạn:</strong> bạn giữ quyền sở hữu trí tuệ đối với nội dung do bạn đăng tải (ảnh check-in, bài viết, lịch trình, bình luận, đánh giá).</p>
            <blockquote class="rounded-r-2xl border-l-4 border-rose-400 bg-rose-50/60 px-4 py-3 text-sm italic">
                Khi đăng nội dung ở chế độ công khai, bạn cấp cho CheckIn Nào quyền không độc quyền, miễn phí để lưu trữ, hiển thị, điều chỉnh kích thước và giới thiệu nội dung đó trên nền tảng và các kênh truyền thông của CheckIn Nào nhằm phát triển cộng đồng. Quyền này chấm dứt khi bạn xoá nội dung hoặc tài khoản, trừ các bản đã được người khác chia sẻ lại hợp lệ.
            </blockquote>
            <p><strong>Cam kết bản quyền:</strong> bạn bảo đảm nội dung tải lên là của bạn hoặc đã được phép sử dụng, không xâm phạm quyền tác giả, quyền hình ảnh hay quyền riêng tư của bên thứ ba. Khi chụp người khác, hãy xin phép trước khi đăng.</p>
        </x-legal.section>

        <x-legal.section id="quy-tac-cong-dong" no="4" title="Quy tắc cộng đồng khi check-in">
            <p>Để giữ cuốn sổ chung luôn đẹp và văn minh, chúng tôi <strong>nghiêm cấm</strong>:</p>
            <ul>
                <li>Đăng nội dung đồi truỵ, bạo lực, thù ghét, xúc phạm danh dự, nhân phẩm của cá nhân hoặc tổ chức.</li>
                <li>Tạo địa điểm, lịch trình giả mạo; spam; đăng quảng cáo trá hình hoặc đánh giá ảo.</li>
                <li>Công khai thông tin cá nhân của người khác (số điện thoại, địa chỉ nhà, giấy tờ tuỳ thân…) khi chưa được đồng ý.</li>
                <li>Khuyến khích hành vi nguy hiểm, xâm phạm khu vực cấm, di tích hoặc gây hại môi trường tại điểm đến.</li>
                <li>Dùng bot, script thu thập dữ liệu hoặc can thiệp làm quá tải hệ thống.</li>
                <li>Đăng thông tin sai sự thật, vi phạm pháp luật Việt Nam hoặc thuần phong mỹ tục.</li>
            </ul>
            <p class="rounded-2xl bg-emerald-50 px-4 py-3 text-sm text-emerald-900 ring-1 ring-emerald-100"><i class="fa-solid fa-leaf mr-1.5" aria-hidden="true"></i>Đi nhẹ, để lại dấu chân đẹp: không xả rác, không khắc tên lên di tích, tôn trọng người dân địa phương.</p>
        </x-legal.section>

        <x-legal.section id="dat-phong" no="5" title="Đặt phòng & thanh toán">
            <p>CheckIn Nào đóng vai trò <strong>nền tảng trung gian</strong> kết nối khách với cơ sở lưu trú. Dịch vụ lưu trú do đối tác cung cấp; thông tin phòng, giá và tiện ích do đối tác đăng tải và chịu trách nhiệm.</p>
            <ul>
                <li><strong>Thông tin đặt phòng:</strong> bạn cần nhập đúng họ tên, số điện thoại, email và ngày lưu trú. Giá phòng được tính theo từng đêm (có thể khác nhau giữa ngày thường và cuối tuần) và hiển thị đầy đủ trước khi xác nhận.</li>
                <li><strong>Thanh toán qua CheckIn Nào:</strong> bạn chuyển khoản theo mã QR và nội dung chuyển khoản hiển thị trên màn hình. Khoản tiền được <strong>ký quỹ</strong> trên nền tảng và chỉ chuyển cho đối tác sau khi kỳ lưu trú hoàn tất. Phí dịch vụ và thuế (nếu có) được hiển thị rõ theo tỉ lệ phần trăm trước khi bạn xác nhận.</li>
                <li><strong>Thanh toán tại khách sạn:</strong> bạn trả trực tiếp cho cơ sở lưu trú khi nhận phòng; nền tảng không thu phí dịch vụ với hình thức này.</li>
                <li><strong>Trạng thái đơn:</strong> đơn có thể ở trạng thái chờ xác nhận, đã xác nhận, đã nhận phòng, đã trả phòng hoặc đã huỷ. Bạn theo dõi đơn tại mục “Chuyến đi của tôi”.</li>
                <li>CheckIn Nào không lưu số thẻ ngân hàng của bạn; giao dịch chuyển khoản được xử lý bởi ngân hàng của bạn.</li>
            </ul>
        </x-legal.section>

        <x-legal.section id="huy-hoan-tien" no="6" title="Huỷ đơn & hoàn tiền">
            <ul>
                <li>Bạn có thể yêu cầu huỷ đơn trong mục “Chuyến đi của tôi” khi đơn còn ở trạng thái cho phép huỷ, hoặc liên hệ cơ sở lưu trú / CheckIn Nào để được hỗ trợ.</li>
                <li>Với đơn thanh toán qua nền tảng, khoản tiền đang ký quỹ sẽ được xử lý hoàn trả theo tình trạng đơn, thời điểm huỷ và quy định của cơ sở lưu trú được thông báo cho bạn.</li>
                <li>Nếu cơ sở lưu trú không thể cung cấp phòng như đã xác nhận, bạn có quyền yêu cầu hoàn lại khoản đã thanh toán qua nền tảng.</li>
                <li>Khi nhận phòng có vấn đề nghiêm trọng (sai thông tin, mất vệ sinh, không an toàn…), hãy báo cho chúng tôi càng sớm càng tốt kèm hình ảnh để được xem xét trước khi tiền ký quỹ được giải ngân cho đối tác.</li>
            </ul>
        </x-legal.section>

        <x-legal.section id="doi-tac" no="7" title="Dành cho đối tác lưu trú">
            <ul>
                <li>Đăng thông tin cơ sở, hình ảnh, hạng phòng, giá, tiện ích và giờ nhận/trả phòng trung thực, cập nhật kịp thời tình trạng phòng.</li>
                <li>Phục vụ đúng các đơn đã xác nhận; không tự ý tăng giá hoặc thu thêm phí chưa thông báo.</li>
                <li>Chỉ sử dụng thông tin khách hàng nhận được để phục vụ việc lưu trú, tuân thủ quy định về bảo vệ dữ liệu cá nhân và khai báo lưu trú theo pháp luật.</li>
                <li>Doanh thu từ đơn thanh toán qua nền tảng được giải ngân về ví đối tác sau khi kỳ lưu trú hoàn tất (đã trừ phí nền tảng theo tỉ lệ công bố); đối tác có thể gửi yêu cầu rút tiền trong bảng điều khiển.</li>
                <li>Đối tác chịu trách nhiệm về giấy phép kinh doanh, an ninh trật tự, phòng cháy chữa cháy và nghĩa vụ thuế của cơ sở mình.</li>
            </ul>
        </x-legal.section>

        <x-legal.section id="danh-gia" no="8" title="Đánh giá chỗ nghỉ">
            <ul>
                <li>Đánh giá phải phản ánh trải nghiệm thật của bạn. Không viết đánh giá để đổi lấy tiền, quà tặng hoặc ưu đãi mà không công khai điều đó.</li>
                <li>Đối tác không được tự đánh giá cơ sở của mình hoặc đánh giá đối thủ.</li>
                <li>Chúng tôi có thể ẩn đánh giá vi phạm quy tắc cộng đồng, chứa thông tin cá nhân, ngôn từ xúc phạm hoặc không liên quan đến chỗ nghỉ.</li>
            </ul>
        </x-legal.section>

        <x-legal.section id="quyen-han" no="9" title="Quyền hạn của CheckIn Nào">
            <p>Chúng tôi có quyền kiểm duyệt, ẩn hoặc gỡ nội dung vi phạm điều khoản và tiêu chuẩn cộng đồng. Với tài khoản vi phạm nhiều lần hoặc nghiêm trọng, chúng tôi có thể tạm khoá hoặc chấm dứt quyền truy cập.</p>
            <p>Chúng tôi có thể thay đổi, tạm ngừng một phần tính năng để bảo trì, nâng cấp hoặc đảm bảo an toàn hệ thống, và sẽ cố gắng thông báo trước khi việc này ảnh hưởng đến các đơn đặt phòng đang diễn ra.</p>
        </x-legal.section>

        <x-legal.section id="trach-nhiem" no="10" title="Giới hạn trách nhiệm">
            <p><strong>Thông tin tham khảo:</strong> địa điểm, lịch trình, đánh giá và hướng dẫn di chuyển do cộng đồng chia sẻ chỉ mang tính tham khảo. Chúng tôi không bảo đảm tuyệt đối về thời tiết, địa hình, giờ mở cửa hay chất lượng dịch vụ tại điểm đến.</p>
            <p><strong>An toàn cá nhân:</strong> bạn tự chịu trách nhiệm về sức khoẻ, tính mạng và tài sản của mình khi di chuyển và tham gia hoạt động tại các địa điểm được gợi ý.</p>
            <p><strong>Liên kết bên ngoài:</strong> nền tảng có thể chứa liên kết tới dịch vụ bên thứ ba (bản đồ, ngân hàng, mạng xã hội). Chúng tôi không kiểm soát và không chịu trách nhiệm về nội dung hay chính sách của các dịch vụ đó.</p>
            <p>Trong phạm vi pháp luật cho phép, trách nhiệm của CheckIn Nào đối với một đơn đặt phòng không vượt quá số tiền bạn đã thanh toán qua nền tảng cho đơn đó.</p>
        </x-legal.section>

        <x-legal.section id="khieu-nai" no="11" title="Khiếu nại & giải quyết tranh chấp">
            <ul>
                <li>Gửi khiếu nại tới <a href="mailto:vietnamcong.it@gmail.com">vietnamcong.it@gmail.com</a> kèm mã đặt phòng (nếu có), mô tả sự việc và hình ảnh liên quan. Chúng tôi sẽ tiếp nhận, phản hồi và phối hợp với đối tác để xử lý.</li>
                <li>Tranh chấp được ưu tiên giải quyết bằng thương lượng, hoà giải. Nếu không đạt được thoả thuận, các bên có thể đưa ra cơ quan có thẩm quyền theo quy định của pháp luật Việt Nam.</li>
                <li>Quyền lợi của bạn với tư cách người tiêu dùng trong giao dịch từ xa được bảo vệ theo Luật Bảo vệ quyền lợi người tiêu dùng 2023 và các văn bản hướng dẫn.</li>
            </ul>
        </x-legal.section>

        <x-legal.section id="thay-doi" no="12" title="Luật áp dụng & thay đổi điều khoản">
            <p>Điều khoản này được điều chỉnh bởi pháp luật nước Cộng hoà Xã hội Chủ nghĩa Việt Nam, bao gồm các quy định về thương mại điện tử, bảo vệ quyền lợi người tiêu dùng và bảo vệ dữ liệu cá nhân.</p>
            <p>Chúng tôi có thể cập nhật điều khoản để phù hợp với tính năng mới hoặc quy định pháp luật. Ngày cập nhật luôn được ghi ở đầu trang; với thay đổi quan trọng, chúng tôi sẽ thông báo trên nền tảng hoặc qua email. Việc bạn tiếp tục sử dụng sau khi thay đổi có hiệu lực đồng nghĩa với việc bạn chấp thuận điều khoản mới.</p>
        </x-legal.section>
    </x-legal.page>
</x-app-layout>
