<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\Auth;
use App\Models\Place;
use Illuminate\Support\Facades\DB;

new class extends Component {
    // Lắng nghe sự kiện để tự động làm mới khi đổi thông tin ở form bên phải

    public $totalProvinces = 63;
    public $visitedCount = 0;
    public $progressPercentage = 0;
    public $visitedProvinces = [];

    public function mount()
    {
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

    }

    public function with(): array
    {
        $user = Auth::user();

        // Giả lập dữ liệu thành tích sau này bro cấu hình kết nối DB từ Chợ Còng / CheckinNao qua nhé
        $stats = [
            'provinces_visited' => $this->visitedCount, // Số tỉnh đã đi
            'total_provinces' => $this->totalProvinces,
            'checkins_count' => $this->totalPlacesCount,   // Số địa điểm check-in
            'unesco_sites' => 4,       // Di sản UNESCO
            'level_name' => 'Explorer',
            'level_num' => 12,
            'exp_current' => $this->progressPercentage,      // Kinh nghiệm hiện tại
            'exp_next' => $this->totalProvinces,        // Kinh nghiệm lên cấp
        ];

        // Tính toán phần trăm tiến độ bản đồ & tiến độ cấp độ
        $mapProgress = round(($stats['provinces_visited'] / $stats['total_provinces']) * 100);
        $levelProgress = round(($stats['exp_current'] / $stats['exp_next']) * 100);

        return [
            'user' => $user,
            'stats' => $stats,
            'mapProgress' => $mapProgress,
            'levelProgress' => $levelProgress,
            'checkinTypes' => config('categories.checkin_types', [])
        ];
    }
}

?>

