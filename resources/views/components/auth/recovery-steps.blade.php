{{--
    Lộ trình 3 chặng lấy lại mật khẩu (nhập email → mở hộp thư → đặt mật khẩu mới).
    Props: current (1-3) — chặng đang đứng.
--}}
@props(['current' => 1])

@php
    $stops = [
        ['fa-envelope-open-text', '9c608d2d-1b0c-468e-ae99-1839c5627609'],
        ['fa-inbox', 'f4b38138-9e4a-4fa2-8f7f-8a4e5d74bb57'],
        ['fa-key', '715e8c64-f5ed-4e39-8620-2c8db40e7ddf'],
    ];
@endphp

<ol class="mt-6 flex items-start" aria-label="{{ __('416590ea-b07c-4f8e-b7f0-be2ae26f2db0') }}">
    @foreach($stops as $i => [$icon, $label])
        @php $n = $i + 1; $done = $n < $current; $now = $n === $current; @endphp
        <li class="relative flex flex-1 flex-col items-center text-center" @if($now) aria-current="step" @endif>
            @if($i > 0)
                <span class="absolute right-1/2 top-4 h-0 w-full -translate-y-1/2 border-t-2 border-dashed {{ $n <= $current ? 'border-rose-400' : 'border-ink/20' }}" aria-hidden="true"></span>
            @endif
            <span class="relative flex h-8 w-8 items-center justify-center rounded-full text-xs ring-2
                {{ $now ? 'bg-rose-500 text-white ring-rose-500 shadow-md shadow-rose-500/30' : ($done ? 'bg-emerald-500 text-white ring-emerald-500' : 'bg-white text-ink/40 ring-ink/15') }}" aria-hidden="true">
                <i class="fa-solid {{ $done ? 'fa-check' : $icon }}"></i>
            </span>
            <span class="mt-1.5 text-[11px] font-bold leading-tight {{ $now ? 'text-rose-600' : 'text-ink/50' }}">
                <span class="sr-only">{{ $n }}. </span>{{ __($label) }}
            </span>
        </li>
    @endforeach
</ol>
