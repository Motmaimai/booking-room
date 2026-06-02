<x-guest-layout>
    <div class="min-h-screen grid grid-cols-1 lg:grid-cols-12 relative overflow-hidden bg-[#070a13]">

        <!-- HIỆU ỨNG ĐÈN NEON NỀN (BACKGROUND GLOWS) -->
        <div class="absolute top-[-10%] left-[-10%] w-[500px] h-[500px] rounded-full bg-[#5f5cf0]/10 blur-[120px] pointer-events-none"></div>
        <div class="absolute bottom-[-10%] right-[20%] w-[600px] h-[600px] rounded-full bg-rose-500/10 blur-[150px] pointer-events-none"></div>

        <!-- ================= LEFT SIDE: VISUAL STORYTELLING (Chiếm 5 cột) ================= -->
        <div class="hidden lg:flex lg:col-span-5 relative flex-col justify-between p-12 overflow-hidden border-r border-white/5">
            <div class="absolute inset-0 bg-gradient-to-br from-[#070a13]/90 via-[#070a13]/50 to-transparent z-10"></div>

            <!-- Ảnh nền mang tính chất tìm đường, khám phá -->
            <img src="https://images.unsplash.com/photo-1501555088652-021faa106b9b?auto=format&fit=crop&w=1200&q=80"
                 alt="Lost in Vietnam Travel"
                 class="absolute inset-0 w-full h-full object-cover opacity-40 scale-105 animate-[pulse_12s_infinite_alternate]">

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
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/5 border border-white/10 backdrop-blur-md">
                    <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                    <span class="text-xs font-bold text-amber-300 uppercase tracking-widest">Hỗ trợ định vị tài khoản</span>
                </div>

                <h1 class="text-3xl xl:text-4xl font-black text-white leading-tight tracking-tight">
                    Lạc mất lối vào?<br>
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-[#7b79ff] via-pink-400 to-rose-400 drop-shadow-[0_4px_15px_rgba(123,121,255,0.3)]">
                        Kết Nối Lại Bản Đồ
                    </span>
                </h1>

                <p class="text-slate-400 text-xs leading-relaxed">
                    Đừng lo lắng, ngay cả những nhà thám hiểm dày dạn kinh nghiệm nhất đôi khi cũng cần một tấm bản đồ dự phòng. Hãy cung cấp email đăng ký để nhận lại mật mã tiếp tục hành trình.
                </p>
            </div>

            <p class="relative z-20 text-xs text-slate-600 font-medium">
                &copy; {{ date('Y') }} CheckinNao. All rights reserved.
            </p>
        </div>

        <!-- ================= RIGHT SIDE: FORM KHÔI PHỤC (Chiếm 7 cột) ================= -->
        <div class="col-span-1 lg:col-span-7 flex flex-col justify-center p-6 md:p-12 relative z-20">

            <div class="w-full max-w-md mx-auto bg-[#111827]/40 backdrop-blur-2xl border border-white/10 rounded-[32px] p-8 md:p-10 shadow-2xl relative group">

                <!-- Tiêu đề Form -->
                <div class="mb-6 text-center lg:text-left">
                    <h2 class="text-2xl font-black text-white tracking-tight flex items-center justify-center lg:justify-start gap-2">
                        <span>Khôi Phục Mật Khẩu</span> 🔑
                    </h2>
                    <p class="text-xs text-slate-400 mt-1.5 font-medium">Cấp lại chìa khóa bảo mật cho tài khoản của bạn</p>
                </div>

                <!-- Nội dung thông báo chuyển từ tiếng Anh mặc định sang tiếng Việt tạo cảm giác gần gũi -->
                <div class="mb-6 text-xs text-slate-300 bg-slate-950/50 border border-white/5 rounded-2xl p-4 leading-relaxed font-medium">
                    {{ __('Bạn quên mật khẩu? Không sao cả. Hãy nhập địa chỉ email đã đăng ký tài khoản, chúng tôi sẽ gửi một liên kết đặt lại mật khẩu mới qua email để bạn có thể tiếp tục hành trình check-in.') }}
                </div>

                <!-- Trạng thái Session Status thông báo gửi Email thành công -->
                <x-auth-session-status class="mb-4 text-xs p-3 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 font-semibold" :status="session('status')" />

                <!-- FORM GỐC CỦA LARAVEL BREEZE -->
                <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
                    @csrf

                    <!-- TRƯỜNG EMAIL ĐĂNG KÝ -->
                    <div class="space-y-1.5">
                        <x-input-label for="email" class="text-xs font-bold uppercase tracking-wider text-slate-300" :value="__('Email Đăng Ký')" />
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500 text-sm pointer-events-none">✉️</span>
                            <input id="email"
                                   type="email"
                                   name="email"
                                   value="{{ old('email') }}"
                                   required
                                   autofocus
                                   placeholder="name@example.com"
                                   class="block w-full pl-10 pr-4 py-3 bg-slate-950/60 border border-white/10 rounded-xl text-sm text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-[#7b79ff]/50 focus:border-[#7b79ff] transition-all">
                        </div>
                        <x-input-error :messages="$errors->get('email')" class="mt-1 text-xs text-rose-400" />
                    </div>

                    <!-- NÚT GỬI LINK KHÔI PHỤC (GLOWING BUTTON) -->
                    <div class="pt-2">
                        <button type="submit" class="w-full relative group/btn overflow-hidden bg-gradient-to-r from-[#5f5cf0] to-[#7b79ff] hover:from-[#7b79ff] hover:to-rose-500 text-white font-bold py-3 px-4 rounded-xl text-xs transition-all duration-300 shadow-lg shadow-[#5f5cf0]/20 hover:shadow-rose-500/20 active:scale-[0.98] uppercase tracking-wider">
                            <div class="absolute inset-0 bg-gradient-to-r from-transparent via-white/20 to-transparent -translate-x-full group-hover/btn:animate-[shimmer_1.5s_infinite]"></div>
                            <span class="relative z-10 flex items-center justify-center gap-2">
                                {{ __('Gửi Liên Kết Khôi Phục') }} ✉️
                            </span>
                        </button>
                    </div>

                    <!-- ĐIỀU HƯỚNG QUAY LẠI TRANG LOGIN -->
                    <div class="text-center pt-4 border-t border-white/5 mt-4">
                        <a class="text-xs font-semibold text-[#7b79ff] hover:text-rose-400 transition-colors underline underline-offset-4" href="{{ route('login') }}">
                            {{ __('Quay lại màn hình Đăng nhập') }}
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Inject thêm Animation Shimmer chạy mượt mà cho nút bấm giống trang Login -->
    <style>
        @keyframes shimmer {
            100% { transform: translateX(100%); }
        }
    </style>
</x-guest-layout>
