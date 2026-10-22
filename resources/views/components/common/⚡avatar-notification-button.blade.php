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

<button type="button" x-on:click="sidebarOpen = true" aria-haspopup="dialog"
    aria-label="{{ __('4f49e408-5286-45a1-899c-4d6f7cff0f7f') }}{{ $unreadCount > 0 ? ' (' . $unreadCount . ')' : '' }}"
    class="ck-focus group relative flex h-10 select-none items-center gap-2.5 rounded-full bg-white py-1 pl-3.5 pr-1 shadow-sm ring-1 ring-paper-300 transition hover:ring-rose-300">
    <i class="fa-solid fa-bars text-sm text-ink/50 transition-colors group-hover:text-rose-500" aria-hidden="true"></i>

    <span class="flex h-8 w-8 shrink-0 items-center justify-center overflow-hidden rounded-full bg-paper-100 ring-2 ring-white">
        @auth
            <img src="{{ auth()->user()->avatar_url }}" alt="" class="h-full w-full object-cover">
        @else
            <i class="fa-solid fa-user text-xs text-ink/40" aria-hidden="true"></i>
        @endauth
    </span>

    @if($unreadCount > 0)
        <span class="absolute -right-1 -top-1 flex h-5 min-w-[1.25rem] items-center justify-center rounded-full border-2 border-paper bg-rose-500 px-1 text-[10px] font-bold text-white shadow" aria-hidden="true">
            {{ $unreadCount > 9 ? '9+' : $unreadCount }}
        </span>
    @endif
</button>
