<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\User;
use App\Models\Place;
use Illuminate\Support\Facades\Auth;
use App\Traits\HasTravelRank;

new class extends Component {
    use HasTravelRank;

    public $user;
    public $isFollowing = false;

    public $totalProvinces = 63;
    public $visitedCount = 0;
    public $totalPlacesCount = 0;
    public $progressPercentage = 0;
    public $userLevel = 1;
    public $levelTitle = 'Sơ Cấp';
    public $rankTitle = 'Tân Thủ 📍';
    public $categoryStats = [];

    public function mount(User $user)
    {
        $this->user = $user;

        // Logic kiểm tra xem người dùng hiện tại (Auth) có đang theo dõi người này không
        // Giả định bro có thiết lập quan hệ followers() trong Model User
        // if (Auth::check() && Auth::id() !== $this->user->id) {
        //     $this->isFollowing = Auth::user()->isFollowing($this->user);
        // }

        // 2. Chạy tính toán các chỉ số Gamification cho User này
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

    public function calculateUserStats()
    {
        // Quét thô dữ liệu địa điểm của user để tính tổng số tỉnh thành đã đi qua
        $userPlaces = Place::select('city')
            ->where('user_id', $this->user->id)
            ->where('is_published', true)
            ->get();

        $this->totalPlacesCount = $userPlaces->count();

        // Lấy danh sách tỉnh thành duy nhất dựa trên trường city (loại bỏ khoảng trắng, chữ thường)
        $uniqueCities = $userPlaces->pluck('city')
            ->map(fn($item) => trim(mb_strtolower($item)))
            ->unique()
            ->filter();

        $this->visitedCount = $uniqueCities->count();

        // Xác định Cấp độ & Danh hiệu dựa theo hàm logic của bro
        $this->levelTitle = $this->determineLevel($this->totalPlacesCount);
        $this->rankTitle = $this->determineRank($this->visitedCount);
    }

    private function determineLevel()
    {
        $data = $this->getLevelData($this->totalPlacesCount);

        $this->userLevel = $data['level'];
        $this->levelTitle = $data['title'];
    }

    private function determineRank()
    {
        $this->rankTitle = $this->getRankTitle($this->progressPercentage);
    }

    public function toggleFollow()
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        // Không cho tự theo dõi chính mình
        if (Auth::id() === $this->user->id) return;

        // Giả định hàm toggleFollow được viết sẵn trong Model User để xử lý attach/detach liên kết nhiều-nhiều
        Auth::user()->toggleFollow($this->user);

        // Đảo ngược trạng thái trên giao diện ngay lập tức mà không cần load lại trang
        $this->isFollowing = !$this->isFollowing;
    }

     public function with(): array
    {
        return [
            'checkinTypes' => config('categories.checkin_types', [])
        ];
    }
}
?>

