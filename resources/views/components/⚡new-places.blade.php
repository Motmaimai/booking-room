<?php

use Livewire\Component;
use App\Models\Place;
use App\Models\PlaceComment;
use Illuminate\Support\Facades\Auth;
use Stevebauman\Location\Facades\Location;

new class extends Component {
    // Quản lý danh sách & phân trang
    public $perPage = 5;
    public $hasMorePages = true;

    // Bộ lọc tỉnh thành
    public $selectedProvince = null;

    // Quản lý trạng thái Comment
    public $activeCommentsForPlace = []; // Lưu danh sách các Place ID đang mở mục xem comment
    public $newCommentContent = []; // Lưu nội dung nhập comment theo từng [place_id => text]

    protected $listeners = ['load-more' => 'loadMore'];

    public function mount()
    {
        $this->checkHasMore();
    }

    // Khi thay đổi tỉnh thành, reset lại danh sách từ đầu
    public function selectProvince($provinceKey)
    {
        $this->selectedProvince = $this->selectedProvince === $provinceKey ? null : $provinceKey;
        $this->perPage = 5;
        $this->activeCommentsForPlace = [];
        $this->checkHasMore();
    }

    public function loadMore()
    {
        if (!$this->hasMorePages) return;

        $this->perPage += 5;
        $this->checkHasMore();
    }

    private function checkHasMore()
    {
        $query = Place::query()->where('is_published', true);
        if ($this->selectedProvince) {
            $query->where('city', $this->selectedProvince);
        }

        $total = $query->count();
        $this->hasMorePages = $this->perPage < $total;
    }

    // Toggle ẩn/hiện danh sách comment của 1 địa điểm
    public function toggleComments($placeId)
    {
        if (in_array($placeId, $this->activeCommentsForPlace)) {
            $this->activeCommentsForPlace = array_diff($this->activeCommentsForPlace, [$placeId]);
        } else {
            $this->activeCommentsForPlace[] = $placeId;
        }
    }

    public function toggleLike($placeId)
    {
        if (!Auth::check()) {
            // Bạn có thể dùng dispatch để hiển thị alert thông báo yêu cầu đăng nhập
            $this->dispatch('notify', ['type' => 'error', 'message' => 'Bạn cần đăng nhập để thực hiện tính năng này!']);
            return;
        }

        $place = Place::findOrFail($placeId);
        $user = Auth::user();

        if ($place->isLikedBy($user)) {
            // Nếu đã thích thì xóa lượt thích (Unlike)
            $place->likes()->where('user_id', $user->id)->delete();
        } else {
            // Nếu chưa thích thì tạo lượt thích mới (Like)
            $place->likes()->create([
                'user_id' => $user->id
            ]);
        }
    }

    // Thêm bình luận mới
    public function addComment($placeId)
    {
        if (!Auth::check()) {
            return $this->dispatch('notify', ['type' => 'error', 'message' => 'Bạn cần đăng nhập để bình luận!']);
        }

        $content = trim($this->newCommentContent[$placeId] ?? '');
        if (empty($content)) return;

        PlaceComment::create([
            'user_id' => Auth::id(),
            'place_id' => $placeId,
            'content' => $content
        ]);

        // Xóa sạch ô input sau khi gửi thành công
        $this->newCommentContent[$placeId] = '';

        // Tự động mở mục comment nếu chưa mở để thấy bình luận mới
        if (!in_array($placeId, $this->activeCommentsForPlace)) {
            $this->activeCommentsForPlace[] = $placeId;
        }
    }

    public function with(): array
    {
        // 1. Quản lý SEED ngẫu nhiên bằng Session để tránh lỗi lặp bài khi loadMore
        if (!session()->has('homepage_random_seed')) {
            session()->put('homepage_random_seed', rand(1, 99999));
        }
        $seed = session()->get('homepage_random_seed');

        // Khởi tạo Query gốc
        $placesQuery = Place::with(['user', 'primaryImage', 'images', 'comments.user'])
            ->where('is_published', true);

        // LƯU Ý: Nếu người dùng ĐANG CHỌN một tỉnh cụ thể ở bộ lọc, thì đi theo logic lọc
        if ($this->selectedProvince) {
            $placesQuery->where('city', $this->selectedProvince)
                        ->inRandomOrder($seed); // Vẫn xáo trộn cho mới mẻ
        } else {
            // Mặc định lấy vị trí từ IP người dùng qua thư viện Stevebauman
            $userLocation = Location::get(request()->ip());

            $userProvinceKey = null;

            if ($userLocation && $userLocation->regionName) {
                // 1. Tạo slug mặc định (ví dụ: "Thanh Hoa" -> "thanh-hoa")
                $slugWithDash = \Str::slug($userLocation->regionName);

                // 2. Xóa bỏ hoàn toàn dấu gạch ngang để khớp với config viết liền (ví dụ: "thanh-hoa" -> "thanhhoa")
                $userProvinceKey = str_replace('-', '', $slugWithDash);
            }
            // Tạo logic sắp xếp ưu tiên (Sử dụng orderByRaw của MySQL)
            if ($userProvinceKey && array_key_exists($userProvinceKey, config('locations.vne_provinces', []))) {
                // Nếu bài viết thuộc tỉnh của User -> trả về 1, tỉnh khác -> trả về 0. Sắp xếp DESC giúp tỉnh nhà lên đầu.
                $placesQuery->orderByRaw("CASE WHEN city = '{$userProvinceKey}' THEN 1 ELSE 0 END DESC");
            }

            // Kết hợp xáo trộn ngẫu nhiên theo Seed cho các bài viết còn lại bên dưới
            $placesQuery->inRandomOrder($seed);
        }

        // Thực hiện lấy dữ liệu dựa trên số lượng perPage của Livewire
        $places = $placesQuery->take($this->perPage)->get();
        $provinces = config('locations.vne_provinces', []);

        return [
            'places' => $places,
            'provinces' => $provinces
        ];
    }
}; ?>

