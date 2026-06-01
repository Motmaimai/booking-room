<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\Auth;
use App\Models\Place;

new class extends Component {

    public $totalProvinces = 63;
    public $visitedCount = 0;
    public $progressPercentage = 0;
    public $visitedProvinces = [];
    public $rankTitle = 'Người Mới Lên Đường';

    public function mount()
    {
        $this->totalProvinces = count( config('locations.vne_provinces', []));
        $this->calculateProgress();
    }

    public function calculateProgress()
    {
        if (!Auth::check()) {
            return;
        }

        $user = Auth::user();

        // Lấy danh sách các 'city' duy nhất mà user này đã đăng bài (is_published = true)
        $this->visitedProvinces = Place::where('user_id', $user->id)
            ->where('is_published', true)
            ->whereNotNull('city')
            ->pluck('city')
            ->unique()
            ->toArray();
        $this->visitedCount = count($this->visitedProvinces);

        if ($this->totalProvinces > 0) {
            $this->progressPercentage = round(($this->visitedCount / $this->totalProvinces) * 100, 1);
        }

        // Phân cấp danh hiệu cho "ngầu" và tăng tính tương tác
        $this->determineRank();
    }

    private function determineRank()
    {
        if ($this->progressPercentage == 100) {
            $this->rankTitle = 'Huyền Thoại Phượt Thủ 👑';
        } elseif ($this->progressPercentage >= 70) {
            $this->rankTitle = 'Đại Sứ Du Lịch 🌟';
        } elseif ($this->progressPercentage >= 40) {
            $this->rankTitle = 'Bậc Thầy Khám Phá 🧭';
        } elseif ($this->progressPercentage >= 15) {
            $this->rankTitle = 'Chân Đi Không Mỏi 🏃‍♂️';
        } elseif ($this->progressPercentage > 0) {
            $this->rankTitle = 'Nhà Du Hành Tập Sự 🎒';
        } else {
            $this->rankTitle = 'Lính Mới Khởi Đầu 📍';
        }
    }

    public function with(): array
    {
        // Lấy toàn bộ danh sách tỉnh để hiển thị đối chiếu ngoài View nếu cần
        $allProvinces = config('locations.vne_provinces', []);

        return [
            'allProvinces' => $allProvinces
        ];
    }
}
?>

