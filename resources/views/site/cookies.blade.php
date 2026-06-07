<x-app-layout>
    @push('meta_seo')
        <title>Chính Sách Cookie - CheckinNao | Tối Ưu Trải Nghiệm Duyệt Web</title>
        <meta name="description" content="Chính sách Cookie tại CheckinNao. Tìm hiểu cách chúng tôi sử dụng cookie để bảo mật tài khoản, ghi nhớ bộ lọc bản đồ số và tối ưu hóa trải nghiệm phượt thủ.">
        <meta name="keywords" content="chính sách cookie checkinnao, tệp cookie là gì, bảo mật session đăng nhập, lưu tùy chọn bản đồ, quản lý cookie trình duyệt">
        <meta name="robots" content="index, follow">
        <link rel="canonical" href="{{ request()->url() }}">

        <meta property="og:type" content="article">
        <meta property="og:url" content="{{ request()->url() }}">
        <meta property="og:title" content="Chính Sách Cookie - CheckinNao | Tối Ưu Trải Nghiệm Duyệt Web">
        <meta property="og:description" content="CheckinNao sử dụng cookie nhằm giữ trạng thái đăng nhập an toàn và lưu trữ các tùy chọn tọa độ sống ảo yêu thích của bạn một cách mượt mà.">
        <meta property="og:image" content="{{ url('images/home-banner.jpg') }}">
        <meta property="og:image:secure_url" content="{{ url('images/home-banner.jpg') }}">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta property="og:site_name" content="CheckinNao">
        <meta property="og:locale" content="vi_VN">

        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:url" content="{{ request()->url() }}">
        <meta name="twitter:title" content="Chính Sách Cookie - CheckinNao | Tối Ưu Trải Nghiệm Duyệt Web">
        <meta name="twitter:description" content="Tìm hiểu cơ chế hoạt động của hệ thống cookie giúp bảo vệ biểu mẫu chống tấn công độc hại và tối ưu hiệu năng tại CheckinNao.">
        <meta name="twitter:image" content="{{ url('images/home-banner.jpg') }}">
    @endpush
    <div class="min-h-screen bg-[#f8fafc] text-slate-700 font-sans">
        <!-- Header Banner -->
        <div class="relative overflow-hidden bg-white border-b border-slate-100 py-16 md:py-24">
            <div class="absolute inset-0 bg-grid-slate-100 [mask-image:linear-gradient(0deg,white,rgba(255,255,255,0.6))]"></div>
            <div class="max-w-4xl mx-auto px-6 relative text-center">
                <span class="inline-flex items-center gap-1.5 py-1 px-3 rounded-full text-xs font-medium bg-rose-50 text-rose-600 mb-4">
                    <span>🍪</span> Cập nhật mới nhất: Tháng 6, 2026
                </span>
                <h1 class="text-3xl md:text-5xl font-black tracking-tight text-slate-900 mb-4">
                    Chính Sách Cookie
                </h1>
                <p class="text-base md:text-lg text-slate-500 max-w-2xl mx-auto leading-relaxed">
                    <span class="font-bold text-rose-500">CheckIn Nào</span> sử dụng cookie để mang lại trải nghiệm duyệt web mượt mà, ghi nhớ tùy chọn bản đồ và bảo mật tài khoản của bạn tốt hơn.
                </p>
            </div>
        </div>

        <!-- Main Content Grid -->
        <div class="max-w-6xl mx-auto px-6 py-12 md:py-16 grid grid-cols-1 lg:grid-cols-4 gap-12">

            <!-- Sticky Navigation Table of Contents -->
            <aside class="hidden lg:block lg:col-span-1 sticky top-6 h-fit bg-white p-6 rounded-2xl border border-slate-100 shadow-sm">
                <h5 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-4">Mục lục Cookie</h5>
                <nav class="space-y-3 text-sm">
                    <a href="#cookie-la-gi" class="block font-medium text-slate-600 hover:text-rose-500 transition-colors">1. Cookie là gì?</a>
                    <a href="#cac-loai-cookie" class="block font-medium text-slate-600 hover:text-rose-500 transition-colors">2. Các loại cookie sử dụng</a>
                    <a href="#muc-dich-su-dung" class="block font-medium text-slate-600 hover:text-rose-500 transition-colors">3. Tại sao chúng tôi dùng cookie?</a>
                    <a href="#cookie-ben-thu-ba" class="block font-medium text-slate-600 hover:text-rose-500 transition-colors">4. Cookie từ bên thứ ba</a>
                    <a href="#quan-ly-cookie" class="block font-medium text-slate-600 hover:text-rose-500 transition-colors">5. Cách bạn quản lý cookie</a>
                </nav>
                <div class="mt-6 pt-6 border-t border-slate-100 text-xs text-slate-400">
                    Thắc mắc về công nghệ? <br>Liên hệ <a href="mailto:vietnamcong.it@gmail.com" class="text-rose-500 hover:underline">Ban quản trị</a>
                </div>
            </aside>

            <!-- Cookie Content Details -->
            <main class="col-span-1 lg:col-span-3 space-y-12 bg-white p-6 md:p-10 rounded-3xl border border-slate-100 shadow-sm">

                <!-- Section 1 -->
                <section id="cookie-la-gi" class="scroll-mt-6">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-lg bg-rose-50 flex items-center justify-center text-rose-500 font-bold text-sm">1</span>
                        <h2 class="text-xl md:text-2xl font-bold text-slate-900">Cookie là gì?</h2>
                    </div>
                    <div class="prose prose-slate max-w-none text-sm md:text-base leading-relaxed text-slate-600 pl-11 space-y-3">
                        <p>Cookie là những tệp văn bản nhỏ được lưu trữ trên máy tính hoặc thiết bị di động của bạn khi bạn truy cập vào một trang web. Chúng giúp website nhận diện thiết bị của bạn, ghi nhớ trạng thái đăng nhập và các tùy chọn cá nhân cho những lần truy cập tiếp theo.</p>
                    </div>
                </section>

                <hr class="border-slate-100">

                <!-- Section 2 -->
                <section id="cac-loai-cookie" class="scroll-mt-6">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-lg bg-rose-50 flex items-center justify-center text-rose-500 font-bold text-sm">2</span>
                        <h2 class="text-xl md:text-2xl font-bold text-slate-900">Các loại cookie chúng tôi sử dụng</h2>
                    </div>
                    <div class="prose prose-slate max-w-none text-sm md:text-base leading-relaxed text-slate-600 pl-11 space-y-4">
                        <p>Hệ thống của chúng tôi phân loại cookie thành hai dạng thời gian lưu trữ chính:</p>
                        <ul class="space-y-2.5 list-disc list-inside pl-2">
                            <li><strong>Cookie phiên (Session Cookies):</strong> Chỉ tồn tại tạm thời trong suốt thời gian bạn mở trình duyệt. Khi bạn đóng trình duyệt, các cookie này sẽ tự động bị xóa.</li>
                            <li><strong>Cookie vĩnh viễn (Persistent Cookies):</strong> Nằm lại trong bộ nhớ thiết bị của bạn trong một khoảng thời gian định trước (hoặc cho đến khi bạn chủ động xóa). Chúng giúp hệ thống nhận ra bạn khi bạn quay lại.</li>
                        </ul>
                    </div>
                </section>

                <hr class="border-slate-100">

                <!-- Section 3 -->
                <section id="muc-dich-su-dung" class="scroll-mt-6">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-lg bg-rose-50 flex items-center justify-center text-rose-500 font-bold text-sm">3</span>
                        <h2 class="text-xl md:text-2xl font-bold text-slate-900">Tại sao CheckIn Nào cần sử dụng cookie?</h2>
                    </div>
                    <div class="prose prose-slate max-w-none text-sm md:text-base leading-relaxed text-slate-600 pl-11 space-y-4">
                        <p>Chúng tôi sử dụng cookie với các mục đích cụ thể và thiết yếu sau:</p>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-2">
                            <div class="p-4 rounded-xl bg-slate-50 border border-slate-100">
                                <h4 class="font-bold text-slate-900 text-sm mb-1">🔑 Xác thực & Trạng thái</h4>
                                <p class="text-xs text-slate-500 leading-normal">Giữ cho bạn luôn trong trạng thái đăng nhập khi chuyển đổi giữa các trang review hoặc bản đồ mà không cần nhập lại mật khẩu liên tục.</p>
                            </div>
                            <div class="p-4 rounded-xl bg-slate-50 border border-slate-100">
                                <h4 class="font-bold text-slate-900 text-sm mb-1">🛡️ Bảo mật hệ thống</h4>
                                <p class="text-xs text-slate-500 leading-normal">Kích hoạt các token bảo mật (CSRF) chống lại các cuộc tấn công giả mạo yêu cầu, bảo vệ dữ liệu cá nhân của bạn khỏi hacker.</p>
                            </div>
                            <div class="p-4 rounded-xl bg-slate-50 border border-slate-100">
                                <h4 class="font-bold text-slate-900 text-sm mb-1">🎨 Ghi nhớ tùy chọn</h4>
                                <p class="text-xs text-slate-500 leading-normal">Lưu lại bộ lọc tìm kiếm bản đồ gần nhất của bạn, hoặc chế độ giao diện (Dark/Light mode) theo gu cá nhân.</p>
                            </div>
                            <div class="p-4 rounded-xl bg-slate-50 border border-slate-100">
                                <h4 class="font-bold text-slate-900 text-sm mb-1">📈 Phân tích hiệu năng</h4>
                                <p class="text-xs text-slate-500 leading-normal">Giúp chúng tôi biết được trang nào/địa điểm nào đang hot, hệ thống có bị chậm hay lỗi ở đâu không để kịp thời tối ưu mã nguồn.</p>
                            </div>
                        </div>
                    </div>
                </section>

                <hr class="border-slate-100">

                <!-- Section 4 -->
                <section id="cookie-ben-thu-ba" class="scroll-mt-6">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-lg bg-rose-50 flex items-center justify-center text-rose-500 font-bold text-sm">4</span>
                        <h2 class="text-xl md:text-2xl font-bold text-slate-900">Cookie từ bên thứ ba</h2>
                    </div>
                    <div class="prose prose-slate max-w-none text-sm md:text-base leading-relaxed text-slate-600 pl-11 space-y-3">
                        <p>Trong một số trường hợp, chúng tôi sử dụng công cụ từ các đối tác uy tín để đo lường và cải tiến hệ thống:</p>
                        <ul class="space-y-2 list-disc list-inside pl-2">
                            <li><strong>Google Analytics:</strong> Cookie này giúp đo lường ẩn danh số lượng người truy cập, thời gian ở lại trang để chúng tôi nâng cấp hạ tầng máy chủ phù hợp.</li>
                            <li><strong>Mạng xã hội tích hợp (Facebook, Google SDK):</strong> Xuất hiện khi bạn sử dụng tính năng "Đăng nhập nhanh bằng Facebook/Google" hoặc chia sẻ trực tiếp liên kết bài viết lên các MXH này.</li>
                        </ul>
                    </div>
                </section>

                <hr class="border-slate-100">

                <!-- Section 5 -->
                <section id="quan-ly-cookie" class="scroll-mt-6">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-8 h-8 rounded-lg bg-rose-50 flex items-center justify-center text-rose-500 font-bold text-sm">5</span>
                        <h2 class="text-xl md:text-2xl font-bold text-slate-900">Cách bạn kiểm soát và quản lý cookie</h2>
                    </div>
                    <div class="prose prose-slate max-w-none text-sm md:text-base leading-relaxed text-slate-600 pl-11 space-y-4">
                        <p>Bạn hoàn toàn có quyền từ chối hoặc xóa bỏ cookie bất kỳ lúc nào thông qua phần cài đặt của trình duyệt đang sử dụng (Chrome, Safari, Edge, Firefox...).</p>

                        <blockquote class="border-l-4 border-amber-500 bg-amber-50/50 p-4 rounded-r-xl my-3 text-sm italic text-slate-700">
                            "⚠️ <strong>Lưu ý:</strong> Nếu bạn chọn tắt hoàn toàn cookie trên trình duyệt, một số tính năng cốt lõi của CheckIn Nào như: Giữ trạng thái đăng nhập, lưu vị trí yêu thích hoặc găm điểm trên bản đồ tương tác có thể sẽ không hoạt động chính xác."
                        </blockquote>

                        <p>Để tìm hiểu sâu hơn về cách quản lý tệp cookie trên từng trình duyệt cụ thể, bạn có thể tham khảo trực tiếp tại trang hướng dẫn chính thức của trình duyệt đó hoặc truy cập vào <a href="https://www.allaboutcookies.org" target="_blank" class="text-rose-500 hover:underline">AllAboutCookies.org</a>.</p>
                    </div>
                </section>

            </main>
        </div>
    </div>
</x-app-layout>