<div class="max-w-7xl mx-auto px-4 py-12 font-sans text-slate-100 min-h-screen">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">

        <div class="lg:col-span-2 space-y-6 order-2 lg:order-1">
            <h2 class="text-2xl font-black uppercase tracking-wider text-rose-500 mb-6 flex items-center gap-2">
                <span>📰</span> Bảng tin Check-in mới nhất
            </h2>

            @forelse($places as $place)
                <div class="border border-rose-500/20 rounded-2xl shadow-xl overflow-hidden backdrop-blur-md">

                    <div class="p-4 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-full bg-gradient-to-tr from-rose-500 to-pink-500 flex items-center justify-center text-white font-bold">
                                <img src="{{ $place->user->avatar_url }}" class="w-9 h-9 rounded-full border border-white/50">
                            </div>
                            <div>
                                <h4 class="font-bold text-rose-400 transition-colors cursor-pointer">
                                    {{ $place->user->name ?? 'Thành viên ẩn danh' }}
                                </h4>
                                <span class="text-xs text-slate-500 flex items-center gap-1">
                                    📍 {{ config('locations.vne_provinces.' . $place->city, $place->city) }}
                                    • {{ $place->created_at->diffForHumans() }}
                                </span>
                            </div>
                        </div>

                        @if($place->category)
                            <span class="px-3 py-1 text-xs font-bold rounded-full bg-rose-500/10 border border-rose-500/20 text-rose-400">
                                {{ config('categories.checkin_types.' . $place->category . '.icon', config('categories.checkin_types.checkin.icon')) }}
                                {{ config('categories.checkin_types.' . $place->category . '.label', config('categories.checkin_types.checkin.label')) }}
                            </span>
                        @endif
                    </div>

                    <div class="px-4 pb-3">
                        <h3 class="text-xl font-bold mb-2 text-rose-400 transition-colors">
                            <a href="{{ route('place.detail', $place->slug) }}">{{ $place->title }}</a>
                        </h3>
                        <p class="text-slate-500 text-sm leading-relaxed line-clamp-3">
                            {{ $place->description }}
                        </p>
                    </div>

                    <!-- PHOTO GRID LAYOUT (FACEBOOK STYLE) -->
                    @php
                        // Lấy danh sách ảnh (Giả định bạn có quan hệ 'images' trong Model Place)
                        // Nếu chưa có, hãy đảm bảo query eager load: Place::with('images')
                        $images = $place->images->take(5);
                        $imageCount = $images->count();
                    @endphp

                    @if($imageCount > 0)
                    <div x-data="{
                            openModal: false,
                            currentImg: '',
                            allImages: @js($place->images->pluck('image_path')->map(fn($path) => asset('storage/' . $path))),
                            showImage(path) {
                                this.currentImg = path;
                                this.openModal = true;
                            }
                        }" class="relative border-y border-rose-500/20 overflow-hidden">

                        <!-- Grid logic linh hoạt dựa trên số lượng ảnh -->
                        <div class="grid gap-0.5 {{ $imageCount === 1 ? 'grid-cols-1' : ($imageCount === 2 ? 'grid-cols-2' : 'grid-cols-2') }} h-[300px] md:h-[450px]">

                            @foreach($images as $index => $img)
                                @php $imgUrl = asset('storage/' . $img->image_path); @endphp

                                <div class="relative group cursor-pointer overflow-hidden
                                    {{ $imageCount === 3 && $index === 0 ? 'row-span-2' : '' }}
                                    {{ $imageCount === 4 && $index === 0 ? 'row-span-2' : '' }}
                                    {{ $imageCount >= 5 && $index === 0 ? 'row-span-2' : '' }}
                                    {{ $imageCount >= 5 && $index === 1 ? 'row-span-1' : '' }}
                                " @click="showImage('{{ $imgUrl }}')">

                                    <img src="{{ $imgUrl }}"
                                        class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">

                                    <!-- Overlay cho ảnh cuối cùng nếu có nhiều hơn 5 ảnh -->
                                    @if($index === 4 && $place->images->count() > 5)
                                        <div class="absolute inset-0 bg-black/60 flex items-center justify-center">
                                            <span class="text-white text-2xl font-black">+{{ $place->images->count() - 5 }}</span>
                                        </div>
                                    @endif

                                    <div class="absolute inset-0 bg-white/5 opacity-0 group-hover:opacity-100 transition-opacity"></div>
                                </div>
                            @endforeach
                        </div>

                        <!-- MODAL ZOOM ẢNH (Sử dụng Alpine.js để không lag trang) -->
                        <template x-teleport="body">
                            <div x-show="openModal"
                                x-transition:enter="transition ease-out duration-300"
                                x-transition:enter-start="opacity-0"
                                x-transition:enter-end="opacity-100"
                                x-transition:leave="transition ease-in duration-200"
                                x-transition:leave-start="opacity-100"
                                x-transition:leave-end="opacity-0"
                                class="fixed inset-0 z-[999] flex items-center justify-center bg-black/95 p-4"
                                @keydown.escape.window="openModal = false"
                                style="display: none;">

                                <!-- Nút đóng -->
                                <button @click="openModal = false" class="absolute top-6 right-6 text-white/70 hover:text-white text-3xl z-[1001] transition-transform hover:rotate-90">
                                    ✕
                                </button>

                                <!-- Ảnh phóng to -->
                                <div class="relative max-w-5xl w-full h-full flex items-center justify-center" @click.away="openModal = false">
                                    <img :src="currentImg" class="max-w-full max-h-full object-contain shadow-2xl rounded-sm">
                                </div>
                            </div>
                        </template>
                    </div>
                    @endif

                    <div class="px-4 py-3 flex items-center justify-between text-xs text-slate-500 border-b border-rose-500/20">
                        <div class="flex items-center gap-1.5">
                            @if($place->likes()->count() > 0)
                                <span class="flex items-center justify-center w-4 h-4 rounded-full bg-rose-500 text-white text-[9px] shadow-sm shadow-rose-500/30 animate-pulse">❤️</span>
                                <span class="font-medium text-slate-400">{{ $place->likes()->count() }} lượt thích</span>
                            @else
                                <span class="text-slate-500">🤍 Hãy là người đầu tiên thích</span>
                            @endif
                        </div>
                        <button wire:click="toggleComments('{{ $place->id }}')" class="hover:underline flex items-center gap-1 hover:text-rose-400 transition-colors">
                            💬 <span>{{ $place->comments->count() }} bình luận</span>
                        </button>
                    </div>

                    <div class="px-2 py-1.5 grid grid-cols-2 gap-1 text-center font-bold text-sm text-slate-400 border-b border-rose-500/20">
                        @php
                            $isLiked = Auth::check() && $place->isLikedBy(Auth::user());
                        @endphp

                        <button wire:click="toggleLike('{{ $place->id }}')"
                                wire:loading.attr="disabled"
                                class="flex items-center justify-center gap-2 py-2 rounded-xl transition-all duration-200 active:scale-95
                                {{ $isLiked ? 'bg-rose-500/10 text-rose-500 font-extrabold shadow-inner' : 'hover:bg-slate-800/50 hover:text-rose-400 text-slate-400' }}">
                            @if($isLiked)
                                <span class="text-base transform scale-110 transition-transform">❤️</span>
                                <span>Đã thích</span>
                            @else
                                <span class="text-base">👍</span>
                                <span>Thích</span>
                            @endif
                        </button>

                        <button wire:click="toggleComments('{{ $place->id }}')"
                                class="flex items-center justify-center gap-2 py-2 rounded-xl transition-all duration-200 active:scale-95
                                {{ in_array($place->id, $activeCommentsForPlace) ? 'bg-slate-800/80 text-rose-400' : 'hover:bg-slate-800/50 hover:text-rose-400' }}">
                            <span>💬</span> Bình luận
                        </button>
                    </div>

                    @if(in_array($place->id, $activeCommentsForPlace))
                        <div class="bg-gray-50 p-4 space-y-4 border-t border-rose-500/20 transition-all duration-300">
                            <form wire:submit.prevent="addComment('{{ $place->id }}')" class="flex gap-3 items-center">
                                <div class="w-8 h-8 rounded-full bg-rose-700 flex items-center justify-center text-xs font-bold text-white shadow-sm">
                                    <img src="{{ Auth::user()->avatar_url }}" class="w-8 h-8 rounded-full border border-white/50">
                                </div>
                                <div class="flex-1 relative">
                                    <input type="text"
                                           wire:model.defer="newCommentContent.{{ $place->id }}"
                                           placeholder="{{ Auth::check() ? 'Viết bình luận của bạn...' : 'Đăng nhập để tham gia bình luận' }}"
                                           {{ !Auth::check() ? 'disabled' : '' }}
                                           class="w-full border border-rose-500/20 focus:border-rose-500 focus:ring-1 focus:ring-rose-500 text-slate-600 placeholder-slate-500 rounded-xl px-4 py-2 text-sm outline-none transition-all pr-12">
                                    @if(Auth::check())
                                        <button type="submit" class="absolute right-2 top-1/2 -translate-y-1/2 text-rose-500 hover:text-rose-400 p-1 font-bold text-xs">Gửi</button>
                                    @endif
                                </div>
                            </form>

                            <div class="space-y-3 max-h-[300px] overflow-y-auto pr-1 custom-scrollbar">
                                @forelse($place->comments as $comment)
                                    <div class="flex gap-3 items-start text-sm">
                                        <div class="w-8 h-8 rounded-full bg-gradient-to-br from-rose-700 to-rose-800 flex items-center justify-center text-xs font-bold text-white flex-shrink-0">
                                            <img src="{{ $comment->user->avatar_url }}" class="w-8 h-8 rounded-full border border-white/50">
                                        </div>
                                        <div class="rounded-2xl px-4 py-2.5 border border-rose-500/20 max-w-[85%]">
                                            <div class="flex items-baseline justify-between gap-4 mb-0.5">
                                                <span class="font-bold text-slate-500 text-xs">{{ $comment->user->name ?? 'Thành viên' }}</span>
                                                <span class="text-[10px] text-slate-500 whitespace-nowrap">{{ $comment->created_at->diffForHumans() }}</span>
                                            </div>
                                            <p class="text-slate-500 leading-relaxed text-xs">{{ $comment->content }}</p>
                                        </div>
                                    </div>
                                @empty
                                    <p class="text-xs text-slate-500 text-center py-2">Chưa có bình luận nào. Hãy là người đầu tiên bóc tem!</p>
                                @endforelse
                            </div>
                        </div>
                    @endif

                </div>
            @empty
                <div class="text-center py-12 bg-slate-900/40 rounded-2xl border border-white/[0.06]">
                    <span class="text-4xl">🏝️</span>
                    <p class="mt-2 text-white/80 ">Không tìm thấy địa điểm nào thuộc khu vực này.</p>
                </div>
            @endforelse

            @if($hasMorePages)
                <div x-data="{
                    init() {
                        let observer = new IntersectionObserver((entries) => {
                            if (entries[0].isIntersecting) {
                                @this.call('loadMore')
                            }
                        }, { threshold: 0.5 });
                        observer.observe($el);
                    }
                }" class="flex justify-center py-6">
                    <div class="animate-spin rounded-full h-6 w-6 border-2 border-rose-500 border-t-transparent"></div>
                </div>
            @else
                @if(count($places) > 0)
                    <div class="text-center text-xs text-slate-500 font-bold py-6 uppercase tracking-wider">
                        ✨ Bạn đã xem hết danh sách check-in mới nhất ✨
                    </div>
                @endif
            @endif
        </div>

        <div class="space-y-4 order-1 lg:order-2 lg:sticky lg:top-6">
            <div x-data="{
                    searchQuery: '',
                    provinces: @js($provinces),
                    match(name) {
                        if (!this.searchQuery) return true;
                        return name.toLowerCase().normalize('NFC').includes(this.searchQuery.toLowerCase().normalize('NFC'));
                    }
                }"
                class="bg-white/[0.03] border border-white/[0.08] rounded-3xl p-5 backdrop-blur-2xl shadow-2xl shadow-rose-950/20 relative overflow-hidden">

                <h3 class="text-sm font-black uppercase tracking-widest text-slate-800 border-b border-slate-100 pb-3 mb-4 flex items-center gap-2">
                    <!-- Icon được bọc trong lớp nền màu Rose nhạt để tạo điểm nhấn nổi bật trên nền sáng -->
                    <span class="flex items-center justify-center w-6 h-6 rounded-lg bg-rose-50 text-xs shadow-sm shadow-rose-500/5">🗺️</span>
                    <span class="tracking-wide">Khu vực check-in</span>
                </h3>

               <div class="relative mb-4 group">
                    <!-- Icon Search: Đổi sang màu Rose nhẹ để đồng bộ tone màu chính -->
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-sm text-rose-400/60 group-focus-within:text-rose-500 transition-colors">🔍</span>

                    <input type="text"
                        x-model="searchQuery"
                        placeholder="Tìm nhanh tỉnh thành..."
                        class="w-full bg-slate-50/80 border border-slate-200 focus:border-rose-400 focus:ring-4 focus:ring-rose-500/10 text-slate-700 placeholder-slate-400 rounded-xl pl-10 pr-9 py-2.5 text-xs outline-none transition-all shadow-sm group-hover:bg-white">

                    <!-- Nút Xóa: Làm lại màu sáng, dễ nhìn hơn trên nền trắng -->
                    <button x-show="searchQuery"
                        @click="searchQuery = ''"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-500 hover:bg-rose-50 transition-all rounded-lg w-6 h-6 flex items-center justify-center"
                        style="display: none;">
                        <span class="text-[10px] font-bold">✕</span>
                    </button>
                </div>

                <button wire:click="selectProvince(null)"
                        class="w-full text-left px-3 py-2.5 rounded-xl text-xs font-bold transition-all mb-2 flex items-center justify-between group flex-shrink-0
                        {{ is_null($selectedProvince)
                            ? 'bg-gradient-to-r from-rose-500 to-pink-600 text-white shadow-md shadow-rose-500/20'
                            : 'text-slate-300 hover:bg-slate-800/40 hover:text-white' }}">
                    <span class="flex items-center gap-2 whitespace-nowrap">
                        <span class="text-sm">🌏</span> Tất cả
                    </span>
                    @if(is_null($selectedProvince))
                        <span class="text-[10px] bg-white/20 px-1.5 py-0.5 rounded-md">✓</span>
                    @endif
                </button>

                <div class="flex flex-row overflow-x-auto lg:flex-col gap-1.5 lg:max-h-[380px] lg:overflow-y-auto pb-2 lg:pb-0 pr-1 custom-scrollbar snap-x no-scrollbar">
                    @foreach($provinces as $key => $name)
                        <button wire:click="selectProvince('{{ $key }}')"
                                x-show="match('{{ $name }}')"
                                x-transition:enter="transition ease-out duration-100"
                                x-transition:enter-start="opacity-0 scale-95"
                                x-transition:enter-end="opacity-100 scale-100"
                                class="flex-shrink-0 snap-start text-left px-3 py-2 rounded-xl text-xs font-medium transition-all flex items-center justify-between border group whitespace-nowrap
                                {{ $selectedProvince === $key
                                    ? 'bg-rose-500/10 border-rose-500/30 text-rose-400 font-bold'
                                    : 'border-slate-800/60 lg:border-transparent text-slate-400 bg-slate-950/20 lg:bg-transparent hover:bg-slate-800/30 hover:text-slate-200' }}">

                            <span class="truncate flex items-center gap-2">
                                <span class="opacity-60 group-hover:opacity-100 transition-opacity {{ $selectedProvince === $key ? 'opacity-100' : '' }}">📍</span>
                                <span class="tracking-wide">{{ $name }}</span>
                            </span>

                            @if($selectedProvince === $key)
                                <span class="text-[9px] bg-rose-500 text-white font-extrabold rounded-md px-1.5 py-0.5 shadow-sm uppercase tracking-wider ml-2 hidden lg:inline-block">Đang chọn</span>
                            @endif
                        </button>
                    @endforeach

                    <div x-show="Object.values(provinces).filter(name => match(name)).length === 0"
                        class="text-center py-4 lg:py-8 text-xs text-slate-500 font-semibold whitespace-nowrap px-4 w-full"
                        style="display: none;">
                        🚫 Trống
                    </div>
                </div>

                <!-- Widget phụ Kêu gọi Đăng bài (Đã nâng cấp nổi bật & lấp đầy) -->
                <div class="mt-8 pt-6 border-t border-white/[0.06]">
                    <div class="relative overflow-hidden bg-gradient-to-br from-rose-500/[0.15] via-pink-500/[0.05] to-transparent p-5 rounded-2xl border border-rose-500/30 shadow-xl shadow-rose-950/20 group">

                        <!-- Các hạt ánh sáng decor nền -->
                        <div class="absolute -bottom-6 -left-6 w-20 h-20 bg-rose-500/20 rounded-full blur-2xl group-hover:bg-rose-500/30 transition-all duration-500"></div>
                        <div class="absolute top-2 right-2 flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-rose-500"></span>
                        </div>

                        <!-- Tiêu đề & Icon lớn lấp đầy không gian -->
                        <div class="flex items-start gap-3 mb-3">
                            <div class="p-2.5 bg-gradient-to-br from-rose-500 to-pink-600 rounded-xl text-lg text-white shadow-md shadow-rose-500/20 transform group-hover:rotate-6 transition-transform">
                                📸
                            </div>
                            <div class="flex-1">
                                <h4 class="text-xs font-black uppercase tracking-wider text-rose-400">
                                    Chia sẻ hành trình
                                </h4>
                                <p class="text-[10px] text-slate-500 font-bold mt-0.5">
                                    Cộng đồng đang chờ bạn!
                                </p>
                            </div>
                        </div>

                        <!-- Đoạn văn bản mô tả ngắn gọn, dễ đọc -->
                        <p class="text-xs text-slate-300 leading-relaxed font-medium mb-4">
                            Bạn vừa khám phá ra một góc check-in "triệu view" mới? Hãy chia sẻ những bức ảnh lung linh của bạn để mọi người cùng vi vu nhé! 🚀
                        </p>

                        <!-- Nút bấm thiết kế lại dạng Khối Nổi 3D Phát Sáng -->
                        <a href="{{ route('user.dashboard') }}"
                        class="block w-full text-center py-3 bg-gradient-to-r from-rose-500 to-pink-600 text-white text-xs font-black uppercase tracking-wider rounded-xl transition-all duration-300 transform active:scale-98 hover:brightness-110 shadow-lg shadow-rose-500/20 hover:shadow-rose-500/40 border border-white/10">
                            Đăng bài ngay 🌟
                        </a>

                    </div>
                </div>

            </div>
        </div>

    </div>

    <style>
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }

        .custom-scrollbar::-webkit-scrollbar {
            width: 5px;
            height: 5px;
        }
        .custom-scrollbar::-webkit-scrollbar-track {
            background: rgba(15, 23, 42, 0.3);
            border-radius: 10px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: rgba(244, 63, 94, 0.2);
            border-radius: 10px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background: rgba(244, 63, 94, 0.4);
        }
    </style>
</div>
