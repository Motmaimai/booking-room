<?php

use Livewire\Component;
use App\Models\Itinerary;
use App\Models\ItineraryLike;
use App\Models\FavoriteItinerary;
use App\Models\Notification;
use Illuminate\Support\Str;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
    use WithPagination;

    public $search = '';

    public function with()
    {
        $query = Itinerary::with(['user', 'days', 'likes' ,'comments'])
            ->where('is_published', true);

        if ($this->search) {
            $query->where('title', 'like', '%' . $this->search . '%');
        }

        return [
            'itineraries' => $query->latest()->paginate(24)
        ];
    }

    public function toggleFavorite($itineraryId)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $userId = Auth::id();
        $itinerary = Itinerary::with('user')->findOrFail($itineraryId);

        $existingFavorite = FavoriteItinerary::where('user_id', $userId)
            ->where('itinerary_id', $itineraryId)
            ->first();

        $actionUrl = route('itinerary.detail', $itinerary->slug);

        if ($existingFavorite) {
            if ($itinerary->user_id && $itinerary->user_id !== $userId) {
                Notification::where('user_id', $itinerary->user_id)
                    ->where('action_url', $actionUrl)
                    ->where('type', Notification::TYPE_INFO)
                    ->where('content', 'like', '%' . Auth::user()->name . '% đã lưu lịch trình%')
                    ->delete();
            }

            $existingFavorite->delete();

            $this->dispatch('notify', message: 'Đã xóa lịch trình khỏi mục yêu thích 🎉', type: 'info');
        } else {
            FavoriteItinerary::create([
                'user_id' => $userId,
                'itinerary_id' => $itineraryId,
            ]);

            if ($itinerary->user_id && $itinerary->user_id !== $userId) {
                $actorName = Auth::user()->name;
                $itineraryTitle = Str::limit($itinerary->title, 25);

                $recentNotification = Notification::where('user_id', $itinerary->user_id)
                    ->where('action_url', $actionUrl)
                    ->where('created_at', '>=', now()->subHours(24))
                    ->where('title', 'Lưu lịch trình 📌')
                    ->first();

                if ($recentNotification) {
                    $recentNotification->update([
                        'content'    => "$actorName và những người khác đã lưu lịch trình của bạn: \"$itineraryTitle\"",
                        'created_at' => now(),
                        'read_at'    => null
                    ]);
                } else {
                    Notification::create([
                        'user_id'    => $itinerary->user_id,
                        'title'      => 'Lưu lịch trình 📌',
                        'content'    => "$actorName đã lưu lịch trình của bạn: \"$itineraryTitle\"",
                        'icon'       => 'fa-solid fa-bookmark text-amber-500',
                        'type'       => Notification::TYPE_INFO,
                        'action_url' => $actionUrl,
                    ]);
                }
            }
            $this->dispatch('notify', message: 'Đã thêm lịch trình vào mục yêu thích 🎉', type: 'success');
        }
        $this->dispatch('favoriteUpdated');
    }

    public function toggleLike($itineraryId)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $userId = Auth::id();
        $itinerary = Itinerary::with('user')->findOrFail($itineraryId);

        $existingLike = ItineraryLike::where('user_id', $userId)
            ->where('itinerary_id', $itineraryId)
            ->first();

        $actionUrl = route('itinerary.detail', $itinerary->slug);

        if ($existingLike) {
            if ($itinerary->user_id && $itinerary->user_id !== $userId) {
                Notification::where('user_id', $itinerary->user_id)
                    ->where('action_url', $actionUrl)
                    ->where('type', Notification::TYPE_INFO)
                    ->where('content', 'like', '%' . Auth::user()->name . '%')
                    ->delete();
            }

            $existingLike->delete();
        } else {
            ItineraryLike::create([
                'user_id' => $userId,
                'itinerary_id' => $itineraryId,
            ]);

            if ($itinerary->user_id && $itinerary->user_id !== $userId) {
                $actorName = Auth::user()->name;
                $itineraryTitle = Str::limit($itinerary->title, 25);

                $recentNotification = Notification::where('user_id', $itinerary->user_id)
                    ->where('action_url', $actionUrl)
                    ->where('created_at', '>=', now()->subHours(24))
                    ->first();

                if ($recentNotification) {
                    $recentNotification->update([
                        'content'    => "$actorName và những người khác đã thích lịch trình của bạn: \"$itineraryTitle\"",
                        'created_at' => now(),
                        'read_at'    => null
                    ]);
                } else {
                    Notification::create([
                        'user_id'    => $itinerary->user_id,
                        'title'      => 'Lượt thích lịch trình ❤️',
                        'content'    => "$actorName đã thích lịch trình của bạn: \"$itineraryTitle\"",
                        'icon'       => 'fa-solid fa-heart text-rose-500',
                        'type'       => Notification::TYPE_INFO,
                        'action_url' => $actionUrl,
                    ]);
                }
            }
        }
    }

    public function shareItinerary($itineraryId)
    {
        $itinerary = Itinerary::findOrFail($itineraryId);
        $url = route('itinerary.detail', $itinerary->slug);
        $this->dispatch('openShareModal', url: $url, title: $itinerary->title);
    }

};
?>

