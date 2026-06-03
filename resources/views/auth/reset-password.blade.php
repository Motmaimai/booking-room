<x-guest-layout>
    <div class="min-h-screen grid grid-cols-1 lg:grid-cols-12 relative overflow-hidden bg-[#070a13]">

        <!-- HIỆU ỨNG ĐÈN NEON NỀN (BACKGROUND GLOWS) -->
        <div class="absolute top-[-10%] left-[-10%] w-[500px] h-[500px] rounded-full bg-[#5f5cf0]/10 blur-[120px] pointer-events-none"></div>
        <div class="absolute bottom-[-10%] right-[20%] w-[600px] h-[600px] rounded-full bg-rose-500/10 blur-[150px] pointer-events-none"></div>

        <!-- ================= LEFT SIDE: VISUAL STORYTELLING (Chiếm 5 cột) ================= -->
        <div class="hidden lg:flex lg:col-span-5 relative flex-col justify-between p-12 overflow-hidden border-r border-white/5">
            <div class="absolute inset-0 bg-gradient-to-br from-[#070a13]/90 via-[#070a13]/50 to-transparent z-10"></div>

            <!-- Ảnh nền mang tính chất tái tạo, khởi động lại hành trình -->
            <img src="https://images.unsplash.com/photo-1469854523086-cc02fe5d8800?auto=format&fit=crop&w=1200&q=80"
                 alt="Reset Journey CheckinNao"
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
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/10 border border-emerald-500/25 backdrop-blur-md">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span class="text-xs font-bold text-emerald-400 uppercase tracking-widest">{{ __('a22052c2-d038-42f9-aa48-4b935b5cc939') }}</span>
                </div>

                <h1 class="text-3xl xl:text-4xl font-black text-white leading-tight tracking-tight">
                    {{ __('f56824a2-05a0-4f35-a1b8-c1998d98036f') }}<br>
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-[#7b79ff] via-pink-400 to-rose-400 drop-shadow-[0_4px_15px_rgba(123,121,255,0.3)]">
                        {{ __('d818da4a-238c-4aa2-a2c1-e5e5d4b7675f') }}
                    </span>
                </h1>

                <p class="text-slate-400 text-xs leading-relaxed">
                    {{ __('58b05037-0e56-4f21-9210-66572f205138') }}
                </p>
            </div>

            <p class="relative z-20 text-xs text-slate-600 font-medium">
                &copy; {{ date('Y') }} {{ __('5dd92cb5-68c8-44b1-8aea-07d9a4fad34d') }}
            </p>
        </div>

        <!-- ================= RIGHT SIDE: FORM ĐẶT LẠI MẬT KHẨU (Chiếm 7 cột) ================= -->
        <div class="col-span-1 lg:col-span-7 flex flex-col justify-center p-6 md:p-12 relative z-20">

            <div class="w-full max-w-md mx-auto bg-[#111827]/40 backdrop-blur-2xl border border-white/10 rounded-[32px] p-8 md:p-10 shadow-2xl relative group">

                <!-- Viền sáng Neon nhẹ -->
                <div class="absolute inset-0 rounded-[32px] border border-gradient-to-r from-[#5f5cf0]/20 to-transparent pointer-events-none"></div>

                <!-- Tiêu đề Form -->
                <div class="mb-6 text-center lg:text-left">
                    <h2 class="text-2xl font-black text-white tracking-tight flex items-center justify-center lg:justify-start gap-2">
                        <span>{{ __('684421fc-6729-43fe-8572-6d9f6dd65e11') }}</span> 🔄
                    </h2>
                    <p class="text-xs text-slate-400 mt-1.5 font-medium">{{ __('0500a570-1761-47f2-9f02-31906dfdd4d9') }}</p>
                </div>

                <!-- FORM GỐC CỦA BẠN - GIỮ NGUYÊN HOÀN TOÀN LOGIC ĐẦU VÀO -->
                <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
                    @csrf

                    <!-- Password Reset Token ẩn -->
                    <input type="hidden" name="token" value="{{ $request->route('token') }}">

                    <!-- TRƯỜNG EMAIL (Có sẵn dữ liệu cũ) -->
                    <div class="space-y-1.5">
                        <x-input-label for="email" class="text-xs font-bold uppercase tracking-wider text-slate-300" :value="__('63db32e5-e508-417e-ac74-7923739e3c89')" />
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500 text-sm pointer-events-none">✉️</span>
                            <input id="email"
                                   type="email"
                                   name="email"
                                   value="{{ old('email', $request->email) }}"
                                   required
                                   autofocus
                                   autocomplete="username"
                                   class="block w-full pl-10 pr-4 py-2.5 bg-slate-950/60 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:ring-2 focus:ring-[#7b79ff]/50 focus:border-[#7b79ff] transition-all">
                        </div>
                        <x-input-error :messages="$errors->get('email')" class="mt-1 text-xs text-rose-400" />
                    </div>

                    <!-- TRƯỜNG MẬT KHẨU MỚI -->
                    <div class="space-y-1.5">
                        <x-input-label for="password" class="text-xs font-bold uppercase tracking-wider text-slate-300" :value="__('f177365f-9176-41d7-86f7-c2e584bf58c6')" />
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500 text-sm pointer-events-none">🔒</span>
                            <input id="password"
                                   type="password"
                                   name="password"
                                   required
                                   autocomplete="new-password"
                                   placeholder="Tối thiểu 8 ký tự"
                                   class="block w-full pl-10 pr-4 py-2.5 bg-slate-950/60 border border-white/10 rounded-xl text-sm text-white placeholder-slate-600 focus:outline-none focus:ring-2 focus:ring-[#7b79ff]/50 focus:border-[#7b79ff] transition-all">
                        </div>
                        <x-input-error :messages="$errors->get('password')" class="mt-1 text-xs text-rose-400" />
                    </div>

                    <!-- TRƯỜNG XÁC NHẬN MẬT KHẨU MỚI -->
                    <div class="space-y-1.5">
                        <x-input-label for="password_confirmation" class="text-xs font-bold uppercase tracking-wider text-slate-300" :value="__('5d1169ee-1328-4eb0-8ab7-ac077043ca59')" />
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500 text-sm pointer-events-none">🛡️</span>
                            <input id="password_confirmation"
                                   type="password"
                                   name="password_confirmation"
                                   required
                                   autocomplete="new-password"
                                   placeholder="Nhập lại mật khẩu mới"
                                   class="block w-full pl-10 pr-4 py-2.5 bg-slate-950/60 border border-white/10 rounded-xl text-sm text-white placeholder-slate-600 focus:outline-none focus:ring-2 focus:ring-[#7b79ff]/50 focus:border-[#7b79ff] transition-all">
                        </div>
                        <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1 text-xs text-rose-400" />
                    </div>

                    <!-- NÚT HOÀN THÀNH ĐẶT LẠI MẬT KHẨU (GLOWING BUTTON) -->
                    <div class="pt-3">
                        <button type="submit" class="w-full relative group/btn overflow-hidden bg-gradient-to-r from-rose-500 to-pink-600 hover:from-[#7b79ff] hover:to-[#5f5cf0] text-white font-bold py-3 px-4 rounded-xl text-xs transition-all duration-300 shadow-lg shadow-rose-500/20 hover:shadow-[#5f5cf0]/20 active:scale-[0.98] uppercase tracking-wider">
                            <div class="absolute inset-0 bg-gradient-to-r from-transparent via-white/20 to-transparent -translate-x-full group-hover/btn:animate-[shimmer_1.5s_infinite]"></div>
                            <span class="relative z-10 flex items-center justify-center gap-2">
                                {{ __('5f3a8137-441d-4b26-9bc1-f6a68432564b') }} 🚀
                            </span>
                        </button>
                    </div>

                </form>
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
