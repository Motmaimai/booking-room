<?php

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\FavoriteItinerary;
use App\Services\Community\ItineraryEngagementService;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
    use WithPagination;

    public function removeFavorite(ItineraryEngagementService $engagement, $favoriteId)
    {
        $favorite = FavoriteItinerary::with('itinerary')
                                ->where('id', $favoriteId)
                                ->where('user_id', Auth::id())
                                ->first();

        if ($favorite) {
            $favorite->itinerary
                ? $engagement->removeFavorite(Auth::user(), $favorite->itinerary)
                : $favorite->delete();

            $this->dispatch('favoriteUpdated');
            $this->dispatch('notify', ['message' => 'Đã xóa lịch trình khỏi mục yêu thích 🗑️', 'type' => 'info']);
        }
    }

    public function with(): array
    {
        $favorites = collect();

        if (Auth::check()) {
            $favorites = FavoriteItinerary::with(['itinerary.user', 'itinerary.days', 'itinerary.likes'])
                                    ->where('user_id', Auth::id())
                                    ->latest()
                                    ->paginate(9);
        }

        return [
            'favorites' => $favorites,
        ];
    }
};
?>

@php
    $tilts = ['rotate-1', '-rotate-1', 'rotate-[1.5deg]', '-rotate-2', 'rotate-0'];
@endphp

