{{-- Khung xem ảnh dạng polaroid dùng chung (lightbox / slider). Các hành động gọi method Livewire của component cha. --}}
@props([
    'src',
    'caption' => null,
    'index' => 0,
    'total' => 1,
    'close',
    'prev' => null,
    'next' => null,
    'download' => true,
    'z' => 'z-[100]',
])

@php $hasNav = $total > 1 && $prev && $next; @endphp

<div {{ $attributes->merge(['class' => 'fixed inset-0 ' . $z . ' flex flex-col items-center justify-center gap-4 bg-ink/90 p-4 md:p-10 backdrop-blur-sm ck-motion-safe']) }}
    role="dialog" aria-modal="true" aria-label="{{ $caption ?? __('cbf4fc35-0145-4c9d-8e68-df11716f3cec') }}"
    wire:click="{{ $close }}"
    x-data x-init="$nextTick(() => $refs.closeBtn?.focus())"
    x-on:keydown.escape.window="$wire.{{ $close }}()"
    @if($hasNav)
        x-on:keydown.arrow-left.window="$wire.{{ $prev }}()"
        x-on:keydown.arrow-right.window="$wire.{{ $next }}()"
    @endif>

    <button x-ref="closeBtn" type="button" wire:click.stop="{{ $close }}" aria-label="{{ __('4136aa67-4709-44be-9c56-cab388069bfe') }}"
        class="ck-focus absolute right-4 top-4 z-10 flex h-11 w-11 items-center justify-center rounded-full bg-white/10 text-white transition hover:bg-rose-500">
        <i class="fa-solid fa-xmark text-lg" aria-hidden="true"></i>
    </button>

    <div class="relative flex w-full max-w-5xl items-center justify-center" wire:click.stop>
        @if($hasNav)
            <button type="button" wire:click="{{ $prev }}" aria-label="{{ __('addbff58-25c8-4ab0-a8c1-c3d181a08af2') }}"
                class="ck-focus absolute left-0 md:-left-4 z-10 flex h-11 w-11 items-center justify-center rounded-full bg-white text-ink shadow-lg transition hover:bg-rose-500 hover:text-white">
                <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
            </button>
        @endif

        <figure class="relative -rotate-1 bg-white p-2 pb-12 shadow-2xl md:p-3 md:pb-14">
            <img src="{{ $src }}" alt="{{ $caption }}" class="mx-auto max-h-[68vh] w-auto max-w-full select-none object-contain">
            <figcaption class="absolute inset-x-3 bottom-2 flex items-center justify-between gap-3 md:bottom-3">
                <span class="truncate font-hand text-xl text-ink/70 md:text-2xl">{{ $caption }}</span>
                @if($total > 1)
                    <span class="shrink-0 text-xs font-bold tabular-nums text-ink/50">{{ $index + 1 }} / {{ $total }}</span>
                @endif
            </figcaption>
        </figure>

        @if($hasNav)
            <button type="button" wire:click="{{ $next }}" aria-label="{{ __('a3fa65ea-61bb-4ab4-b113-9b02315d387a') }}"
                class="ck-focus absolute right-0 md:-right-4 z-10 flex h-11 w-11 items-center justify-center rounded-full bg-white text-ink shadow-lg transition hover:bg-rose-500 hover:text-white">
                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
            </button>
        @endif
    </div>

    @if($download)
        <a href="{{ $src }}" download x-on:click.stop
            class="ck-focus inline-flex items-center gap-2 rounded-full bg-white/10 px-5 py-2.5 text-xs font-bold text-white transition hover:bg-rose-500">
            <i class="fa-solid fa-download" aria-hidden="true"></i> {{ __('74b07045-d7d4-42c6-b726-13547b86ccb3') }}
        </a>
    @endif
</div>
