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
        <meta property="og:image" content="{{ url('images/home-banner.jpg') }}">
        <meta property="og:image:secure_url" content="{{ url('images/home-banner.jpg') }}">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta property="og:site_name" content="CheckinNao">
        <meta property="og:locale" content="vi_VN">

        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:url" content="{{ request()->url() }}">
        <meta name="twitter:title" content="Chính Sách Bảo Mật - CheckinNao | An Toàn Dữ Liệu Riêng Tư">
        <meta name="twitter:description" content="Cam kết minh bạch về quyền an toàn vị trí GPS, thư viện hình ảnh và quyền kiểm soát dữ liệu cá nhân của bạn tại CheckinNao.">
        <meta name="twitter:image" content="{{ url('images/home-banner.jpg') }}">
    @endpush
    <div class="min-h-screen bg-[#f8fafc] text-slate-700 font-sans">
        <!-- Header Banner -->
        <div class="relative overflow-hidden bg-white border-b border-slate-100 py-16 md:py-24">
            <div class="absolute inset-0 bg-grid-slate-100 [mask-image:linear-gradient(0deg,white,rgba(255,255,255,0.6))]"></div>
            <div class="max-w-4xl mx-auto px-6 relative text-center">
                <span class="inline-flex items-center gap-1.5 py-1 px-3 rounded-full text-xs font-medium bg-rose-50 text-rose-600 mb-4">
                    <span>🛡️</span> Cập nhật mới nhất: Tháng 6, 2026
                </span>
                <h1 class="text-3xl md:text-5xl font-black tracking-tight text-slate-900 mb-4">
                    Chính Sách Bảo Mật
                </h1>
                <p class="text-base md:text-lg text-slate-500 max-w-2xl mx-auto leading-relaxed">
                    Tại <span class="font-bold text-rose-500">CheckIn Nào</span>, quyền riêng tư của bạn là ưu tiên hàng đầu của chúng tôi. Hãy cùng tìm hiểu cách chúng tôi thu thập, bảo vệ và sử dụng thông tin của bạn một cách an toàn.
                </p>
            </div>
        </div>

        <!-- Main Content Grid -->
        <div class="max-w-6xl mx-auto px-6 py-12 md:py-16 grid grid-cols-1 lg:grid-cols-4 gap-12">

            <!-- Sticky Navigation Table of Contents -->
            <aside class="hidden lg:block lg:col-span-1 sticky top-6 h-fit bg-white p-6 rounded-2xl border border-slate-100 shadow-sm">
                <h5 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-4">Mục lục bảo mật</h5>
                <nav class="space-y-3 text-sm">
                    <a href="#thong-tin-thu-nhap" class="block font-medium text-slate-600 hover:text-rose-500 transition-colors">1. Thông tin thu thập</a>
                    <a href="#du-lieu-vi-tri-hinh-anh" class="block font-medium text-slate-600 hover:text-rose-500 transition-colors">2. Dữ liệu Vị trí & Hình ảnh</a>
                    <a href="#muc-dich-su-dung" class="block font-medium text-slate-600 hover:text-rose-500 transition-colors">3. Mục đích sử dụng dữ liệu</a>
                    <a href="#bao-ve-va-chia-se" class="block font-medium text-slate-600 hover:text-rose-500 transition-colors">4. Bảo mật & Chia sẻ thông tin</a>
                    <a href="#quyen-cua-ban" class="block font-medium text-slate-600 hover:text-rose-500 transition-colors">5. Quyền kiểm soát của bạn</a>
                    <a href="#xoa-tai-khoan" class="block font-medium text-slate-600 hover:text-rose-500 transition-colors">6. Yêu cầu xóa dữ liệu</a>
                </nav>
                <div class="mt-6 pt-6 border-t border-slate-100 text-xs text-slate-400">
                    Gặp sự cố bảo mật? <br>Liên hệ <a href="mailto:vietnamcong.it@gmail.com" class="text-rose-500 hover:underline">Đội ngũ kỹ thuật</a>
                </div>
            </aside>

            <!-- Privacy Content Details -->
            <main class="col-span-1 lg:col-span-3 space-y-12 bg-white p-6 md:p-10 rounded-3xl border border-slate-100 shadow-sm">

                <!-- Section 1 -->
                <section id="thong-tin-thu-nhap" class="scroll-mt-6">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-lg bg-rose-50 flex items-center justify-center text-rose-500 font-bold text-sm">1</span>
                        <h2 class="text-xl md:text-2xl font-bold text-slate-900">Thông tin chúng tôi thu thập</h2>
                    </div>
                    <div class="prose prose-slate max-w-none text-sm md:text-base leading-relaxed text-slate-600 pl-11 space-y-3">
                        <p>Chúng tôi thu thập các thông tin cần thiết để vận hành mạng xã hội và tối ưu hóa trải nghiệm cá nhân của bạn, bao gồm:</p>
                        <ul class="space-y-2 list-disc list-inside pl-2">
                            <li><strong>Thông tin tài khoản:</strong> Tên hiển thị, địa chỉ Email, ảnh đại diện khi bạn đăng ký hoặc đăng nhập thông qua Google/Facebook.</li>
                            <li><strong>Dữ liệu tương tác:</strong> Các bài viết review, bình luận, lượt thả tim, danh sách các địa điểm bạn đã lưu lại hoặc tương tác.</li>
                            <li><strong>Thông tin thiết bị:</strong> Địa chỉ IP, loại trình duyệt, hệ điều hành nhằm mục đích nhận diện và ngăn chặn các cuộc tấn công bảo mật độc hại.</li>
                        </ul>
                    </div>
                </section>

                <hr class="border-slate-100">

                <!-- Section 2 (Đặc thù MXH Check-in) -->
                <section id="du-lieu-vi-tri-hinh-anh" class="scroll-mt-6">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-lg bg-rose-50 flex items-center justify-center text-rose-500 font-bold text-sm">2</span>
                        <h2 class="text-xl md:text-2xl font-bold text-slate-900">Quyền truy cập đặc biệt: Vị trí & Hình ảnh</h2>
                    </div>
                    <div class="prose prose-slate max-w-none text-sm md:text-base leading-relaxed text-slate-600 pl-11 space-y-3">
                        <p>Vì bản chất là một mạng xã hội bản đồ và check-in, ứng dụng yêu cầu một số quyền truy cập đặc thù từ thiết bị của bạn:</p>
                        <ul class="space-y-3 list-none">
                            <li class="flex gap-2 items-start">
                                <span class="text-rose-500 mt-1">📍</span>
                                <span><strong>Dữ liệu vị trí (GPS):</strong> Chúng tôi chỉ thu thập vị trí chính xác của bạn khi bạn chủ động nhấn nút "Tìm địa điểm quanh đây" hoặc thực hiện hành động găm điểm check-in. Bạn hoàn toàn có thể tắt quyền này trong cài đặt thiết bị.</span>
                            </li>
                            <li class="flex gap-2 items-start">
                                <span class="text-rose-500 mt-1">📸</span>
                                <span><strong>Quyền truy cập Máy ảnh & Thư viện ảnh:</strong> Được sử dụng để bạn tải ảnh bài viết review lên hệ thống. Hệ thống tự động lọc bỏ các siêu dữ liệu ẩn (metadata/EXIF) của bức ảnh trước khi hiển thị công khai để bảo vệ quyền riêng tư cá nhân của bạn.</span>
                            </li>
                        </ul>
                    </div>
                </section>

                <hr class="border-slate-100">

                <!-- Section 3 -->
                <section id="muc-dich-su-dung" class="scroll-mt-6">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-lg bg-rose-50 flex items-center justify-center text-rose-500 font-bold text-sm">3</span>
                        <h2 class="text-xl md:text-2xl font-bold text-slate-900">Mục đích sử dụng thông tin</h2>
                    </div>
                    <div class="prose prose-slate max-w-none text-sm md:text-base leading-relaxed text-slate-600 pl-11 space-y-2">
                        <p>Dữ liệu thu thập được sử dụng duy nhất cho các mục đích sau:</p>
                        <ul class="space-y-2 list-disc list-inside pl-2">
                            <li>Hiển thị các vị trí bài đăng của bạn trên bản đồ số hóa của hệ thống.</li>
                            <li>Gợi ý các quán ăn, quán cafe hoặc địa điểm check-in phù hợp dựa trên thói quen hoặc vùng lân cận của bạn.</li>
                            <li>Gửi thông báo hệ thống (bình luận mới, cập nhật tính năng) qua email hoặc thông báo ứng dụng (Push Notification).</li>
                        </ul>
                    </div>
                </section>

                <hr class="border-slate-100">

                <!-- Section 4 -->
                <section id="bao-ve-va-chia-se" class="scroll-mt-6">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-lg bg-rose-50 flex items-center justify-center text-rose-500 font-bold text-sm">4</span>
                        <h2 class="text-xl md:text-2xl font-bold text-slate-900">Bảo mật dữ liệu & Chia sẻ với bên thứ ba</h2>
                    </div>
                    <div class="prose prose-slate max-w-none text-sm md:text-base leading-relaxed text-slate-600 pl-11 space-y-4">
                        <p><strong>Nguyên tắc không bán dữ liệu:</strong> CheckIn Nào cam kết <strong>không bao giờ thương mại hóa, bán hoặc cho thuê</strong> thông tin cá nhân của người dùng cho bất kỳ tổ chức hay bên thứ ba nào vì mục đích quảng cáo độc lập.</p>

                        <blockquote class="border-l-4 border-slate-800 bg-slate-50 p-4 rounded-r-xl my-3 text-sm italic text-slate-700">
                            "Mọi dữ liệu truyền tải giữa thiết bị của bạn và máy chủ đều được mã hóa bằng giao thức SSL/TLS chuẩn mã hóa cao cấp, bảo vệ an toàn tuyệt đối khỏi sự can thiệp trái phép từ bên ngoài."
                        </blockquote>

                        <p>Chúng tôi chỉ chia sẻ thông tin khi có yêu cầu pháp lý bằng văn bản rõ ràng từ cơ quan chức năng có thẩm quyền theo quy định của pháp luật Việt Nam.</p>
                    </div>
                </section>

                <hr class="border-slate-100">

                <!-- Section 5 -->
                <section id="quyen-cua-ban" class="scroll-mt-6">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-lg bg-rose-50 flex items-center justify-center text-rose-500 font-bold text-sm">5</span>
                        <h2 class="text-xl md:text-2xl font-bold text-slate-900">Quyền kiểm soát của bạn đối với dữ liệu</h2>
                    </div>
                    <div class="prose prose-slate max-w-none text-sm md:text-base leading-relaxed text-slate-600 pl-11 space-y-2">
                        <p>Bạn giữ toàn quyền chủ động đối với thông tin cá nhân của mình trên hệ thống:</p>
                        <ul class="space-y-2 list-disc list-inside pl-2">
                            <li>Bạn có thể chỉnh sửa tên hiển thị, mật khẩu, ảnh đại diện bất kỳ lúc nào trong trang <strong>Cài đặt tài khoản</strong>.</li>
                            <li>Bạn có quyền chuyển trạng thái bài viết/hình ảnh check-in từ công khai (Public) về chế độ lưu trữ cá nhân (Private) để ẩn khỏi bản đồ cộng đồng.</li>
                        </ul>
                    </div>
                </section>

                <hr class="border-slate-100">

                <!-- Section 6 (Rất quan trọng cho MXH hiện đại) -->
                <section id="xoa-tai-khoan" class="scroll-mt-6">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-lg bg-rose-50 flex items-center justify-center text-rose-500 font-bold text-sm">6</span>
                        <h2 class="text-xl md:text-2xl font-bold text-slate-900">Yêu cầu xóa dữ liệu vĩnh viễn (Right to be Forgotten)</h2>
                    </div>
                    <div class="prose prose-slate max-w-none text-sm md:text-base leading-relaxed text-slate-600 pl-11 space-y-3">
                        <p>Nếu bạn quyết định không tiếp tục đồng hành cùng cộng đồng, CheckIn Nào cung cấp tính năng <strong>Xóa tài khoản vĩnh viễn</strong> trực tiếp trong ứng dụng.</p>
                        <p>Khi lệnh xóa được thực thi, toàn bộ thông tin cá nhân, hình ảnh và lịch sử găm điểm của bạn sẽ bị <strong>hủy bỏ hoàn toàn khỏi máy chủ lưu trữ</strong> sau 30 ngày kể từ ngày yêu cầu (thời gian chờ để bạn có thể khôi phục lại nếu lỡ tay bấm nhầm). Chúng tôi không lưu giữ bất kỳ bản sao lưu nào sau khoảng thời gian này.</p>
                    </div>
                </section>

            </main>
        </div>
    </div>
</x-app-layout>