<div class="bg-white shadow-sm border-b border-gray-100">
    <div class="max-w-7xl mx-auto">
        <div class="h-64 sm:h-80 w-full bg-gradient-to-r from-rose-100 via-pink-50 to-rose-200 relative overflow-hidden sm:rounded-b-[2rem]">
            <img src="{{ $user->cover_photo_url ?? 'https://picsum.photos/id/43/1200/400' }}" class="w-full h-full object-cover opacity-90" alt="Cover Photo">
            <div class="absolute inset-0 bg-gradient-to-t from-black/40 to-transparent"></div>
        </div>

        <div class="px-6 pb-6 relative flex flex-col sm:flex-row items-center sm:items-end gap-5 -mt-16 sm:-mt-20 z-10 text-center sm:text-left">
            <div class="w-32 h-32 sm:w-40 sm:h-40 rounded-full border-4 border-white shadow-xl overflow-hidden shrink-0 bg-white">
                <img src="{{ $user->avatar_url ?? 'https://picsum.photos/id/64/400/400' }}" class="w-full h-full object-cover" alt="{{ $user->name }}">
            </div>

            <div class="flex-1 sm:mb-2">
                <div class="flex flex-col sm:flex-row sm:items-center justify-center sm:justify-start gap-2 flex-wrap">
                    <h1 class="text-3xl font-black text-gray-900 tracking-tighter uppercase flex items-center justify-center sm:justify-start gap-1.5">
                        <span>{{ $user->name }}</span>
                        @if($user->is_verified)
                            <i class="fa-solid fa-circle-check text-rose-500 text-lg shadow-sm" title="Thành viên uy tín"></i>
                        @endif
                    </h1>

                    <span class="px-3 py-1 rounded-full bg-rose-50 text-rose-600 border border-rose-100 text-[10px] font-black uppercase tracking-wider w-max mx-auto sm:mx-0 shadow-sm">
                        {{ $rankTitle }}
                    </span>

                    <span class="px-2.5 py-1 rounded-full bg-amber-50 text-amber-600 border border-amber-100 text-[10px] font-black uppercase tracking-wider w-max mx-auto sm:mx-0 shadow-sm" title="{{ $levelTitle }}">
                        Lv. {{ $levelTitle }}
                    </span>
                </div>

                <div class="flex items-center justify-center sm:justify-start gap-4 mt-2.5 text-xs text-gray-500 font-bold">
                    <span><strong class="text-gray-900 font-black">{{ $visitedCount }}</strong> {{ __('469ca036-6e28-4fc7-bc17-fa3e6e861f97') }}</span>
                    <span class="w-1 h-1 rounded-full bg-gray-300"></span>
                    <span><strong class="text-gray-900 font-black">{{ $totalPlacesCount }}</strong> {{ __('00c0b579-16db-4d15-8fac-5ae030b68a4f') }}</span>
                </div>

                <p class="text-xs text-gray-500 font-semibold mt-2.5 max-w-xl">
                    <i class="fa-solid fa-quote-left text-rose-400 mr-1"></i>
                    {{ $user->bio ?? 'Hành trình vạn dặm bắt đầu từ một bước chân đầu tiên! 🎒' }}
                </p>

            </div>

            @if(auth()->id() !== $user->id)
                <div class="sm:mb-4 flex gap-2 shrink-0 w-full sm:w-auto justify-center">
                    <button wire:click="toggleFollow" wire:loading.attr="disabled"
                            class="px-5 py-2.5 text-xs font-black uppercase tracking-widest rounded-xl shadow-lg transition-all flex items-center gap-2
                            {{ $isFollowing ? 'bg-gray-200 text-gray-700 hover:bg-gray-300 shadow-none' : 'bg-rose-500 text-white shadow-rose-200 hover:bg-rose-600' }}">
                        <span wire:loading.remove wire:target="toggleFollow">
                            <i class="fa-solid {{ $isFollowing ? 'fa-user-check' : 'fa-user-plus' }}"></i>
                            {{ $isFollowing ? 'Đang theo dõi' : 'Theo dõi' }}
                        </span>
                        <span wire:loading wire:target="toggleFollow" class="animate-spin"><i class="fa-solid fa-spinner"></i></span>
                    </button>
                </div>
            @else
                <div class="sm:mb-4 shrink-0 w-full sm:w-auto text-center sm:text-right">
                    <a href="{{ route('user.dashboard') }}" class="px-5 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-black uppercase tracking-widest rounded-xl transition-all inline-block w-full sm:w-auto">
                        <i class="fa-solid fa-user-gear mr-1"></i> {{ __('c0782ad3-3c87-4e0a-9338-40514875bede') }}
                    </a>
                </div>
            @endif
        </div>

        <div class="px-6 border-t border-gray-100 flex overflow-x-auto scrollbar-none">
            <div class="grid grid-cols-6 mt-4 mb-4">
                @foreach($checkinTypes as $key => $type)
                    <div class="m-1 bg-gradient-to-br from-rose-50/40 to-pink-50/10 border border-rose-100/40 rounded-2xl p-2.5 flex items-center gap-2.5 transition-all hover:scale-[1.02] hover:shadow-sm group/item">
                        <div class="w-8 h-8 rounded-xl bg-white border border-rose-100/60 shadow-sm flex items-center justify-center text-sm shrink-0 group-hover/item:scale-110 transition-transform">
                            {{ $type['icon'] ?? '📍' }}
                        </div>
                        <div class="space-y-0.5 min-w-0">
                            <p class="text-[9px] font-black text-gray-400 uppercase tracking-wider truncate" title="{{ $type['label'] }}">
                                {{ __($type['label']) }}
                            </p>
                            <p class="text-xs font-black text-gray-800 flex items-baseline gap-0.5">
                                <span class="text-rose-500 text-[10px]">✓</span>
                                <span>{{ $categoryStats[$key] ?? 0 }}</span>
                                <span class="text-[9px] text-gray-400 font-bold lowercase tracking-tighter">{{ __('6e831464-cf9d-4dac-abf9-97e3910c728e') }}</span>
                            </p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