<div class="max-w-7xl mx-auto my-12 px-4">
    @auth
        <!-- Grid tổng thể: 3 cột trên Desktop -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-stretch">

            <!-- KHỐI 1: TIẾN TRÌNH & DANH HIỆU (Chiếm 2 cột bên trái) -->
            <div class="lg:col-span-2 relative group overflow-hidden bg-[#1e293b]/60 backdrop-blur-xl border border-white/10 rounded-3xl p-6 md:p-8 shadow-2xl flex flex-col justify-between min-h-[300px]">
                <!-- Glow Effect phía sau -->
                <div class="absolute -top-10 -left-10 w-40 h-40 bg-rose-500/10 rounded-full blur-3xl group-hover:bg-rose-500/20 transition-all duration-700"></div>

                <div class="relative z-10 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="space-y-1">
                            <span class="px-3 py-1 rounded-full bg-rose-500/10 border border-rose-500/20 text-rose-400 text-xs font-bold uppercase tracking-wider">
                                Hành trình của bạn
                            </span>
                            <h3 class="text-2xl md:text-3xl font-extrabold text-white tracking-tight pt-1">
                                Bản đồ Check-in Việt Nam
                            </h3>
                        </div>

                        <!-- Badge Danh hiệu -->
                        <div class="self-start sm:self-center inline-flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-rose-500/20 to-pink-500/20 border border-rose-500/30 rounded-xl whitespace-nowrap">
                            <span class="text-xs text-rose-200 font-medium">Danh hiệu:</span>
                            <span class="text-xs text-yellow-400 font-bold uppercase tracking-wide">{{ $rankTitle }}</span>
                        </div>
                    </div>
                </div>

                <!-- Thanh Tiến Trình -->
                <div class="relative z-10 space-y-4 pt-6 lg:pt-0">
                    <div class="flex justify-between items-end">
                        <span class="text-gray-200 text-sm font-semibold">Đã chinh phục</span>
                        <span class="text-4xl font-black text-transparent bg-clip-text bg-gradient-to-r from-rose-400 to-pink-500">
                            {{ $progressPercentage }}%
                        </span>
                    </div>

                    <!-- Progress Bar -->
                    <div class="w-full bg-slate-800 rounded-full h-4 p-0.5 overflow-hidden border border-slate-700">
                        <div class="bg-gradient-to-r from-rose-500 via-rose-400 to-pink-600 h-full rounded-full transition-all duration-1000 ease-out shadow-[0_0_12px_rgba(244,63,94,0.5)]"
                             style="width: {{ $progressPercentage }}%"></div>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-slate-200 font-medium">
                        <p>Bạn đã check-in <span class="text-rose-400 font-bold">{{ $visitedCount }}</span> trên tổng số <span class="text-white font-bold">{{ $totalProvinces }}</span> tỉnh thành.</p>

                        <!-- Danh sách tỉnh mini lướt ngang -->
                        <div class="flex items-center gap-1.5 overflow-x-auto max-w-xs py-1 no-scrollbar">
                            @if($visitedCount > 0)
                                @foreach($visitedProvinces as $code)
                                    @if(isset($allProvinces[$code]))
                                        <span class="bg-slate-800 text-rose-300 px-2 py-0.5 rounded border border-slate-700 whitespace-nowrap text-[10px]">
                                            📍 {{ $allProvinces[$code] }}
                                        </span>
                                    @endif
                                @endforeach
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- CỘT PHẢI: MAP VISUAL & ACTION BUTTON -->
            <div class="flex flex-col gap-6">

                <!-- KHỐI 2: MOCKUP BẢN ĐỒ VIỆT NAM TỰ ĐỘNG TÔ MÀU ĐỘNG -->
                <div class="bg-slate-900/60 backdrop-blur-xl rounded-3xl p-4 border border-white/10 h-[200px] relative overflow-hidden flex items-center justify-between group/map">

                    <!-- Nhãn nhỏ bên góc bản đồ -->
                    <div class="absolute top-4 left-4 z-10 space-y-1">
                        <span class="text-[10px] font-bold uppercase text-slate-400 tracking-wider block">Visual Map</span>
                        <div class="flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-rose-500 animate-pulse"></span>
                            <span class="text-xs text-rose-300 font-semibold">Hà Nội</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-rose-500 animate-pulse"></span>
                            <span class="text-xs text-rose-300 font-semibold">Ninh Bình</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-rose-500 animate-pulse"></span>
                            <span class="text-xs text-rose-300 font-semibold">Hà Giang</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-rose-500 animate-pulse"></span>
                            <span class="text-xs text-rose-300 font-semibold">Thanh Hóa</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-rose-500 animate-pulse"></span>
                            <span class="text-xs text-rose-300 font-semibold">Đà Nẵng</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-rose-500 animate-pulse"></span>
                            <span class="text-xs text-rose-300 font-semibold">Đà Lạt</span>
                        </div>
                    </div>

                    <!-- Bản đồ Việt Nam SVG Tối giản - Tự động tô màu dựa vào dữ liệu thật/mockup -->
                    <div class="w-full h-full flex justify-center items-center py-2 relative z-0">
                        <svg viewBox="0 0 200 300" class="h-full w-auto filter drop-shadow-[0_0_15px_rgba(0,0,0,0.5)]" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <!-- BẮC BỘ (Giả định user ĐÃ ghé thăm Ninh Bình nên tô màu sáng hồng) -->
                            <path d="M40,20 C60,15 80,25 90,40 C85,55 70,65 65,75 C55,70 45,65 35,50 Z"
                                  class="transition-colors duration-700 fill-rose-500/30 stroke-rose-400/50" stroke-width="1" />

                            <!-- TRUNG BỘ (Giả định chưa đi qua -> màu xám tối Cyberpunk) -->
                            <path d="M65,75 C75,85 90,100 100,120 C110,140 125,160 120,185 C110,180 95,150 80,120 C70,105 60,90 65,75 Z"
                                  class="transition-colors duration-700 fill-slate-800 stroke-slate-700" stroke-width="1" />

                            <!-- NAM BỘ (Giả định chưa đi qua -> màu xám tối Cyberpunk) -->
                            <path d="M120,185 C125,200 130,220 115,240 C100,250 85,245 75,255 C65,245 70,230 75,215 C85,205 105,195 120,185 Z"
                                  class="transition-colors duration-700 fill-slate-800 stroke-slate-700" stroke-width="1" />

                            <!-- Đảo Hoàng Sa & Trường Sa -->
                            <circle cx="155" cy="130" r="3" class="fill-slate-700" />
                            <circle cx="163" cy="135" r="2" class="fill-slate-700" />
                            <circle cx="175" cy="210" r="4" class="fill-slate-700" />
                            <circle cx="185" cy="220" r="2" class="fill-slate-700" />

                            <!-- Điểm Check-in định vị phát sáng tại miền Bắc (Ninh Bình) -->
                            <g class="animate-pulse">
                                <circle cx="63" cy="68" r="4" class="fill-rose-500" />
                                <circle cx="63" cy="68" r="8" class="stroke-rose-400/60" stroke-width="1" />
                            </g>
                        </svg>
                    </div>

                    <!-- Chú thích bản đồ ở góc phải -->
                    <div class="absolute bottom-4 right-4 text-[10px] space-y-1 bg-slate-950/40 p-2 rounded-xl border border-white/5 backdrop-blur-sm">
                        <div class="flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded bg-rose-500/40 border border-rose-400/50"></span>
                            <span class="text-slate-300">Đã đi</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded bg-slate-800 border border-slate-700"></span>
                            <span class="text-slate-500">Chưa đi</span>
                        </div>
                    </div>
                </div>

                <!-- KHỐI 3: KHỐI HÀNH ĐỘNG CHECK-IN (Nút bấm vuông góc dưới) -->
                <a href="{{ route('user.places.create') }}" class="group/box relative overflow-hidden bg-gradient-to-br from-rose-500/10 to-pink-600/10 hover:from-rose-500/20 hover:to-pink-600/20 border border-rose-500/20 hover:border-rose-500/40 rounded-3xl p-5 h-[100px] flex flex-col justify-between shadow-lg shadow-rose-500/5 transition-all duration-300">
                    <!-- Hiệu ứng tia sáng quét qua khi hover -->
                    <div class="absolute inset-0 bg-gradient-to-r from-transparent via-white/5 to-transparent -translate-x-full group-hover/box:animate-shimmer"></div>

                    <div class="flex justify-between items-center relative z-10">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-rose-500 to-pink-600 flex items-center justify-center text-lg shadow-md shadow-rose-500/30 transform group-hover/box:scale-110 transition-transform duration-300">
                                📸
                            </div>
                            <div class="space-y-0.5">
                                <h4 class="text-sm font-bold uppercase tracking-wider text-rose-300 transition-colors">
                                    Khám phá & Check-in
                                </h4>
                                <p class="text-[11px] text-slate-400 font-medium">
                                    Đóng dấu thêm địa điểm trải nghiệm mới!
                                </p>
                            </div>
                        </div>
                        <!-- Mũi tên chuyển động -->
                        <div class="text-rose-400 group-hover/box:text-rose-300 transform group-hover/box:translate-x-1 transition-transform duration-300">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-5 h-5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                            </svg>
                        </div>
                    </div>
                </a>

            </div>
        </div>
    @else
        <!-- Giao diện ẩn/Kêu gọi khi chưa đăng nhập -->
        <div class="relative overflow-hidden bg-gradient-to-br from-[#1e293b]/40 to-[#0f172a]/90 backdrop-blur-md border border-white/5 rounded-3xl p-8 text-center shadow-xl">
            <div class="absolute -right-16 -bottom-16 w-48 h-48 bg-pink-500/10 rounded-full blur-3xl"></div>

            <div class="max-w-md mx-auto space-y-4 relative z-10">
                <div class="text-4xl">🗺️</div>
                <h3 class="text-xl font-bold text-white">Bạn đã đi được bao nhiêu % Việt Nam?</h3>
                <p class="text-sm text-slate-400">
                    Đăng nhập ngay để tự động đồng bộ hóa các điểm check-in, mở khóa bản đồ cá nhân và nhận những danh hiệu phượt thủ cực chất!
                </p>
                <div class="pt-2">
                    <a href="{{ route('login') }}" class="inline-block bg-gradient-to-r from-rose-500 to-pink-600 hover:from-rose-600 hover:to-pink-700 text-white text-sm font-bold px-6 py-2.5 rounded-xl shadow-lg shadow-rose-500/20 transition-transform transform active:scale-95">
                        Đăng nhập để xem bản đồ
                    </a>
                </div>
            </div>
        </div>
    @endauth

    <style>
        /* Ẩn thanh cuộn của danh sách tỉnh mini */
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

        @keyframes shimmer {
            100% { transform: translateX(100%); }
        }
        .animate-shimmer {
            animation: shimmer 1.5s infinite;
        }
    </style>
</div>


