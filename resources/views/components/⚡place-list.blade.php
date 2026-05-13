<?php

use Livewire\Component;
use App\Models\Place;
use App\Models\PlaceLike;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;

new class extends Component
{
    public $search = '';
    public $category = '';
    public $province = '';

    public function mount(Request $request)
    {
        // Nếu trên URL có ?province=hanoi thì gán vào biến search hoặc biến province riêng
        if ($request->has('province')) {
            $provinceKey = $request->query('province');
            $provinces = config('locations.vne_provinces');

            // Tìm tên hiển thị tương ứng với key (ví dụ: 'hanoi' -> 'Hà Nội')
            // để khớp với dữ liệu city trong database
            if (isset($provinces[$provinceKey])) {
                $this->search = $provinces[$provinceKey];
            }
        }
    }

    public function with()
    {
        $query = Place::with(['user', 'images', 'likes', 'comments'])
            ->where('is_published', true);

        // Lọc theo tìm kiếm (Tên hoặc Thành phố)
        if ($this->search) {
            $query->where(function($q) {
                $q->where('title', 'like', '%' . $this->search . '%')
                ->orWhere('city', 'like', '%' . $this->search . '%'); // Logic lọc theo thành phố đã có ở đây
            });
        }

        // Lọc theo danh mục
        if ($this->category) {
            $query->where('category', $this->category);
        }

        return [
            'places' => $query->latest()->get()
        ];
    }

    public function toggleLike($placeId)
    {
        if (!Auth::check()) {
            return $this->redirect(route('login'), navigate: true);
        }

        $like = PlaceLike::where('user_id', Auth::id())
                         ->where('place_id', $placeId)
                         ->first();

        if ($like) {
            $like->delete();
        } else {
            PlaceLike::create([
                'user_id' => Auth::id(),
                'place_id' => $placeId
            ]);
        }
    }

    public function setCategory($cat)
    {
        $this->category = ($this->category === $cat) ? '' : $cat;
    }
};
?>

