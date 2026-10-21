<?php

use Livewire\Component;
use App\Models\Place;
use App\Models\PlaceComment;
use App\Models\FavoritePlace;
use App\Models\Notification;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
    public Place $item;
    public $activeCommentsForPlace = [];
    public $newCommentContent = [];

    public function mount(Place $item)
    {
        $this->item = $item;
    }

    public function sharePlace($placeId)
    {
        $place = Place::findOrFail($placeId);
        $url = route('place.detail', ['slug' => $place->slug]);
        $this->dispatch('openShareModal', url: $url, title: $place->title);
    }

    public function toggleFavorite($placeId)
    {
        if (!Auth::check()) {
            $this->dispatch('notify', ['type' => 'error', 'message' => __('Vui lòng đăng nhập để lưu địa điểm')]);
            return;
        }

        $user = Auth::user();
        $favorite = FavoritePlace::where('user_id', $user->id)
                                ->where('place_id', $placeId)
                                ->first();

        if ($favorite) {
            $favorite->delete();
            $this->dispatch('notify', ['message' => 'Đã xóa địa điểm checkin khỏi mục yêu thích 🗑️', 'type' => 'info']);
        } else {
            FavoritePlace::create([
                'user_id' => $user->id,
                'place_id' => $placeId
            ]);

            if ($this->item->user_id !== $user->id) {
                Notification::create([
                    'user_id'    => $this->item->user_id,
                    'title'      => 'Lưu địa điểm mới 📌',
                    'content'    => $user->name . ' đã lưu địa điểm của bạn: "' . Str::limit($this->item->title, 30) . '"',
                    'icon'       => 'fa-solid fa-bookmark text-amber-500',
                    'type'       => Notification::TYPE_INFO,
                    'action_url' => route('place.detail', $this->item->slug),
                ]);
            }

            $this->dispatch('notify', ['message' => 'Đã thêm địa điểm checkin vào mục yêu thích 🎉', 'type' => 'info']);
        }
        $this->dispatch('favoriteUpdated');
    }

    public function toggleLike($placeId)
    {
        if (!Auth::check()) {
            $this->dispatch('notify', ['type' => 'error', 'message' => __('56a12d56-d0dc-4bda-a7d7-82889337fe89')]);
            return;
        }

        $place = Place::findOrFail($placeId);
        $user = Auth::user();
        $actionUrl = route('place.detail', ['slug' => $place->slug]);

        if ($place->isLikedBy($user)) {
            if ($place->user_id && $place->user_id !== $user->id) {
                Notification::where('user_id', $place->user_id)
                    ->where('action_url', $actionUrl)
                    ->where('type', Notification::TYPE_INFO)
                    ->where('content', 'like', '%' . $user->name . '%')
                    ->where('title', 'like', '%Lượt thích mới%')
                    ->delete();
            }

            $place->likes()->where('user_id', $user->id)->delete();
        } else {
            $place->likes()->create([
                'user_id' => $user->id
            ]);

            if ($place->user_id && $place->user_id !== $user->id) {
                $actorName = $user->name;
                $postTitle = Str::limit($place->title, 25);

                $recentNotification = Notification::where('user_id', $place->user_id)
                    ->where('action_url', $actionUrl)
                    ->where('title', 'like', '%Lượt thích mới%')
                    ->where('created_at', '>=', now()->subHours(24))
                    ->first();

                if ($recentNotification) {
                    $recentNotification->update([
                        'content'    => "$actorName và những người khác đã thích bài viết của bạn: \"$postTitle\"",
                        'created_at' => now(),
                        'read_at'    => null
                    ]);
                } else {
                    Notification::create([
                        'user_id'    => $place->user_id,
                        'title'      => 'Lượt thích mới ❤️',
                        'content'    => "$actorName đã thích bài viết của bạn: \"$postTitle\"",
                        'icon'       => 'fa-solid fa-heart text-rose-500',
                        'type'       => Notification::TYPE_INFO,
                        'action_url' => $actionUrl,
                    ]);
                }
            }
        }
    }

    public function toggleComments($placeId)
    {
        if (in_array($placeId, $this->activeCommentsForPlace)) {
            $this->activeCommentsForPlace = array_diff($this->activeCommentsForPlace, [$placeId]);
        } else {
            $this->activeCommentsForPlace[] = $placeId;
        }
    }

    public function addComment($placeId)
    {
        if (!Auth::check()) {
            return $this->dispatch('notify', ['type' => 'error', 'message' => __('aa04cd8a-9335-46e5-9182-f5bbd6cc956d')]);
        }

        $content = trim($this->newCommentContent[$placeId] ?? '');
        if (empty($content)) return;

        PlaceComment::create([
            'user_id' => Auth::id(),
            'place_id' => $placeId,
            'content' => $content
        ]);

        if ($this->item->user_id !== Auth::id()) {
            Notification::create([
                'user_id'    => $this->item->user_id,
                'title'      => __('Thông báo mới'),
                'content'    => Auth::user()->name . ' ' . __('đã bình luận về bài viết của bạn: ') . '"' . Str::limit($this->item->title, 30) . '"',
                'icon'       => 'fa-regular fa-comment',
                'type'       => Notification::TYPE_INFO,
                'action_url' => route('place.detail', $this->item->slug),
            ]);
        }

        $this->newCommentContent[$placeId] = '';

        if (!in_array($placeId, $this->activeCommentsForPlace)) {
            $this->activeCommentsForPlace[] = $placeId;
        }
    }

};
?>

