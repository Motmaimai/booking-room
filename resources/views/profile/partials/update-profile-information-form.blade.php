<section class="relative overflow-hidden bg-[#111827]/40 backdrop-blur-2xl border border-white/10 rounded-[32px] p-6 md:p-8 shadow-2xl">

    <div class="absolute -right-24 -bottom-24 w-64 h-64 bg-rose-500/10 rounded-full blur-3xl pointer-events-none"></div>

    <header class="mb-8 pb-6 border-b border-white/5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-xl font-black text-white tracking-tight flex items-center gap-2">
                @if($user->hasRole('hotel_owner'))
                    <span>Hồ Sơ Đối Tác</span> 🏨
                @else
                    <span>Hồ Sơ Đường Đua</span> 🗺️
                @endif
            </h2>
            <p class="mt-1 text-xs text-slate-200 font-medium">
                @if($user->hasRole('hotel_owner'))
                    Cập nhật thông tin đại diện, định danh radar quản lý dịch vụ của bạn trên hệ thống CheckinNao.
                @else
                    Cập nhật thông tin cá nhân, định danh radar hành trình của bạn trên bản đồ CheckinNao.
                @endif
            </p>
        </div>

        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-400 text-xs font-bold uppercase tracking-wider self-start sm:self-center">
            @if($user->hasRole('hotel_owner'))
                💼 Đối Tác Khách Sạn
            @else
                🚀 Phượt Thủ Chuyên Nghiệp
            @endif
        </div>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-6" x-data="{ avatarPreview: null }">
        @csrf
        @method('patch')

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 bg-white/5 p-6 rounded-2xl border border-white/5">

            <div class="space-y-2">
                <label class="text-xs font-black text-rose-400 uppercase tracking-wider flex items-center gap-1">
                    @if($user->hasRole('hotel_owner'))
                        <span>Ảnh Bìa Doanh Nghiệp</span> 🖼️
                    @else
                        <span>Ảnh Bìa Radar</span> 🖼️
                    @endif
                </label>
                <div class="relative group/cover h-32 w-full bg-slate-800 rounded-xl border border-white/10 overflow-hidden">
                    <img id="cover-preview"
                         src="{{ $user->cover_photo ? Storage::url($user->cover_photo) : '/images/default/default-cover-photo.png' }}"
                         class="w-full h-full object-cover opacity-60 group-hover/cover:opacity-40 transition-opacity">

                    <label for="cover_photo" class="absolute inset-0 flex items-center justify-center cursor-pointer opacity-0 group-hover/cover:opacity-100 transition-opacity bg-black/40 text-white text-xs font-bold gap-2">
                        <i class="fa-solid fa-cloud-arrow-up"></i> Thay đổi Banner
                    </label>
                    <input type="file" id="cover_photo" name="cover_photo" class="hidden" accept="image/*" onchange="previewImage(event, 'cover-preview')">
                </div>
                <p class="text-[10px] text-slate-400 font-medium">Khuyến nghị tỉ lệ 3:1 hoặc landscape góc rộng.</p>
                <x-input-error class="mt-2" :messages="$errors->get('cover_photo')" />
            </div>

            <div class="space-y-2">
                <label class="text-xs font-black text-rose-400 uppercase tracking-wider flex items-center gap-1">
                    <span>Avatar Định Danh</span> 👤
                </label>
                <div class="flex items-center gap-4">
                    <div class="relative group/avatar w-20 h-20 bg-slate-800 rounded-xl border border-white/10 overflow-hidden shrink-0">
                        <img id="avatar-preview"
                             src="{{ $user->avatar ? Storage::url($user->avatar) : '/images/default/default-avatar.png' }}"
                             class="w-full h-full object-cover group-hover/avatar:opacity-60 transition-opacity">
                        <label for="avatar" class="absolute inset-0 flex items-center justify-center cursor-pointer opacity-0 group-hover/avatar:opacity-100 transition-opacity bg-black/40 text-[10px] font-bold text-white text-center">
                            Sửa
                        </label>
                        <input type="file" id="avatar" name="avatar" class="hidden" accept="image/*" onchange="previewImage(event, 'avatar-preview')">
                    </div>
                    <div class="space-y-1">
                        <p class="text-xs font-bold text-white">Ảnh đại diện nhỏ</p>
                        <p class="text-[10px] text-slate-400 font-medium">Định dạng JPG, PNG. Tối đa 2MB.</p>
                        @if ($user->avatar)
                            <button type="button" onclick="document.getElementById('delete-avatar-form').submit();" class="text-xs font-bold text-rose-400 hover:text-rose-500 transition-colors py-2 px-3 rounded-xl hover:bg-rose-500/5">
                                Gỡ ảnh
                            </button>
                        @endif
                    </div>
                </div>
                <x-input-error class="mt-2" :messages="$errors->get('avatar')" />
            </div>

        </div>

        <script>
            function previewImage(event, previewId) {
                const reader = new FileReader();
                reader.onload = function(){
                    const output = document.getElementById(previewId);
                    output.src = reader.result;
                };
                reader.readAsDataURL(event.target.files[0]);
            }
        </script>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

            <div class="space-y-1.5">
                <label for="name" class="text-xs font-bold uppercase tracking-wider text-slate-300">
                    @if($user->hasRole('hotel_owner'))
                        Tên Chủ Sở Hữu / Đại Diện
                    @else
                        Tên Định Danh / Biệt Danh
                    @endif
                </label>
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
            </div>

            <div class="space-y-1.5 md:col-span-2">
                <label for="bio" class="text-xs font-bold uppercase tracking-wider text-slate-300">
                    @if($user->hasRole('hotel_owner'))
                        Slogan Dịch Vụ / Giới Thiệu
                    @else
                        Tiểu sử phượt thủ / Châm ngôn
                    @endif
                </label>
                <textarea id="bio" name="bio" rows="3"
                          placeholder="{{ $user->hasRole('hotel_owner') ? 'Mô tả ngắn gọn về chuỗi khách sạn, homestay hoặc phong cách dịch vụ lưu trú của bạn...' : 'Chia sẻ châm ngôn du lịch của bạn hoặc các cột mốc cung đường bạn đã chinh phục...' }}"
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
                    <span>✓</span>
                    @if($user->hasRole('hotel_owner'))
                        Hệ thống đã cập nhật thông tin đối tác!
                    @else
                        Hệ thống đã ghi nhận tọa độ mới!
                    @endif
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
