<section class="relative overflow-hidden bg-[#111827]/40 backdrop-blur-2xl border border-white/10 rounded-[32px] p-6 md:p-8 shadow-2xl">

    <div class="absolute -right-24 -bottom-24 w-64 h-64 bg-rose-500/10 rounded-full blur-3xl pointer-events-none"></div>

    <header class="mb-8 pb-6 border-b border-white/5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-xl font-black text-white tracking-tight flex items-center gap-2">
                <span>Khóa Bảo Mật Radar</span> 🔐
            </h2>
            <p class="mt-1 text-xs text-slate-400 font-medium">
                Đảm bảo tài khoản hành trình của bạn sử dụng mật mã mạnh để giữ an toàn trên mọi tuyến đường.
            </p>
        </div>

        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-400 text-xs font-bold uppercase tracking-wider self-start sm:self-center">
            🛡️ Mã hóa cấp cao
        </div>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="space-y-6">
        @csrf
        @method('put')

        <div class="grid grid-cols-1 gap-5">

            <div class="space-y-1.5">
                <label for="update_password_current_password" class="text-xs font-bold uppercase tracking-wider text-slate-300">Mật khẩu hiện tại</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500 text-sm pointer-events-none">🔑</span>
                    <input id="update_password_current_password" name="current_password" type="password" autocomplete="current-password"
                           placeholder="••••••••"
                           class="block w-full pl-10 pr-4 py-2.5 bg-slate-950/60 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:ring-2 focus:ring-rose-500/50 focus:border-rose-500 transition-all tracking-widest">
                </div>
                <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-1 text-xs text-rose-400" />
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                <div class="space-y-1.5">
                    <label for="update_password_password" class="text-xs font-bold uppercase tracking-wider text-slate-300">Mật khẩu mới</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500 text-sm pointer-events-none">✨</span>
                        <input id="update_password_password" name="password" type="password" autocomplete="new-password"
                               placeholder="Tối thiểu 8 ký tự"
                               class="block w-full pl-10 pr-4 py-2.5 bg-slate-950/60 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:ring-2 focus:ring-rose-500/50 focus:border-rose-500 transition-all tracking-widest">
                    </div>
                    <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-1 text-xs text-rose-400" />
                </div>

                <div class="space-y-1.5">
                    <label for="update_password_password_confirmation" class="text-xs font-bold uppercase tracking-wider text-slate-300">Xác nhận mật khẩu</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500 text-sm pointer-events-none">🔄</span>
                        <input id="update_password_password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"
                               placeholder="Nhập lại mật khẩu mới"
                               class="block w-full pl-10 pr-4 py-2.5 bg-slate-950/60 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:ring-2 focus:ring-rose-500/50 focus:border-rose-500 transition-all tracking-widest">
                    </div>
                    <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-1 text-xs text-rose-400" />
                </div>

            </div>

        </div>

        <div class="flex items-center gap-4 pt-4 border-t border-white/5">
            <button type="submit" class="relative group/btn overflow-hidden bg-gradient-to-r from-rose-500 to-pink-600 hover:from-rose-600 hover:to-pink-700 text-white font-bold py-2.5 px-6 rounded-xl text-xs transition-all duration-300 shadow-lg shadow-rose-500/20 active:scale-[0.98] uppercase tracking-wider">
                <span class="relative z-10 flex items-center gap-2">
                    Cập Nhật Mật Mã 🚀
                </span>
            </button>

            @if (session('status') === 'password-updated')
                <p x-data="{ show: true }"
                   x-show="show"
                   x-transition:leave="transition ease-in duration-1000"
                   x-transition:leave-start="opacity-100"
                   x-transition:leave-end="opacity-0"
                   x-init="setTimeout(() => show = false, 3000)"
                   class="text-xs font-bold text-emerald-400 bg-emerald-500/10 border border-emerald-500/20 px-3 py-1.5 rounded-xl flex items-center gap-1">
                    <span>✓</span> Khóa bảo mật mới đã được kích hoạt thành công!
                </p>
            @endif
        </div>
    </form>
</section>
