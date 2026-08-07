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

<div class="bg-white rounded-[2rem] shadow-xl overflow-hidden border border-slate-100 transition-all hover:shadow-2xl">

    <a href="{{ route('place.detail', $item->slug) }}"
    class="block relative w-full h-[350px] md:h-[450px] overflow-hidden group cursor-pointer">

        @if($item->images->count() > 0)
            <img src="{{ asset('storage/' . $item->images->first()->image) }}"
                class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-105">
        @endif

        <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent"></div>

        @php $isFavorited = Auth::check() && $item->isFavoritedBy(Auth::user()); @endphp
        <button wire:click.stop.prevent="toggleFavorite('{{ $item->id }}')"
            class="absolute top-4 right-4 px-3.5 py-2 backdrop-blur-md rounded-full flex items-center gap-1.5 transition-all duration-300 z-20 shadow-lg transform active:scale-90
            {{ $isFavorited
                ? 'bg-amber-500 text-white shadow-amber-500/40'
                : 'bg-black/40 text-white hover:bg-black/60 border border-white/10' }}">
            <i class="fa-solid fa-bookmark text-xs {{ $isFavorited ? 'text-white' : 'text-amber-400' }}"></i>
            <span class="text-xs font-black tracking-wide">{{ $item->favoritePlaces->count() }}</span>
        </button>

        <div class="absolute bottom-0 left-0 p-8 w-full">
            <div class="flex items-center gap-2 mb-2 text-white/90">
                @if($item->category)
                    <span class="bg-rose-500 text-[10px] font-black uppercase px-2 py-1 rounded-lg">
                        {{ $item->category->name }}
                    </span>
                @endif

                @if($item->province)
                    <span class="text-xs font-bold tracking-widest uppercase">📍 {{ $item->province->name }}</span>
                @endif
            </div>
            <h3 class="text-2xl font-black text-white leading-tight mb-2">{{ $item->title }}</h3>
            <p class="text-white/70 text-sm line-clamp-2">{{ $item->description }}</p>
        </div>
    </a>

    <div class="p-6">
        <div class="flex items-center justify-between p-4 mb-6 bg-slate-50/50 rounded-2xl border border-slate-100">
            <a href="{{ route('user.profile', $item->user->id) }}" class="flex items-center gap-3 group">
                <div class="relative">
                    <img src="{{ $item->user->avatar_url }}" class="w-10 h-10 rounded-full border border-slate-200 shadow-sm transition-transform group-hover:scale-105">
                    <div class="absolute -bottom-1 -right-1 w-3 h-3 bg-emerald-400 border-2 border-slate-50 rounded-full"></div>
                </div>
                <div>
                    <div class="flex items-center gap-1">
                        <p class="text-sm font-black text-slate-900 group-hover:text-rose-500 transition-colors">
                            {{ $item->user->name }}
                        </p>

                        @if($item->user->is_verified)
                            <i class="fa-solid fa-circle-check text-rose-500 text-xs" title="Đã xác thực"></i>
                        @endif
                    </div>
                    <p class="text-[10px] text-slate-400 font-bold uppercase tracking-wide">{{ $item->created_at->diffForHumans() }}</p>
                </div>
            </a>

            <div class="flex flex-col items-end gap-1.5">
                <div class="flex items-center gap-2">
                    @if($item->likes()->count() > 0)
                        <span class="flex items-center gap-1.5 px-2 py-1 bg-rose-50 rounded-lg text-rose-500 text-[10px] font-bold">
                            ❤️ {{ $item->likes()->count() }}
                        </span>
                    @else
                        <span class="text-[10px] text-slate-400 italic">{{ __('216fd25c-2a91-4584-8a88-981fe899eea8') }}</span>
                    @endif
                </div>

                <button wire:click="toggleComments('{{ $item->id }}')"
                        class="flex items-center gap-1.5 text-[10px] font-bold text-slate-600 hover:text-rose-500 transition-colors">
                    <span class="text-slate-400">💬</span> {{ $item->comments->count() }} {{ __('049567c3-f57c-4ae8-8d70-19235e769c3f') }}
                </button>
            </div>
        </div>

        @php $isLiked = Auth::check() && $item->isLikedBy(Auth::user()); @endphp

        <div class="grid grid-cols-[1fr_1fr_auto] gap-2">
            <button wire:click="toggleLike('{{ $item->id }}')"
                wire:loading.attr="disabled"
                class="relative flex items-center justify-center gap-1.5 py-2.5 px-3 rounded-xl transition-all duration-300
                    active:scale-95 group overflow-hidden border
                    {{ $isLiked
                        ? 'bg-rose-50 border-rose-200 text-rose-600 shadow-sm'
                        : 'bg-slate-50 border-slate-100 text-slate-500 hover:bg-white hover:border-slate-200 hover:text-slate-900' }}">

                <span wire:loading wire:target="toggleLike('{{ $item->id }}')" class="animate-spin text-xs">
                    <i class="fa-solid fa-spinner"></i>
                </span>

                <span wire:loading.remove wire:target="toggleLike('{{ $item->id }}')" class="flex items-center gap-1.5">
                    @if($isLiked)
                        <span class="text-sm animate-heartbeat">❤️</span>
                        <span class="font-black text-[11px] uppercase tracking-wider">Đã thích</span>
                    @else
                        <span class="text-sm group-hover:scale-110 transition-transform">👍</span>
                        <span class="font-bold text-[11px] uppercase tracking-wider">Thích</span>
                    @endif
                </span>
            </button>

            <button wire:click="toggleComments('{{ $item->id }}')"
                class="flex items-center justify-center gap-1.5 py-2.5 px-3 rounded-xl transition-all duration-200 active:scale-95 shadow-sm border
                {{ in_array($item->id, $activeCommentsForPlace)
                    ? 'bg-rose-600 border-rose-600 text-white shadow-rose-600/30'
                    : 'bg-slate-50 border-slate-100 text-slate-700 hover:bg-white hover:border-slate-200' }}">
                <span>💬</span>
                <span class="font-black text-[11px] uppercase tracking-wider">Bình luận</span>
            </button>


            <button wire:click="sharePlace('{{ $item->id }}')"
                class="flex items-center justify-center w-11 h-auto px-3.5 rounded-xl bg-slate-50 border border-slate-100 text-slate-600 hover:bg-slate-100 hover:border-slate-200 hover:text-rose-500 transition-all duration-200 active:scale-95 shadow-sm"
                title="Chia sẻ bài viết">
                <i class="fa-solid fa-share text-xs"></i>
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

        @if(in_array($item->id, $activeCommentsForPlace))
            <div class="mt-6 pt-6 border-t border-slate-100 space-y-4 animate-in fade-in duration-300">
                <form wire:submit.prevent="addComment('{{ $item->id }}')" class="flex gap-2">
                    <input type="text"
                        wire:model.defer="newCommentContent.{{ $item->id }}"
                        placeholder="{{ __('44f01566-10c2-4391-8e32-9460560ac3e2') }}"
                        class="w-full bg-slate-50 border-none rounded-2xl px-4 py-3 text-sm font-bold text-slate-900 placeholder:text-slate-400 focus:ring-2 focus:ring-rose-500/20 transition-all" />
                    <button type="submit" class="bg-slate-900 text-white px-6 rounded-2xl text-xs font-black uppercase">{{ __('6b728fc1-fc73-4d86-b78a-891bb75f838f') }}</button>
                </form>

                <div class="space-y-4">
                    @foreach($item->comments as $comment)
                        <div class="flex gap-3 group animate-in fade-in slide-in-from-left-2 duration-300">
                            <img src="{{ $comment->user->avatar_url }}"
                                class="w-9 h-9 rounded-full border border-slate-200 shadow-sm mt-0.5">

                            <div class="bg-white px-4 py-3 rounded-2xl rounded-tl-none border border-slate-100 shadow-sm hover:shadow-md transition-shadow flex-1">
                                <div class="flex items-center justify-between mb-1">
                                    <p class="font-black text-xs text-slate-800">{{ $comment->user->name }}</p>
                                    <span class="text-[9px] text-slate-400 font-medium italic">
                                        {{ $comment->created_at->diffForHumans() }}
                                    </span>
                                </div>
                                <p class="text-sm text-slate-600 leading-relaxed">{{ $comment->content }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <livewire:common.share-modal />
</div>
