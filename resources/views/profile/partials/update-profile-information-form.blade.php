<section class="relative overflow-hidden bg-[#111827]/40 backdrop-blur-2xl border border-white/10 rounded-[32px] p-6 md:p-8 shadow-2xl">

    <div class="absolute -right-24 -bottom-24 w-64 h-64 bg-rose-500/10 rounded-full blur-3xl pointer-events-none"></div>

    <header class="mb-8 pb-6 border-b border-white/5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-xl font-black text-white tracking-tight flex items-center gap-2">
                <span>Hồ Sơ Đường Đua</span> 🗺️
            </h2>
            <p class="mt-1 text-xs text-slate-200 font-medium">
                Cập nhật thông tin cá nhân, định danh radar hành trình của bạn trên bản đồ CheckinNao.
            </p>
        </div>

        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-400 text-xs font-bold uppercase tracking-wider self-start sm:self-center">
            🚀 Phượt Thủ Chuyên Nghiệp
        </div>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-6" x-data="{ avatarPreview: null }">
        @csrf
        @method('patch')

        <div class="bg-slate-950/40 border border-white/5 rounded-2xl p-4 md:p-6 flex flex-col sm:flex-row items-center gap-6">
            <div class="relative group">
                <div class="absolute inset-0 rounded-full bg-gradient-to-tr from-rose-500 to-pink-500 blur-sm opacity-40 group-hover:opacity-70 transition-opacity"></div>

                <div class="relative w-28 h-28 rounded-full overflow-hidden border-4 border-[#070a13] bg-slate-900 shadow-xl">
                    <template x-if="avatarPreview">
                        <img :src="avatarPreview" class="w-full h-full object-cover">
                    </template>
                    <template x-if="!avatarPreview">
                        <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="w-full h-full object-cover">
                    </template>
                </div>

                <label for="avatar-input" class="absolute inset-0 flex items-center justify-center bg-black/60 rounded-full opacity-0 group-hover:opacity-100 transition-all cursor-pointer text-white text-xs font-bold backdrop-blur-xs">
                    Đổi Ảnh 📸
                </label>
            </div>

            <div class="flex-1 text-center sm:text-left space-y-2">
                <h4 class="text-sm font-bold text-white uppercase tracking-wider">Ảnh Đại Diện Radar</h4>
                <p class="text-xs text-slate-400 leading-relaxed">Hỗ trợ định dạng JPG, PNG hoặc SVG. Dung lượng file tải lên giới hạn tối đa 2MB.</p>

                <div class="flex flex-wrap justify-center sm:justify-start items-center gap-3 pt-1">
                    <button type="button" @click="$refs.avatarFile.click()" class="bg-white/5 hover:bg-white/10 text-white text-xs font-bold py-2 px-4 rounded-xl border border-white/10 transition-colors">
                        Chọn tệp ảnh mới
                    </button>

                    <input type="file"
                           id="avatar-input"
                           name="avatar"
                           x-ref="avatarFile"
                           class="hidden"
                           accept="image/*"
                           @change="const file = $event.target.files[0]; if (file) { const reader = new FileReader(); reader.onload = (e) => { avatarPreview = e.target.result; }; reader.readAsDataURL(file); }">

                    @if ($user->avatar)
                        <button type="button" onclick="document.getElementById('delete-avatar-form').submit();" class="text-xs font-bold text-rose-400 hover:text-rose-500 transition-colors py-2 px-3 rounded-xl hover:bg-rose-500/5">
                            Gỡ ảnh
                        </button>
                    @endif
                </div>
                <x-input-error class="mt-1 text-xs text-rose-400" :messages="$errors->get('avatar')" />
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

            <div class="space-y-1.5">
                <label for="name" class="text-xs font-bold uppercase tracking-wider text-slate-300">Tên Định Danh / Biệt Danh</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500 text-sm pointer-events-none">👤</span>
                    <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required autocomplete="name"
                           class="block w-full pl-10 pr-4 py-2.5 bg-slate-950/60 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:ring-2 focus:ring-rose-500/50 focus:border-rose-500 transition-all">
                </div>
                <x-input-error class="mt-1 text-xs text-rose-400" :messages="$errors->get('name')" />
            </div>

            <div class="space-y-1.5">
                <label for="phone" class="text-xs font-bold uppercase tracking-wider text-slate-300">Hotline / Số Điện Thoại</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500 text-sm pointer-events-none">📞</span>
                    <input id="phone" name="phone" type="text" value="{{ old('phone', $user->phone) }}" placeholder="Nhập số điện thoại chủ nhà/phượt thủ"
                           class="block w-full pl-10 pr-4 py-2.5 bg-slate-950/60 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:ring-2 focus:ring-rose-500/50 focus:border-rose-500 transition-all">
                </div>
                <x-input-error class="mt-1 text-xs text-rose-400" :messages="$errors->get('phone')" />
            </div>

            <div class="space-y-1.5 md:col-span-2">
                <label for="email" class="text-xs font-bold uppercase tracking-wider text-slate-300">Địa chỉ Email Radar</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500 text-sm pointer-events-none">✉️</span>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="username"
                           class="block w-full pl-10 pr-4 py-2.5 bg-slate-950/60 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:ring-2 focus:ring-rose-500/50 focus:border-rose-500 transition-all">
                </div>
                <x-input-error class="mt-1 text-xs text-rose-400" :messages="$errors->get('email')" />

                {{-- @if ($user instanceof Illuminate\\Contracts\\Auth\\MustVerifyEmail && ! $user->hasVerifiedEmail())
                    <div class="mt-2 p-3 rounded-xl bg-amber-500/10 border border-amber-500/20 text-amber-400 text-xs">
                        {{ __('Địa chỉ email của bạn hiện chưa được kích hoạt radar.') }}
                        <button form="send-verification" class="underline font-bold text-amber-300 hover:text-amber-400 transition-colors ml-1 focus:outline-none">
                            {{ __('Nhấp vào đây để gửi lại mã kích hoạt email.') }}
                        </button>
                        @if (session('status') === 'verification-link-sent')
                            <p class="mt-1.5 font-semibold text-emerald-400">
                                {{ __('Một liên kết kích hoạt mới đã bay thẳng tới hòm thư của bạn.') }}
                            </p>
                        @endif
                    </div>
                @endif --}}
            </div>

            <div class="space-y-1.5 md:col-span-2">
                <label for="bio" class="text-xs font-bold uppercase tracking-wider text-slate-300">Tiểu sử phượt thủ / Slogan dịch vụ</label>
                <textarea id="bio" name="bio" rows="3" placeholder="Chia sẻ châm ngôn du lịch của bạn hoặc mô tả ngắn gọn về chuỗi homestay bạn sở hữu..."
                          class="block w-full px-4 py-2.5 bg-slate-950/60 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:ring-2 focus:ring-rose-500/50 focus:border-rose-500 transition-all resize-none">{{ old('bio', $user->bio ?? '') }}</textarea>
                <x-input-error class="mt-1 text-xs text-rose-400" :messages="$errors->get('bio')" />
            </div>
        </div>

        <div class="flex items-center gap-4 pt-4 border-t border-white/5">
            <button type="submit" class="relative group/btn overflow-hidden bg-gradient-to-r from-rose-500 to-pink-600 hover:from-rose-600 hover:to-pink-700 text-white font-bold py-2.5 px-6 rounded-xl text-xs transition-all duration-300 shadow-lg shadow-rose-500/20 active:scale-[0.98] uppercase tracking-wider">
                <span class="relative z-10 flex items-center gap-2">
                    Lưu Thay Đổi ✨
                </span>
            </button>

            @if (session('status') === 'profile-updated')
                <p x-data="{ show: true }"
                   x-show="show"
                   x-transition:leave="transition ease-in duration-1000"
                   x-transition:leave-start="opacity-100"
                   x-transition:leave-end="opacity-0"
                   x-init="setTimeout(() => show = false, 3000)"
                   class="text-xs font-bold text-emerald-400 bg-emerald-500/10 border border-emerald-500/20 px-3 py-1.5 rounded-xl flex items-center gap-1">
                    <span>✓</span> Hệ thống đã ghi nhận tọa độ mới!
                </p>
            @endif
        </div>
    </form>

    @if ($user->avatar)
        <form id="delete-avatar-form" action="{{ route('profile.avatar.destroy') }}" method="POST" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    @endif
</section>
