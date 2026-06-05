<?php

use Livewire\Component;
use App\Models\Place;
use App\Models\Hotel;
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
            $this->dispatch('notify', ['type' => 'error', 'message' => __('56a12d56-d0dc-4bda-a7d7-82889337fe89')]);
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
            return $this->dispatch('notify', ['type' => 'error', 'message' => __('aa04cd8a-9335-46e5-9182-f5bbd6cc956d')]);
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
        if (!session()->has('homepage_random_seed')) {
            session()->put('homepage_random_seed', rand(1, 99999));
        }
        $seed = session()->get('homepage_random_seed');

        // I. KHỞI TẠO QUERY CHO PLACES
        $placesQuery = Place::with(['user', 'primaryImage', 'images', 'comments.user'])
            ->where('is_published', true);

        // II. KHỞI TẠO QUERY CHO HOTELS ADVERTISEMENT
        $hotelsQuery = Hotel::with(['images', 'reviews']) // Eager load để không bị N+1 query
            ->where('is_active', true);

        if ($this->selectedProvince) {
            $placesQuery->where('city', $this->selectedProvince)->inRandomOrder($seed);
            $hotelsQuery->where('city', $this->selectedProvince)->inRandomOrder($seed);
        } else {
            $userLocation = Location::get(request()->ip());
            $userProvinceKey = null;

            if ($userLocation && $userLocation->regionName) {
                $slugWithDash = \Str::slug($userLocation->regionName);
                $userProvinceKey = str_replace('-', '', $slugWithDash);
            }

            if ($userProvinceKey && array_key_exists($userProvinceKey, config('locations.vne_provinces', []))) {
                $placesQuery->orderByRaw("CASE WHEN city = '{$userProvinceKey}' THEN 1 ELSE 0 END DESC");
                $hotelsQuery->orderByRaw("CASE WHEN city = '{$userProvinceKey}' THEN 1 ELSE 0 END DESC");
            }

            $placesQuery->inRandomOrder($seed);
            $hotelsQuery->inRandomOrder($seed);
        }

        // Thực hiện lấy danh sách dữ liệu gốc
        $places = $placesQuery->take($this->perPage)->get();

        // Tính toán lấy số lượng khách sạn tương ứng (Tỷ lệ 4:1 hoặc 5:1)
        $neededHotelsCount = ceil($places->count() / 4);
        $hotels = $hotelsQuery->take($neededHotelsCount)->get();

        // III. THUẬT TOÁN TRỘN XEN KẼ (4 PLACES -> 1 HOTEL)
        $feedItems = collect();
        $placeIndex = 0;
        $hotelIndex = 0;

        while ($placeIndex < $places->count()) {
            // Đẩy 4 tin Place vào trước
            for ($i = 0; $i < 4 && $placeIndex < $places->count(); $i++) {
                $feedItems->push($places[$placeIndex]);
                $placeIndex++;
            }
            // Sau đó chèn xen kẽ 1 tin Hotel nếu còn
            if ($hotelIndex < $hotels->count()) {
                $feedItems->push($hotels[$hotelIndex]);
                $hotelIndex++;
            }
        }

        $provinces = config('locations.vne_provinces', []);

        return [
            'feedItems' => $feedItems, // Truyền danh sách đã gộp ra ngoài view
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

            @forelse($feedItems as $item)
                @if($item instanceof \App\Models\Place)
                    <!-- ========================================== -->
                    <!-- TÊN ITEM LÀ PLACE (BÀI CHECKIN CỦA USER) -->
                    <!-- ========================================== -->
                    <div class="border border-rose-500/20 rounded-2xl shadow-xl overflow-hidden backdrop-blur-md">

                        <!-- KHỐI HEADER & CONTENT ĐÃ ĐỔI VỊ TRÍ: NHẤN MẠNH ĐIỂM ĐẾN -->
                        <div class="p-4 space-y-3">
                            <!-- 1. DÒNG THÔNG TIN KHU VỰC VÀ TAG (ĐƯỢC ĐẨY LÊN ĐẦU TIÊN) -->
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-1.5 text-xs text-rose-400 font-black uppercase tracking-wider">
                                    <span>📍</span>
                                    <span>{{ config('locations.vne_provinces.' . $item->city, $item->city) }}</span>
                                    <span class="text-slate-600 font-normal">•</span>
                                    <span class="text-[11px] text-slate-500 lowercase font-normal">{{ $item->created_at->diffForHumans() }}</span>
                                </div>

                                @if($item->category)
                                    <span class="px-2.5 py-0.5 text-[10px] font-black uppercase tracking-wider rounded-md bg-rose-500/10 border border-rose-500/20 text-rose-400">
                                        {{ config('categories.checkin_types.' . $item->category . '.icon', config('categories.checkin_types.checkin.icon')) }}
                                        {{ config('categories.checkin_types.' . $item->category . '.label', config('categories.checkin_types.checkin.label')) }}
                                    </span>
                                @endif
                            </div>

                            <!-- 2. TIÊU ĐỀ & MÔ TẢ (LÀM TRỌNG TÂM) -->
                            <div class="space-y-1.5">
                                <h3 class="text-xl font-black text-rose-400 hover:text-rose-300 transition-colors tracking-tight leading-snug">
                                    <a href="{{ route('place.detail', $item->slug) }}">{{ $item->title }}</a>
                                </h3>
                                <p class="text-slate-400 text-sm leading-relaxed line-clamp-3">
                                    {{ $item->description }}
                                </p>
                            </div>

                            <!-- 3. THÔNG TIN NGƯỜI ĐĂNG (HẠ CẤP XUỐNG LÀM YẾU TỐ PHỤ) -->
                            <div class="pt-2 flex items-center justify-start border-t border-rose-500/5">
                                <a href="{{ route('user.profile', $item->user->id) }}" class="flex items-center gap-2 group opacity-60 hover:opacity-100 transition-opacity">
                                    <img src="{{ $item->user->avatar_url }}" class="w-5 h-5 rounded-full border border-white/20 object-cover grayscale group-hover:grayscale-0 transition-all">
                                    <span class="text-xs font-semibold text-slate-400 group-hover:text-rose-400 transition-colors">
                                        by {{ $item->user->name ?? 'Kẻ lữ hành' }}
                                    </span>
                                </a>
                            </div>
                        </div>

                        <!-- PHOTO GRID LAYOUT (FACEBOOK STYLE) -->
                        @php
                            $images = $item->images->take(5);
                            $imageCount = $images->count();
                        @endphp

                        @if($imageCount > 0)
                        <div x-data="{
                                openModal: false,
                                currentImg: '',
                                allImages: @js($item->images->pluck('image')->map(fn($path) => asset('storage/' . $path))),
                                showImage(path) {
                                    this.currentImg = path;
                                    this.openModal = true;
                                }
                            }" class="relative border-y border-rose-500/20 overflow-hidden">

                            <div class="grid gap-0.5 {{ $imageCount === 1 ? 'grid-cols-1' : ($imageCount === 2 ? 'grid-cols-2' : 'grid-cols-2') }} h-[300px] md:h-[450px]">
                                @foreach($images as $index => $img)
                                    @php $imgUrl = asset('storage/' . $img->image); @endphp
                                    <div class="relative group cursor-pointer overflow-hidden
                                        {{ $imageCount === 3 && $index === 0 ? 'row-span-2' : '' }}
                                        {{ $imageCount === 4 && $index === 0 ? 'row-span-2' : '' }}
                                        {{ $imageCount >= 5 && $index === 0 ? 'row-span-2' : '' }}
                                        {{ $imageCount >= 5 && $index === 1 ? 'row-span-1' : '' }}
                                    " @click="showImage('{{ $imgUrl }}')">

                                        <img src="{{ $imgUrl }}" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">

                                        @if($index === 4 && $item->images->count() > 5)
                                            <div class="absolute inset-0 bg-black/60 flex items-center justify-center">
                                                <span class="text-white text-2xl font-black">+{{ $item->images->count() - 5 }}</span>
                                            </div>
                                        @endif
                                        <div class="absolute inset-0 bg-white/5 opacity-0 group-hover:opacity-100 transition-opacity"></div>
                                    </div>
                                @endforeach
                            </div>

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
                                    <button @click="openModal = false" class="absolute top-6 right-6 text-white/70 hover:text-white text-3xl z-[1001] transition-transform hover:rotate-90">✕</button>
                                    <div class="relative max-w-5xl w-full h-full flex items-center justify-center" @click.away="openModal = false">
                                        <img :src="currentImg" class="max-w-full max-h-full object-contain shadow-2xl rounded-sm">
                                    </div>
                                </div>
                            </template>
                        </div>
                        @endif

                        <div class="px-4 py-3 flex items-center justify-between text-xs text-slate-500 border-b border-rose-500/20">
                            <div class="flex items-center gap-1.5">
                                @if($item->likes()->count() > 0)
                                    <span class="flex items-center justify-center w-4 h-4 rounded-full bg-rose-500 text-white text-[9px] shadow-sm shadow-rose-500/30 animate-pulse">❤️</span>
                                    <span class="font-medium text-slate-400">{{ $item->likes()->count() }} lượt thích</span>
                                @else
                                    <span class="text-slate-500">🤍 Hãy là người đầu tiên thích</span>
                                @endif
                            </div>
                            <button wire:click="toggleComments('{{ $item->id }}')" class="hover:underline flex items-center gap-1 hover:text-rose-400 transition-colors">
                                💬 <span>{{ $item->comments->count() }} bình luận</span>
                            </button>
                        </div>

                        <div class="px-2 py-1.5 grid grid-cols-2 gap-1 text-center font-bold text-sm text-slate-400 border-b border-rose-500/20">
                            @php $isLiked = Auth::check() && $item->isLikedBy(Auth::user()); @endphp

                            <button wire:click="toggleLike('{{ $item->id }}')"
                                    wire:loading.attr="disabled"
                                    class="flex items-center justify-center gap-2 py-2 rounded-xl transition-all duration-200 active:scale-95
                                    {{ $isLiked ? 'bg-rose-500/10 text-rose-500 font-extrabold shadow-inner' : 'hover:bg-slate-800/50 hover:text-rose-400 text-slate-400' }}">
                                @if($isLiked)
                                    <span class="text-base transform scale-110 transition-transform">❤️</span> <span>Đã thích</span>
                                @else
                                    <span class="text-base">👍</span> <span>Thích</span>
                                @endif
                            </button>

                            <button wire:click="toggleComments('{{ $item->id }}')"
                                    class="flex items-center justify-center gap-2 py-2 rounded-xl transition-all duration-200 active:scale-95
                                    {{ in_array($item->id, $activeCommentsForPlace) ? 'bg-slate-800/80 text-rose-400' : 'hover:bg-slate-800/50 hover:text-rose-400' }}">
                                <span>💬</span> Bình luận
                            </button>
                        </div>

                        @if(in_array($item->id, $activeCommentsForPlace))
                            <!-- Khối xử lý hiển thị/nhập comment cũ giữ nguyên -->
                            <div class="bg-gray-50 p-4 space-y-4 border-t border-rose-500/20 transition-all duration-300">
                                <div class="w-full">
                                    @if(Auth::check())
                                        <form wire:submit.prevent="addComment('{{ $item->id }}')" class="flex gap-3 items-center">
                                            <div class="w-8 h-8 rounded-full bg-rose-700 flex items-center justify-center text-xs font-bold text-white shadow-sm flex-shrink-0">
                                                <img src="{{ Auth::user()->avatar_url }}" class="w-8 h-8 rounded-full border border-white/50 object-cover">
                                            </div>
                                            <div class="flex-1 relative">
                                                <input type="text"
                                                    wire:model.defer="newCommentContent.{{ $item->id }}"
                                                    placeholder="Viết bình luận của bạn..."
                                                    class="w-full border border-rose-500/20 focus:border-rose-500 focus:ring-1 focus:ring-rose-500 text-slate-600 placeholder-slate-500 rounded-xl px-4 py-2 text-sm outline-none transition-all pr-12">
                                                <button type="submit" class="absolute right-2 top-1/2 -translate-y-1/2 text-rose-500 hover:text-rose-400 p-1 font-bold text-xs">Gửi</button>
                                            </div>
                                        </form>
                                    @else
                                        <div class="flex items-center justify-between p-3 bg-rose-50 border border-rose-100 rounded-xl text-sm">
                                            <div class="flex items-center gap-2 text-rose-700">
                                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><path d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" /></svg>
                                                <span>Vui lòng <strong>đăng nhập</strong> để tham gia bình luận.</span>
                                            </div>
                                            <a href="{{ route('login') }}" class="bg-rose-500 hover:bg-rose-600 text-white px-3 py-1.5 rounded-lg text-xs font-semibold shadow-sm transition-all">Đăng nhập ngay</a>
                                        </div>
                                    @endif
                                </div>
                                <div class="space-y-3 max-h-[300px] overflow-y-auto pr-1 custom-scrollbar">
                                    @forelse($item->comments as $comment)
                                        <div class="flex gap-3 items-start text-sm">
                                            <div class="w-8 h-8 rounded-full bg-gradient-to-br from-rose-700 to-rose-800 flex items-center justify-center text-xs font-bold text-white flex-shrink-0"><img src="{{ $comment->user->avatar_url }}" class="w-8 h-8 rounded-full border border-white/50"></div>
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

                @elseif($item instanceof \App\Models\Hotel)
                    <!-- ========================================== -->
                    <!-- TÊN ITEM LÀ HOTEL (QUẢNG CÁO TỐI ƯU BOOKING) -->
                    <!-- ========================================== -->
                    <div class="border border-amber-500/30 rounded-2xl shadow-xl overflow-hidden backdrop-blur-md relative">

                        <!-- Badge thông báo tài trợ/quảng cáo nhỏ gọn chuyên nghiệp -->
                        <div class="absolute top-3 right-3 z-10 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider rounded-md bg-amber-500 text-slate-950 shadow-sm flex items-center gap-1 animate-pulse">
                            <span>⭐</span> {{ __('b3a3b642-4262-4e03-907c-3cde7e6e92d2') }}
                        </div>

                        <div class="p-4 flex items-center gap-3">
                            <div class="w-10 h-10 rounded-full bg-amber-500/20 border border-amber-500/40 flex items-center justify-center text-lg shadow-inner">
                                🏨
                            </div>
                            <div>
                                <div class="flex items-center gap-1.5">
                                    <h4 class="font-bold text-amber-400 text-sm tracking-wide">{{ __('e1878c82-6869-4582-aac2-e1c96cc9a1a5') }}</h4>
                                </div>
                                <span class="text-[11px] text-slate-500 font-semibold flex items-center gap-1">
                                    📍 {{ __('2dd2ece7-11bc-43c3-8b23-62381b7cd6c3') }}
                                </span>
                            </div>
                        </div>

                        @php
                            $hotelImages = $item->images->take(5);
                            $hotelImageCount = $hotelImages->count();
                        @endphp

                        @if($hotelImageCount > 0)
                        <div x-data="{
                                openHotelModal: false,
                                currentHotelImg: '',
                                showHotelImage(path) {
                                    this.currentHotelImg = path;
                                    this.openHotelModal = true;
                                }
                            }" class="relative border-y border-amber-500/20 overflow-hidden">

                            <div class="grid gap-0.5 {{ $hotelImageCount === 1 ? 'grid-cols-1' : ($hotelImageCount === 2 ? 'grid-cols-2' : 'grid-cols-2') }} h-[240px] md:h-[350px]">
                                @foreach($hotelImages as $index => $img)
                                    @php $imgUrl = asset('storage/' . $img->image); @endphp
                                    <div class="relative group cursor-pointer overflow-hidden
                                        {{ $hotelImageCount === 3 && $index === 0 ? 'row-span-2' : '' }}
                                        {{ $hotelImageCount === 4 && $index === 0 ? 'row-span-2' : '' }}
                                        {{ $hotelImageCount >= 5 && $index === 0 ? 'row-span-2' : '' }}
                                        {{ $hotelImageCount >= 5 && $index === 1 ? 'row-span-1' : '' }}
                                    " @click="showHotelImage('{{ $imgUrl }}')">

                                        <img src="{{ $imgUrl }}" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105" alt="{{ $item->name }}">

                                        @if($index === 4 && $item->images->count() > 5)
                                            <div class="absolute inset-0 bg-black/70 flex items-center justify-center backdrop-blur-sm">
                                                <span class="text-amber-400 text-xl font-black">+{{ $item->images->count() - 5 }} Ảnh</span>
                                            </div>
                                        @endif
                                        <div class="absolute inset-0 bg-white/5 opacity-0 group-hover:opacity-100 transition-opacity"></div>
                                    </div>
                                @endforeach
                            </div>

                            <template x-teleport="body">
                                <div x-show="openHotelModal"
                                    x-transition:enter="transition ease-out duration-300"
                                    x-transition:enter-start="opacity-0"
                                    x-transition:enter-end="opacity-100"
                                    x-transition:leave="transition ease-in duration-200"
                                    x-transition:leave-start="opacity-100"
                                    x-transition:leave-end="opacity-0"
                                    class="fixed inset-0 z-[1000] flex items-center justify-center bg-black/95 p-4"
                                    @keydown.escape.window="openHotelModal = false"
                                    style="display: none;">

                                    <button @click="openHotelModal = false" class="absolute top-6 right-6 text-amber-400/70 hover:text-amber-400 text-3xl z-[1002] transition-transform hover:rotate-90">✕</button>

                                    <div class="relative max-w-5xl w-full h-full flex items-center justify-center" @click.away="openHotelModal = false">
                                        <img :src="currentHotelImg" class="max-w-full max-h-full object-contain shadow-2xl rounded-sm border border-amber-500/20">
                                    </div>
                                </div>
                            </template>
                        </div>
                        @endif

                        <div class="p-5">
                            <div class="flex items-start justify-between gap-4 mb-2">
                                <h3 class="text-xl font-extrabold text-amber-400 tracking-wide hover:text-amber-300 transition-colors">
                                    <a href="{{ route('hotel.detail', $item->slug) }}">{{ $item->name }}</a>
                                </h3>

                                <!-- Star Rating -->
                                <div class="flex text-amber-400 text-xs gap-0.5 flex-shrink-0 pt-1.5">
                                    @for($i = 1; $i <= 5; $i++)
                                        <span>{{ $i <= $item->star_rating ? '★' : '☆' }}</span>
                                    @endfor
                                </div>
                            </div>

                            <!-- Địa chỉ & Đánh giá -->
                            <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-400 mb-3 font-medium">
                                <span class="flex items-center gap-1">📍 {{ $item->address }}, {{ config('locations.vne_provinces.' . $item->city, $item->city) }}</span>
                                @if($item->average_rating > 0)
                                    <span class="text-amber-400 flex items-center gap-0.5">
                                        ✨ {{ $item->average_rating }}/5 ({{ $item->reviews->count() }} {{ __('37c8d25b-a45e-419d-8c36-a47e0d5122c5') }})
                                    </span>
                                @endif
                            </div>

                            <p class="text-slate-500 text-xs leading-relaxed line-clamp-2 mb-4">
                                {{ $item->description }}
                            </p>

                            <!-- Tiện ích nổi bật của khách sạn (Lấy nhanh tối đa 4 cái) -->
                            @if($item->amenities->count() > 0)
                                <div class="flex flex-wrap gap-1.5 mb-5">
                                    @foreach($item->amenities->take(4) as $amenity)
                                        <span class="px-2 py-0.5 text-[10px] font-semibold rounded bg-slate-800/80 text-slate-400 border border-slate-700/50">
                                            {{ $amenity->name }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif

                            <!-- Nút CTA để kích thích click ăn tiền % hoa hồng hoa múp -->
                            <div class="flex items-center justify-between pt-3 border-t border-amber-500/10">
                                <div class="text-xs text-slate-500">
                                    {{ __('7ef4ed1c-ddd5-4a5d-b24a-5fed5260310c') }} <span class="text-rose-400 font-extrabold text-sm block md:inline md:ml-1">{{ __('601f45e9-ca87-4f82-bdca-eb45f13199a9') }}</span>
                                </div>
                                <a href="{{ route('hotel.detail', $item->slug) }}"
                                   class="px-5 py-2 bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-600 hover:to-amber-700 text-slate-950 font-black text-xs uppercase tracking-wider rounded-xl shadow-lg shadow-amber-500/10 active:scale-98 transition-all">
                                    {{ __('0f3dc1e5-9efc-486a-92e2-0712bd006b9f') }} ⚡
                                </a>
                            </div>
                        </div>

                    </div>
                @endif
            @empty
                <div class="text-center py-12 bg-slate-900/40 rounded-2xl border border-white/[0.06]">
                    <span class="text-4xl">🏝️</span>
                    <p class="mt-2 text-white/80 ">{{ __('0153275f-e562-463a-bf4e-98a320e08610') }}</p>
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
                @if(count($feedItems) > 0)
                    <div class="text-center text-xs text-slate-500 font-bold py-6 uppercase tracking-wider">
                        ✨ {{ __('010a395c-0335-4ea1-8435-30ffbb14714e') }} ✨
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
                        🚫 {{ __('38dae0d8-1279-4311-9264-49862aaba19a') }}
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
                                    {{ __('fa30488a-2926-4706-8bad-4460f375ff82') }}
                                </h4>
                                <p class="text-[10px] text-slate-500 font-bold mt-0.5">
                                    {{ __('28a216e2-be46-47a8-b99b-9f2a4ad3b852') }}
                                </p>
                            </div>
                        </div>

                        <!-- Đoạn văn bản mô tả ngắn gọn, dễ đọc -->
                        <p class="text-xs text-slate-300 leading-relaxed font-medium mb-4">
                            {{ __('c94c14e8-c29e-46b9-9e53-fc631592b4e9') }} 🚀
                        </p>

                        <!-- Nút bấm thiết kế lại dạng Khối Nổi 3D Phát Sáng -->
                        <a href="{{ route('user.dashboard') }}"
                        class="block w-full text-center py-3 bg-gradient-to-r from-rose-500 to-pink-600 text-white text-xs font-black uppercase tracking-wider rounded-xl transition-all duration-300 transform active:scale-98 hover:brightness-110 shadow-lg shadow-rose-500/20 hover:shadow-rose-500/40 border border-white/10">
                            {{ __('d88e9ff7-a662-41bd-bda7-7faa6051eb7b') }} 🌟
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
