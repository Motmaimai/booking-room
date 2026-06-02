<section class="relative overflow-hidden bg-[#111827]/40 backdrop-blur-2xl border border-white/10 rounded-[32px] p-6 md:p-8 shadow-2xl">

    <div class="absolute -right-24 -bottom-24 w-64 h-64 bg-rose-600/10 rounded-full blur-3xl pointer-events-none"></div>

    <header class="mb-8 pb-6 border-b border-white/5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-xl font-black text-white tracking-tight flex items-center gap-2">
                <span>Rời Khỏi Hệ Thống</span> 🚨
            </h2>
            <p class="mt-1 text-xs text-slate-400 font-medium">
                Khi tài khoản bị xóa, toàn bộ dữ liệu hành trình, radar và lịch sử chỗ nghỉ sẽ bị hủy vĩnh viễn khỏi hệ thống.
            </p>
        </div>

        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-400 text-xs font-bold uppercase tracking-wider self-start sm:self-center">
            ⚠️ Vùng nguy hiểm
        </div>
    </header>

    <div class="space-y-4">
        <p class="text-xs text-slate-400 leading-relaxed max-w-xl">
            Trước khi nhấn nút hủy bỏ danh hiệu phượt thủ, bro vui lòng tải xuống hoặc sao lưu bất kỳ dữ liệu bài đăng hay thông tin phòng nghỉ nào cần thiết để tránh mất mát đáng tiếc.
        </p>

        <button type="button"
                x-data=""
                x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
                class="bg-rose-500/10 hover:bg-rose-500/20 border border-rose-500/30 text-rose-400 hover:text-rose-500 font-bold py-2.5 px-6 rounded-xl text-xs transition-all duration-300 active:scale-[0.98] uppercase tracking-wider">
            Hủy Kích Hoạt Tài Khoản 💥
        </button>
    </div>
</section>
<x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6 md:p-8 bg-[#0b0f19] border border-white/10 rounded-[24px] relative overflow-hidden">

            <div class="absolute -right-16 -top-16 w-48 h-48 bg-rose-500/10 rounded-full blur-2xl pointer-events-none"></div>

            <h2 class="text-lg font-black text-white tracking-tight flex items-center gap-2">
                Bro chắc chắn muốn xóa tài khoản chứ? 🤔
            </h2>

            <p class="mt-3 text-xs text-slate-400 leading-relaxed">
                Một khi lệnh này được thực thi, radar của CheckinNao sẽ chính thức mất dấu bạn hoàn toàn. Vui lòng nhập mật khẩu xác thực cấp cao để xác nhận hành động này.
            </p>

            <div class="mt-6 space-y-1.5">
                <label for="password" class="text-xs font-bold uppercase tracking-wider text-slate-300">Mật khẩu xác nhận</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500 text-sm pointer-events-none">🔒</span>
                    <input id="password"
                           name="password"
                           type="password"
                           placeholder="Nhập mật khẩu hiện tại để hủy"
                           class="block w-full md:w-3/4 pl-10 pr-4 py-2.5 bg-slate-950/60 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:ring-2 focus:ring-rose-500/50 focus:border-rose-500 transition-all tracking-widest">
                </div>
                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-1 text-xs text-rose-400" />
            </div>

            <div class="mt-8 pt-4 border-t border-white/5 flex justify-end gap-3">
                <button type="button"
                        x-on:click="$dispatch('close')"
                        class="bg-white/5 hover:bg-white/10 text-white text-xs font-bold py-2.5 px-5 rounded-xl border border-white/10 transition-colors uppercase tracking-wider">
                    Quay Lại 🗺️
                </button>

                <button type="submit"
                        class="bg-gradient-to-r from-rose-600 to-red-700 hover:from-rose-700 hover:to-red-800 text-white font-bold py-2.5 px-5 rounded-xl text-xs transition-all duration-300 shadow-lg shadow-rose-600/20 uppercase tracking-wider">
                    Xóa Vĩnh Viễn 🔥
                </button>
            </div>
        </form>
    </x-modal>