<div class="max-w-[1600px] mx-auto px-6 py-8">

    {{-- Thanh Header & Filter --}}
    <div class="flex flex-col lg:flex-row items-center gap-4 mb-8">
        <div class="flex items-center gap-4 w-full">
            {{-- Lọc theo Thành phố --}}
            <div class="relative flex-1 max-w-[300px]">
                <i class="fa-solid fa-location-dot absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                <select wire:model.live="search"
                    class="w-full pl-11 pr-10 py-4 bg-gray-50 border border-gray-100 rounded-2xl focus:ring-2 focus:ring-rose-500/20 focus:bg-white text-sm font-medium transition-all appearance-none cursor-pointer">
                    <option value="">Tất cả thành phố</option>
                    @foreach(config('locations.vne_provinces') as $key => $name)
                        <option value="{{ $name }}">{{ $name }}</option>
                    @endforeach
                </select>
                <i class="fa-solid fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-gray-300 text-[10px] pointer-events-none"></i>
            </div>

            {{-- Tìm kiếm theo tên --}}
            <div class="relative flex-[2]">
                <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                <input type="text" wire:model.live.debounce.300ms="search"
                    placeholder="Tìm tên địa điểm..."
                    class="w-full pl-11 pr-4 py-4 bg-gray-50 border border-gray-100 rounded-2xl focus:ring-2 focus:ring-rose-500/20 focus:bg-white text-sm font-medium transition-all">
            </div>
        </div>

        {{-- Nút Đăng bài --}}
        <a href="{{ route('user.dashboard') }}" class="w-full lg:w-auto bg-black text-white px-8 py-4 rounded-2xl font-bold text-sm hover:bg-gray-800 transition-all shadow-lg shadow-black/5 shrink-0 text-center">
            + Đăng bài
        </a>
    </div>

    {{-- Danh mục Filter Icons --}}
    <div class="flex items-center gap-3 overflow-x-auto no-scrollbar mb-10 pb-2">
        {{-- Nút "Tất cả" để reset filter --}}
        <button wire:click="setCategory(null)"
            class="flex items-center gap-2 px-5 py-2.5 rounded-xl border transition-all shrink-0 font-bold text-xs uppercase tracking-wider
            {{ is_null($category) ? 'bg-black text-white border-black' : 'bg-white text-gray-500 border-gray-100 hover:border-gray-300' }}">
            <i class="fa-solid fa-border-all"></i>
            Tất cả
        </button>

        {{-- Lặp qua danh mục từ config/categories.php --}}
        @foreach(config('categories.checkin_types') as $id => $info)
            <button wire:click="setCategory('{{ $id }}')"
                class="flex items-center gap-2 px-5 py-2.5 rounded-xl border transition-all shrink-0 font-bold text-xs uppercase tracking-wider
                {{ $category === $id ? 'bg-black text-white border-black' : 'bg-white text-gray-500 border-gray-100 hover:border-gray-300' }}">

                {{-- Hiển thị Emoji từ config hoặc Icon tùy ý --}}
                <span>{{ $info['icon'] }}</span>
                {{ $info['label'] }}
            </button>
        @endforeach
    </div>

    {{-- Grid danh sách --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5 gap-x-6 gap-y-10">
        @forelse($places as $place)
            <div class="group cursor-pointer">
                {{-- Hình ảnh --}}
                <div class="relative aspect-[3/4] overflow-hidden rounded-[2rem] bg-gray-100 shadow-sm transition-all group-hover:shadow-xl">
                    <img src="{{ $place->primaryImage ? Storage::url($place->primaryImage->image_path) : 'https://picsum.photos/600/800' }}"
                        class="object-cover w-full h-full group-hover:scale-110 transition-transform duration-500">

                    {{-- Overlay thông tin nhanh --}}
                    <div class="absolute inset-x-0 bottom-0 p-6 bg-gradient-to-t from-black/80 via-black/20 to-transparent text-white">
                        <div class="flex items-center gap-2 mb-2">
                            <img src="{{ $place->user->profile_photo_url }}" class="w-6 h-6 rounded-full border border-white/50">
                            <span class="text-[10px] font-bold uppercase tracking-widest">{{ $place->user->name }}</span>
                        </div>
                        <a href="{{ route('place.detail', ['slug' => $place->slug]) }}" class="font-black text-lg leading-tight line-clamp-2 uppercase tracking-tight hover:text-rose-200 transition-colors">
                            {{ $place->title }}
                        </a>
                        <p class="text-[11px] font-medium text-gray-300 mt-1 flex items-center gap-1">
                            <i class="fa-solid fa-location-dot text-[10px]"></i> {{ $place->city }}
                        </p>
                    </div>

                    {{-- Nút Like nhanh đã cập nhật --}}
                    <button
                        wire:click.stop="toggleLike('{{ $place->id }}')"
                        class="absolute top-4 right-4 w-10 h-10 backdrop-blur-md rounded-full flex items-center justify-center transition-all z-20 shadow-sm
                        {{ $place->isLikedBy(auth()->user()) ? 'bg-rose-500 text-white' : 'bg-white/20 text-white hover:bg-white/40' }}">
                        <i class="fa-solid fa-heart text-sm {{ $place->isLikedBy(auth()->user()) ? 'animate-heartbeat' : '' }}"></i>
                    </button>
                </div>

                {{-- Thống kê tương tác dưới ảnh --}}
                <div class="flex items-center gap-4 mt-4 px-2">
                    <div class="flex items-center gap-1.5 text-gray-400 text-xs font-bold">
                        <i class="fa-solid fa-fire {{ $place->isLikedBy(auth()->user()) ? 'text-rose-500' : 'text-gray-300' }}"></i>
                        <span class="{{ $place->isLikedBy(auth()->user()) ? 'text-gray-900' : '' }}">{{ $place->likes->count() }}</span>
                    </div>
                    <div class="flex items-center gap-1.5 text-gray-400 text-xs font-bold">
                        <i class="fa-solid fa-comment text-gray-300"></i>
                        <span>{{ $place->comments->count() }}</span>
                    </div>
                    <div class="ml-auto">
                        <span class="text-[10px] font-black text-gray-300 uppercase tracking-widest">{{ $place->created_at->diffForHumans() }}</span>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full py-20 text-center">
                <div class="w-20 h-20 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fa-solid fa-map-pin text-3xl text-gray-200"></i>
                </div>
                <p class="text-gray-400 font-medium">Chưa có địa điểm nào phù hợp với tìm kiếm của bạn.</p>
            </div>
        @endforelse
    </div>
</div>
