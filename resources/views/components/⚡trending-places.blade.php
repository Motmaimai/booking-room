<?php

use Livewire\Component;
use App\Models\Place;
use Illuminate\Support\Collection;

new class extends Component {
    public function with(): array
    {
        return [
            'trendingPlaces' => Place::with('category.translations')
                ->where('is_published', true)
                ->withCount('likes')
                ->with(['user', 'primaryImage'])
                ->orderByDesc('likes_count')
                ->take(10)
                ->get(),
        ];
    }
}; ?>

<section aria-labelledby="home-collection-title" class="max-w-7xl mx-auto px-4 md:px-6 lg:px-8 py-14 md:py-20 text-ink">
    <div class="mb-14 md:mb-20" x-data="{
        scrollNext() { $refs.slider.scrollBy({ left: 400, behavior: 'smooth' }) },
        scrollPrev() { $refs.slider.scrollBy({ left: -400, behavior: 'smooth' }) }
    }">
        <div class="mb-6 md:mb-10 flex items-end justify-between gap-4">
            <div class="space-y-2">
                <span class="ck-eyebrow">04 — {{ __('b6afcca1-9a8d-45fb-9ad5-fcf1d15eb1d8') }}</span>
                <h2 id="home-collection-title" class="ck-heading text-2xl md:text-4xl">{{ __('7cb410f5-3cec-4701-bd59-b29c616f1827') }}</h2>
            </div>
            <div class="flex shrink-0 gap-2">
                <button type="button" @click="scrollPrev" aria-label="{{ __('827fa633-821e-48c8-8200-bd9b923e692e') }}"
                        class="ck-focus flex h-10 w-10 items-center justify-center rounded-full border border-ink/15 text-ink transition hover:border-ink hover:bg-ink hover:text-white active:scale-95">
                    <i class="fa-solid fa-arrow-left text-sm" aria-hidden="true"></i>
                </button>
                <button type="button" @click="scrollNext" aria-label="{{ __('e14d8f49-3a59-44bd-9b6a-85653c99f2f4') }}"
                        class="ck-focus flex h-10 w-10 items-center justify-center rounded-full border border-ink/15 text-ink transition hover:border-ink hover:bg-ink hover:text-white active:scale-95">
                    <i class="fa-solid fa-arrow-right text-sm" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 md:h-[560px]">
            <div class="md:col-span-3 overflow-hidden relative">
                <div x-ref="slider"
                    class="no-scrollbar flex gap-4 overflow-x-auto snap-x snap-mandatory h-[380px] md:h-full pb-1"
                    style="scrollbar-width: none; -ms-overflow-style: none;">

                    @forelse($trendingPlaces as $index => $place)
                        <a href="{{ route('place.detail',['slug' => $place->slug]) }}"
                           class="ck-focus {{ $index % 2 == 0 ? 'min-w-[82%] md:min-w-[62%]' : 'min-w-[70%] md:min-w-[34%]' }} snap-start rounded-[1.75rem] overflow-hidden relative group bg-paper-200">
                            @if($place->primaryImage)
                                <x-common.responsive-image :path="$place->primaryImage->image" sizes="(min-width: 768px) 60vw, 82vw"
                                     class="absolute inset-0 w-full h-full object-cover transition-transform duration-700 group-hover:scale-105" alt="{{ $place->title }}" />
                            @else
                                <div class="absolute inset-0 bg-gradient-to-br from-rose-400 to-stamp-gold opacity-80"></div>
                            @endif

                            <div class="absolute inset-0 bg-gradient-to-t from-ink/90 via-ink/20 to-transparent"></div>

                            <span class="absolute left-5 top-5 font-display text-5xl md:text-6xl font-semibold text-white/90 drop-shadow">
                                {{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}
                            </span>

                            <div class="absolute bottom-0 inset-x-0 p-5 md:p-7 text-white">
                                @if($index === 0)
                                    <span class="mb-2 inline-block rounded-full bg-rose-500 px-3 py-1 text-[11px] font-bold">🔥 {{ __('3db4bdfe-294e-409a-ac31-3e0d9bd927fe') }}</span>
                                @endif

                                <h3 class="font-display {{ $index % 2 == 0 ? 'text-2xl md:text-3xl' : 'text-lg md:text-xl' }} font-semibold leading-tight line-clamp-2">
                                    {{ $place->title }}
                                </h3>

                                <p class="mt-1.5 text-xs md:text-sm text-white/70">
                                    {{ __('35c0aded-5aed-4e40-bcef-950ccb4f19cc') }} {{ $place->user->name ?? 'Người dùng' }} • {{ $place->created_at->diffForHumans() }}
                                </p>

                                <div class="mt-3 flex flex-wrap items-center gap-2 text-xs">
                                    <span class="inline-flex items-center gap-1 rounded-full bg-white/15 px-2.5 py-1 backdrop-blur-sm">
                                        <i class="fa-solid fa-heart text-rose-400" aria-hidden="true"></i> {{ number_format($place->likes_count) }}
                                    </span>
                                    @if ($place->province)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-white/15 px-2.5 py-1 backdrop-blur-sm">
                                            <i class="fa-solid fa-location-dot" aria-hidden="true"></i> {{ $place->province->name }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </a>
                    @empty
                        <div class="flex w-full flex-col items-center justify-center gap-2 rounded-[1.75rem] border-2 border-dashed border-paper-300 text-center text-ink/50">
                            <i class="fa-regular fa-images text-3xl" aria-hidden="true"></i>
                            <p class="text-sm">{{ __('0153275f-e562-463a-bf4e-98a320e08610') }}</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="md:col-span-1 grid grid-cols-2 md:grid-cols-1 md:grid-rows-2 gap-4">
                <a href="{{ route('place.index') }}" class="ck-focus ck-paper group flex flex-col items-center justify-center rounded-[1.75rem] p-4 md:p-6 text-center ring-1 ring-ink/5 transition hover:ring-rose-300">
                    <span class="ck-postmark mb-3 h-16 w-16 md:h-20 md:w-20 border-rose-400 text-rose-500 transition-transform group-hover:rotate-0">
                        <span class="font-display text-xl md:text-2xl normal-case">50+</span>
                    </span>
                    <span class="text-xs md:text-base font-bold text-ink line-clamp-2">{{ __('e4ae076d-287e-400b-bd5a-10407edaf499') }}</span>
                    <span class="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-rose-500">Xem list <i class="fa-solid fa-arrow-right text-[10px] transition-transform group-hover:translate-x-1" aria-hidden="true"></i></span>
                </a>

                <a href="{{ route('user.dashboard') }}" class="ck-focus group flex flex-col items-center justify-center rounded-[1.75rem] bg-ink p-4 md:p-6 text-center text-white transition hover:bg-ink-700">
                    <span class="mb-3 flex h-12 w-12 md:h-16 md:w-16 items-center justify-center rounded-2xl bg-stamp-gold text-ink text-xl md:text-2xl transition-transform group-hover:rotate-12">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i>
                    </span>
                    <span class="text-xs md:text-base font-bold leading-tight line-clamp-2">{{ __('6740a27b-5393-44a7-8d2a-89468672cbe5') }}</span>
                    <span class="mt-1 font-hand text-base md:text-lg text-stamp-gold">{{ __('d06df3d2-af79-4502-908d-f43904d58893') }} 🎁</span>
                </a>
            </div>
        </div>
    </div>

    {{-- Hai tấm vé mời --}}
    <div class="grid md:grid-cols-2 gap-6">
        @foreach([
            ['title' => '5b9d4cfc-c117-4c0f-8e6b-e420546c8c68', 'desc' => 'e8472d66-cf57-4961-97ce-3666e43c07e7', 'cta' => '56c2fc32-531f-4e5e-a536-983c1402fcd0', 'icon' => 'fa-hotel', 'bg' => 'bg-rose-500', 'btn' => 'bg-white text-rose-600 hover:bg-paper-50', 'code' => 'HOST'],
            ['title' => '8c844284-af58-4dca-9152-0214e8585b04', 'desc' => '28bd1410-a2ad-4f03-b05a-6c76c0a9d139', 'cta' => '141c84fe-5ac1-4583-9f40-5fecbc876c13', 'icon' => 'fa-camera-retro', 'bg' => 'bg-ink', 'btn' => 'bg-stamp-gold text-ink hover:brightness-110', 'code' => 'XPLR'],
        ] as $pass)
            <div class="drop-shadow-[0_18px_30px_rgba(20,33,61,0.18)]">
                <div class="ck-ticket flex h-full overflow-hidden rounded-[1.75rem] {{ $pass['bg'] }} text-white" style="--ck-notch: 50%">
                    <div class="flex flex-1 flex-col justify-between gap-6 p-6 md:p-9">
                        <div>
                            <h3 class="font-display text-2xl md:text-3xl font-semibold">{{ __($pass['title']) }}</h3>
                            <p class="mt-2 text-sm md:text-base text-white/75">{{ __($pass['desc']) }}</p>
                        </div>
                        <a href="{{ route('register') }}"
                           class="inline-flex w-fit items-center gap-2 rounded-xl px-6 py-3 text-sm font-bold shadow-lg transition active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-transparent {{ $pass['btn'] }}">
                            {{ __($pass['cta']) }} <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                        </a>
                    </div>
                    <div class="hidden sm:flex w-28 shrink-0 flex-col items-center justify-center gap-3 border-l-2 border-dashed border-white/25 px-4" aria-hidden="true">
                        <i class="fa-solid {{ $pass['icon'] }} text-3xl text-white/90"></i>
                        <span class="font-mono text-xs tracking-[0.3em] text-white/60 [writing-mode:vertical-rl] rotate-180">{{ $pass['code'] }} · VN</span>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</section>
