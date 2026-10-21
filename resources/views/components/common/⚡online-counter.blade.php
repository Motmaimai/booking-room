<?php

use Livewire\Component;
use App\Models\User;
use Illuminate\Support\Carbon;

new class extends Component
{
    public int $onlineCount;

    public function mount()
    {
        $this->updateCount();
    }

    public function updateCount()
    {
        $realOnlineCount = User::where('last_seen_at', '>=', Carbon::now()->subMinutes(5))->count();
        $fakeGuests = rand(800, 1200);
        $this->onlineCount = $realOnlineCount + $fakeGuests;
    }
};
?>

<div class="text-xs text-slate-500 font-medium pt-1 md:pt-0">
    <div x-data="{
            onlineCount: @entangle('onlineCount'),
            init() {
                setInterval(() => {
                    let change = Math.floor(Math.random() * 8) - 3;
                    this.onlineCount += change;
                    if (this.onlineCount < 999) this.onlineCount = 999;
                    if (this.onlineCount > 4999) this.onlineCount = 4999;
                }, Math.floor(Math.random() * 3000) + 4000);
            }
        }"
        class="inline-flex items-center gap-2.5 px-3 py-1.5 md:px-4 md:py-2 bg-white/80 ring-1 ring-ink/5 shadow-sm rounded-full backdrop-blur-md select-none">

        <span class="relative flex h-2 w-2">
            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
            <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
        </span>

        <p class="text-xs md:text-sm text-ink/60 font-medium tracking-wide" aria-live="off">
            <span class="font-bold text-emerald-600 tabular-nums">
                <span x-text="onlineCount.toLocaleString('en-US')">1,204</span> {{ __('629473ed-37eb-4714-bd15-fc0cb6795086') }}
            </span>
            {{ __('2cb91417-b580-44ea-a2fb-fda296a5d8d0') }}
        </p>
    </div>
</div>
