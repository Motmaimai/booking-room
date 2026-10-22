<x-guest-layout>
    @php
        $field = 'block w-full border-0 border-b-2 border-dashed bg-transparent px-1 pb-1.5 pt-1 text-base text-ink placeholder:font-hand placeholder:text-xl placeholder:text-ink/30 focus:border-solid focus:border-rose-500 focus:ring-0';
        $email = old('email', $request->email);
    @endphp

    <x-auth.shell banner="/images/banner-reset-password.jpg" caption="{{ __('52327a52-0286-4eea-a010-80403ea10337') }}">
        <x-slot:aside>
            <div class="relative mt-8 flex items-start gap-6">
                <span class="ck-postmark h-24 w-24 shrink-0 rotate-3 border-emerald-500 bg-white/85 text-emerald-600">
                    <i class="fa-solid fa-key text-lg"></i>
                    <span class="mt-1.5 max-w-[4.5rem] text-[9px] leading-tight tracking-wider">{{ __('a22052c2-d038-42f9-aa48-4b935b5cc939') }}</span>
                </span>
                <p class="-rotate-1 bg-amber-100 px-5 py-4 font-hand text-2xl leading-snug text-amber-900 shadow-md">{{ __('58b05037-0e56-4f21-9210-66572f205138') }}</p>
            </div>
        </x-slot:aside>

        <div class="relative">
            <p class="font-hand text-3xl leading-none text-rose-500 -rotate-1">{{ __('15fe103d-02d8-4da6-9c14-64c4ac3951a4') }}</p>
            <h1 class="ck-heading mt-2 text-3xl">{{ __('684421fc-6729-43fe-8572-6d9f6dd65e11') }}</h1>
            <p class="mt-2 text-sm text-ink/60">{{ __('0500a570-1761-47f2-9f02-31906dfdd4d9') }}</p>

            <x-auth.recovery-steps :current="3" />

            <form method="POST" action="{{ route('password.store') }}" class="mt-7 space-y-6"
                  x-data="{ submitting: false, show: false, pw: '', pw2: '' }" x-on:submit="submitting = true">
                @csrf

                <input type="hidden" name="token" value="{{ $request->route('token') }}">

                <div>
                    <label for="email" class="font-hand text-2xl text-ink/75">{{ __('63db32e5-e508-417e-ac74-7923739e3c89') }}:</label>
                    <input id="email" type="email" name="email" value="{{ $email }}" required @if(blank($email) || $errors->has('email')) autofocus @endif
                        autocomplete="username" inputmode="email" placeholder="ban@vidu.com"
                        @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                        class="{{ $field }} {{ $errors->has('email') ? 'border-rose-400' : 'border-ink/25' }}">
                    @error('email') <p id="email-error" class="mt-1 text-xs font-semibold text-rose-600" role="alert">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password" class="font-hand text-2xl text-ink/75">{{ __('f177365f-9176-41d7-86f7-c2e584bf58c6') }}:</label>
                    <div class="relative">
                        <input id="password" :type="show ? 'text' : 'password'" type="password" name="password" required autocomplete="new-password" x-model="pw"
                            @if(filled($email) && ! $errors->has('email')) autofocus @endif
                            placeholder="{{ __('104cb306-e97b-40e4-93d9-0c28d5b0e94c') }}"
                            aria-describedby="password-hint @error('password') password-error @enderror"
                            @error('password') aria-invalid="true" @enderror
                            class="{{ $field }} pr-10 {{ $errors->has('password') ? 'border-rose-400' : 'border-ink/25' }}">
                        <button type="button" x-on:click="show = !show" :aria-pressed="show.toString()" aria-label="{{ __('6d68a98f-4fb8-4ad7-acf5-82ac5066bd96') }}"
                            class="ck-focus absolute bottom-1 right-0 flex h-8 w-8 items-center justify-center rounded-full text-ink/40 hover:text-rose-600">
                            <i class="fa-regular" :class="show ? 'fa-eye-slash' : 'fa-eye'" aria-hidden="true"></i>
                        </button>
                    </div>
                    <p id="password-hint" class="mt-1 text-[11px]" :class="pw.length >= 8 ? 'text-emerald-600' : 'text-ink/45'">
                        <i class="fa-solid" :class="pw.length >= 8 ? 'fa-circle-check' : 'fa-circle-info'" aria-hidden="true"></i> {{ __('a3d496fa-d942-4839-a72e-6648340cccd2') }}
                    </p>
                    @error('password') <p id="password-error" class="mt-1 text-xs font-semibold text-rose-600" role="alert">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="font-hand text-2xl text-ink/75">{{ __('5d1169ee-1328-4eb0-8ab7-ac077043ca59') }}:</label>
                    <input id="password_confirmation" :type="show ? 'text' : 'password'" type="password" name="password_confirmation" required autocomplete="new-password" x-model="pw2"
                        placeholder="{{ __('4743b2d5-be51-4763-8c61-5b28918c2fe9') }}"
                        aria-describedby="password-match"
                        @error('password_confirmation') aria-invalid="true" @enderror
                        class="{{ $field }} {{ $errors->has('password_confirmation') ? 'border-rose-400' : 'border-ink/25' }}">
                    <p id="password-match" class="mt-1 text-[11px]" x-show="pw2.length > 0" x-cloak aria-live="polite"
                        :class="pw2 === pw ? 'text-emerald-600' : 'text-rose-600'">
                        <span x-show="pw2 === pw"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> {{ __('1eda9f14-8449-451a-a83d-21aea04b97cb') }}</span>
                        <span x-show="pw2 !== pw"><i class="fa-solid fa-circle-xmark" aria-hidden="true"></i> {{ __('98357dda-60ce-4285-bcc0-d943bb83a89f') }}</span>
                    </p>
                    @error('password_confirmation') <p class="mt-1 text-xs font-semibold text-rose-600" role="alert">{{ $message }}</p> @enderror
                </div>

                <p class="rounded-xl bg-amber-50 px-4 py-3 text-xs text-amber-900 ring-1 ring-amber-200">
                    <i class="fa-solid fa-lightbulb mr-1 text-amber-500" aria-hidden="true"></i> {{ __('43011a80-2742-40fe-9561-97170a4c5edd') }}
                </p>

                <button type="submit" :disabled="submitting"
                    class="ck-focus flex w-full items-center justify-center gap-2 rounded-2xl bg-rose-500 py-3.5 text-sm font-bold text-white shadow-lg shadow-rose-500/25 transition hover:bg-rose-600 active:scale-[0.98] disabled:opacity-70">
                    <i class="fa-solid" :class="submitting ? 'fa-circle-notch animate-spin' : 'fa-key'" aria-hidden="true"></i>
                    {{ __('5f3a8137-441d-4b26-9bc1-f6a68432564b') }}
                </button>
            </form>

            <div class="mt-8 border-t-2 border-dashed border-ink/15 pt-6 text-center text-sm">
                <a href="{{ route('password.request') }}" class="ck-focus rounded font-bold text-rose-600 underline decoration-rose-200 underline-offset-2 hover:decoration-rose-500">{{ __('fb78de05-1967-4d1a-83b3-61f1e3f2eaf0') }}</a>
            </div>
        </div>
    </x-auth.shell>
</x-guest-layout>
