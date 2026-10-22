<x-guest-layout>
    @php
        $field = 'block w-full border-0 border-b-2 border-dashed bg-transparent px-1 pb-1.5 pt-1 text-base text-ink placeholder:font-hand placeholder:text-xl placeholder:text-ink/30 focus:border-solid focus:border-rose-500 focus:ring-0';
    @endphp

    <x-auth.shell banner="/images/banner-login.jpg" caption="{{ __('3a557d5f-2b56-44d9-8369-a5bf8d5cf377') }}">
        <x-slot:aside>
            <div class="relative mt-8 grid grid-cols-3 gap-4">
                @foreach([
                    ['fa-camera-retro', '64a3cacb-25aa-4de5-ba4e-694cd8bde9ad', 'border-rose-400 text-rose-500 -rotate-6'],
                    ['fa-route', '1a642bb2-44f6-4be1-a0ca-f34a23188c9a', 'border-stamp-teal text-stamp-teal rotate-3'],
                    ['fa-bed', '404908b8-6d5e-49ae-8c94-e55f7de4a94c', 'border-amber-500 text-amber-600 -rotate-2'],
                ] as [$icon, $label, $tone])
                    <span class="ck-postmark mx-auto h-24 w-24 bg-white/85 {{ $tone }}">
                        <i class="fa-solid {{ $icon }} text-lg"></i>
                        <span class="mt-1.5 max-w-[4.5rem] text-[9px] leading-tight tracking-wider">{{ __($label) }}</span>
                    </span>
                @endforeach
            </div>
            <p class="relative mx-auto mt-8 max-w-md rotate-1 bg-amber-100 px-5 py-4 font-hand text-2xl leading-snug text-amber-900 shadow-md">{{ __('4fa9a76a-b443-431d-b145-82219b2f5f60') }}</p>
        </x-slot:aside>

        <div class="relative">
            <p class="font-hand text-3xl leading-none text-rose-500 -rotate-1">{{ __('ac1086b5-1d68-4d06-a80f-2920ec7b126f') }}</p>
            <h1 class="ck-heading mt-2 text-3xl">{{ __('37a126ea-e5df-4c07-9d10-b589712e9648') }}</h1>
            <p class="mt-2 text-sm text-ink/60">{{ __('6260b6bb-bc20-47cd-88c1-9d6981eed604') }}</p>

            @if (session('status'))
                <p class="mt-5 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700 ring-1 ring-emerald-200" role="status">{{ session('status') }}</p>
            @endif
            @php $otherErrors = collect($errors->getMessages())->except(['email', 'password'])->flatten(); @endphp
            @if ($otherErrors->isNotEmpty())
                <p class="mt-5 flex items-start gap-2 rounded-xl bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700 ring-1 ring-rose-200" role="alert">
                    <i class="fa-solid fa-circle-exclamation mt-0.5" aria-hidden="true"></i> {{ $otherErrors->first() }}
                </p>
            @endif

            <form method="POST" action="{{ route('login') }}" class="mt-7 space-y-6" x-data="{ submitting: false, show: false }" x-on:submit="submitting = true">
                @csrf

                <div>
                    <label for="email" class="font-hand text-2xl text-ink/75">{{ __('bc56693f-e97f-4fe1-89b5-05df4364e774') }}:</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" inputmode="email"
                        placeholder="ban@vidu.com"
                        @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                        class="{{ $field }} {{ $errors->has('email') ? 'border-rose-400' : 'border-ink/25' }}">
                    @error('email') <p id="email-error" class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <div class="flex items-end justify-between gap-3">
                        <label for="password" class="font-hand text-2xl text-ink/75">{{ __('cbfce036-0db7-4eae-8e8f-a4a9649afba4') }}:</label>
                        @if (Route::has('password.request'))
                            <a href="{{ route('password.request') }}" class="ck-focus mb-1 rounded text-xs font-bold text-rose-600 underline decoration-rose-200 underline-offset-2 hover:decoration-rose-500">{{ __('fa8eff30-d160-410d-981f-e5e17c39c80a') }}</a>
                        @endif
                    </div>
                    <div class="relative">
                        <input id="password" :type="show ? 'text' : 'password'" type="password" name="password" required autocomplete="current-password"
                            placeholder="••••••••"
                            @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                            class="{{ $field }} pr-10 {{ $errors->has('password') ? 'border-rose-400' : 'border-ink/25' }}">
                        <button type="button" x-on:click="show = !show" :aria-pressed="show.toString()" aria-label="{{ __('6d68a98f-4fb8-4ad7-acf5-82ac5066bd96') }}"
                            class="ck-focus absolute bottom-1 right-0 flex h-8 w-8 items-center justify-center rounded-full text-ink/40 hover:text-rose-600">
                            <i class="fa-regular" :class="show ? 'fa-eye-slash' : 'fa-eye'" aria-hidden="true"></i>
                        </button>
                    </div>
                    @error('password') <p id="password-error" class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                </div>

                <label for="remember_me" class="inline-flex cursor-pointer select-none items-center gap-2.5">
                    <input id="remember_me" type="checkbox" name="remember" class="h-5 w-5 cursor-pointer rounded-md border-2 border-ink/30 text-rose-500 focus:ring-rose-500 focus:ring-offset-0">
                    <span class="font-hand text-xl text-ink/70">{{ __('becfb09e-c0f3-465b-bcda-b7dc81c918e5') }}</span>
                </label>

                <button type="submit" :disabled="submitting"
                    class="ck-focus flex w-full items-center justify-center gap-2 rounded-2xl bg-rose-500 py-3.5 text-sm font-bold text-white shadow-lg shadow-rose-500/25 transition hover:bg-rose-600 active:scale-[0.98] disabled:opacity-70">
                    <i class="fa-solid" :class="submitting ? 'fa-circle-notch animate-spin' : 'fa-person-walking-luggage'" aria-hidden="true"></i>
                    {{ __('74413b35-a090-41b0-914d-e62c4ce927d4') }}
                </button>
            </form>

            <div class="mt-8 border-t-2 border-dashed border-ink/15 pt-6">
                <p class="text-sm text-ink/60">{{ __('fcd0a5f2-d0e0-4e97-a6f5-2294ebd2bb73') }}</p>
                <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2">
                    <a href="{{ route('register') }}" class="ck-focus inline-flex items-center justify-center gap-2 rounded-2xl bg-ink px-4 py-3 text-sm font-bold text-white transition hover:bg-ink/90">
                        <i class="fa-solid fa-camera-retro text-rose-300" aria-hidden="true"></i> {{ __('3e2be24b-7e6c-4066-99fa-65d94a6f1fa4') }}
                    </a>
                    <a href="{{ route('register', ['role' => 'hotel_owner']) }}" class="ck-focus inline-flex items-center justify-center gap-2 rounded-2xl bg-white px-4 py-3 text-sm font-bold text-ink ring-1 ring-ink/15 transition hover:ring-rose-300">
                        <i class="fa-solid fa-hotel text-amber-500" aria-hidden="true"></i> {{ __('ae6f0cd3-f6c6-4718-8d1c-388072226465') }}
                    </a>
                </div>
            </div>
        </div>
    </x-auth.shell>
</x-guest-layout>
