<x-guest-layout>
    <div class="min-h-screen grid grid-cols-1 lg:grid-cols-12 relative overflow-hidden bg-[#070a13]">

        <!-- HIỆU ỨNG ĐÈN NEON NỀN (BACKGROUND GLOWS) -->
        <div class="absolute top-[-10%] left-[-10%] w-[500px] h-[500px] rounded-full bg-[#5f5cf0]/10 blur-[120px] pointer-events-none"></div>
        <div class="absolute bottom-[-10%] right-[20%] w-[600px] h-[600px] rounded-full bg-rose-500/10 blur-[150px] pointer-events-none"></div>

        <!-- ================= LEFT SIDE: VISUAL STORYTELLING (Chiếm 5 cột) ================= -->
        <div class="hidden lg:flex lg:col-span-5 relative flex-col justify-between p-12 overflow-hidden border-r border-white/5">
            <div class="absolute inset-0 bg-gradient-to-br from-[#070a13]/90 via-[#070a13]/50 to-transparent z-10"></div>

            <!-- Ảnh nền mang tính chất bảo mật, không gian số hóa -->
            <img src="https://images.unsplash.com/photo-1563986768609-322da13575f3?auto=format&fit=crop&w=1200&q=80"
                 alt="Secure Area CheckinNao"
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
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-rose-500/10 border border-rose-500/25 backdrop-blur-md">
                    <span class="w-2 h-2 rounded-full bg-rose-500 animate-ping"></span>
                    <span class="text-xs font-bold text-rose-400 uppercase tracking-widest">Khu vực bảo mật cao</span>
                </div>

                <h1 class="text-3xl xl:text-4xl font-black text-white leading-tight tracking-tight">
                    Xác Thực<br>
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-[#7b79ff] via-pink-400 to-rose-400 drop-shadow-[0_4px_15px_rgba(123,121,255,0.3)]">
                        Quyền Chủ Sở Hữu
                    </span>
                </h1>

                <p class="text-slate-400 text-xs leading-relaxed">
                    Bạn đang tiến vào vùng dữ liệu cấu hình cốt lõi của hệ thống. Để đảm bảo an toàn tuyệt đối cho tài sản và thông tin lưu trú của bạn, vui lòng xác nhận danh tính trước khi tiếp tục.
                </p>
            </div>

            <p class="relative z-20 text-xs text-slate-600 font-medium">
                &copy; {{ date('Y') }} CheckinNao. Bảo mật đa tầng.
            </p>
        </div>

        <!-- ================= RIGHT SIDE: FORM XÁC NHẬN MẬT KHẨU (Chiếm 7 cột) ================= -->
        <div class="col-span-1 lg:col-span-7 flex flex-col justify-center p-6 md:p-12 relative z-20">

            <div class="w-full max-w-md mx-auto bg-[#111827]/40 backdrop-blur-2xl border border-white/10 rounded-[32px] p-8 md:p-10 shadow-2xl relative group">

                <!-- Tiêu đề Form -->
                <div class="mb-6 text-center lg:text-left">
                    <h2 class="text-2xl font-black text-white tracking-tight flex items-center justify-center lg:justify-start gap-2">
                        <span>Xác Nhận Mật Khẩu</span> 🛡️
                    </h2>
                    <p class="text-xs text-slate-400 mt-1.5 font-medium">Nhập lại mật mã để thiết lập phiên làm việc an toàn</p>
                </div>

                <!-- Nội dung cảnh báo bảo mật được Việt hóa mượt mà -->
                <div class="mb-6 text-xs text-slate-300 bg-slate-950/50 border border-white/5 rounded-2xl p-4 leading-relaxed font-medium">
                    {{ __('Đây là khu vực bảo mật nâng cao của ứng dụng. Vui lòng xác nhận lại mật khẩu của bạn trước khi tiếp tục truy cập vào tính năng này.') }}[cite: 8]
                </div>

                <!-- FORM GỐC CỦA LARAVEL BREEZE -->
                <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">[cite: 8]
                    @csrf[cite: 8]

                    <!-- TRƯỜNG NHẬP MẬT KHẨU -->
                    <div class="space-y-1.5">
                        <x-input-label for="password" class="text-xs font-bold uppercase tracking-wider text-slate-300" :value="__('Mật khẩu hiện tại')" />[cite: 8]
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500 text-sm pointer-events-none">🔒</span>
                            <input id="password"
                                   type="password"
                                   name="password"
                                   required
                                   autocomplete="current-password"[cite: 8]
                                   placeholder="••••••••"
                                   class="block w-full pl-10 pr-4 py-3 bg-slate-950/60 border border-white/10 rounded-xl text-sm text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-[#7b79ff]/50 focus:border-[#7b79ff] transition-all">
                        </div>
                        <x-input-error :messages="$errors->get('password')" class="mt-1 text-xs text-rose-400" />[cite: 8]
                    </div>

                    <!-- NÚT XÁC NHẬN (GLOWING BUTTON) -->
                    <div class="pt-2">
                        <button type="submit" class="w-full relative group/btn overflow-hidden bg-gradient-to-r from-[#5f5cf0] to-[#7b79ff] hover:from-[#7b79ff] hover:to-rose-500 text-white font-bold py-3 px-4 rounded-xl text-xs transition-all duration-300 shadow-lg shadow-[#5f5cf0]/20 hover:shadow-rose-500/20 active:scale-[0.98] uppercase tracking-wider">
                            <div class="absolute inset-0 bg-gradient-to-r from-transparent via-white/20 to-transparent -translate-x-full group-hover/btn:animate-[shimmer_1.5s_infinite]"></div>
                            <span class="relative z-10 flex items-center justify-center gap-2">
                                {{ __('Xác Nhận Truy Cập') }} 🔓
                            </span>
                        </button>
                    </div>

                    <!-- HỦY BỎ / QUAY LẠI TRANG CHỦ -->
                    <div class="text-center pt-4 border-t border-white/5 mt-4">
                        <a class="text-xs font-semibold text-slate-500 hover:text-slate-300 transition-colors underline underline-offset-4" href="/">
                            {{ __('Quay về trang chủ an toàn') }}
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Hiệu ứng vệt sáng nút bấm -->
    <style>
        @keyframes shimmer {
            100% { transform: translateX(100%); }
        }
    </style>
</x-guest-layout>
