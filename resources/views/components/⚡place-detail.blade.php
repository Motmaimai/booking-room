<?php

use Livewire\Component;
use App\Models\Place;
use App\Models\PlaceLike;
use App\Models\PlaceComment;
use Illuminate\Support\Facades\Auth;

new class extends Component {
    public $place;
    public $commentBody = '';
    public $selectedImage = null;

    public function mount(Place $place )
    {
        $this->place = $place;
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

        // Làm mới dữ liệu để cập nhật số lượng like trên giao diện
        $this->place->load('likes');
    }

    public function sendComment()
    {
        if (!Auth::check()) return;

        $this->validate([
            'commentBody' => 'required|min:3|max:1000'
        ]);

        PlaceComment::create([
            'user_id' => Auth::id(),
            'place_id' => $this->place->id,
            'content' => $this->commentBody
        ]);

        $this->commentBody = '';
        $this->place->load('comments.user');
    }

    public function openLightbox($imagePath)
    {
        $this->selectedImage = $imagePath;
    }

    public function closeLightbox()
    {
        $this->selectedImage = null;
    }
};
?>

<div class="max-w-5xl mx-auto px-6 py-10">
    {{-- Header & Gallery --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-12">
        <div class="space-y-4">
            <div class="flex items-center gap-3 mb-4">
                <img src="{{ $place->user->profile_photo_url }}" class="w-10 h-10 rounded-full object-cover border-2 border-rose-100">
                <div>
                    <p class="text-xs font-black uppercase tracking-widest text-gray-400">{{ __('d2cea948-ea93-4840-b181-6b955d3d2884') }}</p>
                    <p class="text-sm font-bold">{{ $place->user->name }}</p>
                </div>
            </div>
            <h1 class="text-4xl font-black text-gray-900 leading-tight uppercase tracking-tighter">{{ $place->title }}</h1>
            <div class="flex items-center gap-2 text-rose-500 font-bold text-sm">
                <i class="fa-solid fa-location-dot"></i>
                <span>{{ $place->address }}, {{ config('locations.vne_provinces.' . $place->city, $place->city) }}</span>
            </div>
            <div class="bg-gray-50 p-6 rounded-[2rem] text-gray-600 leading-relaxed text-sm italic"
                style="white-space: pre-line;">
                {{ $place->description }}
            </div>
        </div>

        {{-- Hình ảnh --}}
        <div class="grid grid-cols-2 gap-4">
            @php
                // Sắp xếp để ảnh chính (is_primary) luôn lên đầu
                $sortedImages = $place->images->sortByDesc('is_primary')->values();;
            @endphp

            @foreach($sortedImages as $index => $image)
                <div class="{{ $index === 0 ? 'col-span-2 aspect-video' : 'aspect-square' }}
                            relative rounded-[2rem] overflow-hidden shadow-lg group cursor-zoom-in"
                     wire:click="openLightbox('{{ Storage::url($image->image_path) }}')">

                    <img src="{{ Storage::url($image->image_path) }}"
                         class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110">

                    {{-- Overlay khi hover --}}
                    <div class="absolute inset-0 bg-black/20 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                        <i class="fa-solid fa-magnifying-glass-plus text-white text-2xl"></i>
                    </div>

                    @if($image->is_primary)
                        <div class="absolute top-4 left-4 bg-rose-500 text-white text-[10px] font-black uppercase px-3 py-1 rounded-full shadow-lg">
                            Ảnh chính
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    {{-- Khu vực tương tác (Like & Comment) --}}
    <div class="border-t border-gray-100 pt-10">
        <div class="flex items-center gap-8 mb-10">
            <button wire:click="toggleLike" class="flex items-center gap-3 group">
                <div class="w-14 h-14 rounded-full flex items-center justify-center transition-all
                    {{ $place->isLikedBy(auth()->user()) ? 'bg-rose-500 text-white shadow-rose-200 shadow-lg' : 'bg-gray-100 text-gray-400 group-hover:bg-gray-200' }}">
                    <i class="fa-solid fa-heart text-xl"></i>
                </div>
                <div>
                    <p class="text-sm font-black">{{ $place->likes->count() }} lượt thích</p>
                    <p class="text-[10px] text-gray-400 uppercase font-bold tracking-widest">{{ __('c3535100-ef33-4885-984d-d49580dcbaee') }}</p>
                </div>
            </button>

            <div class="flex items-center gap-3">
                <div class="w-14 h-14 rounded-full bg-gray-100 flex items-center justify-center text-gray-400">
                    <i class="fa-solid fa-comment text-xl"></i>
                </div>
                <div>
                    <p class="text-sm font-black">{{ $place->comments->count() }} {{ __('ba707d3a-97ee-4654-be45-c32c2eaa8a4b') }}</p>
                    <p class="text-[10px] text-gray-400 uppercase font-bold tracking-widest">{{ __('85170286-5a84-47b9-8814-a1a3855435a1') }}</p>
                </div>
            </div>
        </div>

        {{-- Form Bình luận --}}
        <div class="bg-gray-50 rounded-[2.5rem] p-8 mb-12">
            <h3 class="text-lg font-black mb-6 uppercase tracking-tight">{{ __('bc116787-acd2-4c80-a483-eb50fc783f62') }}</h3>
            @auth
                <div class="flex gap-4 mb-10">
                    <img src="{{ auth()->user()->profile_photo_url }}" class="w-12 h-12 rounded-2xl object-cover shrink-0 shadow-sm">
                    <div class="flex-1 relative">
                        <textarea wire:model="commentBody" placeholder="Viết cảm nghĩ của bạn..."
                            class="w-full border-none rounded-2xl bg-white p-4 text-sm focus:ring-2 focus:ring-rose-500/20 min-h-[100px] resize-none"></textarea>
                        <button wire:click="sendComment" class="absolute bottom-3 right-3 bg-black text-white px-6 py-2 rounded-xl text-xs font-black uppercase tracking-widest hover:bg-rose-500 transition-colors">
                            {{ __('ed35ec33-e6d6-4499-ab51-0eeae2388ee9') }}
                        </button>
                    </div>
                </div>
            @else
                <div class="text-center py-6 bg-white rounded-2xl border-2 border-dashed border-gray-200 mb-10">
                    <p class="text-sm text-gray-500 font-medium">{{ __('f1e14398-810e-4a1d-94c0-55136d0f302c') }} <a href="/login" class="text-rose-500 font-black underline">{{ __('307a6cf6-f423-4f3d-95e4-9ef9447ab520') }}</a> {{ __('8a0189c9-a85e-45bb-8c02-8111dc411b40') }}</p>
                </div>
            @endauth

            {{-- Danh sách bình luận --}}
            <div class="space-y-6">
                @foreach($place->comments as $comment)
                    <div class="flex gap-4 group">
                        <img src="{{ $comment->user->profile_photo_url }}" class="w-10 h-10 rounded-xl object-cover shrink-0">
                        <div class="flex-1">
                            <div class="bg-white p-4 rounded-2xl rounded-tl-none shadow-sm relative">
                                <div class="flex justify-between items-center mb-1">
                                    <span class="text-xs font-black text-gray-900 uppercase tracking-tighter">{{ $comment->user->name }}</span>
                                    <span class="text-[9px] font-bold text-gray-300 uppercase tracking-widest">{{ $comment->created_at->diffForHumans() }}</span>
                                </div>
                                <p class="text-gray-600 text-sm leading-relaxed">{{ $comment->content }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- MODAL LIGHTBOX (ZOOM ẢNH) --}}
    @if($selectedImage)
        <div class="fixed inset-0 z-[100] flex items-center justify-center backdrop-blur-md transition-all animate-fade-in"
             wire:click="closeLightbox">

            {{-- Nút đóng --}}
            <button class="absolute top-6 right-8 text-white/50 hover:text-white text-4xl font-light transition-colors z-[110]">
                &times;
            </button>

            {{-- Container ảnh zoom --}}
            <div class="relative max-w-4xl max-h-[90vh] p-4" wire:click.stop>
                <img src="{{ $selectedImage }}"
                     class="w-full h-auto max-h-[85vh] rounded-2xl shadow-2xl object-contain animate-zoom-in">

                <div class="mt-4 text-center">
                    <a href="{{ $selectedImage }}" download class="text-white/40 hover:text-rose-500 text-[10px] font-black uppercase tracking-widest transition-colors">
                        <i class="fa-solid fa-download mr-2"></i> {{ __('5118a6c3-9540-4ccc-ad2c-0d1900aae04c') }}
                    </a>
                </div>
            </div>
        </div>
    @endif
</div>
