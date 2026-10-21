<?php

use Livewire\Component;
use App\Models\ItineraryComment;
use App\Models\ItineraryLike;
use App\Models\Notification;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
    public $itinerary;
    public $commentBody = '';

    public function mount($itinerary)
    {
        $this->itinerary = $itinerary;
    }

    public function sendComment()
    {
        if (!Auth::check()) return;

        $this->validate(['commentBody' => 'required|min:3']);

        ItineraryComment::create([
            'user_id' => Auth::id(),
            'itinerary_id' => $this->itinerary->id,
            'comment' => $this->commentBody
        ]);

        if ($this->itinerary->user_id !== Auth::id()) {
            Notification::create([
                'user_id'    => $this->itinerary->user_id,
                'title'      => __('Thông báo mới'),
                'content'    => Auth::user()->name . ' ' . __('đã bình luận về lịch trình của bạn: ') . '"' . Str::limit($this->itinerary->title, 30) . '"',
                'icon'       => 'fa-regular fa-comment',
                'type'       => Notification::TYPE_INFO,
                'action_url' => route('itinerary.detail', $this->itinerary->slug),
            ]);
        }

        $this->commentBody = '';
        $this->dispatch('notify', message: 'Đã gửi bình luận!');
    }

    public function toggleLike()
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $userId = Auth::id();

        $existingLike = ItineraryLike::where('user_id', $userId)
            ->where('itinerary_id', $this->itinerary->id)
            ->first();

        if ($existingLike) {
            $existingLike->delete();
        } else {
            ItineraryLike::create([
                'user_id' => $userId,
                'itinerary_id' => $this->itinerary->id,
            ]);
        }

        $this->itinerary->load('likes');
    }

    public function shareItinerary()
    {
        $url = route('itinerary.detail', $this->itinerary->slug);
        $this->dispatch('openShareModal', url: $url, title: $this->itinerary->title);
    }
};
?>

@php
    $days = $itinerary->days;
    $allActivities = $days->flatMap(fn ($d) => $d->activities ?? []);
    $stopsCount = $allActivities->count();
    $activityTypes = config('activities.types');
    $typeSummary = $allActivities
        ->groupBy(fn ($a) => $a['activity_type'] ?? 'other')
        ->map(fn ($group) => $group->count())
        ->sortDesc();
    $isLiked = $itinerary->isLikedBy(auth()->user());
    $comments = $itinerary->comments->sortByDesc('created_at');
@endphp

