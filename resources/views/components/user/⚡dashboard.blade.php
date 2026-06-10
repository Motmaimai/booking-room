<?php
// Phần PHP Backend đã được bổ sung chức năng upload avatar & cover photo
use Livewire\Component;
use Livewire\WithFileUploads; // <-- KHAI BÁO THÊM TRAIT NÀY
use App\Models\Place;
use App\Models\PlaceLike;
use App\Models\PlaceComment;
use Illuminate\Support\Facades\Auth;

new class extends Component {
    use WithFileUploads; // <-- SỬ DỤNG TRAIT ĐỂ UPLOAD FILE

    // Khai báo các thuộc tính wire:model tạm thời
    public $avatar;
    public $coverPhoto;

    public $rankTitle = "";
    public $userLevel = 1;
    public $levelTitle = 'Sơ Cấp';
    public $progressPercentage = 0;

    public function mount()
    {
        $this->rankTitle = __('d6acefed-2a8c-4d5d-8d53-9383c85afecf') . ' 📍';
        $this->totalProvinces = count(config('locations.vne_provinces', []));
        $this->calculateProgress();
    }

    public function calculateProgress()
    {
        if (!Auth::check()) {
            return;
        }

        $user = Auth::user();

        // ------------------------------------------------------------------
        // TRUY VẤN TỐI ƯU: Lấy tất cả dữ liệu thô của User trong 1 câu SQL duy nhất
        // ------------------------------------------------------------------
        $userPlaces = Place::select('city', 'category')
            ->where('user_id', $user->id)
            ->where('is_published', true)
            ->get();

        // 1. Xử lý danh sách tỉnh thành đã đi qua
        $this->visitedProvinces = $userPlaces->whereNotNull('city')->pluck('city')->unique()->toArray();
        $this->visitedCount = count($this->visitedProvinces);

        if ($this->totalProvinces > 0) {
            $this->progressPercentage = round(($this->visitedCount / $this->totalProvinces) * 100, 1);
        }

        // 2. Tính tổng số địa điểm check-in dựa trên mảng collection đã lấy (Không query lại DB)
        $this->totalPlacesCount = $userPlaces->count();

        // 3. Đếm số lượng theo category bằng cơ chế Group của Collection (Tốc độ xử lý PHP cực nhanh)
        $this->categoryStats = $userPlaces->groupBy('category')
            ->mapWithKeys(function ($group, $key) {
                return [$key => $group->count()];
            })->toArray();

        // Tính toán Rank (Theo số Tỉnh) và Level (Theo số Địa điểm)
        $this->determineRank();
        $this->determineLevel();
    }

    private function determineRank()
    {
        if ($this->progressPercentage == 100) {
            $this->rankTitle = __('38d4babe-bb09-4b8b-b5a3-a70c5821f4e3') . ' 👑';
        } elseif ($this->progressPercentage >= 70) {
            $this->rankTitle = __('b27a0c3e-ef57-4620-b966-e612c14c1f15') . ' 🌟';
        } elseif ($this->progressPercentage >= 40) {
            $this->rankTitle = __('19708d19-4b7a-4d1a-8526-0a1c2b8679f6') . ' 🧭';
        } elseif ($this->progressPercentage >= 15) {
            $this->rankTitle = __('5ac34373-cb1f-4bca-a2ea-e8ee8e57ad40') . ' 🏃‍♂️';
        } elseif ($this->progressPercentage > 0) {
            $this->rankTitle = __('d649c16f-bdaf-4596-b9fe-be33136141ba') . ' 🎒';
        } else {
            $this->rankTitle = __('47ea0418-757c-4e23-8daf-30c45bd91a18') . ' 📍';
        }
    }
    // Đánh giá Cấp độ Level riêng biệt dựa trên độ "cày cuốc" tổng địa điểm
    private function determineLevel()
    {
        $count = $this->totalPlacesCount;

        if ($count >= 150) {
            $this->userLevel = floor($count / 10) + 5;
            $this->levelTitle = 'Mythic 🌟';
        } elseif ($count >= 80) {
            $this->userLevel = 15;
            $this->levelTitle = 'Legend ⚔️';
        } elseif ($count >= 50) {
            $this->userLevel = 12;
            $this->levelTitle = 'Explorer 🧭';
        } elseif ($count >= 30) {
            $this->userLevel = 8;
            $this->levelTitle = 'Adventurer 🗺️';
        } elseif ($count >= 10) {
            $this->userLevel = 4;
            $this->levelTitle = 'Roamer 👟';
        } elseif ($count > 0) {
            $this->userLevel = 2;
            $this->levelTitle = 'Beginner 🪵';
        } else {
            $this->userLevel = 1;
            $this->levelTitle = 'Newbie 🥚';
        }
    }
    // Tự động chạy khi người dùng chọn Ảnh đại diện mới
    public function updatedAvatar()
    {
        $this->validate(
            // 1. Mảng quy tắc (Rules)
            [
                'avatar' => 'image|max:2048|mimes:jpeg,png,jpg,webp', // Tối đa 2MB
            ],
            // 2. Mảng thông báo lỗi (Custom Messages)
            [
                'avatar.image' => 'Tệp tải lên phải là định dạng hình ảnh.',
                'avatar.max'   => 'Ảnh đại diện không được vượt quá dung lượng 2MB.',
                'avatar.mimes' => 'Ảnh đại diện chỉ chấp nhận các định dạng: jpeg, png, jpg, webp.',
            ]
        );

        $user = Auth::user();
        // Lưu file vào thư mục public/avatars
        $path = $this->avatar->store('avatars', 'public');

        // Cập nhật đường dẫn vào DB của User (Bro đảm bảo field này trùng với cấu trúc DB nhé)
        $user->update([
            'avatar' => $path
        ]);

        session()->flash('success_profile', 'Cập nhật ảnh đại diện thành công! ✨');
    }

    // Tự động chạy khi người dùng chọn Ảnh bìa mới
    public function updatedCoverPhoto()
    {
        $this->validate(
            // 1. Mảng quy tắc (Rules)
            [
                'coverPhoto' => 'image|max:5120|mimes:jpeg,png,jpg,webp', // Tối đa 5MB
            ],
            // 2. Mảng thông báo lỗi (Custom Messages)
            [
                'coverPhoto.image' => 'Tệp tải lên phải là định dạng hình ảnh.',
                'coverPhoto.max'   => 'Ảnh bìa không được vượt quá dung lượng 5MB.',
                'coverPhoto.mimes' => 'Ảnh bìa chỉ chấp nhận các định dạng: jpeg, png, jpg, webp.',
            ]
        );

        $user = Auth::user();
        // Lưu file vào thư mục public/covers
        $path = $this->coverPhoto->store('covers', 'public');

        // Cập nhật đường dẫn vào DB của User
        $user->update([
            'cover_photo' => $path // Khớp với biến $user->conver_photo ở tầng view hiện tại của bro
        ]);

        session()->flash('success_profile', 'Cập nhật ảnh bìa thành công! 📸');
    }

    public function with(): array
    {
        $userId = Auth::id();
        $totalPlaces = Place::where('user_id', $userId)->count();
        $totalViews = Place::where('user_id', $userId)->sum('views');

        $totalLikes = PlaceLike::whereIn('place_id', function($query) use ($userId) {
            $query->select('id')->from('places')->where('user_id', $userId);
        })->count();

        $recentPlaces = Place::where('user_id', $userId)
            ->with('primaryImage')
            ->latest()
            ->take(4)
            ->get();

        return [
            'totalPlaces' => $totalPlaces,
            'totalViews' => $totalViews,
            'totalLikes' => $totalLikes,
            'recentPlaces' => $recentPlaces,
            'user' => Auth::user(),
        ];
    }
}; ?>

