<x-guest-layout>
    <div class="min-h-screen grid grid-cols-1 lg:grid-cols-12 relative overflow-hidden bg-[#070a13]">

        <!-- HIỆU ỨNG ĐÈN NEON NỀN (BACKGROUND GLOWS) -->
        <div class="absolute top-[-10%] left-[-10%] w-[500px] h-[500px] rounded-full bg-[#5f5cf0]/10 blur-[120px] pointer-events-none"></div>
        <div class="absolute bottom-[-10%] right-[20%] w-[600px] h-[600px] rounded-full bg-rose-500/10 blur-[150px] pointer-events-none"></div>

        <!-- ================= LEFT SIDE: VISUAL STORYTELLING (Chiếm 5 cột) ================= -->
        <div class="hidden lg:flex lg:col-span-5 relative flex-col justify-between p-12 overflow-hidden border-r border-white/5">
            <div class="absolute inset-0 bg-gradient-to-br from-[#070a13]/90 via-[#070a13]/50 to-transparent z-10"></div>

            <!-- Ảnh nền mang tính chất gửi thư, kết nối tín hiệu hành trình -->
            <img src="https://images.unsplash.com/photo-1557200134-90327ee9fafa?auto=format&fit=crop&w=1200&q=80"
                 alt="Verify Email CheckinNao"
                 class="absolute inset-0 w-full h-full object-cover opacity-30 scale-105 animate-[pulse_12s_infinite_alternate]">

            <!-- Top Header Logo -->
            <div class="relative z-20 flex items-center gap-3">
                <a href="/" class="flex items-center gap-2 group">
                    <span class="text-2xl font-black tracking-wider text-white">
                        Checkin<span class="text-transparent bg-clip-text bg-gradient-to-r from-[#5f5cf0] to-rose-500 bg-rose-500 px-2 py-0.5 rounded-xl ml-1 text-sm uppercase">Nào</span>
                    </span>
                </a>
            </div>

            <!-- Khối nội dung truyền cảm hứng -->
            <div class="relative z-20 space-y-6 mt-auto">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#7b79ff]/10 border border-[#7b79ff]/25 backdrop-blur-md">
                    <span class="w-2 h-2 rounded-full bg-[#7b79ff] animate-ping"></span>
                    <span class="text-xs font-bold text-[#7b79ff] uppercase tracking-widest">Bước cuối cùng</span>
                </div>

                <h1 class="text-3xl xl:text-4xl font-black text-white leading-tight tracking-tight">
                    Xác Thực Email,<br>
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-[#7b79ff] via-pink-400 to-rose-400 drop-shadow-[0_4px_15px_rgba(123,121,255,0.3)]">
                        Kích Hoạt Radar
                    </span>
                </h1>

                <p class="text-slate-400 text-xs leading-relaxed">
                    Hòm thư của bạn chính là nơi nhận các thông báo đặt phòng quan trọng hoặc những cột mốc danh hiệu check-in mới. Hãy kiểm tra và xác thực để chính thức mở khóa toàn bộ tính năng.
                </p>
            </div>

            <p class="relative z-20 text-xs text-slate-600 font-medium">
                &copy; {{ date('Y') }} CheckinNao. Xác thực một chạm.
            </p>
        </div>

        <!-- ================= RIGHT SIDE: FORM XÁC THỰC EMAIL (Chiếm 7 cột) ================= -->
        <div class="col-span-1 lg:col-span-7 flex flex-col justify-center p-6 md:p-12 relative z-20">

            <div class="w-full max-w-md mx-auto bg-[#111827]/40 backdrop-blur-2xl border border-white/10 rounded-[32px] p-8 md:p-10 shadow-2xl relative group">

                <!-- Viền sáng Neon nhẹ -->
                <div class="absolute inset-0 rounded-[32px] border border-gradient-to-r from-[#5f5cf0]/20 to-transparent pointer-events-none"></div>

                <!-- Tiêu đề Form -->
                <div class="mb-6 text-center lg:text-left">
                    <h2 class="text-2xl font-black text-white tracking-tight flex items-center justify-center lg:justify-start gap-2">
                        <span>Kiểm Tra Hộp Thư</span> 📩
                    </h2>
                    <p class="text-xs text-slate-400 mt-1.5 font-medium">Một liên kết xác nhận đã được phát đi</p>
                </div>

                <!-- Nội dung thông báo chào mừng và hướng dẫn bằng tiếng Việt mượt mà -->
                <div class="mb-6 text-xs text-slate-300 bg-slate-950/50 border border-white/5 rounded-2xl p-4 leading-relaxed font-medium">
                    {{ __('Cảm ơn bạn đã đăng ký thành viên! Trước khi bắt đầu hành trình, bạn có thể kiểm tra hộp thư đến và nhấn vào liên kết xác thực mà chúng tôi vừa gửi không? Nếu vẫn chưa nhận được thư, chúng tôi sẵn sàng gửi lại một liên kết khác.') }}[cite: 10]
                </div>

                <!-- Trạng thái thông báo đã gửi lại mail thành công -->
                @if (session('status') == 'verification-link-sent')[cite: 10]
                    <div class="mb-6 text-xs p-3 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 font-semibold">
                        {{ __('Một liên kết xác thực mới đã được gửi tới địa chỉ email mà bạn cung cấp lúc đăng ký.') }}[cite: 10]
                    </div>
                @endif

                <!-- KHU VỰC ĐIỀU HƯỚNG CÁC FORM ACTION -->
                <div class="mt-6 flex flex-col sm:flex-row items-center justify-between gap-4 pt-4 border-t border-white/5">

                    <!-- FORM 1: GỬI LẠI EMAIL XÁC THỰC -->
                    <form method="POST" action="{{ route('verification.send') }}" class="w-full sm:w-auto">[cite: 10]
                        @csrf[cite: 10]

                        <button type="submit" class="w-full sm:w-auto relative group/btn overflow-hidden bg-gradient-to-r from-[#5f5cf0] to-[#7b79ff] hover:from-[#7b79ff] hover:to-rose-500 text-white font-bold py-2.5 px-5 rounded-xl text-xs transition-all duration-300 shadow-lg shadow-[#5f5cf0]/20 active:scale-[0.98] uppercase tracking-wider">
                            <div class="absolute inset-0 bg-gradient-to-r from-transparent via-white/20 to-transparent -translate-x-full group-hover/btn:animate-[shimmer_1.5s_infinite]"></div>
                            <span class="relative z-10 flex items-center justify-center gap-1.5">
                                {{ __('Gửi Lại Email Xác Thực') }} 🔄
                            </span>
                        </button>
                    </form>

                    <!-- FORM 2: ĐĂNG XUẤT (NẾU USER MUỐN ĐỔI TÀI KHOẢN KHÁC) -->
                    <form method="POST" action="{{ route('logout') }}" class="w-full sm:w-auto text-center">[cite: 10]
                        @csrf[cite: 10]

                        <button type="submit" class="text-xs font-bold text-slate-400 hover:text-rose-400 underline underline-offset-4 transition-colors py-2 px-4 rounded-xl focus:outline-none">
                            {{ __('Đăng Xuất') }} 🚪
                        </button>[cite: 10]
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Hiệu ứng vệt sáng quét qua nút bấm -->
    <style>
        @keyframes shimmer {
            100% { transform: translateX(100%); }
        }
    </style>
</x-guest-layout>
