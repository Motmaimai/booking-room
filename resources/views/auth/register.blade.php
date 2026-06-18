<x-guest-layout>
    <div class="min-h-screen grid grid-cols-1 lg:grid-cols-12 relative overflow-hidden bg-[#070a13]">

        <!-- HIỆU ỨNG ĐÈN NEON NỀN (BACKGROUND GLOWS) -->
        <div class="absolute top-[-10%] left-[-10%] w-[500px] h-[500px] rounded-full bg-[#5f5cf0]/10 blur-[120px] pointer-events-none"></div>
        <div class="absolute bottom-[-10%] right-[20%] w-[600px] h-[600px] rounded-full bg-rose-500/10 blur-[150px] pointer-events-none"></div>

        <!-- ================= LEFT SIDE: VISUAL STORYTELLING (Chiếm 5 cột) ================= -->
        <div class="hidden lg:flex lg:col-span-5 relative flex-col justify-between p-12 overflow-hidden border-r border-white/5">
            <div class="absolute inset-0 bg-gradient-to-br from-[#070a13]/90 via-[#070a13]/50 to-transparent z-10"></div>

            <!-- Thay đổi ảnh nền mang tính chất kết nối hành trình/khách sạn -->
            <img src="/images/banner-register.jpg"
                 alt="Vietnam Travel Discovery"
                 class="absolute inset-0 w-full h-full object-cover opacity-50 scale-105 animate-[pulse_10s_infinite_alternate]">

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
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span class="text-xs font-bold text-emerald-300 uppercase tracking-widest">{{ __('e2574c22-bf08-4c0e-89e1-579d9e755032') }}</span>
                </div>

                <h1 class="text-3xl xl:text-4xl font-black text-white leading-tight tracking-tight">
                    {{ __('84285b4e-8587-4048-8040-430e41618c9d') }}<br>
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-[#7b79ff] via-pink-400 to-rose-400 drop-shadow-[0_4px_15px_rgba(123,121,255,0.3)]">
                        {{ __('9576f236-1b6d-41ed-80c3-ac975db77f09') }}
                    </span>
                </h1>

                <p class="text-slate-400 text-xs leading-relaxed">
                    {{ __('cf3d49fb-f406-4586-90bd-c23b784b826c') }}
                </p>
            </div>

            <p class="relative z-20 text-xs text-slate-600 font-medium">
                &copy; {{ date('Y') }} {{ __('df721a94-a0da-4768-a657-98cf1453263b') }}
            </p>
        </div>

        <!-- ================= RIGHT SIDE: FORM ĐĂNG KÝ DỰA TRÊN ALPINE.JS LOGIC (Chiếm 7 cột) ================= -->
        <div class="col-span-1 lg:col-span-7 flex flex-col justify-center p-4 md:p-10 xl:p-12 relative z-20 max-h-screen overflow-y-auto custom-scrollbar">

            <div class="w-full max-w-xl mx-auto bg-[#111827]/40 backdrop-blur-2xl border border-white/10 rounded-[32px] p-6 md:p-8 shadow-2xl relative group">

                <!-- Tiêu đề Form -->
                <div class="mb-6 text-center lg:text-left">
                    <h2 class="text-2xl font-black text-white tracking-tight">{{ __('8ed482fb-7952-4797-969e-be81bae22b5f') }} ✨</h2>
                    <p class="text-xs text-slate-400 mt-1 font-medium">{{ __('2a8ce031-d455-4874-987b-5ca711969920') }}</p>
                </div>

                <!-- FORM ĐĂNG KÝ CHÍNH - GIỮ NGUYÊN HOÀN TOÀN LOGIC GỐC CỦA BẠN -->
                <form method="POST" action="{{ route('register') }}" x-data="{ role: 'user' }">
                    @csrf

                    <!-- CHỌN ROLE (UI GAME STYLE) -->
                    <div class="grid grid-cols-2 gap-4 mb-6">

                        <!-- Option: CÁ NHÂN -->
                        <div class="relative border rounded-2xl p-4 cursor-pointer transition-all select-none block"
                            @click="role = 'user'"
                            :class="role === 'user' ? 'border-rose-500 bg-rose-500/10 shadow-[0_0_15px_rgba(244,63,94,0.15)]' : 'border-white/5 bg-slate-950/40 hover:border-white/10'">

                            <input type="radio" name="role" value="user" class="hidden" x-model="role">

                            <div class="flex flex-col items-center text-center space-y-1">
                                <span class="text-xl mb-1 transition-transform group-hover:scale-110" :class="role === 'user' ? 'text-rose-400' : 'text-slate-500'">👤</span>
                                <span class="block font-bold text-xs text-white">{{ __('9bd35311-06ea-4d15-a8fa-74dbaa864354') }}</span>
                                <span class="text-[9px] text-slate-400">{{ __('869b27c5-56d8-4459-8337-40968b730b37') }}</span>
                            </div>

                            <div x-show="role === 'user'" class="absolute top-2 right-2 text-rose-500" x-cloak>
                                <span class="text-xs">✓</span>
                            </div>
                        </div>

                        <!-- Option: DOANH NGHIỆP -->
                        <div class="relative border rounded-2xl p-4 cursor-pointer transition-all select-none block"
                            @click="role = 'hotel_owner'"
                            :class="role === 'hotel_owner' ? 'border-[#7b79ff] bg-[#7b79ff]/10 shadow-[0_0_15px_rgba(123,121,255,0.15)]' : 'border-white/5 bg-slate-950/40 hover:border-white/10'">

                            <input type="radio" name="role" value="hotel_owner" class="hidden" x-model="role">

                            <div class="flex flex-col items-center text-center space-y-1">
                                <span class="text-xl mb-1" :class="role === 'hotel_owner' ? 'text-[#7b79ff]' : 'text-slate-500'">🏨</span>
                                <span class="block font-bold text-xs text-white">{{ __('7efce05b-fe54-4d0c-9e1a-3d5b36bf2c51') }}</span>
                                <span class="text-[9px] text-slate-400">{{ __('087a323e-3ada-4088-b3a7-d21a8120cbf1') }}</span>
                            </div>

                            <div x-show="role === 'hotel_owner'" class="absolute top-2 right-2 text-[#7b79ff]" x-cloak>
                                <span class="text-xs">✓</span>
                            </div>
                        </div>

                    </div>

                    <!-- THÔNG TIN TÀI KHOẢN CƠ BẢN -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- TÊN -->
                        <div class="space-y-1.5">
                            <label for="name" class="text-[11px] font-bold uppercase tracking-wider text-slate-300"
                                x-text="role === 'hotel_owner' ? @js(__('e117d965-6812-4e88-821e-407d8845c2d0')) : @js(__('375ed601-7241-4e25-8ab1-15f28684c91f'))">
                            </label>
                            <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus placeholder="{{ __('171c2d16-696b-4a3f-8c0e-694d1cae16b6') }}"
                                   class="block w-full px-4 py-2.5 bg-slate-950/60 border border-white/10 rounded-xl text-xs text-white placeholder-slate-600 focus:outline-none focus:ring-2 focus:ring-[#7b79ff]/50 focus:border-[#7b79ff] transition-all">
                            @error('name')
                                <p class="text-[11px] text-rose-400 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- EMAIL -->
                        <div class="space-y-1.5">
                            <label for="email" class="text-[11px] font-bold uppercase tracking-wider text-slate-300">{{ __('140a9768-e7e0-441e-b003-a1ba846eebcd') }}</label>
                            <input id="email" type="email" name="email" value="{{ old('email') }}" required placeholder="partner@example.com"
                                   class="block w-full px-4 py-2.5 bg-slate-950/60 border border-white/10 rounded-xl text-xs text-white placeholder-slate-600 focus:outline-none focus:ring-2 focus:ring-[#7b79ff]/50 focus:border-[#7b79ff] transition-all">
                            @error('email')
                                <p class="text-[11px] text-rose-400 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <!-- KHỐI FORM THÔNG TIN KHÁCH SẠN (CHỈ HIỂN THỊ KHI ROLE LÀ HOTEL_OWNER) -->
                    <div x-show="role === 'hotel_owner'" x-transition:enter="transition ease-out duration-300"
                         x-transition:enter-start="opacity-0 transform scale-95"
                         x-transition:enter-end="opacity-100 transform scale-100"
                         class="mt-5 p-4 bg-slate-950/60 rounded-2xl border border-[#7b79ff]/20 space-y-4" x-cloak>

                        <div class="flex items-center gap-2 pb-2 border-b border-white/5">
                            <span class="text-xs">🏢</span>
                            <h3 class="font-bold text-[#7b79ff] text-xs uppercase tracking-wider">{{ __('a2f1f1a5-4447-4c78-9331-c51bf261d636') }}</h3>
                        </div>

                        <!-- Tên khách sạn -->
                        <div class="space-y-1.5">
                            <label for="hotel_name" class="text-[10px] font-bold text-slate-300 uppercase">{{ __('5de01782-82f2-41f2-bbd1-025aefd225d1') }}</label>
                            <input id="hotel_name" type="text" name="hotel_name" value="{{ old('hotel_name') }}" placeholder="{{ __('e67a462d-d7f8-40eb-b3da-61ee21c951bb') }}"
                                :required="role === 'hotel_owner'"
                                class="block w-full px-4 py-2.5 bg-slate-900/60 border border-white/10 rounded-xl text-xs text-white placeholder-slate-600 focus:border-[#7b79ff] focus:ring-0">
                            @error('hotel_name')
                                <p class="text-[11px] text-rose-400 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <!-- Số điện thoại -->
                            <div class="space-y-1.5">
                                <label for="hotel_phone" class="text-[10px] font-bold text-slate-300 uppercase">{{ __('cc9de63c-ce7c-4ac9-aa54-601bdb0320ce') }}</label>
                                <input id="hotel_phone" type="text" name="hotel_phone" value="{{ old('hotel_phone') }}" placeholder="09xxxxxxx"
                                    :required="role === 'hotel_owner'"
                                    class="block w-full px-4 py-2.5 bg-slate-900/60 border border-white/10 rounded-xl text-xs text-white placeholder-slate-600 focus:border-[#7b79ff] focus:ring-0">
                                @error('hotel_phone')
                                    <p class="text-[11px] text-rose-400 mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <!-- Thành phố -->
                            <div class="space-y-1.5">
                                <label for="city" class="text-[10px] font-bold text-slate-300 uppercase">{{ __('e6fe0e72-2c01-4185-bbbb-6e21a46c160a') }}</label>
                                <input id="city" type="text" name="city" value="{{ old('city') }}" placeholder="{{ __('f2a8ce55-bcde-48b0-8735-264b6caa307a') }}"
                                    :required="role === 'hotel_owner'"
                                    class="block w-full px-4 py-2.5 bg-slate-900/60 border border-white/10 rounded-xl text-xs text-white placeholder-slate-600 focus:border-[#7b79ff] focus:ring-0">
                                @error('city')
                                    <p class="text-[11px] text-rose-400 mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <!-- Địa chỉ cụ thể -->
                        <div class="space-y-1.5">
                            <label for="address" class="text-[10px] font-bold text-slate-300 uppercase">{{ __('5e8e29c6-59fd-4be8-91ef-32aee415e20c') }}</label>
                            <input id="address" type="text" name="address" value="{{ old('address') }}" placeholder="{{ __('fcb5bd5a-5dc2-457b-a5a4-aca5861d3d8c') }}"
                                :required="role === 'hotel_owner'"
                                autocomplete="off"
                                class="block w-full px-4 py-2.5 bg-slate-900/60 border border-white/10 rounded-xl text-xs text-white placeholder-slate-600 focus:border-[#7b79ff] focus:ring-0">
                            @error('address')
                                <p class="text-[11px] text-rose-400 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <!-- THIẾT LẬP MẬT KHẨU -->
                    <div class="mt-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label for="password" class="text-[11px] font-bold uppercase tracking-wider text-slate-300">{{ __('62e388d1-f8f1-4cb4-b059-4afa2e57dce3') }}</label>
                            <input id="password" type="password" name="password" required autocomplete="new-password" placeholder="••••••••"
                                   class="block w-full px-4 py-2.5 bg-slate-950/60 border border-white/10 rounded-xl text-xs text-white placeholder-slate-600 focus:outline-none focus:ring-2 focus:ring-[#7b79ff]/50 focus:border-[#7b79ff] transition-all">
                        </div>
                        <div class="space-y-1.5">
                            <label for="password_confirmation" class="text-[11px] font-bold uppercase tracking-wider text-slate-300">{{ __('872784d2-3007-400f-92be-d9de1fecc5e0') }}</label>
                            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" placeholder="••••••••"
                                   class="block w-full px-4 py-2.5 bg-slate-950/60 border border-white/10 rounded-xl text-xs text-white placeholder-slate-600 focus:outline-none focus:ring-2 focus:ring-[#7b79ff]/50 focus:border-[#7b79ff] transition-all">
                        </div>
                        @error('password')
                            <p class="text-[11px] text-rose-400 col-span-1 md:col-span-2 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- NÚT ĐĂNG KÝ (DYNAMIC TEXT & GRADIENT THEO ROLE) -->
                    <div class="mt-6">
                        <button type="submit"
                                class="w-full relative overflow-hidden text-white font-bold py-3 px-4 rounded-xl text-xs transition-all duration-300 active:scale-[0.98] uppercase tracking-wider shadow-lg"
                                :class="role === 'hotel_owner'
                                    ? 'bg-gradient-to-r from-[#5f5cf0] to-[#7b79ff] shadow-[#5f5cf0]/20'
                                    : 'bg-gradient-to-r from-rose-500 to-pink-600 shadow-rose-500/20'">
                            <span class="relative z-10" x-text="role === 'hotel_owner' ? '{{ __('f854f5dd-899b-4ce5-98cb-fab8a8d931e2') }} 🚀' : '{{ __('398ff92b-aa05-4a5a-b26d-d44c7d6dde88') }} ✨'">
                                {{ __('c27a55e9-00ce-422c-849c-15da84d1c8f5') }}
                            </span>
                        </button>
                    </div>

                    <!-- ĐIỀU HƯỚNG QUAY LẠI ĐĂNG NHẬP -->
                    <div class="text-center mt-5 pt-4 border-t border-white/5">
                        <a class="text-xs font-semibold text-slate-400 hover:text-white transition-colors underline underline-offset-4" href="{{ route('login') }}">
                            {{ __('35b951f0-da3e-4ef9-b40c-b105a4590355') }}
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Tối ưu hiển thị thanh cuộn mượt cho form dài trên thiết bị nhỏ -->
    <style>
        .custom-scrollbar::-webkit-scrollbar { width: 4px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.1); border-radius: 10px; }
    </style>
</x-guest-layout>