<div x-data="{ photo: null }" class="ck-paper -mx-4 md:mx-0 -mt-4 min-h-screen px-4 md:px-6 lg:px-8 pt-5 md:pt-8 pb-14">
    <div class="max-w-6xl mx-auto">

        <a href="{{ route('itinerary.index') }}" class="ck-focus mb-4 inline-flex items-center gap-2 rounded-full px-1 text-xs font-bold text-ink/60 transition hover:text-rose-600">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> {{ __('cc1f1e0f-5e3a-40e9-9dfa-daf9ab04b5a8') }}
        </a>

        {{-- ============ BÌA SỔ ============ --}}
        <header class="relative grid grid-cols-1 lg:grid-cols-12 overflow-hidden rounded-[2rem] bg-ink text-white shadow-[0_30px_60px_-30px_rgba(14,24,48,0.7)] lg:pl-6">
            <span class="ck-spiral absolute inset-y-0 left-0 hidden w-6 lg:block" aria-hidden="true"></span>

            <div class="relative lg:col-span-7 min-h-[240px] sm:min-h-[320px] lg:min-h-[420px] bg-ink-700">
                <span class="absolute inset-0 flex items-center justify-center text-white/15" aria-hidden="true"><i class="fa-solid fa-map-location-dot text-6xl"></i></span>
                @if($itinerary->thumbnail)
                    <img src="{{ asset('storage/'.$itinerary->thumbnail) }}" alt="{{ $itinerary->title }}" onerror="this.remove()" class="absolute inset-0 h-full w-full object-cover">
                @endif
                <div class="absolute inset-0 bg-gradient-to-t from-ink/70 to-transparent lg:bg-gradient-to-r lg:from-transparent lg:to-ink/60"></div>

                {{-- thẻ hành lý --}}
                <div class="absolute bottom-4 left-4 flex flex-wrap gap-2">
                    <span class="relative -rotate-3 rounded-lg bg-white py-1.5 pl-6 pr-3 text-ink shadow-md">
                        <span class="absolute left-2 top-1/2 h-2 w-2 -translate-y-1/2 rounded-full bg-paper ring-1 ring-ink/20" aria-hidden="true"></span>
                        <span class="font-display text-xl font-semibold leading-none">{{ $days->count() }}</span>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-ink/50">{{ __('e62b7788-d662-4729-9386-bca210c6be50') }}</span>
                    </span>
                    <span class="relative rotate-2 rounded-lg bg-stamp-gold py-1.5 pl-6 pr-3 text-ink shadow-md">
                        <span class="absolute left-2 top-1/2 h-2 w-2 -translate-y-1/2 rounded-full bg-paper ring-1 ring-ink/20" aria-hidden="true"></span>
                        <span class="font-display text-xl font-semibold leading-none">{{ $stopsCount }}</span>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-ink/60">{{ __('5a729d43-3a92-43c4-8d97-58c323f2319c') }}</span>
                    </span>
                </div>
            </div>

            <div class="lg:col-span-5 flex flex-col gap-5 p-5 sm:p-8">
                <span class="text-[10px] font-bold uppercase tracking-[0.3em] text-stamp-gold">
                    <i class="fa-solid fa-book-open mr-1" aria-hidden="true"></i> {{ __('c14c2b48-cb60-447a-bba9-23092e56cf61') }}
                </span>
                <h1 class="font-display text-3xl sm:text-4xl font-semibold leading-tight">{{ $itinerary->title }}</h1>

                <a href="{{ route('user.profile', $itinerary->user->id) }}" class="group/author flex items-center gap-3 rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-white">
                    <img src="{{ $itinerary->user->avatar_url }}" alt="" class="h-11 w-11 rounded-full object-cover ring-2 ring-stamp-gold/60">
                    <span class="min-w-0 text-sm leading-tight">
                        <span class="block text-xs text-white/50">{{ __('69a681ab-ddd5-47d6-8371-79d6504aa82b') }}</span>
                        <span class="font-bold group-hover/author:text-rose-200">{{ $itinerary->user->name }}</span>
                        @if($itinerary->user->is_verified)<i class="fa-solid fa-circle-check text-xs text-rose-400" aria-label="Đã xác thực"></i>@endif
                        <span class="block text-[11px] text-white/40">{{ __('d2dd220b-de5c-4a31-be8d-49450783b8a8') }} {{ $itinerary->created_at->format('d/m/Y') }}</span>
                    </span>
                </a>

                <dl class="grid grid-cols-3 gap-2 text-center">
                    <div class="rounded-2xl bg-white/5 py-2.5">
                        <dt class="text-[10px] font-bold uppercase tracking-wide text-white/50">{{ __('cf689f2a-821c-49a9-a8a8-cc3d5c34c07f') }}</dt>
                        <dd class="font-display text-xl font-semibold tabular-nums">{{ number_format($itinerary->views ?? 0) }}</dd>
                    </div>
                    <div class="rounded-2xl bg-white/5 py-2.5">
                        <dt class="text-[10px] font-bold uppercase tracking-wide text-white/50">{{ __('6c953ff5-10b9-4513-a8cc-036d8d0cae46') }}</dt>
                        <dd class="font-display text-xl font-semibold tabular-nums">{{ $itinerary->likes->count() }}</dd>
                    </div>
                    <div class="rounded-2xl bg-white/5 py-2.5">
                        <dt class="text-[10px] font-bold uppercase tracking-wide text-white/50">{{ __('85a774a8-098e-48ae-986b-e071d335d8ab') }}</dt>
                        <dd class="font-display text-xl font-semibold tabular-nums">{{ $comments->count() }}</dd>
                    </div>
                </dl>

                <div class="mt-auto flex gap-2">
                    <button type="button" wire:click="toggleLike" wire:loading.attr="disabled" wire:target="toggleLike"
                        aria-pressed="{{ $isLiked ? 'true' : 'false' }}"
                        class="flex flex-1 items-center justify-center gap-2 rounded-2xl px-4 py-3 text-sm font-bold transition active:scale-95 disabled:opacity-70 focus:outline-none focus-visible:ring-2 focus-visible:ring-white
                        {{ $isLiked ? 'bg-rose-500 text-white shadow-lg shadow-rose-500/30' : 'bg-white/10 text-white hover:bg-white/20' }}">
                        <i wire:loading.remove wire:target="toggleLike" class="{{ $isLiked ? 'fa-solid animate-heartbeat' : 'fa-regular' }} fa-heart" aria-hidden="true"></i>
                        <i wire:loading wire:target="toggleLike" class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                        {{ $isLiked ? __('81362154-a889-499e-aea4-5cde1aadb339') : __('6c953ff5-10b9-4513-a8cc-036d8d0cae46') }}
                    </button>
                    <button type="button" wire:click="shareItinerary"
                        class="flex flex-1 items-center justify-center gap-2 rounded-2xl bg-stamp-gold px-4 py-3 text-sm font-bold text-ink transition hover:brightness-110 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-white">
                        <i class="fa-solid fa-share-nodes" aria-hidden="true"></i> {{ __('181393c6-f893-49a7-8a31-9581eec1ea0e') }}
                    </button>
                </div>
            </div>
        </header>

        <div class="mt-8 md:mt-12 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

            {{-- ============ MỤC LỤC ============ --}}
            <aside class="lg:col-span-3 lg:sticky lg:top-24 space-y-4">
                @if($days->isNotEmpty())
                    <nav aria-label="{{ __('08e08def-23fe-485e-945b-1d4605cc5236') }}" class="rounded-3xl bg-white p-4 lg:p-5 shadow-[0_18px_40px_-26px_rgba(20,33,61,0.35)] ring-1 ring-ink/5">
                        <p class="mb-3 font-hand text-2xl leading-none text-ink">{{ __('08e08def-23fe-485e-945b-1d4605cc5236') }}</p>
                        <ol class="no-scrollbar -mx-1 flex gap-2 overflow-x-auto px-1 lg:mx-0 lg:block lg:space-y-1 lg:px-0">
                            @foreach($days as $day)
                                <li class="shrink-0">
                                    <a href="#day-{{ $day->day_number }}" class="ck-focus group flex items-center gap-2.5 whitespace-nowrap rounded-xl border border-paper-300 bg-paper-50 px-3 py-2 text-xs transition hover:border-rose-200 hover:bg-rose-50 lg:whitespace-normal lg:border-transparent lg:bg-transparent">
                                        <span class="font-display text-base font-semibold text-rose-500 tabular-nums">{{ str_pad($day->day_number, 2, '0', STR_PAD_LEFT) }}</span>
                                        <span class="font-semibold text-ink/70 group-hover:text-rose-600 lg:line-clamp-2">{{ $day->title ?: __('08301fde-d60e-40bd-82cd-b56f37ba6f8c').' '.$day->day_number }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ol>
                    </nav>
                @endif

                @if($typeSummary->isNotEmpty())
                    <div class="hidden lg:block rounded-3xl bg-white p-5 shadow-[0_18px_40px_-26px_rgba(20,33,61,0.35)] ring-1 ring-ink/5">
                        <p class="mb-3 font-hand text-2xl leading-none text-ink">{{ __('9b104679-ac34-4d4d-9f51-a55eba99df1f') }}</p>
                        <ul class="space-y-2">
                            @foreach($typeSummary as $type => $count)
                                @php $info = $activityTypes[$type] ?? null; @endphp
                                <li class="flex items-center gap-2.5 text-xs">
                                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-rose-50 text-rose-500">
                                        <i class="fa-solid {{ $info['icon'] ?? 'fa-circle' }} text-[11px]" aria-hidden="true"></i>
                                    </span>
                                    <span class="flex-1 font-semibold text-ink/70">{{ __($info['label'] ?? 'Khác') }}</span>
                                    <span class="font-bold tabular-nums text-ink">{{ $count }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </aside>

            {{-- ============ NỘI DUNG SỔ ============ --}}
            <div class="lg:col-span-9 space-y-8 md:space-y-10 min-w-0">

                @if($itinerary->description)
                    <section class="ck-ruled relative rounded-3xl px-6 py-6 md:px-10 md:py-8 shadow-[0_18px_40px_-26px_rgba(20,33,61,0.35)] ring-1 ring-ink/5">
                        <p class="mb-2 text-[10px] font-bold uppercase tracking-[0.25em] text-rose-500">{{ __('b8b22102-2036-4ac8-b2db-7847bde71b44') }}</p>
                        <i class="fa-solid fa-quote-left absolute right-6 top-5 text-3xl text-paper-300" aria-hidden="true"></i>
                        <p class="font-hand text-2xl leading-[28px] text-ink/80 whitespace-pre-line">{{ $itinerary->description }}</p>
                    </section>
                @endif

                @forelse($days as $day)
                    @php $acts = $day->activities ?? []; @endphp
                    <section id="day-{{ $day->day_number }}" aria-labelledby="day-title-{{ $day->day_number }}"
                             class="scroll-mt-28 overflow-hidden rounded-3xl bg-white shadow-[0_18px_40px_-26px_rgba(20,33,61,0.4)] ring-1 ring-ink/5">

                        <div class="flex items-center gap-4 border-b-2 border-dashed border-paper-300 px-5 py-4 md:px-8 md:py-5">
                            <span class="flex flex-col items-center leading-none">
                                <span class="text-[9px] font-bold uppercase tracking-[0.25em] text-ink/40">{{ __('08301fde-d60e-40bd-82cd-b56f37ba6f8c') }}</span>
                                <span class="font-display text-4xl md:text-5xl font-semibold text-rose-500 tabular-nums">{{ str_pad($day->day_number, 2, '0', STR_PAD_LEFT) }}</span>
                            </span>
                            <div class="min-w-0">
                                <h2 id="day-title-{{ $day->day_number }}" class="font-display text-xl md:text-2xl font-semibold leading-tight text-ink">{{ $day->title ?: __('08301fde-d60e-40bd-82cd-b56f37ba6f8c').' '.$day->day_number }}</h2>
                                <p class="text-xs text-ink/40">{{ count($acts) }} {{ __('83652117-4acc-4b67-a39f-54fffd3a1631') }}</p>
                            </div>
                        </div>

                        <div class="px-4 py-5 md:px-8 md:py-7 space-y-6">
                            @if($day->note)
                                <aside class="relative mx-auto max-w-xl -rotate-1 bg-amber-100 px-5 py-4 shadow-md">
                                    <span class="absolute -top-2.5 left-1/2 h-5 w-14 -translate-x-1/2 rotate-[-4deg] bg-paper-200/90 shadow-sm" aria-hidden="true"></span>
                                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-amber-700"><i class="fa-solid fa-thumbtack mr-1" aria-hidden="true"></i>{{ __('b0b85cd1-b99c-44f2-83a3-0806be867419') }}</p>
                                    <p class="mt-1 font-hand text-xl leading-snug text-ink/80">{{ $day->note }}</p>
                                </aside>
                            @endif

                            @if(count($acts))
                                <ol class="relative">
                                    @foreach($acts as $activity)
                                        @php
                                            $typeInfo = $activityTypes[$activity['activity_type'] ?? ''] ?? null;
                                            $thumbnails = $activity['thumbnail'] ?? [];
                                            $thumbnails = is_array($thumbnails) ? $thumbnails : [$thumbnails];
                                        @endphp
                                        <li class="relative grid grid-cols-[3.25rem_1fr] sm:grid-cols-[4.5rem_1fr] gap-x-3 sm:gap-x-5 pb-6 last:pb-0">
                                            {{-- đường nối --}}
                                            @unless($loop->last)
                                                <span class="absolute bottom-0 left-[calc(3.25rem+0.75rem+0.875rem)] sm:left-[calc(4.5rem+1.25rem+1rem)] top-9 border-l-2 border-dashed border-paper-300" aria-hidden="true"></span>
                                            @endunless

                                            <div class="pt-2 text-right">
                                                @if(!empty($activity['time']))
                                                    <time class="font-mono text-xs sm:text-sm font-bold text-ink">{{ $activity['time'] }}</time>
                                                @endif
                                            </div>

                                            <div class="flex gap-3 sm:gap-4 min-w-0">
                                                <span class="relative z-10 flex h-7 w-7 sm:h-8 sm:w-8 shrink-0 items-center justify-center rounded-full bg-rose-500 text-white ring-4 ring-white" aria-hidden="true">
                                                    <i class="fa-solid {{ $typeInfo['icon'] ?? 'fa-circle' }} text-[11px]"></i>
                                                </span>
                                                <div class="min-w-0 flex-1 rounded-2xl bg-paper-50 p-4 ring-1 ring-paper-200">
                                                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-rose-500">{{ __($typeInfo['label'] ?? 'Khác') }}</p>
                                                    @if(!empty($activity['content']))
                                                        <p class="mt-1 text-sm leading-relaxed text-ink/80 break-words whitespace-pre-line">{{ $activity['content'] }}</p>
                                                    @endif

                                                    @if(count(array_filter($thumbnails)))
                                                        <div class="mt-3 grid grid-cols-2 gap-2 sm:gap-3">
                                                            @foreach(array_filter($thumbnails) as $thumb)
                                                                @php $thumbUrl = asset('storage/'.$thumb); @endphp
                                                                <button type="button" @click="photo = @js($thumbUrl)"
                                                                    aria-label="{{ __('97fcd769-455a-4f22-926e-45ab5789e3dc') }} {{ $loop->iteration }}"
                                                                    class="group relative aspect-video overflow-hidden rounded-xl bg-paper-200 ring-4 ring-white shadow-sm {{ $loop->odd ? '-rotate-1' : 'rotate-1' }} transition hover:rotate-0 focus:outline-none focus-visible:ring-rose-400">
                                                                    <span class="absolute inset-0 flex items-center justify-center text-ink/20" aria-hidden="true"><i class="fa-regular fa-image text-2xl"></i></span>
                                                                    <img src="{{ $thumbUrl }}" alt="" loading="lazy" onerror="this.remove()" class="relative h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
                                                                </button>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </li>
                                    @endforeach
                                </ol>
                            @else
                                <p class="py-4 text-center text-sm italic text-ink/40">{{ __('0ed036a9-7123-4d9e-a37c-42a91e6446fd') }}</p>
                            @endif
                        </div>
                    </section>
                @empty
                    <div class="flex flex-col items-center gap-3 rounded-3xl border-2 border-dashed border-paper-300 bg-white/50 px-6 py-14 text-center">
                        <i class="fa-solid fa-route text-3xl text-ink/20" aria-hidden="true"></i>
                        <p class="text-sm text-ink/60">{{ __('5841b4f1-541d-416b-88b6-1b10150e504c') }}</p>
                    </div>
                @endforelse

                {{-- ============ HẾT SỔ ============ --}}
                <section class="flex flex-col items-center gap-4 py-4 text-center">
                    <span class="ck-postmark h-24 w-24 border-rose-400 text-rose-500" aria-hidden="true">
                        <span class="text-[8px] tracking-widest">CheckinNao</span>
                        <span class="font-hand text-2xl normal-case">Bon voyage</span>
                        <span class="text-[8px]">✈</span>
                    </span>
                    <h2 class="font-display text-xl md:text-2xl font-semibold text-ink">{{ __('9206d085-0f7a-4de8-9799-3b1753b3fc67') }}</h2>
                    <p class="max-w-md text-sm text-ink/60">{{ __('16dcac01-fc98-4f63-a7e9-07564cd6e091') }}</p>
                    <div class="flex flex-wrap justify-center gap-2">
                        <button type="button" wire:click="toggleLike" aria-pressed="{{ $isLiked ? 'true' : 'false' }}"
                            class="ck-focus inline-flex items-center gap-2 rounded-full px-4 py-2 text-xs font-bold transition active:scale-95 {{ $isLiked ? 'bg-rose-500 text-white' : 'border border-rose-200 bg-white text-rose-600 hover:bg-rose-50' }}">
                            <i class="{{ $isLiked ? 'fa-solid' : 'fa-regular' }} fa-heart" aria-hidden="true"></i> {{ $isLiked ? __('81362154-a889-499e-aea4-5cde1aadb339') : __('6c953ff5-10b9-4513-a8cc-036d8d0cae46') }} · {{ $itinerary->likes->count() }}
                        </button>
                        <button type="button" wire:click="shareItinerary" class="ck-focus inline-flex items-center gap-2 rounded-full border border-ink/15 bg-white px-4 py-2 text-xs font-bold text-ink transition hover:border-ink">
                            <i class="fa-solid fa-share-nodes" aria-hidden="true"></i> {{ __('181393c6-f893-49a7-8a31-9581eec1ea0e') }}
                        </button>
                        <a href="{{ route('user.itinerary.create') }}" class="ck-focus inline-flex items-center gap-2 rounded-full bg-ink px-4 py-2 text-xs font-bold text-white transition hover:bg-ink-700">
                            <i class="fa-solid fa-pen-nib" aria-hidden="true"></i> {{ __('50ca75a1-4fca-47c0-ad15-73746741bd3e') }}
                        </a>
                    </div>
                </section>

                {{-- ============ LƯU BÚT ============ --}}
                <section aria-labelledby="guestbook-title" class="rounded-3xl bg-white p-5 md:p-8 shadow-[0_18px_40px_-26px_rgba(20,33,61,0.35)] ring-1 ring-ink/5">
                    <div class="mb-5 flex items-end justify-between gap-3">
                        <div>
                            <span class="ck-eyebrow">{{ __('bc116787-acd2-4c80-a483-eb50fc783f62') }}</span>
                            <h2 id="guestbook-title" class="ck-heading mt-1 text-2xl">{{ __('6474d8e2-40e9-46fa-adeb-45a3074d2709') }}</h2>
                        </div>
                        <span class="rounded-full bg-paper-100 px-3 py-1 text-xs font-bold text-ink/60 tabular-nums">{{ $comments->count() }}</span>
                    </div>

                    @auth
                        <form wire:submit.prevent="sendComment" class="mb-6 flex gap-3">
                            <img src="{{ auth()->user()->avatar_url }}" alt="" class="hidden sm:block h-11 w-11 shrink-0 rounded-full object-cover ring-2 ring-paper-200">
                            <div class="flex-1">
                                <label for="itinerary-comment" class="sr-only">{{ __('d275e0c4-01b5-4fd2-8fe4-54928f8f4681') }}</label>
                                <textarea id="itinerary-comment" wire:model="commentBody" rows="3"
                                    placeholder="{{ __('d275e0c4-01b5-4fd2-8fe4-54928f8f4681') }}"
                                    @error('commentBody') aria-invalid="true" aria-describedby="itinerary-comment-error" @enderror
                                    class="ck-ruled w-full resize-none rounded-2xl border-paper-300 px-4 py-3 text-sm leading-[28px] text-ink placeholder:text-ink/40 focus:border-rose-400 focus:ring-4 focus:ring-rose-500/10"></textarea>
                                <div class="mt-2 flex items-center justify-between gap-3">
                                    <p class="text-xs text-rose-600" id="itinerary-comment-error" role="alert">@error('commentBody') {{ $message }} @enderror</p>
                                    <button type="submit" wire:loading.attr="disabled" wire:target="sendComment"
                                        class="ck-focus inline-flex shrink-0 items-center gap-2 rounded-xl bg-ink px-5 py-2.5 text-xs font-bold uppercase tracking-wider text-white transition hover:bg-rose-500 disabled:opacity-60">
                                        <i wire:loading.remove wire:target="sendComment" class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                                        <i wire:loading wire:target="sendComment" class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                        {{ __('ed35ec33-e6d6-4499-ab51-0eeae2388ee9') }}
                                    </button>
                                </div>
                            </div>
                        </form>
                    @else
                        <div class="mb-6 rounded-2xl border-2 border-dashed border-paper-300 bg-paper-50 px-4 py-5 text-center">
                            <p class="text-sm font-medium text-ink/60">
                                {{ __('f1e14398-810e-4a1d-94c0-55136d0f302c') }}
                                <a href="{{ route('login') }}" class="font-bold text-rose-600 underline underline-offset-2">{{ __('307a6cf6-f423-4f3d-95e4-9ef9447ab520') }}</a>
                                {{ __('8a0189c9-a85e-45bb-8c02-8111dc411b40') }}
                            </p>
                        </div>
                    @endauth

                    @if($comments->isNotEmpty())
                        <ul class="space-y-4">
                            @foreach($comments as $comment)
                                <li wire:key="comment-{{ $comment->id }}" class="flex items-start gap-3">
                                    <img src="{{ $comment->user->avatar_url }}" alt="" class="mt-1 h-9 w-9 shrink-0 rounded-full object-cover ring-2 ring-paper-200">
                                    <div class="min-w-0 flex-1 rounded-2xl rounded-tl-none bg-paper-50 px-4 py-3 ring-1 ring-paper-200">
                                        <div class="mb-0.5 flex items-center justify-between gap-2">
                                            <span class="truncate text-xs font-bold text-ink">{{ $comment->user->name }}</span>
                                            <span class="shrink-0 text-[10px] text-ink/40">{{ $comment->created_at->diffForHumans() }}</span>
                                        </div>
                                        <p class="font-hand text-xl leading-snug text-ink/80 break-words">{{ $comment->comment }}</p>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="py-4 text-center text-sm italic text-ink/40">{{ __('edcd92ec-d7d9-4968-983f-6293fd243e0a') }}</p>
                    @endif
                </section>
            </div>
        </div>
    </div>

    {{-- Xem ảnh lớn --}}
    <template x-teleport="body">
        <div x-show="photo" x-transition.opacity
             class="fixed inset-0 z-[1000] flex items-center justify-center bg-ink/95 p-4"
             role="dialog" aria-modal="true" aria-label="{{ __('97fcd769-455a-4f22-926e-45ab5789e3dc') }}"
             @keydown.escape.window="photo = null" @click.self="photo = null" style="display: none;">
            <button type="button" @click="photo = null" aria-label="{{ __('c9ea9c79-6526-4587-932f-46a47cdc221c') }}"
                class="absolute right-5 top-5 flex h-11 w-11 items-center justify-center rounded-full bg-white/10 text-xl text-white transition hover:bg-white/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-white">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
            <img :src="photo" alt="" class="max-h-full max-w-full rounded-lg object-contain shadow-2xl">
        </div>
    </template>

    <style>
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        @keyframes heartbeat {
            0% { transform: scale(1); }
            25% { transform: scale(1.3); }
            50% { transform: scale(1); }
            75% { transform: scale(1.2); }
            100% { transform: scale(1); }
        }
        .animate-heartbeat { animation: heartbeat 0.6s ease-in-out; }
        html { scroll-behavior: smooth; }
        @media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } }
    </style>
</div>