@php
    $isFirstPage = $itineraries->currentPage() === 1;
    $featured = ($isFirstPage && blank($search)) ? $itineraries->first() : null;
    $spineTones = ['bg-rose-500', 'bg-stamp-teal', 'bg-stamp-gold', 'bg-sky-600'];
@endphp

<div x-data class="ck-paper -mx-4 md:mx-0 -mt-4 min-h-screen px-4 md:px-6 lg:px-8 pt-6 md:pt-10 pb-12">
    @push('meta_seo')
        <title>Lịch trình du lịch gợi ý - Cẩm nang khám phá từ cộng đồng | CheckinNao</title>
        <meta name="description" content="Khám phá hàng ngàn lịch trình du lịch chi tiết, lộ trình sống ảo và kinh nghiệm đi lại cực chất từ cộng đồng xê dịch tại CheckinNao. Lên kế hoạch cho chuyến đi ngay!">
        <meta name="keywords" content="lịch trình du lịch, kinh nghiệm du lịch, kế hoạch đi chơi, lịch trình check-in, cẩm nang du lịch, CheckinNao itineraries">

        <link rel="canonical" href="{{ url()->current() }}">

        <meta property="og:type" content="website">
        <meta property="og:title" content="Lịch trình du lịch gợi ý từ cộng đồng | CheckinNao">
        <meta property="og:description" content="Tự tay lên kế hoạch hoặc tham khảo hàng ngàn lộ trình du lịch chuyên nghiệp tại CheckinNao.">
        <meta property="og:image" content="{{ asset('og-image.png') }}">
        <meta property="og:url" content="{{ url()->current() }}">

        <script type="application/ld+json">
        {
            "@@context": "https://schema.org",
            "@@type": "CollectionPage",
            "name": "Danh sách lịch trình du lịch gợi ý",
            "url": "{{ url()->current() }}",
            "mainEntity": {
                "@@type": "ItemList",
                "itemListElement": [
                    @foreach($itineraries as $index => $itinerary)
                    {
                        "@@type": "ListItem",
                        "position": {{ ($itineraries->currentPage() - 1) * $itineraries->perPage() + $loop->iteration }},
                        "name": "{{ addslashes($itinerary->title) }}",
                        "url": "{{ route('itinerary.detail', $itinerary->slug) }}",
                        "image": "{{ $itinerary->thumbnail ? url('storage/'.$itinerary->thumbnail) : url('default-itinerary.jpg') }}"
                    }{{ !$loop->last ? ',' : '' }}
                    @endforeach
                ]
            }
        }
        </script>
    @endpush

    <div class="max-w-[1400px] mx-auto">

        {{-- ============ BÌA SỔ TAY ============ --}}
        <header class="mb-6 md:mb-10 grid grid-cols-1 lg:grid-cols-12 gap-6 lg:items-end">
            <div class="lg:col-span-7 space-y-3">
                <span class="ck-eyebrow">{{ __('c14c2b48-cb60-447a-bba9-23092e56cf61') }}</span>
                <h1 class="ck-heading text-3xl sm:text-4xl lg:text-5xl">{{ __('11150c8a-8c81-4858-92b2-e87a2a1db87e') }}</h1>
                <p class="max-w-xl text-sm md:text-base leading-relaxed text-ink/60">{{ __('c83f6689-38f5-4f8f-ae25-3723380ec94f') }}</p>
            </div>

            <div class="lg:col-span-5 flex items-center gap-3">
                <div class="hidden sm:flex shrink-0 items-center">
                    <span class="ck-postmark h-16 w-16 border-stamp-teal bg-white/70 text-stamp-teal" aria-hidden="true">
                        <span class="font-display text-lg normal-case tabular-nums">{{ number_format($itineraries->total()) }}</span>
                        <span class="text-[6px] tracking-widest">{{ __('eb933d93-dce5-4e9c-8a9d-41bcb147b8fb') }}</span>
                    </span>
                    <span class="sr-only">{{ number_format($itineraries->total()) }} {{ __('eb933d93-dce5-4e9c-8a9d-41bcb147b8fb') }}</span>
                </div>
                <div class="flex flex-1 flex-col sm:flex-row gap-2.5 rounded-3xl bg-white p-2.5 shadow-[0_18px_40px_-24px_rgba(20,33,61,0.35)] ring-1 ring-ink/5">
                    <div class="relative flex-1">
                        <label for="itinerary-search" class="sr-only">{{ __('e9d4afdc-56b4-4890-af57-7e433d045d61') }}</label>
                        <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-sm text-ink/30" aria-hidden="true"></i>
                        <input id="itinerary-search" type="search" wire:model.live.debounce.300ms="search"
                            placeholder="{{ __('e9d4afdc-56b4-4890-af57-7e433d045d61') }}"
                            class="w-full rounded-2xl border-paper-300 bg-paper-50 py-3.5 pl-11 pr-4 text-sm font-medium text-ink transition placeholder:text-ink/40 focus:border-rose-400 focus:bg-white focus:ring-4 focus:ring-rose-500/10">
                    </div>
                    <a href="{{ route('user.itinerary.create') }}"
                       class="ck-focus flex shrink-0 items-center justify-center gap-2 rounded-2xl bg-rose-500 px-6 py-3.5 text-sm font-bold text-white shadow-lg shadow-rose-500/25 transition hover:bg-rose-600">
                        <i class="fa-solid fa-pen-nib" aria-hidden="true"></i>
                        <span>{{ __('50ca75a1-4fca-47c0-ad15-73746741bd3e') }}</span>
                    </a>
                </div>
            </div>
        </header>

        <section class="relative" aria-live="polite">
            <div wire:loading.delay.short wire:target="search, gotoPage, nextPage, previousPage"
                class="absolute inset-0 z-20 rounded-[2rem] bg-paper/70 backdrop-blur-[2px]">
                <div class="sticky top-1/3 flex flex-col items-center gap-3 pt-24">
                    <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-ink text-xl text-stamp-gold shadow-lg" aria-hidden="true">
                        <i class="fa-solid fa-book-open motion-safe:animate-pulse"></i>
                    </span>
                    <span class="font-hand text-2xl text-ink/70">{{ __('f1f0edcd-d6b9-43bd-8c3b-49feae921111') }}</span>
                </div>
            </div>

            @if($itineraries->isNotEmpty())

                {{-- ============ CUỐN SỔ NỔI BẬT ============ --}}
                @if($featured)
                    @php
                        $fDays = $featured->days;
                        $fStops = $fDays->sum(fn ($d) => count($d->activities ?? []));
                        $fFav = $featured->isFavoritedBy(auth()->user());
                        $fLiked = $featured->isLikedBy(auth()->user());
                    @endphp
                    <article wire:key="featured-{{ $featured->id }}" class="relative mb-10 md:mb-14 grid grid-cols-1 lg:grid-cols-12 overflow-hidden rounded-[2rem] bg-ink text-white shadow-[0_30px_60px_-30px_rgba(14,24,48,0.7)]">
                        <div class="relative lg:col-span-7 min-h-[260px] sm:min-h-[340px] bg-ink-700">
                            <span class="absolute inset-0 flex items-center justify-center text-white/15" aria-hidden="true"><i class="fa-solid fa-map-location-dot text-6xl"></i></span>
                            @if($featured->thumbnail)
                                <img src="{{ asset('storage/'.$featured->thumbnail) }}" alt="" onerror="this.remove()" class="absolute inset-0 h-full w-full object-cover">
                            @endif
                            <div class="absolute inset-0 bg-gradient-to-t from-ink via-ink/30 to-transparent lg:bg-gradient-to-r lg:from-transparent lg:via-ink/10 lg:to-ink"></div>

                            <span class="absolute left-5 top-5 inline-flex items-center gap-2 rounded-full bg-stamp-gold px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-ink">
                                <i class="fa-solid fa-star" aria-hidden="true"></i> {{ __('d3896d74-2522-4b6f-8170-fa31f93ee5a8') }}
                            </span>

                            <div class="absolute inset-x-0 bottom-0 p-5 sm:p-8 lg:hidden">
                                <h2 class="font-display text-2xl sm:text-3xl font-semibold leading-tight">
                                    <a href="{{ route('itinerary.detail', $featured->slug) }}" class="hover:text-rose-200">{{ $featured->title }}</a>
                                </h2>
                            </div>
                        </div>

                        <div class="lg:col-span-5 flex flex-col gap-5 p-5 sm:p-8">
                            <div class="hidden lg:block space-y-2">
                                <h2 class="font-display text-3xl font-semibold leading-tight">
                                    <a href="{{ route('itinerary.detail', $featured->slug) }}" class="hover:text-rose-200 focus:outline-none focus-visible:underline">{{ $featured->title }}</a>
                                </h2>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                                <span class="rounded-full bg-white/10 px-3 py-1"><i class="fa-regular fa-calendar mr-1" aria-hidden="true"></i>{{ $fDays->count() }} {{ __('e62b7788-d662-4729-9386-bca210c6be50') }}</span>
                                <span class="rounded-full bg-white/10 px-3 py-1"><i class="fa-solid fa-location-dot mr-1 text-rose-300" aria-hidden="true"></i>{{ $fStops }} {{ __('5a729d43-3a92-43c4-8d97-58c323f2319c') }}</span>
                                <span class="rounded-full bg-white/10 px-3 py-1"><i class="fa-regular fa-eye mr-1" aria-hidden="true"></i>{{ $featured->views ?? 0 }}</span>
                            </div>

                            @if($featured->description)
                                <p class="text-sm leading-relaxed text-white/70 line-clamp-3">{{ $featured->description }}</p>
                            @endif

                            <div>
                                <p class="mb-3 text-[10px] font-bold uppercase tracking-[0.25em] text-stamp-gold">{{ __('58de6428-f123-40ec-8ae0-dec5f2502b18') }}</p>
                                @if($fDays->isNotEmpty())
                                    <ol class="relative space-y-3 border-l-2 border-dashed border-white/20 pl-5">
                                        @foreach($fDays->take(4) as $day)
                                            <li class="relative">
                                                <span class="absolute -left-[27px] top-0.5 flex h-3 w-3 items-center justify-center rounded-full bg-rose-500 ring-4 ring-ink" aria-hidden="true"></span>
                                                <span class="text-[10px] font-bold uppercase tracking-wider text-white/50">{{ __('08301fde-d60e-40bd-82cd-b56f37ba6f8c') }} {{ $day->day_number }}</span>
                                                <span class="block text-sm font-semibold leading-snug">{{ $day->title ?: '—' }}</span>
                                            </li>
                                        @endforeach
                                    </ol>
                                    @if($fDays->count() > 4)
                                        <p class="mt-2 pl-5 font-hand text-lg text-white/60">{{ __('496fbf49-acd4-42ae-846c-8b23cb483475', ['count' => $fDays->count() - 4]) }}</p>
                                    @endif
                                @else
                                    <p class="text-sm italic text-white/50">{{ __('5841b4f1-541d-416b-88b6-1b10150e504c') }}</p>
                                @endif
                            </div>

                            <div class="mt-auto flex flex-wrap items-center gap-3 border-t border-white/10 pt-4">
                                <a href="{{ route('user.profile', $featured->user->id) }}" class="group/author flex min-w-0 items-center gap-2 rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-white">
                                    <img src="{{ $featured->user->avatar_url }}" alt="" class="h-8 w-8 rounded-full object-cover ring-2 ring-white/20">
                                    <span class="min-w-0 text-xs leading-tight">
                                        <span class="block text-white/50">{{ __('69a681ab-ddd5-47d6-8371-79d6504aa82b') }}</span>
                                        <span class="font-bold group-hover/author:text-rose-200">{{ $featured->user->name }}</span>
                                        @if($featured->user->is_verified)<i class="fa-solid fa-circle-check text-[10px] text-rose-400" aria-label="Đã xác thực"></i>@endif
                                    </span>
                                </a>
                                <div class="ml-auto flex items-center gap-1.5">
                                    <button type="button" wire:click.stop="toggleLike('{{ $featured->id }}')"
                                        aria-pressed="{{ $fLiked ? 'true' : 'false' }}" aria-label="{{ __('6c953ff5-10b9-4513-a8cc-036d8d0cae46') }}: {{ $featured->title }}"
                                        class="flex items-center gap-1.5 rounded-xl px-3 py-2 text-xs font-bold transition active:scale-90 focus:outline-none focus-visible:ring-2 focus-visible:ring-white {{ $fLiked ? 'bg-rose-500 text-white' : 'bg-white/10 hover:bg-white/20' }}">
                                        <i class="{{ $fLiked ? 'fa-solid animate-heartbeat' : 'fa-regular' }} fa-heart" aria-hidden="true"></i> {{ $featured->likes->count() }}
                                    </button>
                                    <button type="button" wire:click.stop="toggleFavorite('{{ $featured->id }}')"
                                        aria-pressed="{{ $fFav ? 'true' : 'false' }}" aria-label="{{ __('81f9caf3-0462-49b1-98e9-6bf4bd7a1fbc') }}: {{ $featured->title }}"
                                        class="flex items-center gap-1.5 rounded-xl px-3 py-2 text-xs font-bold transition active:scale-90 focus:outline-none focus-visible:ring-2 focus-visible:ring-white {{ $fFav ? 'bg-amber-500 text-white' : 'bg-white/10 hover:bg-white/20' }}">
                                        <i class="{{ $fFav ? 'fa-solid' : 'fa-regular' }} fa-bookmark" aria-hidden="true"></i> {{ $featured->favoriteItineraries->count() }}
                                    </button>
                                    <button type="button" wire:click.stop="shareItinerary('{{ $featured->id }}')"
                                        aria-label="{{ __('181393c6-f893-49a7-8a31-9581eec1ea0e') }}: {{ $featured->title }}"
                                        class="flex h-8 w-8 items-center justify-center rounded-xl bg-white/10 text-xs transition hover:bg-white/20 active:scale-90 focus:outline-none focus-visible:ring-2 focus-visible:ring-white">
                                        <i class="fa-solid fa-share-nodes" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>

                            <a href="{{ route('itinerary.detail', $featured->slug) }}"
                               class="inline-flex items-center justify-center gap-2 rounded-2xl bg-stamp-gold px-5 py-3 text-sm font-bold text-ink transition hover:brightness-110 focus:outline-none focus-visible:ring-2 focus-visible:ring-white">
                                <i class="fa-solid fa-book-open" aria-hidden="true"></i> {{ __('67233089-9957-4892-bf6b-b2800424f21a') }}
                            </a>
                        </div>
                    </article>
                @endif

                {{-- ============ KỆ SỔ TAY ============ --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-x-6 gap-y-10">
                    @foreach($itineraries as $itinerary)
                        @continue($featured && $itinerary->id === $featured->id)
                        @php
                            $days = $itinerary->days;
                            $stops = $days->sum(fn ($d) => count($d->activities ?? []));
                            $isFav = $itinerary->isFavoritedBy(auth()->user());
                            $isLiked = $itinerary->isLikedBy(auth()->user());
                        @endphp

                        <article wire:key="itinerary-{{ $itinerary->id }}"
                                 class="group relative flex flex-col overflow-hidden rounded-r-[1.5rem] rounded-l-lg bg-white pl-5 shadow-[0_18px_40px_-22px_rgba(20,33,61,0.45)] ring-1 ring-ink/5 transition duration-300 hover:-translate-y-1 hover:shadow-[0_26px_50px_-22px_rgba(20,33,61,0.55)]">

                            {{-- gáy lò xo --}}
                            <span class="ck-spiral absolute inset-y-0 left-0 w-5" aria-hidden="true"></span>

                            {{-- ruy-băng đánh dấu = nút Lưu --}}
                            <button type="button" wire:click.stop="toggleFavorite('{{ $itinerary->id }}')"
                                aria-pressed="{{ $isFav ? 'true' : 'false' }}"
                                aria-label="{{ __('81f9caf3-0462-49b1-98e9-6bf4bd7a1fbc') }}: {{ $itinerary->title }}"
                                title="{{ __('81f9caf3-0462-49b1-98e9-6bf4bd7a1fbc') }}"
                                class="ck-ribbon absolute right-4 top-0 z-10 flex h-14 w-10 flex-col items-center justify-start gap-0.5 pt-2 text-[10px] font-bold text-white shadow-md transition-[height] duration-300 hover:h-16 focus:outline-none focus-visible:h-16 focus-visible:brightness-110
                                {{ $isFav ? 'bg-amber-500' : 'bg-rose-500' }}">
                                <i class="{{ $isFav ? 'fa-solid' : 'fa-regular' }} fa-bookmark text-xs" aria-hidden="true"></i>
                                <span class="tabular-nums">{{ $itinerary->favoriteItineraries->count() }}</span>
                            </button>

                            {{-- ảnh bìa --}}
                            <a href="{{ route('itinerary.detail', $itinerary->slug) }}" class="relative block aspect-[16/10] overflow-hidden bg-paper-200" tabindex="-1" aria-hidden="true">
                                <span class="absolute inset-0 flex items-center justify-center text-ink/20"><i class="fa-solid fa-map-location-dot text-4xl"></i></span>
                                @if($itinerary->thumbnail)
                                    <img src="{{ asset('storage/'.$itinerary->thumbnail) }}" alt="" loading="lazy" onerror="this.remove()"
                                         class="relative h-full w-full object-cover transition-transform duration-700 group-hover:scale-105">
                                @endif
                            </a>

                            {{-- thẻ hành lý số ngày --}}
                            <div class="relative -mt-6 ml-4 w-fit -rotate-3 rounded-lg bg-white px-3 py-1.5 pl-6 shadow-md ring-1 ring-ink/10">
                                <span class="absolute left-2 top-1/2 h-2 w-2 -translate-y-1/2 rounded-full bg-paper ring-1 ring-ink/20" aria-hidden="true"></span>
                                <span class="font-display text-lg font-semibold leading-none text-ink">{{ $days->count() }}</span>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-ink/50">{{ __('e62b7788-d662-4729-9386-bca210c6be50') }}</span>
                                @if($stops > 0)
                                    <span class="text-[10px] font-semibold text-ink/40">· {{ $stops }} {{ __('5a729d43-3a92-43c4-8d97-58c323f2319c') }}</span>
                                @endif
                            </div>

                            {{-- trang giấy kẻ dòng --}}
                            <div class="ck-ruled flex flex-1 flex-col px-4 pb-4 pt-3">
                                <h2 class="font-hand text-2xl leading-[1.15] text-ink line-clamp-2">
                                    <a href="{{ route('itinerary.detail', $itinerary->slug) }}" class="hover:text-rose-600 focus:outline-none focus-visible:underline">{{ $itinerary->title }}</a>
                                </h2>

                                @if($days->isNotEmpty())
                                    <ol class="mt-3 space-y-1.5" aria-label="{{ __('58de6428-f123-40ec-8ae0-dec5f2502b18') }}">
                                        @foreach($days->take(3) as $day)
                                            <li class="flex items-baseline gap-2 text-xs">
                                                <span class="shrink-0 rounded bg-rose-50 px-1.5 py-0.5 text-[10px] font-bold text-rose-600">{{ __('08301fde-d60e-40bd-82cd-b56f37ba6f8c') }} {{ $day->day_number }}</span>
                                                <span class="truncate font-medium text-ink/70">{{ $day->title ?: '—' }}</span>
                                            </li>
                                        @endforeach
                                    </ol>
                                    @if($days->count() > 3)
                                        <p class="mt-1 font-hand text-base text-ink/50">{{ __('496fbf49-acd4-42ae-846c-8b23cb483475', ['count' => $days->count() - 3]) }}</p>
                                    @endif
                                @elseif($itinerary->description)
                                    <p class="mt-2 text-xs leading-relaxed text-ink/60 line-clamp-3">{{ $itinerary->description }}</p>
                                @else
                                    <p class="mt-2 text-xs italic text-ink/40">{{ __('5841b4f1-541d-416b-88b6-1b10150e504c') }}</p>
                                @endif

                                <a href="{{ route('user.profile', $itinerary->user->id) }}" class="ck-focus group/author mt-auto flex items-center gap-2 rounded-lg pt-4">
                                    <img src="{{ $itinerary->user->avatar_url }}" alt="" class="h-7 w-7 shrink-0 rounded-full object-cover ring-1 ring-paper-300">
                                    <span class="min-w-0 truncate text-xs">
                                        <span class="text-ink/40">{{ __('69a681ab-ddd5-47d6-8371-79d6504aa82b') }}</span>
                                        <span class="font-bold text-ink/80 group-hover/author:text-rose-600">{{ $itinerary->user->name }}</span>
                                    </span>
                                    @if($itinerary->user->is_verified)
                                        <i class="fa-solid fa-circle-check text-[10px] text-rose-500" title="Đã xác thực" aria-label="Đã xác thực"></i>
                                    @endif
                                </a>

                                <div class="ck-perforation my-3" aria-hidden="true"></div>

                                <div class="flex items-center gap-1 text-xs font-bold text-ink/50">
                                    <button type="button" wire:click.stop="toggleLike('{{ $itinerary->id }}')"
                                        aria-pressed="{{ $isLiked ? 'true' : 'false' }}"
                                        aria-label="{{ __('6c953ff5-10b9-4513-a8cc-036d8d0cae46') }}: {{ $itinerary->title }}"
                                        class="ck-focus flex items-center gap-1 rounded-lg px-2 py-1 transition active:scale-90 {{ $isLiked ? 'bg-rose-50 text-rose-600' : 'hover:bg-paper-100 hover:text-rose-500' }}">
                                        <i class="{{ $isLiked ? 'fa-solid animate-heartbeat' : 'fa-regular' }} fa-heart" aria-hidden="true"></i>
                                        <span class="tabular-nums">{{ $itinerary->likes->count() }}</span>
                                    </button>
                                    <span class="flex items-center gap-1 px-2 py-1" title="Bình luận">
                                        <i class="fa-regular fa-comment" aria-hidden="true"></i>
                                        <span class="tabular-nums">{{ $itinerary->comments->count() }}</span>
                                        <span class="sr-only">{{ __('85a774a8-098e-48ae-986b-e071d335d8ab') }}</span>
                                    </span>
                                    <span class="flex items-center gap-1 px-2 py-1" title="Lượt xem">
                                        <i class="fa-regular fa-eye" aria-hidden="true"></i>
                                        <span class="tabular-nums">{{ $itinerary->views ?? 0 }}</span>
                                        <span class="sr-only">{{ __('cf689f2a-821c-49a9-a8a8-cc3d5c34c07f') }}</span>
                                    </span>
                                    <button type="button" wire:click.stop="shareItinerary('{{ $itinerary->id }}')"
                                        aria-label="{{ __('181393c6-f893-49a7-8a31-9581eec1ea0e') }}: {{ $itinerary->title }}"
                                        title="{{ __('181393c6-f893-49a7-8a31-9581eec1ea0e') }}"
                                        class="ck-focus ml-auto flex h-8 w-8 items-center justify-center rounded-lg transition hover:bg-paper-100 hover:text-rose-500 active:scale-90">
                                        <i class="fa-solid fa-share-nodes" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                <footer class="mt-10 flex flex-col items-center gap-1 border-t-2 border-dashed border-paper-300 pt-6">
                    <p class="font-hand text-2xl text-ink/60">— {{ __('1a8bfd5b-9fe7-4453-af39-56e0170838d0') }} {{ $itineraries->currentPage() }} / {{ $itineraries->lastPage() }} —</p>
                    {{ $itineraries->links('livewire.pagination.custom-pagination') }}
                </footer>
            @else
                {{-- Sổ trắng --}}
                <div class="flex flex-col items-center gap-5 rounded-[2rem] border-2 border-dashed border-paper-300 bg-white/50 px-6 py-14 md:py-20 text-center">
                    <div class="relative h-32 w-28 -rotate-3 overflow-hidden rounded-r-xl rounded-l-sm bg-white pl-4 shadow-md ring-1 ring-ink/10" aria-hidden="true">
                        <span class="ck-spiral absolute inset-y-0 left-0 w-4"></span>
                        <span class="ck-ruled block h-full w-full"></span>
                        <span class="ck-ribbon absolute right-3 top-0 h-10 w-5 bg-rose-500"></span>
                    </div>
                    <div class="space-y-1">
                        <h2 class="font-display text-xl md:text-2xl font-semibold text-ink">{{ __('9379dd56-3f13-4219-85ff-9bb25e327c8e') }}</h2>
                        <p class="max-w-md text-sm text-ink/60">{{ __('6ca98a9f-4cad-4112-a86d-5dd58611d58a') }}</p>
                    </div>
                    <div class="flex flex-wrap justify-center gap-2">
                        @if(filled($search))
                            <button type="button" @click="$wire.set('search', '')"
                                class="ck-focus inline-flex items-center gap-2 rounded-full border border-ink/15 bg-white px-4 py-2 text-xs font-bold text-ink transition hover:border-ink">
                                <i class="fa-solid fa-rotate-left" aria-hidden="true"></i> {{ __('3cdabea8-6779-4b2f-98b2-1bf4ff530fa5') }}
                            </button>
                        @endif
                        <a href="{{ route('user.itinerary.create') }}" class="ck-focus inline-flex items-center gap-2 rounded-full bg-rose-500 px-4 py-2 text-xs font-bold text-white transition hover:bg-rose-600">
                            <i class="fa-solid fa-pen-nib" aria-hidden="true"></i> {{ __('50ca75a1-4fca-47c0-ad15-73746741bd3e') }}
                        </a>
                    </div>
                </div>
            @endif
        </section>
    </div>

    <style>
        @keyframes heartbeat {
            0% { transform: scale(1); }
            25% { transform: scale(1.3); }
            50% { transform: scale(1); }
            75% { transform: scale(1.2); }
            100% { transform: scale(1); }
        }
        .animate-heartbeat { animation: heartbeat 0.6s ease-in-out; }
    </style>
</div>