<div class="min-h-screen bg-[#f6f8fa] pb-16 antialiased">

    {{-- KHỐI HERO: PROFILE BANNER (Giao diện chuẩn MXH, hỗ trợ đổi ảnh Cover & Avatar) --}}
    <div class="relative bg-slate-950 h-64 overflow-hidden shadow-inner group/cover">

        {{-- 1. HIỂN THỊ ẢNH BÌA --}}
        @if($user->cover_photo)
            {{-- Sử dụng thuộc tính temporaryUrl nếu đang trong quá trình upload ngầm, nếu không thì dùng ảnh cũ --}}
            <img src="{{ $coverPhoto ? $coverPhoto->temporaryUrl() :  $user->cover_photo_url }}"
                 wire:loading.class="opacity-50" wire:target="coverPhoto"
                 class="absolute inset-0 w-full h-full object-cover transition-opacity duration-300">
        @else
            {{-- Fallback nếu tài khoản mới chưa có ảnh bìa --}}
            <div class="absolute inset-0 bg-gradient-to-r from-slate-900 to-indigo-950"></div>
        @endif
        <div class="absolute inset-0 bg-gradient-to-t from-[#f6f8fa] via-slate-950/40 to-slate-950/20"></div>

        {{-- NÚT THAY ĐỔI ẢNH BÌA (Ẩn mặc định, hover vào vùng Cover sẽ hiện ra ở góc phải) --}}
        <label class="absolute top-4 right-4 bg-black/60 hover:bg-black/80 text-white text-[11px] font-bold px-3 py-2 rounded-xl cursor-pointer backdrop-blur-md transition-all shadow-lg flex items-center gap-2 opacity-0 group-hover/cover:opacity-100 transform translate-y-1 group-hover/cover:translate-y-0 duration-200 z-20 select-none">
            <span wire:loading.remove wire:target="coverPhoto"><i class="fa-solid fa-camera"></i> {{ __('1eb31088-5aac-461b-afcd-35c142c14a47') }}</span>
            <span wire:loading wire:target="coverPhoto"><i class="fa-solid fa-spinner animate-spin"></i>{{ __('0d9e9fe6-7a71-4f0a-8924-d410502e4e23') }}</span>
            <input type="file" wire:model="coverPhoto" class="hidden" accept=".jpg,.jpeg,.png,.webp">
        </label>

        <div class="max-w-7xl mx-auto h-full px-4 md:px-8 flex items-end pb-6 relative z-10">
            <div class="flex flex-col md:flex-row items-center md:items-end justify-between w-full gap-4">
                <div class="flex flex-col md:flex-row items-center md:items-end gap-5 text-center md:text-left">

                    {{-- 2. KHỐI ẢNH ĐẠI DIỆN (AVATAR) --}}
                    <div class="w-24 h-24 rounded-3xl bg-white p-1 shadow-2xl -mb-2 border border-white/20 relative group/avatar">
                        <img src="{{ $avatar ? $avatar->temporaryUrl() : $user->avatar_url }}"
                             wire:loading.class="opacity-40" wire:target="avatar"
                             class="w-full h-full rounded-[1.3rem] object-cover transition-all">

                        {{-- NÚT THAY ĐỔI AVATAR (Hover vào avatar sẽ phủ một lớp đen mờ cùng icon máy ảnh nhỏ xinh) --}}
                        <label class="absolute inset-1 rounded-[1.3rem] bg-black/50 opacity-0 group-hover/avatar:opacity-100 flex flex-col items-center justify-center text-white text-[9px] font-black uppercase tracking-wider cursor-pointer transition-opacity duration-200 select-none">
                            <span wire:loading.remove wire:target="avatar" class="flex flex-col items-center gap-1">
                                <i class="fa-solid fa-camera text-sm"></i>
                                {{ __('8ee246f0-3b4b-4bb0-a028-3595e8634752') }}
                            </span>
                            <span wire:loading wire:target="avatar">
                                <i class="fa-solid fa-spinner animate-spin text-sm"></i>
                            </span>
                            <input type="file" wire:model="avatar" class="hidden" accept=".jpg,.jpeg,.png,.webp">
                        </label>
                    </div>

                    <div class="mb-2">
                        <h1 class="text-2xl font-black text-white tracking-tight drop-shadow-sm flex items-center gap-2 justify-center md:justify-start">
                            {{ $user->name }}
                            <span class="text-xs bg-amber-400/90 text-slate-900 px-2 py-0.5 rounded-full font-black uppercase tracking-wider shadow-sm">
                                {{ $rankTitle }}
                            </span>
                        </h1>
                        <p class="text-slate-300 font-medium text-xs mt-1">
                            {{ __('59a47d18-03ba-4f80-acd6-0ae257b48a8f') }}
                        </p>
                    </div>
                </div>
                <div class="mb-2">
                    <a href="{{ route('user.places.create') }}" class="inline-flex items-center gap-2 px-6 py-3.5 bg-rose-500 hover:bg-rose-600 text-white rounded-2xl font-bold text-xs uppercase tracking-wider transition-all shadow-lg shadow-rose-500/25 transform active:scale-95 group">
                        <i class="fa-solid fa-circle-plus text-sm group-hover:rotate-90 transition-transform"></i>
                        {{ __('9193ef61-95fa-4440-96be-7f2bdf9eedbd') }}
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- HIỂN THỊ CÁC THÔNG BÁO LỖI HOẶC THÀNH CÔNG NẾU CÓ --}}
    <div class="max-w-7xl mx-auto px-4 md:px-8 mt-4">
        @error('avatar') <div class="bg-rose-50 text-rose-600 text-xs font-bold px-4 py-2.5 rounded-xl border border-rose-100">⚠️ {{ $message }}</div> @enderror
        @error('coverPhoto') <div class="bg-rose-50 text-rose-600 text-xs font-bold px-4 py-2.5 rounded-xl border border-rose-100 mt-2">⚠️ {{ $message }}</div> @enderror

        @if (session()->has('success_profile'))
            <div class="bg-emerald-50 text-emerald-600 text-xs font-bold px-4 py-2.5 rounded-xl border border-emerald-100 mb-6">
                🎉 {{ session('success_profile') }}
            </div>
        @endif
    </div>

    {{-- KHỐI NỘI DUNG CHÍNH --}}
    <div class="max-w-7xl mx-auto px-4 md:px-8 -mt-4">

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">

            {{-- CỘT TRÁI (CHIẾM 8 CỘT): STATS & FEEDS --}}
            <div class="lg:col-span-8 space-y-8">

                {{-- THỐNG KÊ PHONG CÁCH BENTO MINI --}}
                <div class="grid grid-cols-3 gap-4">
                    <div class="bg-white border border-slate-100 p-5 rounded-2xl shadow-sm flex flex-col justify-between hover:shadow-md transition-shadow relative overflow-hidden group">
                        <div class="absolute -right-2 -bottom-2 text-slate-50 text-5xl font-black group-hover:scale-110 transition-transform"><i class="fa-solid fa-map-location-dot"></i></div>
                        <span class="text-[10px] font-black text-slate-400 uppercase tracking-wider relative z-10">{{ __('bdc12464-b1d1-4743-b75a-eecf8ca9b7e7') }}</span>
                        <span class="text-2xl font-black text-slate-800 tracking-tight mt-2 relative z-10">{{ $totalPlaces }}</span>
                    </div>
                    <div class="bg-white border border-slate-100 p-5 rounded-2xl shadow-sm flex flex-col justify-between hover:shadow-md transition-shadow relative overflow-hidden group">
                        <div class="absolute -right-2 -bottom-2 text-slate-50 text-5xl font-black group-hover:scale-110 transition-transform"><i class="fa-solid fa-eye"></i></div>
                        <span class="text-[10px] font-black text-slate-400 uppercase tracking-wider relative z-10">{{ __('eb95082d-9a28-4b9c-b5da-2b94607fb4c1') }}</span>
                        <span class="text-2xl font-black text-slate-800 tracking-tight mt-2 relative z-10">{{ number_format($totalViews) }}</span>
                    </div>
                    <div class="bg-white border border-slate-100 p-5 rounded-2xl shadow-sm flex flex-col justify-between hover:shadow-md transition-shadow relative overflow-hidden group">
                        <div class="absolute -right-2 -bottom-2 text-slate-50 text-5xl font-black group-hover:scale-110 transition-transform"><i class="fa-solid fa-heart"></i></div>
                        <span class="text-[10px] font-black text-slate-400 uppercase tracking-wider relative z-10">{{ __('36c7f0b1-3435-4158-8fda-3c881990329f') }}</span>
                        <span class="text-2xl font-black text-slate-800 tracking-tight mt-2 relative z-10">{{ $totalLikes }}</span>
                    </div>
                </div>

                <livewire:user.place-list />

            </div>

            {{-- CỘT PHẢI (CHIẾM 4 CỘT): TIỆN ÍCH & GỢI Ý BENTO --}}
            <div class="lg:col-span-4 space-y-6">

                {{-- WIDGET 1: HÀNH TRÌNH REVIEWER (Tạo động lực đăng bài) --}}
                <div class="bg-white rounded-2xl border border-slate-100 p-5 shadow-sm space-y-4">
                    <div class="flex items-center gap-3 border-b border-slate-50 pb-3">
                        <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-500 flex items-center justify-center text-sm shadow-inner">
                            <i class="fa-solid fa-trophy"></i>
                        </div>
                        <div>
                            <h4 class="text-xs font-black text-slate-800 uppercase tracking-tight">{{ __('e9c6cd8d-036d-4846-94af-f67aadbb793d') }}</h4>
                            <p class="text-[10px] text-slate-400 font-medium">{{ __('9bbd8ac3-685a-4049-9f0a-c9b7f6965acb') }}</p>
                        </div>
                    </div>

                    {{-- Giả lập thanh Progress tăng level --}}
                    <div class="space-y-1.5">
                        <div class="flex justify-between text-[11px] font-bold text-slate-500">
                            <span>{{ $levelTitle }}</span>
                            <span>Level {{ $userLevel }}</span>
                        </div>
                        <div class="w-full bg-slate-100 h-2 rounded-full overflow-hidden">
                            <div class="bg-gradient-to-r from-rose-400 to-rose-500 h-full rounded-full" style="width: {{ $progressPercentage }}%"></div>
                        </div>
                        <p class="text-[10px] text-slate-400 italic font-medium pt-1">{{ __('732d7c58-543d-4024-93bd-8a9673afc939') }}</p>
                    </div>
                </div>

                {{-- WIDGET 2: TIPS ĐƯỢC CHUỐT LẠI GLASSMORPHISM ĐEN TỐI --}}
                <div class="bg-slate-900 rounded-2xl p-6 text-white relative overflow-hidden shadow-xl shadow-slate-950/10">
                    <div class="absolute -right-6 -top-6 w-24 h-24 bg-rose-500/20 rounded-full blur-2xl"></div>
                    <div class="absolute -left-6 -bottom-6 w-20 h-20 bg-amber-500/10 rounded-full blur-xl"></div>

                    <div class="relative z-10 space-y-3">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-amber-400 animate-pulse"></span>
                            <span class="text-[9px] font-black uppercase tracking-[0.2em] text-slate-400">{{ __('a8abf430-4cd6-41b3-97df-310b0a6349bf') }}</span>
                        </div>
                        <p class="text-xs font-medium leading-relaxed text-slate-300">
                            Bro có biết các bài viết có từ <span class="text-white font-black italic">3 ảnh trở lên</span> và <span class="text-amber-400 font-bold">mô tả vị trí đắc địa</span> thường nhận được nhiều lượt tương tác tim hơn gấp đôi không? Thử ngay nhé!
                        </p>
                    </div>
                </div>

                @if(Auth::user()->hasRole('user'))
                    <!-- ================= CỘT TRÁI (4 COLUMNS): CHỈ HIỂN THỊ CHO PHƯỢT THỦ (USER) ================= -->
                    <div class="lg:col-span-4 lg:sticky lg:top-6 space-y-6 bg-slate-900 rounded-2xl">
                        <livewire:travel-map :user="Auth::user()" />
                    </div>
                @endif
            </div>

        </div>

    </div>
</div>
