<x-guest-layout>
    @php
        $userEmail = auth()->user()?->email;
        $domain = strtolower(\Illuminate\Support\Str::after((string) $userEmail, '@'));
        $inbox = match (true) {
            in_array($domain, ['gmail.com', 'googlemail.com']) => ['Gmail', 'https://mail.google.com/'],
            in_array($domain, ['outlook.com', 'hotmail.com', 'live.com', 'msn.com']) => ['Outlook', 'https://outlook.live.com/mail/'],
            str_starts_with($domain, 'yahoo.') => ['Yahoo Mail', 'https://mail.yahoo.com/'],
            in_array($domain, ['icloud.com', 'me.com']) => ['iCloud Mail', 'https://www.icloud.com/mail'],
            default => null,
        };
        $resent = session('status') == 'verification-link-sent';
    @endphp

    <x-auth.shell banner="/images/banner-verify-email.jpg" caption="{{ __('0820b9df-94e3-40e3-921d-95c575974865') }}">
        <x-slot:aside>
            <div class="relative mt-8 flex items-start gap-6">
                <span class="ck-postmark h-24 w-24 shrink-0 -rotate-6 border-stamp-teal bg-white/85 text-stamp-teal">
                    <i class="fa-solid fa-envelope-circle-check text-lg"></i>
                    <span class="mt-1.5 max-w-[4.5rem] text-[9px] leading-tight tracking-wider">{{ __('004f3f89-4a6c-4e75-82f5-132c5e16bd34') }}</span>
                </span>
                <p class="rotate-1 bg-amber-100 px-5 py-4 font-hand text-2xl leading-snug text-amber-900 shadow-md">{{ __('eb5cd014-cac7-4be9-b676-fb09743470c6') }}</p>
            </div>
        </x-slot:aside>

        <div class="relative">
            <p class="font-hand text-3xl leading-none text-rose-500 -rotate-1">{{ __('004f3f89-4a6c-4e75-82f5-132c5e16bd34') }}</p>
            <h1 class="ck-heading mt-2 text-3xl">{{ __('f43af08c-c871-477c-a859-65315f870d9c') }}</h1>
            <p class="mt-2 text-sm text-ink/60">{{ __('1ac4bad4-cd00-4151-9166-10ed9879e359') }}</p>

            @if ($resent)
                <p class="mt-5 flex items-start gap-2 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700 ring-1 ring-emerald-200" role="status">
                    <i class="fa-solid fa-paper-plane mt-0.5" aria-hidden="true"></i> {{ __('e0fc0f59-3ee5-405f-a223-97fa32baf8c4') }}
                </p>
            @elseif (session('success'))
                <p class="mt-5 flex items-start gap-2 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700 ring-1 ring-emerald-200" role="status">
                    <i class="fa-solid fa-circle-check mt-0.5" aria-hidden="true"></i> {{ session('success') }}
                </p>
            @endif

            {{-- Bưu thiếp gửi tới email người dùng --}}
            <div class="relative mt-6 rounded-2xl bg-white p-4 shadow-[0_10px_24px_-14px_rgba(20,33,61,0.45)] ring-1 ring-ink/10">
                <span class="absolute right-3 top-3 flex h-12 w-10 rotate-6 items-center justify-center rounded-sm border-2 border-dashed border-rose-300 bg-rose-50 text-rose-500" aria-hidden="true">
                    <i class="fa-solid fa-location-dot"></i>
                </span>
                <p class="ck-eyebrow">{{ __('e1b560ca-4ec4-4ca9-95c0-c928fa735e2f') }}</p>
                @if($userEmail)
                    <p class="mt-1 break-all pr-12 font-hand text-2xl leading-tight text-ink">{{ $userEmail }}</p>
                @endif
                <p class="mt-3 border-t border-dashed border-ink/15 pt-3 text-sm leading-relaxed text-ink/70">{{ __('4947593d-1fb9-46b9-b1e3-dd9e5c527db0') }}</p>
            </div>

            @if($inbox)
                <a href="{{ $inbox[1] }}" target="_blank" rel="noopener noreferrer"
                   class="ck-focus mt-5 flex w-full items-center justify-center gap-2 rounded-2xl bg-rose-500 py-3.5 text-sm font-bold text-white shadow-lg shadow-rose-500/25 transition hover:bg-rose-600 active:scale-[0.98]">
                    <i class="fa-solid fa-envelope-open-text" aria-hidden="true"></i> {{ __('fe795b3e-8c4e-43da-9410-7a441ae2738b', ['name' => $inbox[0]]) }}
                    <i class="fa-solid fa-arrow-up-right-from-square text-xs opacity-80" aria-hidden="true"></i>
                </a>
            @endif

            <ul class="mt-5 space-y-1.5 text-xs text-ink/60">
                <li><i class="fa-solid fa-magnifying-glass mr-1 text-ink/40" aria-hidden="true"></i> {{ __('70d2bb84-16ac-4f45-94d0-751a628fbcc4') }}</li>
                <li><i class="fa-solid fa-user-pen mr-1 text-ink/40" aria-hidden="true"></i> {{ __('396008c2-aba0-4f90-83e8-3270af27080d') }}</li>
            </ul>

            <div class="mt-6 grid grid-cols-1 gap-2 border-t-2 border-dashed border-ink/15 pt-6 sm:grid-cols-2">
                <form method="POST" action="{{ route('verification.send') }}" x-data="{ submitting: false }" x-on:submit="submitting = true">
                    @csrf
                    <button type="submit" :disabled="submitting"
                        class="ck-focus flex w-full items-center justify-center gap-2 rounded-2xl {{ $inbox ? 'bg-white text-ink ring-1 ring-ink/15 hover:ring-rose-300' : 'bg-rose-500 text-white shadow-lg shadow-rose-500/25 hover:bg-rose-600' }} px-4 py-3 text-sm font-bold transition active:scale-[0.98] disabled:opacity-70">
                        <i class="fa-solid" :class="submitting ? 'fa-circle-notch animate-spin' : 'fa-rotate-right'" aria-hidden="true"></i>
                        {{ __('9f1ebb9c-e770-4458-98ec-486a8ead41e5') }}
                    </button>
                </form>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="ck-focus flex w-full items-center justify-center gap-2 rounded-2xl px-4 py-3 text-sm font-bold text-ink/60 transition hover:bg-ink/5 hover:text-rose-600">
                        <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i> {{ __('14bc2f37-8599-41de-8448-f92c44ce1b86') }}
                    </button>
                </form>
            </div>
        </div>
    </x-auth.shell>
</x-guest-layout>
