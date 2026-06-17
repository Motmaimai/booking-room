<section class="relative overflow-hidden bg-[#111827]/40 backdrop-blur-2xl border border-white/10 rounded-[32px] p-6 md:p-8 shadow-2xl">

    <div class="absolute -right-24 -bottom-24 w-64 h-64 bg-rose-500/10 rounded-full blur-3xl pointer-events-none"></div>

    <header class="mb-8 pb-6 border-b border-white/5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-xl font-black text-white tracking-tight flex items-center gap-2">
                @if($user->hasRole('hotel_owner'))
                    <span>{{ __("602bbde1-a2c7-4170-8b66-9aed374c3a82") }}</span> 🏨
                @else
                    <span>{{ __('76b0fef6-dec4-4059-87c3-ec017183dc2f') }}</span> 🗺️
                @endif
            </h2>
            <p class="mt-1 text-xs text-slate-200 font-medium">
                @if($user->hasRole('hotel_owner'))
                    {{ __('ef0b1f0f-95a9-4dcb-a9fe-29ef67101610') }}
                @else
                    {{ __('f75721d0-7576-4863-908b-d30bf8f51329') }}
                @endif
            </p>
        </div>

        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-400 text-xs font-bold uppercase tracking-wider self-start sm:self-center">
            @if($user->hasRole('hotel_owner'))
                💼 {{ __('edc34b74-63af-4816-94fd-19392f043f83') }}
            @else
                🚀 {{ __('09d45ad7-5843-472b-aab7-cd1479676a52') }}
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
                        <span>{{ __('d5287bf5-b539-49fa-ae79-7307fbbd8752') }}</span> 🖼️
                    @else
                        <span>{{ __('9702133d-73ab-4dd8-98ed-6dbcacab466c') }}</span> 🖼️
                    @endif
                </label>
                <div class="relative group/cover h-32 w-full bg-slate-800 rounded-xl border border-white/10 overflow-hidden">
                    <img id="cover-preview"
                         src="{{ $user->cover_photo ? Storage::url($user->cover_photo) : '/images/default/default-cover-photo.png' }}"
                         class="w-full h-full object-cover opacity-60 group-hover/cover:opacity-40 transition-opacity">

                    <label for="cover_photo" class="absolute inset-0 flex items-center justify-center cursor-pointer opacity-0 group-hover/cover:opacity-100 transition-opacity bg-black/40 text-white text-xs font-bold gap-2">
                        <i class="fa-solid fa-cloud-arrow-up"></i> {{ __('e365aab3-b274-4ec6-968d-c2e75784a041') }}
                    </label>
                    <input type="file" id="cover_photo" name="cover_photo" class="hidden" accept="image/*" onchange="previewImage(event, 'cover-preview')">
                </div>
                <p class="text-[10px] text-slate-400 font-medium">{{ __('9d35dded-13db-4e90-9e7d-305529ac8dfb') }}</p>
                <x-input-error class="mt-2" :messages="$errors->get('cover_photo')" />
            </div>

            <div class="space-y-2">
                <label class="text-xs font-black text-rose-400 uppercase tracking-wider flex items-center gap-1">
                    <span>{{ __('7fb6a5e8-5adb-4425-9a9a-2a02e4c7ecde') }}</span> 👤
                </label>
                <div class="flex items-center gap-4">
                    <div class="relative group/avatar w-20 h-20 bg-slate-800 rounded-xl border border-white/10 overflow-hidden shrink-0">
                        <img id="avatar-preview"
                             src="{{ $user->avatar ? Storage::url($user->avatar) : '/images/default/default-avatar.png' }}"
                             class="w-full h-full object-cover group-hover/avatar:opacity-60 transition-opacity">
                        <label for="avatar" class="absolute inset-0 flex items-center justify-center cursor-pointer opacity-0 group-hover/avatar:opacity-100 transition-opacity bg-black/40 text-[10px] font-bold text-white text-center">
                            {{ __('7e404b72-1d2c-4f8d-a864-3064d2a51839') }}
                        </label>
                        <input type="file" id="avatar" name="avatar" class="hidden" accept="image/*" onchange="previewImage(event, 'avatar-preview')">
                    </div>
                    <div class="space-y-1">
                        <p class="text-xs font-bold text-white">{{ __('e19863dd-7d66-4819-8917-659a38b05f2c') }}</p>
                        <p class="text-[10px] text-slate-400 font-medium">{{ __('ab6e9cdd-ccd9-4092-bfe1-c2320521cdfb') }}</p>
                        @if ($user->avatar)
                            <button type="button" onclick="document.getElementById('delete-avatar-form').submit();" class="text-xs font-bold text-rose-400 hover:text-rose-500 transition-colors py-2 px-3 rounded-xl hover:bg-rose-500/5">
                                {{ __('f20d3858-372f-48c4-9659-e6d9d1c37623') }}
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
                        {{ __('957b1665-c8aa-449a-9a59-158d6772a04b') }}
                    @else
                        {{ __('c23ebfd8-0eb7-4fe1-92fd-d09b1b97150c') }}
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
                <label for="phone" class="text-xs font-bold uppercase tracking-wider text-slate-300">{{ __('7cd5fb63-3d33-403c-9301-a7df5c308409') }}</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500 text-sm pointer-events-none">📞</span>
                    <input id="phone" name="phone" type="text" value="{{ old('phone', $user->phone) }}" placeholder="Nhập số điện thoại chủ nhà/phượt thủ"
                           class="block w-full pl-10 pr-4 py-2.5 bg-slate-950/60 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:ring-2 focus:ring-rose-500/50 focus:border-rose-500 transition-all">
                </div>
                <x-input-error class="mt-1 text-xs text-rose-400" :messages="$errors->get('phone')" />
            </div>

            <div class="space-y-1.5 md:col-span-2">
                <label for="email" class="text-xs font-bold uppercase tracking-wider text-slate-300">{{ __('9b574318-bd6d-4e4a-a37c-ec3f891b03ee') }}</label>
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
                        {{ __('ddd6dae2-5f07-41e2-b22d-5ae4c5f7de96') }}
                    @else
                        {{ __('bfe5b55d-334b-4ca8-a4a4-946e3862f6d2') }}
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
                    {{ __('56ee1a17-74fe-454d-af32-4401ee2b271f') }} ✨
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
                        {{ __('af990e64-86ef-483b-9c62-3cbfa824866b') }}
                    @else
                        {{ __('51e345d8-51b9-4705-9dad-c3db3bfcd7b1') }}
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