<div class="space-y-6 lg:sticky lg:top-6">
    <!-- THẺ CHÍNH: HỒ SƠ PHƯỢT THỦ GAMER -->
    <div class="relative overflow-hidden bg-[#111827]/40 backdrop-blur-2xl border border-white/10 rounded-[32px] shadow-2xl transition-all duration-300 hover:border-rose-500/30">

        <!-- Cover Ảnh Nền Tối Ưu Tông Đen Đỏ -->
        <div class="h-36 w-full bg-gradient-to-r from-rose-600/20 to-slate-900 relative">
            <div class="absolute inset-0 bg-linear-to-b from-black/10 via-slate-950/40 to-[#070a13]"></div>
            <img src="{{ $user->cover_photo_url }}" alt="Cover" class="w-full h-full object-cover opacity-40 blend-luminosity">

            <!-- Badge Level góc trên -->
            <span class="absolute top-4 right-4 bg-rose-500/20 backdrop-blur-md text-[11px] text-rose-400 font-black px-2.5 py-1 rounded-xl border border-rose-500/30 uppercase tracking-widest shadow-lg shadow-rose-950/50">
                🏆 {{ $stats['level_name'] }} Lv.{{ $stats['level_num'] }}
            </span>
        </div>

        <!-- Khối Thông Tin Nhân Vật -->
        <div class="p-6 pt-0 relative z-10">
            <!-- Avatar Bo Viền Sáng Neon -->
            <div class="flex justify-center text-center">
                <div class="relative -mt-16 mb-4 group">
                    <div class="absolute inset-0 rounded-full bg-gradient-to-tr from-rose-500 to-pink-500 blur-md opacity-60"></div>
                    <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="relative w-28 h-28 rounded-full object-cover border-4 border-[#0e1322] bg-slate-900 shadow-2xl">
                </div>
            </div>

            <!-- Tên & Danh Hiệu mạng xã hội -->
            <div class="text-center space-y-1 mb-5">
                <h3 class="text-xl font-black text-white tracking-wide flex items-center justify-center gap-1.5">
                    {{ $user->name }}
                    <span class="text-sm title="Tài khoản đã xác thực radar" class="cursor-pointer">⚡</span>
                </h3>

                <!-- Hiển thị nhanh các thông tin liên hệ radar -->
                <div class="flex flex-wrap items-center justify-center gap-x-3 gap-y-1 text-slate-400 text-xs">
                    <span class="flex items-center gap-1">📧 {{ $user->email }}</span>
                    @if($user->phone)
                        <span class="text-slate-600">|</span>
                        <span class="flex items-center gap-1">📞 {{ $user->phone }}</span>
                    @endif
                </div>
            </div>

            <!-- Hệ thống Thanh EXP Tiến Trình Cấp Độ -->
            <div class="space-y-1.5 mb-6 bg-slate-950/50 border border-white/5 p-3 rounded-2xl">
                <div class="flex justify-between items-center text-[11px] font-bold uppercase tracking-wider">
                    <span class="text-slate-400">{{ __('42a83fe1-01ec-4ff5-9aa5-de2b14c4393e') }}</span>
                    <span class="text-rose-400">{{ $stats['exp_current'] }} / {{ $stats['exp_next'] }} EXP</span>
                </div>
                <div class="w-full bg-slate-900 rounded-full h-2 overflow-hidden p-[2px] border border-white/5">
                    <div class="bg-gradient-to-r from-rose-500 to-pink-500 h-full rounded-full transition-all duration-500" style="width: {{ $levelProgress }}%"></div>
                </div>
            </div>

            <!-- ================= CỤM BENTO GRID THÀNH TÍCH MAP VIỆT NAM ================= -->
            <div class="space-y-3">
                <h4 class="text-xs font-black text-slate-400 uppercase tracking-widest px-1">{{ __('3987e130-0875-4d14-937f-24063bc79753') }}</h4>

                <div class="grid grid-cols-2 gap-3">
                    @foreach(array_slice($checkinTypes, 0, 3, true) as $key => $type)
                        <div class="bg-slate-950/40 border border-white/5 rounded-2xl p-3 flex items-center gap-3 transition-all hover:border-slate-700/50 group/item">
                            <div class="w-9 h-9 rounded-xl bg-slate-800/60 border border-white/5 flex items-center justify-center text-base group-hover/item:scale-105 transition-transform">
                                {{ $type['icon'] ?? '📍' }}
                            </div>
                            <div class="space-y-0.5">
                                <p class="text-[10px] font-bold text-slate-300 uppercase tracking-wide">
                                    {{ __($type['label']) }}
                                </p>
                                <p class="text-sm font-extrabold text-white">
                                    ✓ {{ $categoryStats[$key] ?? 0 }} <span class="text-[10px] text-slate-400 font-normal">{{ __('0c1430d8-a806-4ba8-a783-663d131d430a') }}</span>
                                </p>
                            </div>
                        </div>
                    @endforeach

                </div>
            </div>

            <!-- Châm ngôn tiểu sử phượt thủ -->
            <div class="mt-5 pt-4 border-t border-white/5 text-center">
                <p class="text-xs text-slate-400 leading-relaxed italic px-2">
                    "{{ $user->bio ?? __('08af740c-ff51-460d-88b5-e2d0cc78baf1') }}"
                </p>
            </div>
        </div>
    </div>

    <!-- TIỆN ÍCH PHỤ: TRẠNG THÁI RADAR ĐỊNH VỊ -->
    <div class="bg-[#111827]/20 backdrop-blur-xl border border-white/5 rounded-2xl p-4 flex items-center justify-between">
        <div class="flex items-center gap-3">
            <span class="relative flex h-2 w-2">
              <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
              <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
            </span>
            <span class="text-xs text-slate-300 font-semibold">{{ __('d02f9b58-a7ef-463e-ae51-31bdb550131b') }}</span>
        </div>
        <span class="text-[10px] bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 font-bold px-2 py-0.5 rounded-md uppercase">{{ __('5db9bf82-d26e-49f1-8d16-cbd52f8afb75') }}</span>
    </div>
</div>
