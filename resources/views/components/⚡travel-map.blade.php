<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\Place;
use Illuminate\Support\Facades\Auth;

new class extends Component {

    public array $visitedCities = [];

    public function mount($user)
    {
        if ($user) {
            $this->visitedCities = Place::where('user_id', $user->id)
                ->where('is_published', true)
                ->with('province')
                ->get()
                ->pluck('province.name')
                ->unique()
                ->values()
                ->toArray();
        } else {
            $this->visitedCities = [];
        }
    }
}
?>

<div class="w-full h-full mx-auto p-5 backdrop-blur-md border border-slate-700/50 rounded-2xl shadow-xl bg-slate-900/40 text-slate-100"
     x-data="{ visited: @js($this->visitedCities) }">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4 border-b border-slate-700/50 pb-3">
        <div>
            <h3 class="font-bold text-sm text-slate-200 flex items-center gap-2">
                <span>🗺️</span> Hành trình Tỉnh/Thành
            </h3>
            <p class="text-[11px] text-slate-400 mt-0.5">Những vùng đất đã đặt chân đến</p>
        </div>
        <div class="inline-flex items-center px-2.5 py-1 rounded-full bg-rose-500/10 border border-rose-500/30 text-rose-400 text-[11px] font-semibold w-fit">
            Đã check-in: <span class="font-bold ml-1 mr-1" x-text="visited.length"></span> tỉnh thành
        </div>
    </div>

    <template x-if="visited.length > 0">
        <div class="flex flex-wrap gap-2 max-h-[280px] overflow-y-auto pr-1 custom-scrollbar">
            <template x-for="provinceName in visited" :key="provinceName">
                <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border bg-rose-500/15 border-rose-500/40 text-rose-200 text-xs font-medium shadow-sm transition-all hover:bg-rose-500/25">
                    <span x-text="provinceName"></span>
                    <span class="text-[10px]">🔥</span>
                </div>
            </template>
        </div>
    </template>

    <template x-if="visited.length === 0">
        <div class="text-center py-6 text-slate-500 text-xs">
            Chưa có dữ liệu hành trình nào được công khai.
        </div>
    </template>
</div>
