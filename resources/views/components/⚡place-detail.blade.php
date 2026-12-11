<?php

use Livewire\Component;
use App\Models\Place;
use App\Services\Community\PlaceEngagementService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

new class extends Component {
    public $place;
    public $commentBody = '';

    public $lightboxImages = [];
    public $lightboxIndex = null;

    protected PlaceEngagementService $engagement;

    public function boot(PlaceEngagementService $engagement)
    {
        $this->engagement = $engagement;
    }

    public function mount(Place $place )
    {
        $this->place = $place;
        $sortedImages = $place->images->sortByDesc('is_primary')->values();
        $this->lightboxImages = $sortedImages->map(fn($img) => Storage::url($img->image))->toArray();
    }

    public function toggleLike()
    {
        if (!Auth::check()) return redirect()->route('login');

        $this->engagement->toggleLike(Auth::user(), $this->place);

        $this->place->load('likes');
    }

    public function sendComment()
    {
        if (!Auth::check()) return;

        $this->validate(
            [
                'commentBody' => 'required|min:3|max:1000'
            ],
            [
                'commentBody.required' => __('2fcf992a-4b97-4690-8648-5e88ad667566'),
                'commentBody.min'      => __('da654a47-8131-4b3a-994b-ec030ef4b1e3'),
                'commentBody.max'      => __('7957c6b6-12e6-4cc3-929f-dff48cfec174'),
            ]
        );

        $this->engagement->comment(Auth::user(), $this->place, $this->commentBody);

        $this->commentBody = '';
        $this->place->load('comments.user');
    }

    public function openLightbox($index)
    {
        $this->lightboxIndex = $index;
    }

    public function closeLightbox()
    {
        $this->lightboxIndex = null;
    }

    public function nextImage()
    {
        if (!empty($this->lightboxImages)) {
            $this->lightboxIndex = ($this->lightboxIndex + 1) % count($this->lightboxImages);
        }
    }

    public function prevImage()
    {
        if (!empty($this->lightboxImages)) {
            $this->lightboxIndex = ($this->lightboxIndex - 1 + count($this->lightboxImages)) % count($this->lightboxImages);
        }
    }

    public function sharePlace()
    {
        $url = route('place.detail', $this->place->slug);
        $this->dispatch('openShareModal', url: $url, title: $this->place->title);
    }
};
?>

@php
    $sortedImages = $place->images->sortByDesc('is_primary')->values();
    $isLiked = $place->isLikedBy(Auth::user());
    $pinTones = ['text-rose-500', 'text-stamp-gold', 'text-stamp-teal', 'text-sky-500', 'text-rose-400'];
    $tilts = ['-rotate-2', 'rotate-2', '-rotate-1', 'rotate-3', 'rotate-1', '-rotate-3'];
    $noteTones = ['bg-amber-100', 'bg-rose-100', 'bg-sky-100', 'bg-teal-100', 'bg-lime-100'];
@endphp

