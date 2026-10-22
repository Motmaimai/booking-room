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
        <meta property="og:image" content="{{ url('og-image.png') }}">
        <meta property="og:image:secure_url" content="{{ url('og-image.png') }}">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta property="og:site_name" content="CheckinNao">
        <meta property="og:locale" content="vi_VN">

        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:url" content="{{ request()->url() }}">
        <meta name="twitter:title" content="Chính Sách Cookie - CheckinNao | Tối Ưu Trải Nghiệm Duyệt Web">
        <meta name="twitter:description" content="Tìm hiểu cơ chế hoạt động của hệ thống cookie giúp bảo vệ biểu mẫu chống tấn công độc hại và tối ưu hiệu năng tại CheckinNao.">
        <meta name="twitter:image" content="{{ url('og-image.png') }}">
    @endpush
    @php
        $sessionDays = max(1, (int) round(config('session.lifetime') / 1440));
        $sessionCookie = config('session.cookie');
        $cookieRows = [
            ['group' => 'Thiết yếu', 'tone' => 'bg-emerald-50 text-emerald-700 ring-emerald-200', 'name' => $sessionCookie, 'owner' => 'CheckIn Nào', 'purpose' => 'Giữ phiên đăng nhập và trạng thái làm việc giữa các trang (đặt phòng, đăng bài…).', 'life' => 'Khoảng ' . $sessionDays . ' ngày không hoạt động'],
            ['group' => 'Thiết yếu', 'tone' => 'bg-emerald-50 text-emerald-700 ring-emerald-200', 'name' => 'XSRF-TOKEN', 'owner' => 'CheckIn Nào', 'purpose' => 'Mã bảo mật chống giả mạo yêu cầu (CSRF) khi gửi biểu mẫu.', 'life' => 'Cùng thời hạn phiên'],
            ['group' => 'Thiết yếu', 'tone' => 'bg-emerald-50 text-emerald-700 ring-emerald-200', 'name' => 'remember_web_*', 'owner' => 'CheckIn Nào', 'purpose' => 'Chỉ tạo khi bạn chọn “Ghi nhớ đăng nhập”, giúp không phải đăng nhập lại.', 'life' => 'Tối đa khoảng 400 ngày hoặc đến khi bạn đăng xuất'],
            ['group' => 'Phân tích', 'tone' => 'bg-sky-50 text-sky-700 ring-sky-200', 'name' => '_ga, _ga_*', 'owner' => 'Google Analytics', 'purpose' => 'Thống kê lượt truy cập, trang được xem nhiều để cải thiện trải nghiệm.', 'life' => 'Tối đa 2 năm'],
            ['group' => 'Thông báo', 'tone' => 'bg-amber-50 text-amber-700 ring-amber-200', 'name' => 'Bộ nhớ trình duyệt (OneSignal)', 'owner' => 'OneSignal', 'purpose' => 'Ghi nhớ việc bạn đã bật thông báo đẩy và mã thiết bị nhận thông báo.', 'life' => 'Đến khi bạn tắt thông báo hoặc xoá dữ liệu trình duyệt'],
        ];
    @endphp

    <x-legal.page current="cookies" icon="fa-cookie-bite" updated="22/10/2026"
        eyebrow="Bánh quy trong ba lô"
        title="Chính sách cookie"
        intro="CheckIn Nào dùng cookie và bộ nhớ trình duyệt để giữ bạn đăng nhập an toàn, bảo vệ biểu mẫu và hiểu cách cộng đồng sử dụng nền tảng. Dưới đây là danh sách cụ thể và cách bạn kiểm soát chúng."
        :toc="[
            ['cookie-la-gi', 'Cookie là gì?'],
            ['phan-loai', 'Các loại cookie'],
            ['danh-sach', 'Danh sách cookie đang dùng'],
            ['ben-thu-ba', 'Dịch vụ bên thứ ba'],
            ['quan-ly', 'Cách quản lý cookie'],
            ['cap-nhat', 'Cập nhật chính sách'],
        ]">

        <x-legal.section id="cookie-la-gi" no="1" title="Cookie là gì?">
            <p>Cookie là những tệp văn bản nhỏ được trang web lưu trên trình duyệt của bạn. Chúng giúp trang web nhận ra thiết bị, giữ trạng thái đăng nhập và ghi nhớ một số lựa chọn ở lần truy cập sau.</p>
            <p>Ngoài cookie, chúng tôi cũng dùng các công nghệ tương tự như <strong>bộ nhớ cục bộ của trình duyệt</strong> (localStorage) — chính sách này áp dụng chung cho các công nghệ đó.</p>
        </x-legal.section>

        <x-legal.section id="phan-loai" no="2" title="Các loại cookie chúng tôi sử dụng">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                @foreach([
                    ['fa-key', 'Thiết yếu', 'Bắt buộc để đăng nhập, đặt phòng và bảo mật biểu mẫu. Không thể tắt nếu muốn dùng các tính năng này.'],
                    ['fa-chart-line', 'Phân tích', 'Giúp chúng tôi biết trang nào hữu ích, nơi nào chậm để tối ưu. Dữ liệu được tổng hợp, không dùng để nhận diện bạn.'],
                    ['fa-bell', 'Thông báo', 'Chỉ hoạt động khi bạn đồng ý nhận thông báo đẩy trên trình duyệt.'],
                ] as [$icon, $t, $d])
                    <div class="rounded-2xl bg-paper-50 px-4 py-4 ring-1 ring-paper-300">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-rose-50 text-rose-500" aria-hidden="true"><i class="fa-solid {{ $icon }} text-sm"></i></span>
                        <p class="mt-2 text-sm font-semibold text-ink">{{ $t }}</p>
                        <p class="mt-0.5 text-xs leading-relaxed text-ink/60">{{ $d }}</p>
                    </div>
                @endforeach
            </div>
            <p>Theo thời hạn, cookie <strong>phiên</strong> bị xoá khi hết phiên làm việc, còn cookie <strong>lưu trữ</strong> tồn tại đến khi hết hạn hoặc khi bạn xoá.</p>
        </x-legal.section>

        <x-legal.section id="danh-sach" no="3" title="Danh sách cookie đang dùng">
            {{-- Bảng trên desktop --}}
            <div class="hidden overflow-hidden rounded-2xl ring-1 ring-paper-300 md:block">
                <table class="w-full text-left text-sm">
                    <caption class="sr-only">Danh sách cookie và công nghệ lưu trữ tại CheckIn Nào</caption>
                    <thead class="bg-paper-50 text-[10px] font-bold uppercase tracking-[0.16em] text-ink/50">
                        <tr>
                            <th scope="col" class="px-4 py-3">Tên</th>
                            <th scope="col" class="px-4 py-3">Nhóm</th>
                            <th scope="col" class="px-4 py-3">Mục đích</th>
                            <th scope="col" class="px-4 py-3">Thời hạn</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-dashed divide-paper-300">
                        @foreach($cookieRows as $row)
                            <tr class="align-top">
                                <th scope="row" class="px-4 py-3 font-normal">
                                    <code class="rounded bg-paper-100 px-1.5 py-0.5 font-mono text-xs font-semibold text-ink">{{ $row['name'] }}</code>
                                    <span class="mt-1 block text-[11px] text-ink/40">{{ $row['owner'] }}</span>
                                </th>
                                <td class="px-4 py-3"><span class="inline-flex whitespace-nowrap rounded-full px-2 py-0.5 text-[11px] font-bold ring-1 {{ $row['tone'] }}">{{ $row['group'] }}</span></td>
                                <td class="px-4 py-3 text-ink/70">{{ $row['purpose'] }}</td>
                                <td class="px-4 py-3 text-xs text-ink/60">{{ $row['life'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{-- Thẻ trên mobile --}}
            <ul class="space-y-3 md:hidden" aria-label="Danh sách cookie">
                @foreach($cookieRows as $row)
                    <li class="rounded-2xl bg-paper-50 px-4 py-3 ring-1 ring-paper-300">
                        <div class="flex items-center justify-between gap-2">
                            <code class="font-mono text-xs font-semibold text-ink">{{ $row['name'] }}</code>
                            <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-bold ring-1 {{ $row['tone'] }}">{{ $row['group'] }}</span>
                        </div>
                        <p class="mt-1 text-sm text-ink/70">{{ $row['purpose'] }}</p>
                        <p class="mt-1 text-[11px] text-ink/40">{{ $row['owner'] }} · {{ $row['life'] }}</p>
                    </li>
                @endforeach
            </ul>
        </x-legal.section>

        <x-legal.section id="ben-thu-ba" no="4" title="Dịch vụ bên thứ ba">
            <ul>
                <li><strong>Google Analytics:</strong> đo lường lượt truy cập để cải thiện nền tảng. Bạn có thể từ chối bằng <a href="https://tools.google.com/dlpage/gaoptout" target="_blank" rel="noopener">tiện ích chặn Google Analytics</a>.</li>
                <li><strong>OneSignal:</strong> gửi thông báo đẩy khi bạn đồng ý nhận thông báo trên trình duyệt.</li>
                <li><strong>OpenStreetMap:</strong> bản đồ nhúng trên trang chi tiết có thể đặt cookie riêng của OpenStreetMap khi được tải.</li>
                <li><strong>Phông chữ & biểu tượng</strong> (Google Fonts, cdnjs): được tải từ máy chủ bên ngoài; các dịch vụ này có thể nhận địa chỉ IP của bạn khi tải tệp nhưng chúng tôi không dùng chúng để đặt cookie.</li>
            </ul>
            <p>Mỗi dịch vụ trên có chính sách quyền riêng tư riêng mà bạn có thể tham khảo trên trang của họ.</p>
        </x-legal.section>

        <x-legal.section id="quan-ly" no="5" title="Cách bạn quản lý cookie">
            <p>Bạn có thể xem, chặn hoặc xoá cookie trong phần cài đặt của trình duyệt:</p>
            <div class="flex flex-wrap gap-2">
                @foreach([
                    ['Chrome', 'https://support.google.com/chrome/answer/95647?hl=vi'],
                    ['Safari', 'https://support.apple.com/vi-vn/guide/safari/sfri11471/mac'],
                    ['Firefox', 'https://support.mozilla.org/vi/kb/xoa-cookie-va-du-lieu-trang-web-firefox'],
                    ['Edge', 'https://support.microsoft.com/vi-vn/microsoft-edge'],
                ] as [$browser, $url])
                    <a href="{{ $url }}" target="_blank" rel="noopener" class="ck-focus inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1.5 text-xs font-bold !text-ink !no-underline ring-1 ring-paper-300 transition hover:!text-rose-600 hover:ring-rose-300">
                        <i class="fa-solid fa-arrow-up-right-from-square text-[10px] text-rose-400" aria-hidden="true"></i> {{ $browser }}
                    </a>
                @endforeach
            </div>
            <p>Để ngừng nhận thông báo đẩy, hãy tắt quyền thông báo của CheckIn Nào trong cài đặt trang web của trình duyệt.</p>
            <blockquote class="rounded-r-2xl border-l-4 border-amber-400 bg-amber-50 px-4 py-3 text-sm">
                <strong>Lưu ý:</strong> nếu chặn cookie thiết yếu, bạn sẽ không thể đăng nhập, đặt phòng hoặc gửi các biểu mẫu trên CheckIn Nào.
            </blockquote>
        </x-legal.section>

        <x-legal.section id="cap-nhat" no="6" title="Cập nhật chính sách">
            <p>Danh sách cookie có thể thay đổi khi chúng tôi thêm hoặc bỏ tính năng. Ngày cập nhật được ghi ở đầu trang. Nếu có thắc mắc, hãy liên hệ <a href="mailto:vietnamcong.it@gmail.com">vietnamcong.it@gmail.com</a>.</p>
        </x-legal.section>
    </x-legal.page>
</x-app-layout>
