<?php

use Livewire\Component;
use App\Models\Place;
use App\Models\PlaceLike;
use App\Models\PlaceComment;
use Illuminate\Support\Facades\Auth;

new class extends Component {
    public $place;
    public $commentBody = '';

    public function mount($slug)
    {
        // Tải dữ liệu place kèm các quan hệ để tối ưu query
        $this->place = Place::with(['user', 'images', 'likes', 'comments.user'])
            ->where('slug', $slug)
            ->firstOrFail();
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
};
?>

<div class="max-w-5xl mx-auto px-6 py-10">
    {{-- Header & Gallery --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-12">
        <div class="space-y-4">
            <div class="flex items-center gap-3 mb-4">
                <img src="{{ $place->user->profile_photo_url }}" class="w-10 h-10 rounded-full object-cover border-2 border-rose-100">
                <div>
                    <p class="text-xs font-black uppercase tracking-widest text-gray-400">Đăng bởi</p>
                    <p class="text-sm font-bold">{{ $place->user->name }}</p>
                </div>
            </div>
            <h1 class="text-4xl font-black text-gray-900 leading-tight uppercase tracking-tighter">{{ $place->title }}</h1>
            <div class="flex items-center gap-2 text-rose-500 font-bold text-sm">
                <i class="fa-solid fa-location-dot"></i>
                <span>{{ $place->address }}, {{ $place->city }}</span>
            </div>
            <div class="bg-gray-50 p-6 rounded-[2rem] text-gray-600 leading-relaxed text-sm italic">
                "{{ $place->description }}"
            </div>
        </div>

        {{-- Hình ảnh --}}
        <div class="grid grid-cols-2 gap-4">
            @foreach($place->images as $index => $image)
                <div class="{{ $index === 0 ? 'col-span-2 aspect-video' : 'aspect-square' }} rounded-[2rem] overflow-hidden shadow-lg">
                    <img src="{{ Storage::url($image->image_path) }}" class="w-full h-full object-cover">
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
                    <p class="text-[10px] text-gray-400 uppercase font-bold tracking-widest">Yêu thích địa điểm này</p>
                </div>
            </button>

            <div class="flex items-center gap-3">
                <div class="w-14 h-14 rounded-full bg-gray-100 flex items-center justify-center text-gray-400">
                    <i class="fa-solid fa-comment text-xl"></i>
                </div>
                <div>
                    <p class="text-sm font-black">{{ $place->comments->count() }} bình luận</p>
                    <p class="text-[10px] text-gray-400 uppercase font-bold tracking-widest">Cộng đồng chia sẻ</p>
                </div>
            </div>
        </div>

        {{-- Form Bình luận --}}
        <div class="bg-gray-50 rounded-[2.5rem] p-8 mb-12">
            <h3 class="text-lg font-black mb-6 uppercase tracking-tight">Thảo luận</h3>
            @auth
                <div class="flex gap-4 mb-10">
                    <img src="{{ auth()->user()->profile_photo_url }}" class="w-12 h-12 rounded-2xl object-cover shrink-0 shadow-sm">
                    <div class="flex-1 relative">
                        <textarea wire:model="commentBody" placeholder="Viết cảm nghĩ của bạn..."
                            class="w-full border-none rounded-2xl bg-white p-4 text-sm focus:ring-2 focus:ring-rose-500/20 min-h-[100px] resize-none"></textarea>
                        <button wire:click="sendComment" class="absolute bottom-3 right-3 bg-black text-white px-6 py-2 rounded-xl text-xs font-black uppercase tracking-widest hover:bg-rose-500 transition-colors">
                            Gửi ngay
                        </button>
                    </div>
                </div>
            @else
                <div class="text-center py-6 bg-white rounded-2xl border-2 border-dashed border-gray-200 mb-10">
                    <p class="text-sm text-gray-500 font-medium">Vui lòng <a href="/login" class="text-rose-500 font-black underline">đăng nhập</a> để tham gia bình luận.</p>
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
</div>