<div class="ck-paper -mx-4 md:mx-0 -mt-4 min-h-screen px-4 md:px-6 lg:px-8 pt-5 md:pt-8 pb-14">
    <div class="max-w-6xl mx-auto">

        <a href="{{ route('place.index') }}" class="ck-focus mb-4 inline-flex items-center gap-2 rounded-full px-1 text-xs font-bold text-ink/60 transition hover:text-rose-600">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> {{ __('7b9b7618-e534-4ea0-b0df-e1e7f2d804aa') }}
        </a>

        {{-- ============ TIÊU ĐỀ ============ --}}
        <header class="mb-6 md:mb-8 space-y-3">
            <div class="flex flex-wrap items-center gap-2">
                @if($place->category)
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-ink shadow-sm ring-1 ring-ink/5">
                        @if($place->category->icon)<span aria-hidden="true">{{ $place->category->icon }}</span>@endif
                        {{ $place->category->name }}
                    </span>
                @endif
                @if($place->province)
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-3 py-1 text-[11px] font-bold text-rose-600">
                        <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                        {{ $place->address ? $place->address . ', ' : '' }}{{ $place->province->name }}
                    </span>
                @endif
            </div>
            <h1 class="ck-heading text-3xl sm:text-4xl lg:text-5xl">{{ $place->title }}</h1>
            <p class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs font-semibold text-ink/50">
                <span><i class="fa-regular fa-heart mr-1" aria-hidden="true"></i>{{ number_format($place->likes->count()) }} {{ __('cae8fe84-1eaa-44a7-9eac-789987bfe2aa') }}</span>
                <span><i class="fa-regular fa-comment mr-1" aria-hidden="true"></i>{{ number_format($place->comments->count()) }} {{ __('9cbf673b-41e4-4dd3-bce4-e3260543005f') }}</span>
                <span><i class="fa-regular fa-eye mr-1" aria-hidden="true"></i>{{ number_format($place->views ?? 0) }} {{ __('4c060343-f43f-4f04-bc46-a6953729e415') }}</span>
            </p>
            <div class="flex gap-2 lg:hidden">
                <button type="button" wire:click="toggleLike" wire:loading.attr="disabled" wire:target="toggleLike"
                    aria-pressed="{{ $isLiked ? 'true' : 'false' }}"
                    class="ck-focus flex flex-1 items-center justify-center gap-2 rounded-2xl px-4 py-2.5 text-sm font-bold transition active:scale-95 disabled:opacity-70
                    {{ $isLiked ? 'bg-rose-500 text-white shadow-md shadow-rose-500/30' : 'bg-white text-ink ring-1 ring-ink/10' }}">
                    <i class="{{ $isLiked ? 'fa-solid' : 'fa-regular' }} fa-heart" aria-hidden="true"></i>
                    <span class="tabular-nums">{{ number_format($place->likes->count()) }}</span>
                    <span class="sr-only">{{ __('cae8fe84-1eaa-44a7-9eac-789987bfe2aa') }}</span>
                </button>
                <button type="button" wire:click="sharePlace"
                    class="ck-focus flex flex-1 items-center justify-center gap-2 rounded-2xl bg-stamp-gold px-4 py-2.5 text-sm font-bold text-ink transition active:scale-95">
                    <i class="fa-solid fa-share-nodes" aria-hidden="true"></i> {{ __('cfefd78a-10e5-45d9-b007-01544396ac2c') }}
                </button>
            </div>
        </header>

        {{-- ============ BỨC TƯỜNG ẢNH GHIM ============ --}}
        <section aria-labelledby="pin-wall-title" class="rounded-[2rem] bg-[#7A4E2D] p-2.5 md:p-3.5 shadow-[0_30px_60px_-30px_rgba(60,35,15,0.7)]">
            <div class="ck-cork relative rounded-[1.5rem] px-4 pb-8 pt-6 sm:px-8 md:px-10 md:pb-12 md:pt-8">
                <div class="mb-6 md:mb-8 flex flex-wrap items-center justify-between gap-2">
                    <h2 id="pin-wall-title" class="relative -rotate-1 bg-white/90 px-4 py-1.5 font-hand text-2xl text-ink shadow-md">
                        <span class="ck-pin text-rose-500" aria-hidden="true"></span>
                        {{ __('8609814c-937b-479f-aac5-7294d25b95b7') }} · {{ $sortedImages->count() }} {{ __('731dd920-af4a-4591-b4b8-9de532d625ea') }}
                    </h2>
                    @if($sortedImages->isNotEmpty())
                        <p class="rounded-full bg-black/20 px-3 py-1 text-[11px] font-semibold text-white/90">
                            <i class="fa-solid fa-magnifying-glass-plus mr-1" aria-hidden="true"></i>{{ __('9f88a6ac-0981-4d4d-ba67-f95d13f20303') }}
                        </p>
                    @endif
                </div>

                @if($sortedImages->isNotEmpty())
                    <ul class="grid grid-cols-2 md:grid-cols-4 gap-x-5 gap-y-8 sm:gap-x-8 sm:gap-y-10">
                        @foreach($sortedImages as $index => $image)
                            <li class="{{ $index === 0 ? 'col-span-2 row-span-2' : '' }}">
                                <button type="button" wire:click="openLightbox({{ $index }})"
                                    aria-label="{{ __('0333c9c1-d227-44a1-8dd4-762713132510', ['n' => $index + 1]) }} — {{ $place->title }}"
                                    class="group relative block w-full bg-white p-2 pb-9 sm:p-2.5 sm:pb-11 text-left shadow-[4px_10px_20px_-6px_rgba(40,20,5,0.55)] transition duration-300 hover:z-10 hover:rotate-0 hover:scale-[1.03] focus:outline-none focus-visible:rotate-0 focus-visible:ring-4 focus-visible:ring-white/80 cursor-zoom-in {{ $tilts[$index % count($tilts)] }}">
                                    <span class="ck-pin {{ $pinTones[$index % count($pinTones)] }}" aria-hidden="true"></span>
                                    <span class="relative block aspect-square overflow-hidden bg-paper-200">
                                        <span class="absolute inset-0 flex items-center justify-center text-ink/20" aria-hidden="true"><i class="fa-regular fa-image text-3xl"></i></span>
                                        @php
                                            $smallImage = \App\Services\Media\ImageUploadService::variantPath($image->image, 320);
                                            $mediumImage = \App\Services\Media\ImageUploadService::variantPath($image->image, 768);
                                        @endphp
                                        <img src="{{ \App\Services\Media\ImageUploadService::publicUrl($mediumImage) }}" alt="" loading="{{ $index === 0 ? 'eager' : 'lazy' }}" decoding="async"
                                             @if($index === 0) fetchpriority="high" @endif
                                             @if($mediumImage !== $image->image)
                                                 srcset="{{ \App\Services\Media\ImageUploadService::publicUrl($smallImage) }} 320w, {{ \App\Services\Media\ImageUploadService::publicUrl($mediumImage) }} 768w"
                                                 sizes="(min-width: 1024px) 23vw, 33vw"
                                             @endif
                                             class="relative h-full w-full object-cover transition-transform duration-700 group-hover:scale-105">
                                    </span>
                                    <span class="absolute inset-x-2 bottom-1.5 sm:bottom-2 flex items-center justify-between gap-2 font-hand text-ink/70 {{ $index === 0 ? 'text-2xl sm:text-3xl' : 'text-lg sm:text-xl' }}">
                                        <span class="truncate">{{ $image->is_primary ? __('f37c6d22-4a8f-46ad-a6e3-2514ef564893') : '#'.($index + 1) }}</span>
                                        @if($index === 0 && $place->province)
                                            <span class="truncate text-base text-rose-500">{{ $place->province->name }}</span>
                                        @endif
                                    </span>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="flex flex-col items-center gap-3 py-10 text-center">
                        <span class="relative block h-36 w-32 -rotate-3 bg-white/80 p-2 pb-8 shadow-lg" aria-hidden="true">
                            <span class="ck-pin text-rose-500"></span>
                            <span class="flex h-full w-full items-center justify-center border-2 border-dashed border-ink/15 text-ink/25"><i class="fa-regular fa-image text-3xl"></i></span>
                        </span>
                        <p class="rounded-full bg-black/25 px-4 py-1.5 text-sm font-semibold text-white">{{ __('feb31bff-922e-4af8-a299-e95519476c79') }}</p>
                    </div>
                @endif
            </div>
        </section>

        <div class="mt-10 md:mt-14 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

            <div class="lg:col-span-7 space-y-10 min-w-0">
                {{-- ============ TỜ NOTE HỒI ỨC ============ --}}
                <section aria-labelledby="memory-title" class="relative mx-1 -rotate-[0.6deg] bg-amber-50 px-6 pb-7 pt-9 shadow-[0_18px_40px_-20px_rgba(20,33,61,0.45)] md:px-10 md:pt-11">
                    <span class="absolute -top-3 left-1/2 h-6 w-24 -translate-x-1/2 rotate-[-3deg] bg-paper-200/90 shadow-sm" aria-hidden="true"></span>
                    <span class="absolute inset-y-0 left-5 border-l-2 border-rose-300/60 md:left-8" aria-hidden="true"></span>

                    <h2 id="memory-title" class="mb-3 pl-3 md:pl-2 text-[11px] font-bold uppercase tracking-[0.25em] text-rose-500">
                        <i class="fa-solid fa-feather-pointed mr-1" aria-hidden="true"></i>{{ __('f18aed2f-0067-4508-bffa-468d20164e24') }}
                    </h2>
                    @if(filled($place->description))
                        <p class="pl-3 md:pl-2 font-hand text-[1.45rem] leading-[28px] text-ink/85 whitespace-pre-line break-words" style="background-image: repeating-linear-gradient(to bottom, transparent 0 27px, rgba(20,33,61,0.12) 27px 28px);">{{ trim($place->description) }}</p>
                    @else
                        <p class="pl-3 md:pl-2 font-hand text-xl leading-[28px] text-ink/40">{{ __('21a5c73d-d6c2-4adc-9818-0d7b4adeb325') }}</p>
                    @endif

                    <a href="{{ route('user.profile', ['id' => $place->user->id]) }}" class="ck-focus group/author mt-6 ml-auto flex w-fit items-center gap-2.5 rounded-xl">
                        <span class="text-right leading-tight">
                            <span class="block font-hand text-2xl text-ink group-hover/author:text-rose-600">— {{ $place->user->name }}</span>
                            <span class="block text-[11px] text-ink/40">{{ __('d2cea948-ea93-4840-b181-6b955d3d2884') }} · {{ $place->created_at->format('d/m/Y') }}</span>
                        </span>
                        <img src="{{ $place->user->avatar_url }}" alt="" class="h-11 w-11 rounded-full object-cover ring-2 ring-white shadow">
                    </a>
                </section>

                {{-- ============ LỜI NHẮN TRÊN TƯỜNG ============ --}}
                <section aria-labelledby="wall-notes-title" class="rounded-3xl bg-white p-5 md:p-8 shadow-[0_18px_40px_-26px_rgba(20,33,61,0.35)] ring-1 ring-ink/5">
                    <div class="mb-5 flex items-end justify-between gap-3">
                        <div>
                            <span class="ck-eyebrow">{{ __('bc116787-acd2-4c80-a483-eb50fc783f62') }}</span>
                            <h2 id="wall-notes-title" class="ck-heading mt-1 text-2xl">{{ __('23e2231f-7f3a-4927-85a0-eb2a708d4863') }}</h2>
                        </div>
                        <span class="rounded-full bg-paper-100 px-3 py-1 text-xs font-bold text-ink/60 tabular-nums">{{ $place->comments->count() }}</span>
                    </div>

                    @auth
                        <form wire:submit.prevent="sendComment" class="mb-7 flex gap-3">
                            <img src="{{ auth()->user()->avatar_url }}" alt="" class="hidden sm:block h-11 w-11 shrink-0 rounded-full object-cover ring-2 ring-paper-200">
                            <div class="flex-1">
                                <label for="place-comment" class="sr-only">{{ __('d275e0c4-01b5-4fd2-8fe4-54928f8f4681') }}</label>
                                <textarea id="place-comment" wire:model="commentBody" rows="3" maxlength="1000"
                                    placeholder="{{ __('d275e0c4-01b5-4fd2-8fe4-54928f8f4681') }}"
                                    @error('commentBody') aria-invalid="true" aria-describedby="place-comment-error" @enderror
                                    class="ck-ruled w-full resize-none rounded-2xl border-paper-300 px-4 py-3 text-sm leading-[28px] text-ink placeholder:text-ink/40 focus:border-rose-400 focus:ring-4 focus:ring-rose-500/10"></textarea>
                                <div class="mt-2 flex items-center justify-between gap-3">
                                    <p id="place-comment-error" class="text-xs text-rose-600" role="alert">@error('commentBody') {{ $message }} @enderror</p>
                                    <button type="submit" wire:loading.attr="disabled" wire:target="sendComment"
                                        class="ck-focus inline-flex shrink-0 items-center gap-2 rounded-xl bg-ink px-5 py-2.5 text-xs font-bold uppercase tracking-wider text-white transition hover:bg-rose-500 disabled:opacity-60">
                                        <i wire:loading.remove wire:target="sendComment" class="fa-solid fa-thumbtack" aria-hidden="true"></i>
                                        <i wire:loading wire:target="sendComment" class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                        {{ __('ed35ec33-e6d6-4499-ab51-0eeae2388ee9') }}
                                    </button>
                                </div>
                            </div>
                        </form>
                    @else
                        <div class="mb-7 rounded-2xl border-2 border-dashed border-paper-300 bg-paper-50 px-4 py-5 text-center">
                            <p class="text-sm font-medium text-ink/60">
                                {{ __('f1e14398-810e-4a1d-94c0-55136d0f302c') }}
                                <a href="{{ route('login') }}" class="font-bold text-rose-600 underline underline-offset-2">{{ __('307a6cf6-f423-4f3d-95e4-9ef9447ab520') }}</a>
                                {{ __('8a0189c9-a85e-45bb-8c02-8111dc411b40') }}
                            </p>
                        </div>
                    @endauth

                    @if($place->comments->isNotEmpty())
                        <ul class="grid grid-cols-1 sm:grid-cols-2 gap-x-5 gap-y-7 pt-2">
                            @foreach($place->comments as $comment)
                                <li wire:key="place-comment-{{ $comment->id }}"
                                    class="relative px-4 pb-4 pt-5 shadow-[3px_8px_16px_-8px_rgba(20,33,61,0.45)] {{ $noteTones[$loop->index % count($noteTones)] }} {{ $loop->odd ? '-rotate-1' : 'rotate-1' }}">
                                    <span class="ck-pin {{ $pinTones[$loop->index % count($pinTones)] }}" aria-hidden="true"></span>
                                    <p class="font-hand text-xl leading-snug text-ink/85 break-words">{{ $comment->content }}</p>
                                    <div class="mt-3 flex items-center gap-2">
                                        <img src="{{ $comment->user->avatar_url }}" alt="" class="h-6 w-6 rounded-full object-cover ring-1 ring-white">
                                        <span class="min-w-0 flex-1 truncate text-xs font-bold text-ink/70">{{ $comment->user->name }}</span>
                                        <span class="shrink-0 text-[10px] text-ink/40">{{ $comment->created_at->diffForHumans() }}</span>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="py-4 text-center text-sm italic text-ink/40">{{ __('06931624-7d66-488f-a6dc-8897f44d8623') }}</p>
                    @endif
                </section>
            </div>

            {{-- ============ CỘT THÔNG TIN ============ --}}
            <aside class="lg:col-span-5 lg:sticky lg:top-24 space-y-6">
                <div class="hidden lg:block rounded-3xl bg-ink p-5 text-white shadow-[0_25px_50px_-25px_rgba(14,24,48,0.6)]">
                    <a href="{{ route('user.profile', ['id' => $place->user->id]) }}" class="group/author flex items-center gap-3 rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-white">
                        <img src="{{ $place->user->avatar_url }}" alt="" class="h-12 w-12 rounded-full object-cover ring-2 ring-stamp-gold/60">
                        <span class="min-w-0 leading-tight">
                            <span class="block text-[11px] uppercase tracking-wider text-white/50">{{ __('d2cea948-ea93-4840-b181-6b955d3d2884') }}</span>
                            <span class="font-bold group-hover/author:text-rose-200">{{ $place->user->name }}</span>
                            @if($place->user->is_verified)<i class="fa-solid fa-circle-check text-xs text-rose-400" aria-label="Đã xác thực"></i>@endif
                        </span>
                    </a>
                    <div class="mt-5 grid grid-cols-2 gap-2">
                        <button type="button" wire:click="toggleLike" wire:loading.attr="disabled" wire:target="toggleLike"
                            aria-pressed="{{ $isLiked ? 'true' : 'false' }}"
                            class="flex items-center justify-center gap-2 rounded-2xl px-4 py-3 text-sm font-bold transition active:scale-95 disabled:opacity-70 focus:outline-none focus-visible:ring-2 focus-visible:ring-white
                            {{ $isLiked ? 'bg-rose-500 text-white shadow-lg shadow-rose-500/30' : 'bg-white/10 hover:bg-white/20' }}">
                            <i wire:loading.remove wire:target="toggleLike" class="{{ $isLiked ? 'fa-solid' : 'fa-regular' }} fa-heart" aria-hidden="true"></i>
                            <i wire:loading wire:target="toggleLike" class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                            <span class="tabular-nums">{{ number_format($place->likes->count()) }}</span>
                            <span class="sr-only">{{ __('cae8fe84-1eaa-44a7-9eac-789987bfe2aa') }}</span>
                        </button>
                        <button type="button" wire:click="sharePlace"
                            class="flex items-center justify-center gap-2 rounded-2xl bg-stamp-gold px-4 py-3 text-sm font-bold text-ink transition hover:brightness-110 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-white">
                            <i class="fa-solid fa-share-nodes" aria-hidden="true"></i> {{ __('cfefd78a-10e5-45d9-b007-01544396ac2c') }}
                        </button>
                    </div>
                </div>

                @if($place->lat && $place->lng)
                    <div class="rounded-3xl bg-white p-4 shadow-[0_18px_40px_-26px_rgba(20,33,61,0.35)] ring-1 ring-ink/5">
                        <h2 class="mb-3 flex items-center gap-2 px-1 text-[11px] font-bold uppercase tracking-[0.2em] text-rose-500">
                            <i class="fa-solid fa-map-location-dot" aria-hidden="true"></i> {{ __('c0c62471-bd9a-4eeb-90d8-f1f650a218f7') }}
                        </h2>
                        <div class="relative overflow-hidden rounded-2xl bg-paper-100 ring-1 ring-paper-200">
                            <span class="absolute inset-0 flex flex-col items-center justify-center gap-1 text-ink/30" aria-hidden="true">
                                <i class="fa-solid fa-map-location-dot text-3xl"></i>
                                <span class="font-mono text-[11px]">{{ $place->lat }}, {{ $place->lng }}</span>
                            </span>
                            <iframe title="{{ __('c585d9e5-e122-4f10-9e78-20f4f9c3096d', ['name' => $place->title]) }}" loading="lazy"
                                class="relative block h-64 w-full border-0"
                                src="https://www.openstreetmap.org/export/embed.html?bbox={{ $place->lng-0.01 }}%2C{{ $place->lat-0.01 }}%2C{{ $place->lng+0.01 }}%2C{{ $place->lat+0.01 }}&amp;layer=mapnik&amp;marker={{ $place->lat }}%2C{{ $place->lng }}"
                                allowfullscreen></iframe>
                        </div>
                        <a href="https://www.google.com/maps/search/?api=1&query={{ $place->lat }},{{ $place->lng }}"
                           target="_blank" rel="noopener noreferrer"
                           class="ck-focus mt-3 flex w-full items-center justify-center gap-2 rounded-2xl bg-sky-50 py-3 text-xs font-bold text-sky-700 transition hover:bg-sky-100">
                            <i class="fa-solid fa-diamond-turn-right" aria-hidden="true"></i> {{ __('08130e04-5a55-4260-9bec-51eb905f961c') }}
                            <i class="fa-solid fa-arrow-up-right-from-square text-[10px]" aria-hidden="true"></i>
                        </a>
                    </div>
                @endif
            </aside>
        </div>
    </div>

    {{-- ============ XEM ẢNH LỚN ============ --}}
    @if($lightboxIndex !== null && isset($lightboxImages[$lightboxIndex]))
        <div class="fixed inset-0 z-[100] flex items-center justify-center bg-ink/95 backdrop-blur-md"
             role="dialog" aria-modal="true" aria-label="{{ __('0333c9c1-d227-44a1-8dd4-762713132510', ['n' => $lightboxIndex + 1]) }}"
             tabindex="-1" x-data x-init="$nextTick(() => $el.focus())"
             @keydown.escape="$wire.closeLightbox()"
             @keydown.arrow-left="$wire.prevImage()"
             @keydown.arrow-right="$wire.nextImage()"
             wire:click="closeLightbox">

            <button type="button" wire:click.stop="closeLightbox" aria-label="{{ __('b168a162-b24d-4158-a9ae-c3847e4ea0c1') }}"
                class="absolute right-4 top-4 md:right-8 md:top-6 z-[110] flex h-11 w-11 items-center justify-center rounded-full bg-white/10 text-xl text-white transition hover:bg-white/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-white">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>

            @if(count($lightboxImages) > 1)
                <button type="button" wire:click.stop="prevImage" aria-label="{{ __('504b901b-4c89-4568-b0f9-bc61e2826ba8') }}"
                    class="absolute left-3 md:left-8 top-1/2 z-[110] flex h-12 w-12 -translate-y-1/2 items-center justify-center rounded-full bg-white/10 text-xl text-white transition hover:bg-white/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-white">
                    <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
                </button>
                <button type="button" wire:click.stop="nextImage" aria-label="{{ __('446737da-e24d-4c9c-883d-67039c3f276f') }}"
                    class="absolute right-3 md:right-8 top-1/2 z-[110] flex h-12 w-12 -translate-y-1/2 items-center justify-center rounded-full bg-white/10 text-xl text-white transition hover:bg-white/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-white">
                    <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                </button>
            @endif

            <div class="relative mx-14 max-w-4xl bg-white p-2.5 pb-3 shadow-2xl md:mx-24 md:p-3"
                 wire:click.stop
                 x-data="{
                    startX: 0,
                    endX: 0,
                    handleTouchStart(e) { this.startX = e.touches[0].clientX; },
                    handleTouchEnd(e) {
                        this.endX = e.changedTouches[0].clientX;
                        if (this.startX - this.endX > 50) { $wire.nextImage(); }
                        else if (this.endX - this.startX > 50) { $wire.prevImage(); }
                    },
                    handleMouseDown(e) { this.startX = e.clientX; },
                    handleMouseUp(e) {
                        this.endX = e.clientX;
                        if (this.startX - this.endX > 50) { $wire.nextImage(); }
                        else if (this.endX - this.startX > 50) { $wire.prevImage(); }
                    }
                 }"
                 @touchstart="handleTouchStart($event)"
                 @touchend="handleTouchEnd($event)"
                 @mousedown="handleMouseDown($event)"
                 @mouseup="handleMouseUp($event)"
                 style="cursor: grab;">

                <span class="ck-pin text-rose-500" aria-hidden="true"></span>
                <div class="relative">
                    <img src="{{ $lightboxImages[$lightboxIndex] }}" alt="{{ $place->title }} — {{ $lightboxIndex + 1 }}/{{ count($lightboxImages) }}"
                         class="block max-h-[72vh] w-auto max-w-full select-none object-contain pointer-events-none">
                    <div wire:loading.flex wire:target="nextImage, prevImage" class="absolute inset-0 items-center justify-center bg-white/40">
                        <i class="fa-solid fa-spinner fa-spin text-2xl text-ink/70" aria-hidden="true"></i>
                    </div>
                </div>

                <div class="mt-2 flex items-center justify-between gap-4 px-1">
                    <span class="font-hand text-xl text-ink/70 tabular-nums">{{ $lightboxIndex + 1 }} / {{ count($lightboxImages) }}</span>
                    <a href="{{ $lightboxImages[$lightboxIndex] }}" download
                       class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-[11px] font-bold text-ink/60 transition hover:text-rose-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-400">
                        <i class="fa-solid fa-download" aria-hidden="true"></i> {{ __('5118a6c3-9540-4ccc-ad2c-0d1900aae04c') }}
                    </a>
                </div>
            </div>
        </div>
    @endif
</div>
