<?php

use Livewire\Component;
use App\Models\Place;
use App\Models\PlaceLike;
use App\Models\PlaceComment;
use App\Models\Notification;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

new class extends Component {
    public $place;
    public $commentBody = '';

    public $lightboxImages = [];
    public $lightboxIndex = null;

    public function mount(Place $place )
    {
        $this->place = $place;
        $sortedImages = $place->images->sortByDesc('is_primary')->values();
        $this->lightboxImages = $sortedImages->map(fn($img) => Storage::url($img->image))->toArray();
    }

    public function toggleLike()
    {
        if (!Auth::check()) return redirect()->route('login');

        $like = PlaceLike::where('user_id', Auth::id())
            ->where('place_id', $this->place->id)
            ->first();

        if ($like) {
            $like->delete();
        } else {
            PlaceLike::create([
                'user_id' => Auth::id(),
                'place_id' => $this->place->id
            ]);
        }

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

        PlaceComment::create([
            'user_id' => Auth::id(),
            'place_id' => $this->place->id,
            'content' => $this->commentBody
        ]);

        if ($this->place->user_id !== Auth::id()) {
            Notification::create([
                'user_id'    => $this->place->user_id,
                'title'      => __('Thông báo mới'),
                'content'    => Auth::user()->name . ' ' . __('đã bình luận về bài viết của bạn: ') . '"' . Str::limit($this->place->title, 30) . '"',
                'icon'       => 'fa-regular fa-comment',
                'type'       => Notification::TYPE_INFO,
                'action_url' => route('place.detail', $this->place->slug),
            ]);
        }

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
};
?>

<div class="max-w-5xl mx-auto">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-12">
        <div class="space-y-4">
            <a href="{{ route('user.profile', ['id' => $place->user->id]) }}" class="flex items-center gap-3 mb-4">
                <img src="{{ $place->user->avatar_url }}" class="w-10 h-10 rounded-full object-cover border-2 border-rose-100">
                <div>
                    <p class="text-xs font-black uppercase tracking-widest text-gray-400">{{ __('d2cea948-ea93-4840-b181-6b955d3d2884') }}</p>
                    <p class="text-sm font-bold">{{ $place->user->name }}</p>
                </div>
            </a>
            <h1 class="text-4xl font-black text-gray-900 leading-tight uppercase tracking-tighter">{{ $place->title }}</h1>
            <div class="flex flex-wrap items-center gap-3">
                @if($place->province)
                    <div class="flex items-center gap-2 text-rose-500 font-bold text-sm">
                        <i class="fa-solid fa-location-dot"></i>
                        <span>{{ $place->address ? $place->address . ', ' : '' }}{{ $place->province->name }}</span>
                    </div>
                @endif

                @if($place->category)
                    <div class="flex items-center gap-1.5 px-3 py-1 bg-gray-100 text-gray-700 rounded-full text-xs font-bold uppercase tracking-wider">
                        @if($place->category->icon)
                            <span>{{ $place->category->icon }}</span>
                        @endif
                        <span>{{ $place->category->name }}</span>
                    </div>
                @endif
            </div>
            <div class="bg-gray-50 p-6 rounded-[2rem] text-gray-600 leading-relaxed text-sm italic"
                style="white-space: pre-line;">
                {{ $place->description }}
            </div>
            @if($place->lat && $place->lng)
                <div class="mt-6">
                    <label class="flex items-center gap-2 text-[10px] font-black text-rose-500 uppercase tracking-widest mb-3">
                        <span class="flex items-center justify-center w-5 h-5 rounded-full bg-rose-100 text-rose-500">
                            <i class="fa-solid fa-map-location-dot text-[10px]"></i>
                        </span>
                        {{ __('Vị trí trên bản đồ') }}
                    </label>
                    <div class="overflow-hidden rounded-2xl border border-slate-100 shadow-sm">
                        <iframe
                            width="100%"
                            height="300"
                            frameborder="0"
                            style="border:0"
                            src="https://www.openstreetmap.org/export/embed.html?bbox={{ $place->lng-0.01 }}%2C{{ $place->lat-0.01 }}%2C{{ $place->lng+0.01 }}%2C{{ $place->lat+0.01 }}&amp;layer=mapnik&amp;marker={{ $place->lat }}%2C{{ $place->lng }}"
                            allowfullscreen>
                        </iframe>
                    </div>
                    <a href="https://www.google.com/maps/search/?api=1&query={{ $place->lat }},{{ $place->lng }}"
                    target="_blank"
                    class="flex justify-center items-center gap-2 w-full py-3 mt-4 text-[10px] font-black text-blue-600 uppercase tracking-widest bg-blue-50 rounded-2xl hover:bg-blue-100 transition-all">
                        <i class="fa-solid fa-map-location-dot"></i>
                        {{ __('Chỉ đường bằng Google Maps') }}
                    </a>
                </div>
            @endif
        </div>

        <div class="grid grid-cols-2 gap-4">
            @php
                $sortedImages = $place->images->sortByDesc('is_primary')->values();
            @endphp

            @foreach($sortedImages as $index => $image)
                <div class="{{ $index === 0 ? 'col-span-2 aspect-video' : 'aspect-square' }}
                            relative rounded-[2rem] overflow-hidden shadow-lg group cursor-zoom-in"
                     wire:click="openLightbox({{ $index }})">

                    <img src="{{ Storage::url($image->image) }}"
                         class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110">

                    <div class="absolute inset-0 bg-black/20 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                        <i class="fa-solid fa-magnifying-glass-plus text-white text-2xl"></i>
                    </div>

                    @if($image->is_primary)
                        <div class="absolute top-4 left-4 bg-rose-500 text-white text-[10px] font-black uppercase px-3 py-1 rounded-full shadow-lg">
                            {{ __('f37c6d22-4a8f-46ad-a6e3-2514ef564893') }}
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>


    <div class="border-t border-gray-100">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 py-4 px-4 sm:px-6 border-y border-gray-100 my-6 bg-slate-50/50 rounded-2xl">

            <div class="flex items-center justify-between sm:justify-start gap-6 border-b sm:border-b-0 border-gray-200/60 pb-3 sm:pb-0">
                <button wire:click="toggleLike" class="flex items-center gap-2 group transition-all">
                    <span class="w-9 h-9 rounded-full flex items-center justify-center transition-colors shadow-sm
                        {{ $place->isLikedBy(Auth::user()) ? 'bg-rose-500 text-white' : 'bg-white text-gray-500 group-hover:bg-rose-50' }}">
                        <i class="fa-{{ $place->isLikedBy(Auth::user()) ? 'solid' : 'regular' }} fa-heart text-sm {{ $place->isLikedBy(Auth::user()) ? 'animate-pulse' : 'group-hover:text-rose-500' }}"></i>
                    </span>
                    <span class="text-xs font-bold {{ $place->isLikedBy(Auth::user()) ? 'text-rose-600' : 'text-gray-600' }}">
                        {{ number_format($place->likes->count()) }} {{ __('cae8fe84-1eaa-44a7-9eac-789987bfe2aa') }}
                    </span>
                </button>

                <div class="flex items-center gap-2 text-gray-500">
                    <span class="w-9 h-9 rounded-full bg-white shadow-sm flex items-center justify-center">
                        <i class="fa-regular fa-comment text-sm"></i>
                    </span>
                    <span class="text-xs font-bold text-gray-600">
                        {{ number_format($place->comments->count()) }} {{ __('9cbf673b-41e4-4dd3-bce4-e3260543005f') }}
                    </span>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2.5">
                <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider mr-1 hidden sm:inline-block">
                    {{ __('cfefd78a-10e5-45d9-b007-01544396ac2c') }}:
                </span>

                <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(request()->url()) }}"
                target="_blank"
                rel="noopener noreferrer"
                class="flex-1 sm:flex-none flex items-center justify-center gap-1.5 px-4 py-2 sm:py-1.5 rounded-full bg-[#1877F2]/10 hover:bg-[#1877F2] text-[#1877F2] hover:text-white text-xs font-bold transition-all duration-300 shadow-sm"
                title="Chia sẻ lên Facebook">
                    <i class="fa-brands fa-facebook text-sm"></i>
                    <span class="text-[11px]">Facebook</span>
                </a>

                <a href="https://zalo.me/share?url={{ urlencode(request()->url()) }}"
                target="_blank"
                rel="noopener noreferrer"
                class="flex-1 sm:flex-none flex items-center justify-center gap-1.5 px-4 py-2 sm:py-1.5 rounded-full bg-[#0068FF]/10 hover:bg-[#0068FF] text-[#0068FF] hover:text-white text-xs font-bold transition-all duration-300 shadow-sm"
                title="Chia sẻ qua Zalo">
                    <span class="w-4 h-4 rounded bg-[#0068FF] group-hover/zalo:bg-white flex items-center justify-center text-white group-hover/zalo:text-[#0068FF] font-black text-[10px] leading-none transition-colors duration-300">
                        Z
                    </span>
                    <span class="text-[11px]">Zalo</span>
                </a>
            </div>
        </div>

        <div class="bg-gray-50 rounded-[2rem] sm:rounded-[2.5rem] p-4 sm:p-8 mb-12">
            <h3 class="text-lg font-black mb-6 uppercase tracking-tight px-2 sm:px-0">{{ __('bc116787-acd2-4c80-a483-eb50fc783f62') }}</h3>
            @auth
                <div class="flex flex-col sm:flex-row gap-3 sm:gap-4 mb-8 sm:mb-10">
                    <div class="flex items-center gap-3 sm:block">
                        <img src="{{ auth()->user()->avatar_url }}" class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl object-cover shrink-0 shadow-sm">
                        <span class="sm:hidden text-xs font-bold text-gray-800">{{ auth()->user()->name }}</span>
                    </div>
                    <div class="flex-1 relative">
                        <textarea wire:model="commentBody" placeholder="{{ __('d275e0c4-01b5-4fd2-8fe4-54928f8f4681') }}"
                            class="w-full border-none rounded-2xl bg-white p-4 text-sm focus:ring-2 focus:ring-rose-500/20 min-h-[100px] resize-none shadow-sm"></textarea>
                        <button wire:click="sendComment" class="absolute bottom-3 right-3 bg-black text-white px-5 py-2 rounded-xl text-xs font-black uppercase tracking-widest hover:bg-rose-500 transition-colors shadow">
                            {{ __('ed35ec33-e6d6-4499-ab51-0eeae2388ee9') }}
                        </button>
                    </div>
                </div>
            @else
                <div class="text-center py-6 bg-white rounded-2xl border-2 border-dashed border-gray-200 mb-10 mx-2 sm:mx-0">
                    <p class="text-sm text-gray-500 font-medium px-4">{{ __('f1e14398-810e-4a1d-94c0-55136d0f302c') }} <a href="/login" class="text-rose-500 font-black underline">{{ __('307a6cf6-f423-4f3d-95e4-9ef9447ab520') }}</a> {{ __('8a0189c9-a85e-45bb-8c02-8111dc411b40') }}</p>
                </div>
            @endauth

            <div class="space-y-4 sm:space-y-6">
                @foreach($place->comments as $comment)
                    <div class="flex items-start gap-3 sm:gap-4 group">
                        <img src="{{ $comment->user->avatar_url }}" class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl object-cover shrink-0 shadow-sm mt-1">
                        <div class="flex-1 min-w-0">
                            <div class="bg-white p-3.5 sm:p-4 rounded-2xl rounded-tl-none shadow-sm relative">
                                <div class="flex justify-between items-center gap-2 mb-1">
                                    <span class="text-xs font-black text-gray-900 uppercase tracking-tighter truncate">{{ $comment->user->name }}</span>
                                    <span class="text-[9px] font-bold text-gray-400 uppercase tracking-widest shrink-0">{{ $comment->created_at->diffForHumans() }}</span>
                                </div>
                                <p class="text-gray-600 text-sm leading-relaxed break-words">{{ $comment->content }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    @if($lightboxIndex !== null && isset($lightboxImages[$lightboxIndex]))
        <div class="fixed inset-0 z-[100] flex items-center justify-center bg-black/90 backdrop-blur-md transition-all animate-fade-in"
             wire:click="closeLightbox">

            <button class="absolute top-6 right-8 text-white/70 hover:text-white text-4xl font-light transition-colors z-[110]">
                &times;
            </button>

            <button wire:click.stop="prevImage" class="absolute left-4 md:left-8 top-1/2 -translate-y-1/2 w-12 h-12 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-xl transition-all z-[110]">
                <i class="fa-solid fa-chevron-left"></i>
            </button>

            <button wire:click.stop="nextImage" class="absolute right-4 md:right-8 top-1/2 -translate-y-1/2 w-12 h-12 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-xl transition-all z-[110]">
                <i class="fa-solid fa-chevron-right"></i>
            </button>

            <div class="relative max-w-4xl max-h-[90vh] p-4 flex flex-col items-center"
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

                <img src="{{ $lightboxImages[$lightboxIndex] }}"
                     class="w-full h-auto max-h-[80vh] rounded-2xl shadow-2xl object-contain select-none animate-zoom-in pointer-events-none">

                <div class="mt-4 flex items-center justify-between w-full px-4">
                    <span class="text-white/60 text-xs font-bold">
                        {{ $lightboxIndex + 1 }} / {{ count($lightboxImages) }}
                    </span>
                    <a href="{{ $lightboxImages[$lightboxIndex] }}" download class="text-white/60 hover:text-rose-500 text-[10px] font-black uppercase tracking-widest transition-colors">
                        <i class="fa-solid fa-download mr-2"></i> {{ __('5118a6c3-9540-4ccc-ad2c-0d1900aae04c') }}
                    </a>
                </div>
            </div>
        </div>
    @endif
</div>
