<x-guest-layout>
    <div class="mb-8 text-center">
        <h2 class="text-2xl font-bold text-gray-900">{{ __('Chào mừng trở lại') }}</h2>
        <p class="text-gray-500">{{ __('Đăng nhập để quản lý chỗ nghỉ của bạn') }}</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div class="space-y-5">
            <div>
                <x-input-label for="email" :value="__('Email đăng nhập')" />
                <x-text-input id="email"
                               class="block mt-1 w-full"
                               type="email"
                               name="email"
                               :value="old('email')"
                               required
                               autofocus
                               placeholder="name@example.com"
                               autocomplete="username" />
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <x-input-label for="password" :value="__('Mật khẩu')" />
                    @if (Route::has('password.request'))
                        <a class="text-xs font-semibold text-rose-500 hover:text-rose-600 transition-colors" href="{{ route('password.request') }}">
                            {{ __('Quên mật khẩu?') }}
                        </a>
                    @endif
                </div>
                <x-text-input id="password"
                               class="block mt-1 w-full"
                               type="password"
                               name="password"
                               required
                               placeholder="••••••••"
                               autocomplete="current-password" />
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>
        </div>

        <div class="block mt-4">
            <label for="remember_me" class="inline-flex items-center cursor-pointer">
                <input id="remember_me" type="checkbox" class="rounded border-gray-300 text-rose-500 shadow-sm focus:ring-rose-500 w-4 h-4" name="remember">
                <span class="ms-2 text-sm text-gray-600">{{ __('Ghi nhớ đăng nhập') }}</span>
            </label>
        </div>

        <div class="flex flex-col gap-4 items-center justify-center mt-8">
            <x-primary-button class="w-full justify-center !bg-rose-500 hover:!bg-rose-600 py-3 text-lg font-bold shadow-lg shadow-rose-100 transition-all active:scale-[0.98]">
                {{ __('Đăng nhập') }}
            </x-primary-button>

            <div class="relative w-full flex items-center py-2">
                <div class="flex-grow border-t border-gray-200"></div>
                <span class="flex-shrink mx-4 text-gray-400 text-xs uppercase tracking-widest">Hoặc</span>
                <div class="flex-grow border-t border-gray-200"></div>
            </div>

            <p class="text-sm text-gray-600">
                {{ __('Chưa là đối tác?') }}
                <a class="font-bold text-rose-500 hover:text-rose-600 underline-offset-4 hover:underline" href="{{ route('register') }}">
                    {{ __('Đăng ký ngay') }}
                </a>
            </p>
        </div>
    </form>
</x-guest-layout>
