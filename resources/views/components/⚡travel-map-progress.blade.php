<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\Auth;
use App\Models\Place;
use Illuminate\Support\Facades\DB;

new class extends Component {

    public $totalProvinces = 63;
    public $visitedCount = 0;
    public $progressPercentage = 0;
    public $visitedProvinces = [];
    public $rankTitle = "";

    // Biến phục vụ hệ thống Gamification
    public $totalPlacesCount = 0;
    public $userLevel = 1;
    public $levelTitle = 'Sơ Cấp';

    // Mảng chứa số lượng địa điểm theo từng danh mục
    public $categoryStats = [];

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

    // Đánh giá Rank dựa theo % diện tích Tỉnh/Thành đã bao phủ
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

    public function with(): array
    {
        return [
            'allProvinces' => config('locations.vne_provinces', []),
            // Đọc trực tiếp danh mục từ file config categories.php của bạn
            'checkinTypes' => config('categories.checkin_types', [])
        ];
    }
};
?>

<div class="max-w-7xl mx-auto my-12 px-4">
    @auth
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-stretch">

            <div class="lg:col-span-2 flex flex-col gap-6">

                <div class="relative group overflow-hidden bg-[#1e293b]/60 backdrop-blur-xl border border-white/10 rounded-3xl p-6 md:p-8 shadow-2xl flex flex-col justify-between flex-1">
                    <div class="absolute -top-10 -left-10 w-40 h-40 bg-rose-500/10 rounded-full blur-3xl group-hover:bg-rose-500/20 transition-all duration-700"></div>

                    <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-800/60">
                        <div class="space-y-1">
                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-rose-500/10 border border-rose-500/20 text-rose-400 text-[10px] font-bold uppercase tracking-wider">
                                {{ __('57a00acf-7933-4bda-a1f6-df9e49155441') }}
                            </span>
                            <h3 class="text-xl font-extrabold text-white tracking-tight flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-green-400 shadow-[0_0_8px_#4ade80]"></span>
                                {{ Auth::user()->name ?? 'Nguyễn Văn A' }}
                            </h3>
                        </div>

                        <div class="self-start sm:self-center inline-flex items-center gap-2 px-3.5 py-1.5 bg-gradient-to-r from-rose-500/10 to-pink-500/10 border border-rose-500/20 rounded-xl">
                            <span class="text-[11px] text-slate-300 font-medium">{{ __('ead36fe7-ff95-4c80-a7a5-2b7bb025d3cc') }}</span>
                            <span class="text-xs text-yellow-400 font-bold uppercase tracking-wide">{{ $rankTitle }}</span>
                        </div>
                    </div>

                    <div class="relative z-10 grid grid-cols-1 md:grid-cols-3 gap-6 my-6 items-center">
                        <div class="text-center md:text-left md:border-r md:border-slate-800/80 md:pr-4">
                            <span class="text-5xl font-black tracking-tighter text-transparent bg-clip-text bg-gradient-to-r from-rose-400 via-pink-500 to-rose-600 drop-shadow-[0_4px_12px_rgba(244,63,94,0.2)]">
                                {{ $progressPercentage }}%
                            </span>
                            <p class="text-[11px] text-slate-300 font-medium mt-1 uppercase tracking-wider">{{ __('a8f37de3-977d-48d8-8800-486686b83eab') }}</p>
                        </div>

                        <div class="md:col-span-2 grid grid-cols-2 gap-3">
                            <div class="bg-slate-950/40 border border-white/5 rounded-2xl p-3 flex items-center gap-3 transition-all hover:border-slate-700/50">
                                <div class="w-9 h-9 rounded-xl bg-rose-500/10 border border-rose-500/20 flex items-center justify-center text-rose-400 text-sm">
                                    🗺️
                                </div>
                                <div class="space-y-0.5">
                                    <p class="text-[10px] font-bold text-slate-300 uppercase tracking-wide">{{ __('461a480e-429e-4391-832b-dee72e19e63b') }}</p>
                                    <p class="text-sm font-extrabold text-white">✓ {{ $visitedCount }}/{{ $totalProvinces }} <span class="text-[10px] text-slate-400 font-normal">tỉnh</span></p>
                                </div>
                            </div>

                            <div class="bg-slate-950/40 border border-white/5 rounded-2xl p-3 flex items-center gap-3 transition-all hover:border-slate-700/50">
                                <div class="w-9 h-9 rounded-xl bg-pink-500/10 border border-pink-500/20 flex items-center justify-center text-pink-400 text-sm">
                                    📸
                                </div>
                                <div class="space-y-0.5">
                                    <p class="text-[10px] font-bold text-slate-300 uppercase tracking-wide">{{ __('cce91598-a9b6-4118-ba60-218690e7c568') }}</p>
                                    <p class="text-sm font-extrabold text-white">✓ {{ $visitedCount }} <span class="text-[10px] text-slate-400 font-normal"> {{ __('c4337ee6-77d1-407a-a35e-6c81169c2ddf') }}</span></p>
                                </div>
                            </div>

                            @foreach(array_slice($checkinTypes, 0, 3, true) as $key => $type)
                                <div class="bg-slate-950/40 border border-white/5 rounded-2xl p-3 flex items-center gap-3 transition-all hover:border-slate-700/50 group/item">
                                    <div class="w-9 h-9 rounded-xl bg-slate-800/60 border border-white/5 flex items-center justify-center text-base group-hover/item:scale-105 transition-transform">
                                        {{ $type['icon'] ?? '📍' }}
                                    </div>
                                    <div class="space-y-0.5">
                                        <p class="text-[10px] font-bold text-slate-300 uppercase tracking-wide">{{ $type['label'] }}</p>
                                        <p class="text-sm font-extrabold text-white">
                                            ✓ {{ $categoryStats[$key] ?? 0 }} <span class="text-[10px] text-slate-400 font-normal">nơi</span>
                                        </p>
                                    </div>
                                </div>
                            @endforeach

                            <div class="bg-slate-950/40 border border-white/5 rounded-2xl p-3 flex items-center gap-3 transition-all hover:border-slate-700/50">
                                <div class="w-9 h-9 rounded-xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-400 text-sm">
                                    ⚡
                                </div>
                                <div class="space-y-0.5">
                                    <p class="text-[10px] font-bold text-slate-300 uppercase tracking-wide">{{ __('3f5c49c3-d8c2-48eb-bd0b-9ab3c09a7b09') }}</p>
                                    <p class="text-sm font-extrabold text-emerald-400">
                                        {{ $levelTitle }} <span class="text-white">Lv.{{ $userLevel }}</span>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="relative z-10 space-y-2 pt-2 border-t border-slate-800/40">
                        <div class="flex justify-between items-center text-[11px]">
                            <span class="text-slate-300 font-medium">{{ __('674f0f69-bcb4-4147-a74c-d1638056403e') }}</span>
                            <span class="text-slate-300 font-bold tracking-wide">{{ $visitedCount }} / {{ $totalProvinces }} {{ __('b341740a-7948-4b84-b1ea-cb753168c555') }}</span>
                        </div>
                        <div class="w-full bg-slate-950/80 rounded-full h-2.5 p-0.5 overflow-hidden border border-slate-800">
                            <div class="bg-gradient-to-r from-rose-500 via-rose-400 to-pink-600 h-full rounded-full transition-all duration-1000 ease-out shadow-[0_0_8px_rgba(244,63,94,0.4)]"
                                style="width: {{ $progressPercentage }}%"></div>
                        </div>
                    </div>
                </div>

                <div class="bg-[#1e293b]/40 backdrop-blur-xl border border-white/5 rounded-3xl p-5 flex flex-col justify-between h-[180px]">
                    <div class="space-y-2">
                        <h5 class="text-xs font-bold uppercase tracking-wider text-white flex items-center gap-1">
                            <span>📍 {{ __('fb7ec64d-7d4a-414d-8d41-355479e40896') }}</span>
                        </h5>

                        <div class="flex flex-wrap gap-1.5 overflow-y-auto max-h-[110px] pr-1 scrollbar-thin">
                            @if($visitedCount > 0)
                                @foreach($visitedProvinces as $code)
                                    @if(isset($allProvinces[$code]))
                                        <span class="bg-slate-900/90 text-rose-300 px-2.5 py-1 rounded-xl border border-slate-800/80 text-[11px] font-medium inline-flex items-center gap-1 transition-all hover:border-rose-500/30">
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500 animate-pulse"></span>
                                            {{ $allProvinces[$code] }}
                                        </span>
                                    @endif
                                @endforeach
                            @else
                                <p class="text-xs text-white italic pt-2">{{ __('4b90399e-0948-4afe-8e16-35bbc95b1491') }}</p>
                            @endif
                        </div>
                    </div>
                </div>

                <a href="{{ route('user.places.create') }}" class="group/box relative overflow-hidden bg-gradient-to-br from-rose-500/10 to-pink-600/10 hover:from-rose-500/20 hover:to-pink-600/20 border border-rose-500/20 hover:border-rose-500/40 rounded-3xl p-5 h-[84px] flex items-center justify-between shadow-lg shadow-rose-500/5 transition-all duration-300">
                    <div class="absolute inset-0 bg-gradient-to-r from-transparent via-white/5 to-transparent -translate-x-full group-hover/box:animate-shimmer"></div>

                    <div class="flex items-center gap-3 relative z-10">
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-rose-500 to-pink-600 flex items-center justify-center text-lg shadow-md shadow-rose-500/30 transform group-hover/box:scale-105 transition-transform duration-300">
                            📸
                        </div>
                        <div class="space-y-0.5">
                            <h4 class="text-sm font-bold uppercase tracking-wider text-rose-300">
                                {{ __('bc400b52-66da-4c71-8f4f-ab7fb95d5816') }}
                            </h4>
                            <p class="text-[11px] text-slate-300 font-medium">
                                {{ __('1873307e-85a1-4804-9f6e-ffb7917b6120') }}
                            </p>
                        </div>
                    </div>
                    <div class="text-rose-400 group-hover/box:text-rose-300 transform group-hover/box:translate-x-1 transition-transform duration-300">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-5 h-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                        </svg>
                    </div>
                </a>
            </div>

            <div class="lg:col-span-1 bg-slate-900/50 backdrop-blur-xl border border-white/10 rounded-3xl flex flex-col relative overflow-hidden group/map min-h-[550px]">
                <livewire:travel-map :user="Auth::user()"/>
            </div>

        </div>
    @else
        <div class="relative overflow-hidden bg-gradient-to-br from-[#1e293b]/40 to-[#0f172a]/90 backdrop-blur-md border border-white/5 rounded-3xl p-8 text-center shadow-xl">
            <div class="absolute -right-16 -bottom-16 w-48 h-48 bg-pink-500/10 rounded-full blur-3xl"></div>
            <div class="max-w-md mx-auto space-y-4 relative z-10">
                <div class="text-4xl">🗺️</div>
                <h3 class="text-xl font-bold text-white">{{ __('8247ceb0-9698-4f33-a8f9-b2fc12703725') }}</h3>
                <p class="text-sm text-slate-300">
                    {{ __('881e60b1-8514-497c-9069-9c71d437f312') }}
                </p>
                <div class="pt-2">
                    <a href="{{ route('login') }}" class="inline-block bg-gradient-to-r from-rose-500 to-pink-600 hover:from-rose-600 hover:to-pink-700 text-white text-sm font-bold px-6 py-2.5 rounded-xl shadow-lg shadow-rose-500/20 transition-transform transform active:scale-95">
                        {{ __('9d408e1c-f5dd-4041-bbc8-b60007218614') }}
                    </a>
                </div>
            </div>
        </div>
    @endauth

    <style>
        /* Tối ưu thanh cuộn siêu mỏng cho hộp danh sách tỉnh thành */
        .scrollbar-thin::-webkit-scrollbar { width: 4px; }
        .scrollbar-thin::-webkit-scrollbar-track { bg: transparent; }
        .scrollbar-thin::-webkit-scrollbar-thumb { background: #334155; border-radius: 99px; }
        .scrollbar-thin::-webkit-scrollbar-thumb:hover { background: #f43f5e; }

        @keyframes shimmer { 100% { transform: translateX(100%); } }
        .animate-shimmer { animation: shimmer 1.5s infinite; }
    </style>
</div>


