<x-guest-layout>
    @php
        $field = 'block w-full border-0 border-b-2 border-dashed bg-transparent px-1 pb-1.5 pt-1 text-base text-ink placeholder:font-hand placeholder:text-xl placeholder:text-ink/30 focus:border-solid focus:border-rose-500 focus:ring-0';
        $sent = filled(session('status'));
        $expire = config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);
    @endphp

    <x-auth.shell banner="/images/banner-forgot-password.jpg" caption="{{ __('c315c20e-9d77-4bb8-a5ca-0096395010dc') }}">
        <x-slot:aside>
            <div class="relative mt-8 flex items-start gap-6">
                <span class="ck-postmark h-24 w-24 shrink-0 -rotate-6 border-amber-500 bg-white/85 text-amber-600">
                    <i class="fa-solid fa-compass text-lg"></i>
                    <span class="mt-1.5 max-w-[4.5rem] text-[9px] leading-tight tracking-wider">{{ __('7d785ae6-f195-41f0-906d-a2e98173787d') }}</span>
                </span>
                <p class="rotate-1 bg-amber-100 px-5 py-4 font-hand text-2xl leading-snug text-amber-900 shadow-md">{{ __('12b70f43-b062-4517-8786-833667ec5e1d') }}</p>
            </div>
        </x-slot:aside>

        <div class="relative" x-data="{
                submitting: false,
                email: '',
                init() { try { this.email = sessionStorage.getItem('ck-reset-email') || '' } catch (e) {} },
                remember(value) { try { sessionStorage.setItem('ck-reset-email', value) } catch (e) {} },
             }">
            <p class="font-hand text-3xl leading-none text-rose-500 -rotate-1">{{ __('f084ee9a-bca8-4dc3-bd83-fe35a2aa5807') }}</p>
            <h1 class="ck-heading mt-2 text-3xl">{{ __('c0a1bc1d-d654-4d2a-b45e-122d0b28d3a2') }}</h1>
            <p class="mt-2 text-sm text-ink/60">{{ __('cd61f6c6-6130-4791-a095-2f687e8c7002') }}</p>

            <x-auth.recovery-steps :current="$sent ? 2 : 1" />

            @if ($sent)
                <div class="mt-6 rounded-2xl bg-emerald-50 p-4 ring-1 ring-emerald-200" role="status">
                    <p class="flex items-center gap-2 font-display text-lg font-semibold text-emerald-800">
                        <i class="fa-solid fa-paper-plane" aria-hidden="true"></i> {{ __('7712a9f1-c7e3-49d4-a9b0-d167a70947ca') }}
                    </p>
                    <p class="mt-1 text-sm text-emerald-800/90">{{ session('status') }}</p>
                    <p class="mt-2 text-sm text-emerald-900" x-show="email" x-cloak>
                        {{ __('849dfda5-fd26-4d2f-85f6-1db16be3071b') }}: <strong class="break-all" x-text="email"></strong>
                    </p>
                    <ul class="mt-3 space-y-1 text-xs text-emerald-900/80">
                        <li><i class="fa-solid fa-magnifying-glass mr-1" aria-hidden="true"></i> {{ __('70d2bb84-16ac-4f45-94d0-751a628fbcc4') }}</li>
                        <li><i class="fa-regular fa-clock mr-1" aria-hidden="true"></i> {{ __('1b5e23fb-46a2-4db9-8528-ed3f9b83699c', ['minutes' => $expire]) }}</li>
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('password.email') }}" class="mt-7 space-y-6"
                  x-on:submit="submitting = true; remember($refs.email.value)">
                @csrf

                <div>
                    <label for="email" class="font-hand text-2xl text-ink/75">{{ __('d18a37ea-eb5c-461d-9e02-f13d61220208') }}:</label>
                    <input id="email" x-ref="email" type="email" name="email" value="{{ old('email') }}" required @unless($sent) autofocus @endunless
                        autocomplete="email" inputmode="email" placeholder="ban@vidu.com"
                        @if($sent) x-init="if (!$el.value && email) $el.value = email" @endif
                        @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                        class="{{ $field }} {{ $errors->has('email') ? 'border-rose-400' : 'border-ink/25' }}">
                    @error('email') <p id="email-error" class="mt-1 text-xs font-semibold text-rose-600" role="alert">{{ $message }}</p> @enderror
                </div>

                <button type="submit" :disabled="submitting"
                    class="ck-focus flex w-full items-center justify-center gap-2 rounded-2xl {{ $sent ? 'bg-ink hover:bg-ink/90 shadow-ink/20' : 'bg-rose-500 hover:bg-rose-600 shadow-rose-500/25' }} py-3.5 text-sm font-bold text-white shadow-lg transition active:scale-[0.98] disabled:opacity-70">
                    <i class="fa-solid" :class="submitting ? 'fa-circle-notch animate-spin' : '{{ $sent ? 'fa-rotate-right' : 'fa-paper-plane' }}'" aria-hidden="true"></i>
                    {{ $sent ? __('57c522a6-d202-4f98-b179-e82d7d3334ce') : __('35a9251f-16cd-4439-92a5-09e2908808fb') }}
                </button>
            </form>

            <div class="mt-8 flex flex-wrap items-center justify-between gap-3 border-t-2 border-dashed border-ink/15 pt-6 text-sm">
                <span class="text-ink/60">{{ __('0a744bc0-802d-48df-a427-ceaa5d1bb571') }}</span>
                <a href="{{ route('login') }}" class="ck-focus inline-flex items-center gap-2 rounded-2xl bg-white px-4 py-2.5 font-bold text-ink ring-1 ring-ink/15 transition hover:ring-rose-300">
                    <i class="fa-solid fa-arrow-left text-rose-500" aria-hidden="true"></i> {{ __('00afa747-6b8b-4f4e-8490-0c88ec481e81') }}
                </a>
            </div>
        </div>
    </x-auth.shell>
</x-guest-layout>
