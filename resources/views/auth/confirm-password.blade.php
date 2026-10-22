<x-guest-layout>
    @php
        $field = 'block w-full border-0 border-b-2 border-dashed bg-transparent px-1 pb-1.5 pt-1 text-base text-ink placeholder:font-hand placeholder:text-xl placeholder:text-ink/30 focus:border-solid focus:border-rose-500 focus:ring-0';
        $user = auth()->user();
    @endphp

    <x-auth.shell banner="/images/banner-confirm-password.jpg" caption="{{ __('20c23396-66f8-421b-b762-61e0c7819d22') }}">
        <x-slot:aside>
            <div class="relative mt-8 flex items-start gap-6">
                <span class="ck-postmark h-24 w-24 shrink-0 -rotate-3 border-rose-400 bg-white/85 text-rose-500">
                    <i class="fa-solid fa-shield-halved text-lg"></i>
                    <span class="mt-1.5 max-w-[4.5rem] text-[9px] leading-tight tracking-wider">{{ __('cc8e4ff4-933d-46ef-ae8b-83105f3a2cff') }}</span>
                </span>
                <p class="rotate-1 bg-amber-100 px-5 py-4 font-hand text-2xl leading-snug text-amber-900 shadow-md">{{ __('0d5de2b3-d853-4180-abc2-a1b46de63c16') }}</p>
            </div>
        </x-slot:aside>

        <div class="relative">
            <p class="font-hand text-3xl leading-none text-rose-500 -rotate-1">{{ __('adebe101-d306-4145-833b-8d79e8f0ac08') }}</p>
            <h1 class="ck-heading mt-2 text-3xl">{{ __('04283bcc-e6f9-4cd7-9cee-70e430814b51') }}</h1>
            <p class="mt-2 text-sm text-ink/60">{{ __('c05b0373-ffa2-479f-b189-48cfbe8b8f10') }}</p>

            @if($user)
                {{-- Thẻ "hộ chiếu" của tài khoản đang đăng nhập --}}
                <div class="mt-6 flex items-center gap-3 rounded-2xl bg-white p-3 shadow-[0_10px_24px_-14px_rgba(20,33,61,0.45)] ring-1 ring-ink/10">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-ink font-display text-lg font-semibold text-white" aria-hidden="true">
                        {{ mb_strtoupper(mb_substr($user->name ?? $user->email, 0, 1)) }}
                    </span>
                    <div class="min-w-0">
                        <p class="ck-eyebrow">{{ __('91e440b7-8a43-430b-9a83-88d9a6bc3582') }}</p>
                        <p class="truncate text-sm font-bold text-ink">{{ $user->name }}</p>
                        <p class="truncate text-xs text-ink/55">{{ $user->email }}</p>
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('password.confirm') }}" class="mt-7 space-y-6" x-data="{ submitting: false, show: false }" x-on:submit="submitting = true">
                @csrf

                <div>
                    <label for="password" class="font-hand text-2xl text-ink/75">{{ __('9dcacce3-cb21-4558-a283-013f14603be7') }}:</label>
                    <div class="relative">
                        <input id="password" :type="show ? 'text' : 'password'" type="password" name="password" required autofocus autocomplete="current-password"
                            placeholder="••••••••"
                            @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                            class="{{ $field }} pr-10 {{ $errors->has('password') ? 'border-rose-400' : 'border-ink/25' }}">
                        <button type="button" x-on:click="show = !show" :aria-pressed="show.toString()" aria-label="{{ __('6d68a98f-4fb8-4ad7-acf5-82ac5066bd96') }}"
                            class="ck-focus absolute bottom-1 right-0 flex h-8 w-8 items-center justify-center rounded-full text-ink/40 hover:text-rose-600">
                            <i class="fa-regular" :class="show ? 'fa-eye-slash' : 'fa-eye'" aria-hidden="true"></i>
                        </button>
                    </div>
                    @error('password') <p id="password-error" class="mt-1 text-xs font-semibold text-rose-600" role="alert">{{ $message }}</p> @enderror
                </div>

                <button type="submit" :disabled="submitting"
                    class="ck-focus flex w-full items-center justify-center gap-2 rounded-2xl bg-rose-500 py-3.5 text-sm font-bold text-white shadow-lg shadow-rose-500/25 transition hover:bg-rose-600 active:scale-[0.98] disabled:opacity-70">
                    <i class="fa-solid" :class="submitting ? 'fa-circle-notch animate-spin' : 'fa-unlock-keyhole'" aria-hidden="true"></i>
                    {{ __('2a9dc74b-fa89-4682-a480-c95e4653ae7d') }}
                </button>
            </form>

            <div class="mt-8 border-t-2 border-dashed border-ink/15 pt-6 text-center text-sm">
                <a href="{{ url('/') }}" class="ck-focus inline-flex items-center gap-2 rounded font-bold text-ink/60 hover:text-rose-600">
                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> {{ __('bf48afdb-dd34-46f8-8a9e-7126eb4779ea') }}
                </a>
            </div>
        </div>
    </x-auth.shell>
</x-guest-layout>
