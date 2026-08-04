<a href="{{ route('place.detail', $item['slug']) }}" class="block relative rounded-xl overflow-hidden group/card border border-white/10 aspect-[3/4] shadow-2xl transition-all duration-300 hover:border-rose-500/30">
    <img src="{{ asset('storage/'.$item['image']) }}" class="w-full h-full object-cover transition-transform duration-700 group-hover/card:scale-105" alt="{{ $item['title'] }}">

    <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/40 to-transparent flex flex-col justify-end p-3">
        <span class="text-[9px] uppercase font-bold tracking-wider px-2 py-0.5 rounded bg-slate-950/60 border border-white/10 text-rose-400 w-max mb-1">
            🔥 TOP {{ $item['rank'] }} (❤️ {{ $item['likes_count'] }})
        </span>
        <h4 class="text-xs font-bold text-white truncate drop-shadow">{{ $item['title'] }}</h4>
        @if($item['province'] || $item['category'])
            <div class="flex items-center gap-2 text-[10px] text-slate-300 truncate">
                <span class="truncate flex items-center gap-0.5">
                    <i class="fa-solid fa-tag text-rose-500"></i> {{ $item['category'] }}
                </span>
                <span class="text-slate-500">•</span>
                <span class="truncate flex items-center gap-0.5">
                    <i class="fa-solid fa-location-dot text-rose-500"></i> {{ $item['province'] }}
                </span>
            </div>
        @endif
    </div>
</a>
