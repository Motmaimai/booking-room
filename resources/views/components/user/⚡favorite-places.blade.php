<?php

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\FavoritePlace;
use App\Services\Community\PlaceEngagementService;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
    use WithPagination;

    public function removeFavorite(PlaceEngagementService $engagement, $favoriteId)
    {
        $favorite = FavoritePlace::with('place')
                                ->where('id', $favoriteId)
                                ->where('user_id', Auth::id())
                                ->first();

        if ($favorite) {
            $favorite->place
                ? $engagement->removeFavorite(Auth::user(), $favorite->place)
                : $favorite->delete();

            $this->dispatch('favoriteUpdated');
            $this->dispatch('notify', ['message' => 'Đã xóa địa điểm khỏi mục yêu thích 🗑️', 'type' => 'info']);
        }
    }

    public function with(): array
    {
        $favorites = collect();

        if (Auth::check()) {
            $favorites = FavoritePlace::with(['place.images', 'place.province', 'place.category', 'place.user'])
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
    $tilts = ['-rotate-2', 'rotate-1', '-rotate-1', 'rotate-2', 'rotate-0', '-rotate-[1.5deg]'];
    $pinTones = ['text-rose-500', 'text-amber-400', 'text-sky-500', 'text-emerald-500', 'text-violet-500'];
@endphp

<div>
    @if(!Auth::check())
        <div class="flex flex-col items-center gap-3 rounded-[2rem] border-2 border-dashed border-paper-300 bg-white/60 px-6 py-16 text-center">
            <span class="ck-postmark flex h-16 w-16 border-rose-400 text-rose-500" aria-hidden="true"><i class="fa-solid fa-thumbtack"></i></span>
            <p class="text-sm font-semibold text-ink/70">{{ __('8fd74fbb-abd4-4726-bbb2-28dbba3fef83') }}</p>
            <a href="{{ route('login') }}" class="ck-focus rounded-full bg-rose-500 px-5 py-2.5 text-sm font-bold text-white shadow-lg shadow-rose-500/25 hover:bg-rose-600">{{ __('35e97903-66ca-4584-9b2f-750dfc53e7e6') }}</a>
        </div>
    @else
        <section aria-labelledby="fav-places-board" class="rounded-[2rem] bg-[#7A4E2D] p-2.5 shadow-[0_30px_60px_-30px_rgba(60,35,15,0.7)] md:p-3.5">
            <div class="ck-cork relative rounded-[1.5rem] px-4 pb-8 pt-6 sm:px-8 md:px-10 md:pb-12 md:pt-8">
                <div class="mb-8 flex flex-wrap items-center justify-between gap-3">
                    <h2 id="fav-places-board" class="relative -rotate-1 bg-white/90 px-4 py-1.5 font-hand text-2xl text-ink shadow-md">
                        <span class="ck-pin text-rose-500" aria-hidden="true"></span>
                        {{ __('1ae223ef-48f8-4386-8c36-9f84cf9dffe5') }} · {{ $favorites->total() }}
                    </h2>
                    @if($favorites->isNotEmpty())
                        <a href="{{ route('user.itinerary.create') }}"
                            class="ck-focus inline-flex items-center gap-2 rounded-full bg-white px-4 py-2 text-xs font-bold text-ink shadow-md transition hover:-translate-y-0.5 hover:bg-rose-500 hover:text-white">
                            <i class="fa-solid fa-route text-rose-500" aria-hidden="true"></i> {{ __('30e77d40-bb8d-4c2a-973c-5ebc2decffc4') }}
                        </a>
                    @endif
                </div>

                @if($favorites->isEmpty())
                    <div class="flex flex-col items-center gap-4 py-10 text-center">
                        <span class="relative block h-40 w-36 -rotate-3 bg-white/85 p-2 pb-9 shadow-lg" aria-hidden="true">
                            <span class="ck-pin text-rose-500"></span>
                            <span class="flex h-full w-full items-center justify-center border-2 border-dashed border-ink/15 text-ink/25"><i class="fa-solid fa-camera-retro text-3xl"></i></span>
                        </span>
                        <p class="max-w-sm rounded-2xl bg-black/25 px-4 py-2 text-sm font-semibold text-white">{{ __('cf48e790-739e-48c1-981c-f000f92cb52d') }}</p>
                        <a href="{{ route('place.index') }}" class="ck-focus inline-flex items-center gap-2 rounded-full bg-rose-500 px-5 py-2.5 text-sm font-bold text-white shadow-lg hover:bg-rose-600">
                            <i class="fa-solid fa-compass" aria-hidden="true"></i> {{ __('e9a9888b-db4c-4a4a-ab8e-96d0eb7926a3') }}
                        </a>
                    </div>
                @else
                    <ul class="grid grid-cols-1 gap-x-6 gap-y-10 sm:grid-cols-2 lg:grid-cols-3 md:gap-x-8">
                        @foreach($favorites as $fav)
                            @php
                                $place = $fav->place;
                                $cover = $place?->images->first();
                                $mapUrl = $place && $place->lat && $place->lng
                                    ? 'https://www.google.com/maps/search/?api=1&query=' . $place->lat . ',' . $place->lng
                                    : ($place?->address ? 'https://www.google.com/maps/search/?api=1&query=' . urlencode($place->address) : null);
                            @endphp
                            @if($place)
                                <li wire:key="fav-place-{{ $fav->id }}" class="ck-motion-safe transition duration-300 {{ $tilts[$loop->index % count($tilts)] }} hover:z-10 hover:rotate-0 focus-within:z-10 focus-within:rotate-0"
                                    wire:loading.class="opacity-40 pointer-events-none" wire:target="removeFavorite('{{ $fav->id }}')">
                                    <article class="relative bg-white p-2.5 pb-3 shadow-[4px_12px_22px_-8px_rgba(40,20,5,0.55)]">
                                        <span class="ck-pin {{ $pinTones[$loop->index % count($pinTones)] }}" aria-hidden="true"></span>

                                        <a href="{{ route('place.detail', $place->slug) }}" class="ck-focus group relative block aspect-[4/3] overflow-hidden bg-paper-200" tabindex="-1" aria-hidden="true">
                                            <span class="absolute inset-0 flex items-center justify-center text-ink/20"><i class="fa-regular fa-image text-3xl"></i></span>
                                            @if($cover)
                                                <x-common.responsive-image :path="$cover->image" sizes="(min-width: 1280px) 25vw, (min-width: 640px) 50vw, 100vw" onerror="this.remove()"
                                                    class="relative h-full w-full object-cover transition-transform duration-700 group-hover:scale-105" />
                                            @endif
                                            @if($place->category)
                                                <span class="absolute left-2 top-2 rounded-full bg-white/95 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-rose-600 shadow-sm">{{ $place->category->name }}</span>
                                            @endif
                                        </a>

                                        <div class="px-1.5 pt-3">
                                            <h3 class="font-hand text-2xl leading-tight text-ink">
                                                <a href="{{ route('place.detail', $place->slug) }}" class="ck-focus line-clamp-1 rounded hover:text-rose-600">{{ $place->title }}</a>
                                            </h3>
                                            <p class="mt-0.5 flex flex-wrap items-center gap-x-2 text-[11px] text-ink/50">
                                                @if($place->province)
                                                    <span><i class="fa-solid fa-location-dot mr-0.5 text-rose-400" aria-hidden="true"></i>{{ $place->province->name }}</span>
                                                @endif
                                                <span><i class="fa-solid fa-thumbtack mr-0.5 text-ink/30" aria-hidden="true"></i>{{ __('20d7cbdd-6159-4673-88fb-9052e03cd08d') }} <time datetime="{{ $fav->created_at->toDateString() }}">{{ $fav->created_at->format('d/m/Y') }}</time></span>
                                            </p>

                                            <div class="mt-3 flex items-center gap-2 border-t border-dashed border-paper-300 pt-3">
                                                <a href="{{ route('place.detail', $place->slug) }}"
                                                    class="ck-focus inline-flex flex-1 items-center justify-center gap-1.5 rounded-full bg-ink px-3 py-2 text-xs font-bold text-white transition hover:bg-rose-500">
                                                    {{ __('4744abd9-6168-4265-949b-94d1e9d4526d') }} <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                                                </a>
                                                @if($mapUrl)
                                                    <a href="{{ $mapUrl }}" target="_blank" rel="noopener" aria-label="{{ __('9d1ba00c-c3ff-4821-b9ee-43d1b4f25a97') }}: {{ $place->title }}" title="{{ __('9d1ba00c-c3ff-4821-b9ee-43d1b4f25a97') }}"
                                                        class="ck-focus flex h-9 w-9 items-center justify-center rounded-full bg-paper-100 text-ink/60 ring-1 ring-paper-300 transition hover:text-rose-600">
                                                        <i class="fa-solid fa-route text-xs" aria-hidden="true"></i>
                                                    </a>
                                                @endif
                                                <button type="button" wire:click="removeFavorite('{{ $fav->id }}')" wire:confirm="{{ __('ca667e8b-c2f1-4fef-8da9-b637cf79821d') }}"
                                                    aria-label="{{ __('09e456d1-1ac1-4a5b-b1ae-19abfa774de8') }}: {{ $place->title }}" title="{{ __('09e456d1-1ac1-4a5b-b1ae-19abfa774de8') }}"
                                                    class="ck-focus flex h-9 w-9 items-center justify-center rounded-full bg-paper-100 text-ink/50 ring-1 ring-paper-300 transition hover:bg-rose-500 hover:text-white">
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
