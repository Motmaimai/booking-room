@php
    $tilt = ['-rotate-2', 'rotate-1', '-rotate-1', 'rotate-2'][$item['rank'] % 4];
    $isClone = $isClone ?? false;
@endphp
<a href="{{ route('place.detail', $item['slug']) }}"
   @if($isClone) aria-hidden="true" tabindex="-1" @endif
   class="ck-polaroid ck-tape ck-focus block {{ $tilt }} transition-transform duration-300 hover:rotate-0 hover:scale-[1.03]">
    <div class="relative aspect-[4/5] overflow-hidden bg-paper-200">
        @if($item['image'])
            <x-common.responsive-image :path="$item['image']" sizes="(min-width: 768px) 240px, 45vw"
                 class="w-full h-full object-cover" alt="{{ $isClone ? '' : $item['title'] }}" />
        @else
            <div class="flex h-full w-full items-center justify-center text-ink/30">
                <i class="fa-solid fa-mountain-sun text-3xl" aria-hidden="true"></i>
            </div>
        @endif

        <span class="absolute left-2 top-2 rounded-md bg-ink/80 px-1.5 py-0.5 text-[10px] font-bold text-white backdrop-blur-sm">
            #{{ $item['rank'] }}
        </span>
        <span class="absolute right-2 top-2 inline-flex items-center gap-1 rounded-md bg-white/90 px-1.5 py-0.5 text-[10px] font-bold text-rose-500">
            <i class="fa-solid fa-heart" aria-hidden="true"></i> {{ number_format($item['likes_count']) }}
        </span>
    </div>

    <div class="absolute inset-x-2 bottom-1.5 text-center">
        <h3 class="font-hand text-lg leading-tight text-ink truncate">{{ $item['title'] }}</h3>
        @if($item['province'])
            <p class="-mt-0.5 text-[9px] font-bold uppercase tracking-[0.15em] text-ink/40 truncate">
                <i class="fa-solid fa-location-dot text-rose-400" aria-hidden="true"></i> {{ $item['province'] }}
            </p>
        @endif
    </div>
</a>