<div>
    @if(!Auth::check())
        <div class="flex flex-col items-center gap-3 rounded-[2rem] border-2 border-dashed border-paper-300 bg-white/60 px-6 py-16 text-center">
            <span class="ck-postmark flex h-16 w-16 border-stamp-teal text-stamp-teal" aria-hidden="true"><i class="fa-solid fa-route"></i></span>
            <p class="text-sm font-semibold text-ink/70">{{ __('767b8691-1db1-489f-92dd-6867b781e693') }}</p>
            <a href="{{ route('login') }}" class="ck-focus rounded-full bg-rose-500 px-5 py-2.5 text-sm font-bold text-white shadow-lg shadow-rose-500/25 hover:bg-rose-600">{{ __('35e97903-66ca-4584-9b2f-750dfc53e7e6') }}</a>
        </div>
    @else
        <section aria-labelledby="fav-itin-board" class="rounded-[2rem] bg-[#7A4E2D] p-2.5 shadow-[0_30px_60px_-30px_rgba(60,35,15,0.7)] md:p-3.5">
            <div class="ck-cork relative rounded-[1.5rem] px-4 pb-8 pt-6 sm:px-8 md:px-10 md:pb-12 md:pt-8">
                <div class="mb-8 flex flex-wrap items-center justify-between gap-3">
                    <h2 id="fav-itin-board" class="relative rotate-1 bg-white/90 px-4 py-1.5 font-hand text-2xl text-ink shadow-md">
                        <span class="ck-pin text-sky-500" aria-hidden="true"></span>
                        {{ __('cae26de9-dc32-404b-aeb3-f892b315b4e2') }} · {{ $favorites->total() }}
                    </h2>
                </div>

                @if($favorites->isEmpty())
                    <div class="flex flex-col items-center gap-4 py-10 text-center">
                        <span class="ck-tape relative block w-44 rotate-2 bg-paper px-4 pb-6 pt-7 shadow-lg" aria-hidden="true">
                            <span class="block h-2 w-3/4 rounded bg-ink/10"></span>
                            <span class="mt-2 block h-2 w-1/2 rounded bg-ink/10"></span>
                            <span class="mt-2 block h-2 w-2/3 rounded bg-ink/10"></span>
                        </span>
                        <p class="max-w-sm rounded-2xl bg-black/25 px-4 py-2 text-sm font-semibold text-white">{{ __('390921fb-0db3-4d61-a4bd-d98ff1531dcd') }}</p>
                        <a href="{{ route('itinerary.index') }}" class="ck-focus inline-flex items-center gap-2 rounded-full bg-rose-500 px-5 py-2.5 text-sm font-bold text-white shadow-lg hover:bg-rose-600">
                            <i class="fa-solid fa-book-open" aria-hidden="true"></i> {{ __('c0576d53-0824-4c52-bbda-db26cf049152') }}
                        </a>
                    </div>
                @else
                    <ul class="grid grid-cols-1 gap-x-6 gap-y-10 sm:grid-cols-2 lg:grid-cols-3 md:gap-x-8">
                        @foreach($favorites as $fav)
                            @php $itin = $fav->itinerary; @endphp
                            @if($itin)
                                <li wire:key="fav-itin-{{ $fav->id }}" class="ck-motion-safe transition duration-300 {{ $tilts[$loop->index % count($tilts)] }} hover:z-10 hover:rotate-0 focus-within:z-10 focus-within:rotate-0"
                                    wire:loading.class="opacity-40 pointer-events-none" wire:target="removeFavorite('{{ $fav->id }}')">
                                    <article class="ck-tape relative bg-paper shadow-[4px_12px_22px_-8px_rgba(40,20,5,0.55)]">
                                        <a href="{{ route('itinerary.detail', $itin->slug) }}" class="group relative block aspect-[16/10] overflow-hidden bg-paper-200" tabindex="-1" aria-hidden="true">
                                            <span class="absolute inset-0 flex items-center justify-center text-ink/20"><i class="fa-solid fa-map-location-dot text-3xl"></i></span>
                                            @if($itin->thumbnail)
                                                <x-common.responsive-image :path="$itin->thumbnail" sizes="(min-width: 1280px) 25vw, (min-width: 640px) 50vw, 100vw" onerror="this.remove()"
                                                    class="relative h-full w-full object-cover transition-transform duration-700 group-hover:scale-105" />
                                            @endif
                                            <span class="ck-postmark absolute right-2 top-2 h-14 w-14 border-white bg-ink/40 text-white backdrop-blur-sm">
                                                <span class="font-display text-lg normal-case">{{ $itin->days->count() }}</span>
                                                <span class="text-[7px] tracking-widest">{{ __('974ffe26-2a29-4757-8934-d8edf2c2c62d') }}</span>
                                            </span>
                                        </a>

                                        <div class="ck-ruled px-4 pb-4 pt-3">
                                            <h3 class="font-display text-lg font-semibold leading-snug text-ink">
                                                <a href="{{ route('itinerary.detail', $itin->slug) }}" class="ck-focus line-clamp-2 rounded hover:text-rose-600">{{ $itin->title }}</a>
                                            </h3>
                                            <p class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-ink/50">
                                                @if($itin->user)
                                                    <span class="inline-flex items-center gap-1.5">
                                                        <img src="{{ $itin->user->avatar_url }}" alt="" class="h-4 w-4 rounded-full object-cover">
                                                        {{ $itin->user->name }}
                                                    </span>
                                                @endif
                                                <span><i class="fa-solid fa-heart mr-0.5 text-rose-400" aria-hidden="true"></i>{{ $itin->likes->count() }}</span>
                                                <span><i class="fa-solid fa-thumbtack mr-0.5 text-ink/30" aria-hidden="true"></i><time datetime="{{ $fav->created_at->toDateString() }}">{{ $fav->created_at->format('d/m/Y') }}</time></span>
                                            </p>

                                            <div class="mt-3 flex items-center gap-2 border-t border-dashed border-paper-300 pt-3">
                                                <a href="{{ route('itinerary.detail', $itin->slug) }}"
                                                    class="ck-focus inline-flex flex-1 items-center justify-center gap-1.5 rounded-full bg-ink px-3 py-2 text-xs font-bold text-white transition hover:bg-rose-500">
                                                    <i class="fa-solid fa-suitcase-rolling text-[10px]" aria-hidden="true"></i> {{ __('bc92fd7e-f316-4eae-b2da-f145bf292f69') }}
                                                </a>
                                                <button type="button" wire:click="removeFavorite('{{ $fav->id }}')" wire:confirm="{{ __('3963b831-e1ac-4366-a8d2-131d6ed4a168') }}"
                                                    aria-label="{{ __('09e456d1-1ac1-4a5b-b1ae-19abfa774de8') }}: {{ $itin->title }}" title="{{ __('09e456d1-1ac1-4a5b-b1ae-19abfa774de8') }}"
                                                    class="ck-focus flex h-9 w-9 items-center justify-center rounded-full bg-white text-ink/50 ring-1 ring-paper-300 transition hover:bg-rose-500 hover:text-white">
                                                    <i class="fa-solid fa-heart-crack text-xs" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </article>
                                </li>
                            @endif
                        @endforeach
                    </ul>

                    @if($favorites->hasPages())
                        <div class="mt-10 rounded-2xl bg-white/90 px-3 py-2 shadow-md">
                            {{ $favorites->links('livewire.pagination.custom-pagination') }}
                        </div>
                    @endif
                @endif
            </div>
        </section>
    @endif
</div>
