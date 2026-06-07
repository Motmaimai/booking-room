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
        <meta property="og:image" content="{{ url('images/home-banner.jpg') }}">
        <meta property="og:image:secure_url" content="{{ url('images/home-banner.jpg') }}">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta property="og:site_name" content="CheckinNao">
        <meta property="og:locale" content="vi_VN">

        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:url" content="{{ request()->url() }}">
        <meta name="twitter:title" content="CheckinNao - Nền Tảng Đặt Phòng & Khám Phá Địa Điểm Check-in Du Lịch">
        <meta name="twitter:description" content="Tìm phòng khách sạn giá tốt và khám phá các địa điểm check-in hot nhất ngay hôm nay.">
        <meta name="twitter:image" content="{{ url('images/home-banner.jpg') }}">
    @endpush
    <div class="min-h-screen bg-[#f8fafc] text-slate-700 font-sans">
        <!-- Header Banner -->
        <div class="relative overflow-hidden bg-white border-b border-slate-100 py-16 md:py-24">
            <div class="absolute inset-0 bg-grid-slate-100 [mask-image:linear-gradient(0deg,white,rgba(255,255,255,0.6))]"></div>
            <div class="max-w-4xl mx-auto px-6 relative text-center">
                <span class="inline-flex items-center gap-1.5 py-1 px-3 rounded-full text-xs font-medium bg-rose-50 text-rose-600 mb-4">
                    <span>📍</span> Cập nhật mới nhất: Tháng 6, 2026
                </span>
                <h1 class="text-3xl md:text-5xl font-black tracking-tight text-slate-900 mb-4">
                    Điều Khoản Dịch Vụ
                </h1>
                <p class="text-base md:text-lg text-slate-500 max-w-2xl mx-auto leading-relaxed">
                    Chào mừng bạn đến với <span class="font-bold text-rose-500">CheckIn Nào</span>. Vui lòng đọc kỹ các điều khoản dưới đây trước khi bắt đầu hành trình chia sẻ và khám phá những địa điểm tuyệt vời cùng cộng đồng.
                </p>
            </div>
        </div>

        <!-- Main Content Grid -->
        <div class="max-w-6xl mx-auto px-6 py-12 md:py-16 grid grid-cols-1 lg:grid-cols-4 gap-12">

            <!-- Sticky Navigation Table of Contents (Chỉ hiện trên màn hình lớn) -->
            <aside class="hidden lg:block lg:col-span-1 sticky top-6 h-fit bg-white p-6 rounded-2xl border border-slate-100 shadow-sm">
                <h5 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-4">Mục lục nội dung</h5>
                <nav class="space-y-3 text-sm">
                    <a href="#quy-dinh-tai-khoan" class="block font-medium text-slate-600 hover:text-rose-500 transition-colors">1. Tài khoản người dùng</a>
                    <a href="#quyen-so-huu-noi-dung" class="block font-medium text-slate-600 hover:text-rose-500 transition-colors">2. Quyền sở hữu nội dung</a>
                    <a href="#quy-tac-cong-dong" class="block font-medium text-slate-600 hover:text-rose-500 transition-colors">3. Quy tắc ứng xử khi check-in</a>
                    <a href="#quyen-han-nen-tang" class="block font-medium text-slate-600 hover:text-rose-500 transition-colors">4. Quyền hạn của CheckIn Nào</a>
                    <a href="#gioi-han-trach-nhiem" class="block font-medium text-slate-600 hover:text-rose-500 transition-colors">5. Giới hạn trách nhiệm pháp lý</a>
                    <a href="#thay-doi-dieu-khoan" class="block font-medium text-slate-600 hover:text-rose-500 transition-colors">6. Thay đổi điều khoản</a>
                </nav>
                <div class="mt-6 pt-6 border-t border-slate-100 text-xs text-slate-400">
                    Bạn có câu hỏi? <br>Liên hệ <a href="mailto:vietnamcong.it@gmail.com" class="text-rose-500 hover:underline">Ban quản trị</a>
                </div>
            </aside>

            <!-- Terms Content Details -->
            <main class="col-span-1 lg:col-span-3 space-y-12 bg-white p-6 md:p-10 rounded-3xl border border-slate-100 shadow-sm">

                <!-- Section 1 -->
                <section id="quy-dinh-tai-khoan" class="scroll-mt-6">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-lg bg-rose-50 flex items-center justify-center text-rose-500 font-bold text-sm">1</span>
                        <h2 class="text-xl md:text-2xl font-bold text-slate-900">Tài khoản & Đăng ký người dùng</h2>
                    </div>
                    <div class="prose prose-slate max-w-none text-sm md:text-base leading-relaxed space-y-3 text-slate-600 pl-11">
                        <p>Khi khởi tạo tài khoản trên hệ thống <strong>CheckIn Nào</strong>, bạn cam kết cung cấp thông tin chính xác, đầy đủ và luôn cập nhật mới nhất.</p>
                        <p>Bạn hoàn toàn chịu trách nhiệm về việc bảo mật mật khẩu và mọi hoạt động diễn ra dưới tên tài khoản của mình. Nếu phát hiện bất kỳ dấu hiệu truy cập trái phép nào, vui lòng thông báo ngay lập tức cho chúng tôi để được hỗ trợ kịp thời.</p>
                    </div>
                </section>

                <hr class="border-slate-100">

                <!-- Section 2 -->
                <section id="quyen-so-huu-noi-dung" class="scroll-mt-6">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-lg bg-rose-50 flex items-center justify-center text-rose-500 font-bold text-sm">2</span>
                        <h2 class="text-xl md:text-2xl font-bold text-slate-900">Quyền sở hữu nội dung & Hình ảnh</h2>
                    </div>
                    <div class="prose prose-slate max-w-none text-sm md:text-base leading-relaxed space-y-4 text-slate-600 pl-11">
                        <p><strong>Quyền lợi của bạn:</strong> Bạn giữ toàn bộ quyền sở hữu trí tuệ đối với các nội dung do bạn đăng tải (bao gồm hình ảnh check-in, bài viết review, đánh giá địa điểm).</p>

                        <blockquote class="border-l-4 border-rose-500 bg-rose-50/50 p-4 rounded-r-xl my-3 text-sm italic text-slate-700">
                            "Bằng việc chia sẻ bài viết công khai, bạn cấp cho CheckIn Nào quyền sử dụng, lưu trữ, hiển thị, phân phối và quảng bá hình ảnh/nội dung đó trên các kênh truyền thông thuộc hệ sinh thái của chúng tôi nhằm mục đích phát triển cộng đồng."
                        </blockquote>

                        <p><strong>Cam kết bản quyền:</strong> Bạn bảo đảm rằng hình ảnh được tải lên không vi phạm bản quyền, quyền riêng tư hoặc bất kỳ quyền sở hữu trí tuệ nào của bên thứ ba.</p>
                    </div>
                </section>

                <hr class="border-slate-100">

                <!-- Section 3 -->
                <section id="quy-tac-cong-dong" class="scroll-mt-6">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-lg bg-rose-50 flex items-center justify-center text-rose-500 font-bold text-sm">3</span>
                        <h2 class="text-xl md:text-2xl font-bold text-slate-900">Quy tắc ứng xử khi tham gia cộng đồng</h2>
                    </div>
                    <div class="prose prose-slate max-w-none text-sm md:text-base leading-relaxed text-slate-600 pl-11">
                        <p class="mb-3">Để xây dựng môi trường văn minh, chúng tôi <strong>nghiêm cấm tuyệt đối</strong> các hành vi sau:</p>
                        <ul class="space-y-2.5 list-disc list-inside pl-2">
                            <li>Đăng tải hình ảnh, video mang tính chất đồi trụy, bạo lực, xúc phạm danh dự nhân phẩm cá nhân hoặc tổ chức.</li>
                            <li>Tạo vị trí check-in giả mạo, spam review ảo nhằm mục đích phá hoại hoặc quảng cáo thương mại không lành mạnh.</li>
                            <li>Sử dụng các công cụ tự động (bot, crawl script) để can thiệp trái phép, làm quá tải hoặc thu thập dữ liệu thô của hệ thống.</li>
                            <li>Kích động, tuyên truyền các thông tin sai lệch về chính trị, tôn giáo, văn hóa hoặc phá hoại khối đại đoàn kết dân tộc.</li>
                        </ul>
                    </div>
                </section>

                <hr class="border-slate-100">

                <!-- Section 4 -->
                <section id="quyen-han-nen-tang" class="scroll-mt-6">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-lg bg-rose-50 flex items-center justify-center text-rose-500 font-bold text-sm">4</span>
                        <h2 class="text-xl md:text-2xl font-bold text-slate-900">Quyền hạn của CheckIn Nào</h2>
                    </div>
                    <div class="prose prose-slate max-w-none text-sm md:text-base leading-relaxed space-y-3 text-slate-600 pl-11">
                        <p>Chúng tôi có toàn quyền kiểm duyệt, ẩn hoặc xóa vĩnh viễn bất kỳ nội dung nào bị báo cáo vi phạm tiêu chuẩn cộng đồng mà không cần thông báo trước.</p>
                        <p>Đối với các tài khoản cố tình vi phạm hệ thống nhiều lần, chúng tôi sẽ tiến hành khóa tạm thời hoặc đình chỉ vĩnh viễn quyền truy cập mà không chịu bất kỳ trách nhiệm bồi thường nào.</p>
                    </div>
                </section>

                <hr class="border-slate-100">

                <!-- Section 5 -->
                <section id="gioi-han-trach-nhiem" class="scroll-mt-6">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-lg bg-rose-50 flex items-center justify-center text-rose-500 font-bold text-sm">5</span>
                        <h2 class="text-xl md:text-2xl font-bold text-slate-900">Giới hạn trách nhiệm pháp lý</h2>
                    </div>
                    <div class="prose prose-slate max-w-none text-sm md:text-base leading-relaxed space-y-3 text-slate-600 pl-11">
                        <p><strong>Thông tin tham khảo:</strong> Mọi đánh giá, chấm điểm và hướng dẫn di chuyển đến địa điểm check-in trên hệ thống đều do cộng đồng người dùng chia sẻ và chỉ mang tính chất tham khảo. Chúng tôi không đảm bảo tính chính xác tuyệt đối của thời tiết, địa hình hay dịch vụ tại điểm đến thực tế.</p>
                        <p><strong>An toàn cá nhân:</strong> Người dùng tự chịu trách nhiệm hoàn toàn về an toàn sức khỏe, tính mạng và tài sản cá nhân trong quá trình di chuyển thực tế đến các địa điểm check-in được gợi ý trên ứng dụng.</p>
                    </div>
                </section>

                <hr class="border-slate-100">

                <!-- Section 6 -->
                <section id="thay-doi-dieu-khoan" class="scroll-mt-6">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-lg bg-rose-50 flex items-center justify-center text-rose-500 font-bold text-sm">6</span>
                        <h2 class="text-xl md:text-2xl font-bold text-slate-900">Thay đổi các điều khoản dịch vụ</h2>
                    </div>
                    <div class="prose prose-slate max-w-none text-sm md:text-base leading-relaxed text-slate-600 pl-11">
                        <p>Nền tảng giữ quyền cập nhật, chỉnh sửa các điều khoản này tại bất kỳ thời điểm nào nhằm tối ưu hóa trải nghiệm người dùng hoặc tuân thủ pháp luật hiện hành. Việc bạn tiếp tục sử dụng ứng dụng sau khi các thay đổi được đăng tải đồng nghĩa với việc bạn chấp thuận hoàn toàn các điều khoản sửa đổi đó.</p>
                    </div>
                </section>

            </main>
        </div>
    </div>
</x-app-layout>
