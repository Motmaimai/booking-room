<?php

use Livewire\Component;
use App\Models\Notification;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
    #[On('notification-read')]
    public function refreshCount()
    {
        // Livewire tự động render lại component này khi nhận được event
    }

    public function with()
    {
        $unreadCount = 0;

        if (Auth::check()) {
            $userId = Auth::id();
            $unreadCount = Notification::query()
                ->where(function ($query) use ($userId) {
                    $query->whereNull('user_id')
                          ->orWhere('user_id', $userId);
                })
                ->whereNull('read_at')
                ->count();
        }

        return [
            'unreadCount' => $unreadCount
        ];
    }
};
?>

<button @click="sidebarOpen = true" class="relative flex items-center border border-slate-200 hover:border-rose-300 rounded-full p-1.5 pl-3.5 pr-1.5 gap-3 hover:shadow-lg hover:shadow-rose-500/5 transition-all duration-300 bg-white group select-none">
    <i class="fa-solid fa-bars text-slate-500 group-hover:text-rose-500 transition-colors duration-300 text-sm"></i>

    <div class="relative bg-gradient-to-br from-slate-100 to-slate-200 text-slate-600 rounded-full w-8 h-8 flex items-center justify-center overflow-hidden border border-slate-100 shrink-0 shadow-inner group-hover:border-rose-200 transition-colors duration-300">
        @auth
            <img src="{{ auth()->user()->avatar_url }}" class="w-full h-full object-cover shrink-0 group-hover:scale-105 transition-transform duration-300">
        @else
            <i class="fa-solid fa-user text-xs text-slate-400 group-hover:text-rose-500 transition-colors duration-300"></i>
        @endauth
    </div>

    @if($unreadCount > 0)
        <span class="absolute -top-1 -right-1 bg-rose-500 text-white text-[10px] font-black w-5 h-5 rounded-full flex items-center justify-center shadow-md border-2 border-white animate-bounce">
            {{ $unreadCount > 9 ? '9+' : $unreadCount }}
        </span>
    @endif
</button>