@php
    $isFavorited = Auth::check() && $item->isFavoritedBy(Auth::user());
    $isLiked = Auth::check() && $item->isLikedBy(Auth::user());
    $likesCount = $item->likes()->count();
    $commentsOpen = in_array($item->id, $activeCommentsForPlace);
    $coverImage = $item->images->first();
@endphp

<article class="group/card rounded-[1.75rem] bg-white p-2.5 shadow-[0_18px_40px_-24px_rgba(20,33,61,0.4)] ring-1 ring-ink/5 transition-shadow duration-300 hover:shadow-[0_24px_50px_-22px_rgba(20,33,61,0.5)]">

    {{-- Mặt ảnh của bưu thiếp --}}
    <div class="relative">
        <a href="{{ route('place.detail', $item->slug) }}" class="ck-focus block overflow-hidden rounded-[1.3rem] bg-paper-200 aspect-[4/3]">
            @if($coverImage)
                <img src="{{ asset('storage/' . $coverImage->image) }}" alt="{{ $item->title }}" loading="lazy"
                     class="h-full w-full object-cover transition-transform duration-700 group-hover/card:scale-105">
            @else
                <span class="flex h-full w-full items-center justify-center text-ink/25">
                    <i class="fa-solid fa-mountain-sun text-4xl" aria-hidden="true"></i>
                </span>
            @endif
        </a>

        @if($item->category)
            <span class="pointer-events-none absolute left-3 top-3 rounded-full bg-white/90 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-ink shadow-sm backdrop-blur">
                {{ $item->category->name }}
            </span>
        @endif

        <button type="button" wire:click.stop.prevent="toggleFavorite('{{ $item->id }}')"
            aria-pressed="{{ $isFavorited ? 'true' : 'false' }}"
            aria-label="{{ __('81f9caf3-0462-49b1-98e9-6bf4bd7a1fbc') }}"
            title="{{ __('81f9caf3-0462-49b1-98e9-6bf4bd7a1fbc') }}"
            class="absolute right-3 top-3 z-10 flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-bold shadow-md backdrop-blur-md transition active:scale-90 focus:outline-none focus-visible:ring-2 focus-visible:ring-white
            {{ $isFavorited ? 'bg-amber-500 text-white' : 'bg-ink/50 text-white hover:bg-ink/70' }}">
            <i class="{{ $isFavorited ? 'fa-solid' : 'fa-regular' }} fa-bookmark text-[11px]" aria-hidden="true"></i>
            <span>{{ $item->favoritePlaces->count() }}</span>
        </button>

        {{-- Dấu bưu điện tỉnh thành --}}
        @if($item->province)
            <span class="ck-postmark pointer-events-none absolute -bottom-5 right-4 h-[70px] w-[70px] border-rose-400 bg-white/95 p-1 text-rose-500 shadow-sm">
                <span class="text-[6px] tracking-[0.2em] opacity-70">Việt Nam</span>
                <span class="my-0.5 line-clamp-2 text-[9px] leading-tight normal-case">{{ $item->province->name }}</span>
                <span class="text-[6px] tracking-[0.2em] opacity-70">{{ $item->created_at->format('m·Y') }}</span>
            </span>
        @endif
    </div>

    {{-- Mặt chữ của bưu thiếp --}}
    <div class="px-2.5 pb-1 pt-4">
        <h3 class="pr-16 font-display text-xl font-semibold leading-snug text-ink line-clamp-2">
            <a href="{{ route('place.detail', $item->slug) }}" class="hover:text-rose-600 focus:outline-none focus-visible:underline">{{ $item->title }}</a>
        </h3>
        @if($item->description)
            <p class="mt-1.5 text-sm leading-relaxed text-ink/60 line-clamp-2">{{ $item->description }}</p>
        @endif

        <a href="{{ route('user.profile', $item->user->id) }}" class="ck-focus group/author mt-4 flex items-center gap-2.5 rounded-xl">
            <img src="{{ $item->user->avatar_url }}" alt="" class="h-8 w-8 rounded-full object-cover ring-2 ring-paper-200">
            <span class="min-w-0 text-xs leading-tight">
                <span class="text-ink/40">{{ __('84becada-ecdd-4daf-b8fc-30dbed390f4c') }}</span>
                <span class="font-bold text-ink group-hover/author:text-rose-600">{{ $item->user->name }}</span>
                @if($item->user->is_verified)
                    <i class="fa-solid fa-circle-check text-[10px] text-rose-500" title="Đã xác thực" aria-label="Đã xác thực"></i>
                @endif
                <span class="block text-[11px] text-ink/40">{{ $item->created_at->diffForHumans() }}</span>
            </span>
        </a>

        <div class="ck-perforation my-3" aria-hidden="true"></div>

        <div class="flex items-center gap-1.5">
            <button type="button" wire:click="toggleLike('{{ $item->id }}')"
                wire:loading.attr="disabled"
                aria-pressed="{{ $isLiked ? 'true' : 'false' }}"
                class="ck-focus flex flex-1 items-center justify-center gap-1.5 rounded-xl px-3 py-2 text-xs font-bold transition active:scale-95
                {{ $isLiked ? 'bg-rose-50 text-rose-600' : 'text-ink/60 hover:bg-paper-100 hover:text-ink' }}">
                <span wire:loading wire:target="toggleLike('{{ $item->id }}')" class="animate-spin" aria-hidden="true">
                    <i class="fa-solid fa-spinner"></i>
                </span>
                <span wire:loading.remove wire:target="toggleLike('{{ $item->id }}')" class="flex items-center gap-1.5">
                    <i class="{{ $isLiked ? 'fa-solid animate-heartbeat' : 'fa-regular' }} fa-heart" aria-hidden="true"></i>
                    <span>{{ $isLiked ? __('81362154-a889-499e-aea4-5cde1aadb339') : __('6c953ff5-10b9-4513-a8cc-036d8d0cae46') }}</span>
                    @if($likesCount > 0)
                        <span class="rounded-md bg-white/70 px-1 text-[10px] tabular-nums">{{ $likesCount }}</span>
                    @endif
                </span>
            </button>

            <button type="button" wire:click="toggleComments('{{ $item->id }}')"
                aria-expanded="{{ $commentsOpen ? 'true' : 'false' }}"
                class="ck-focus flex flex-1 items-center justify-center gap-1.5 rounded-xl px-3 py-2 text-xs font-bold transition active:scale-95
                {{ $commentsOpen ? 'bg-ink text-white' : 'text-ink/60 hover:bg-paper-100 hover:text-ink' }}">
                <i class="fa-regular fa-comment" aria-hidden="true"></i>
                <span>{{ __('85a774a8-098e-48ae-986b-e071d335d8ab') }}</span>
                @if($item->comments->count() > 0)
                    <span class="rounded-md px-1 text-[10px] tabular-nums {{ $commentsOpen ? 'bg-white/20' : 'bg-paper-100' }}">{{ $item->comments->count() }}</span>
                @endif
            </button>

            <button type="button" wire:click="sharePlace('{{ $item->id }}')"
                aria-label="{{ __('181393c6-f893-49a7-8a31-9581eec1ea0e') }}"
                title="{{ __('181393c6-f893-49a7-8a31-9581eec1ea0e') }}"
                class="ck-focus flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-ink/60 transition hover:bg-paper-100 hover:text-rose-500 active:scale-95">
                <i class="fa-solid fa-share-nodes text-sm" aria-hidden="true"></i>
            </button>
        </div>

        <style>
            @keyframes heartbeat {
                0% { transform: scale(1); }
                25% { transform: scale(1.3); }
                50% { transform: scale(1); }
                75% { transform: scale(1.2); }
                100% { transform: scale(1); }
            }
            .animate-heartbeat {
                animation: heartbeat 0.6s ease-in-out;
            }
        </style>

        @if($commentsOpen)
            <div class="mt-3 space-y-3 border-t border-paper-200 pt-3">
                <form wire:submit.prevent="addComment('{{ $item->id }}')" class="flex gap-2">
                    <label for="comment-{{ $item->id }}" class="sr-only">{{ __('44f01566-10c2-4391-8e32-9460560ac3e2') }}</label>
                    <input id="comment-{{ $item->id }}" type="text"
                        wire:model.defer="newCommentContent.{{ $item->id }}"
                        placeholder="{{ __('44f01566-10c2-4391-8e32-9460560ac3e2') }}"
                        class="w-full rounded-xl border-paper-300 bg-paper-50 px-3.5 py-2 text-sm text-ink placeholder:text-ink/40 focus:border-rose-400 focus:ring-2 focus:ring-rose-500/20" />
                    <button type="submit" class="ck-focus shrink-0 rounded-xl bg-ink px-4 text-xs font-bold uppercase text-white transition hover:bg-ink-700">
                        {{ __('6b728fc1-fc73-4d86-b78a-891bb75f838f') }}
                    </button>
                </form>

                <ul class="max-h-72 space-y-3 overflow-y-auto pr-1">
                    @foreach($item->comments as $comment)
                        <li class="flex gap-2.5">
                            <img src="{{ $comment->user->avatar_url }}" alt="" class="mt-0.5 h-8 w-8 shrink-0 rounded-full object-cover ring-1 ring-paper-300">
                            <div class="flex-1 rounded-2xl rounded-tl-none bg-paper-100 px-3.5 py-2.5">
                                <div class="mb-0.5 flex items-center justify-between gap-2">
                                    <p class="text-xs font-bold text-ink">{{ $comment->user->name }}</p>
                                    <span class="text-[10px] text-ink/40">{{ $comment->created_at->diffForHumans() }}</span>
                                </div>
                                <p class="text-sm leading-relaxed text-ink/70 break-words">{{ $comment->content }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</article>
