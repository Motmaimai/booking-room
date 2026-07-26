<?php

namespace App\Livewire\User;

use Livewire\Component;
use App\Models\Notification;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
    public function markAsRead($notificationId)
    {
        $notification = Notification::where('id', $notificationId)
            ->where(function ($query) {
                $query->whereNull('user_id')
                      ->orWhere('user_id', Auth::id());
            })
            ->first();

        if ($notification && is_null($notification->read_at)) {
            $notification->update(['read_at' => now()]);
            $this->dispatch('notification-read');
        }

        if ($notification && $notification->action_url) {
            return redirect()->to($notification->action_url);
        }
    }

    public function markAllAsRead()
    {
        $userId = Auth::id();

        $updated = Notification::query()
            ->where(function ($query) use ($userId) {
                $query->whereNull('user_id')
                      ->orWhere('user_id', $userId);
            })
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
        if ($updated) {
            $this->dispatch('notification-read');
        }
    }

    public function with()
    {
        $userId = Auth::id();

        $notifications = Notification::query()
            ->where(function ($query) use ($userId) {
                $query->whereNull('user_id')
                      ->orWhere('user_id', $userId);
            })
            ->latest()
            ->take(10)
            ->get();

        $unreadCount = Notification::query()
            ->where(function ($query) use ($userId) {
                $query->whereNull('user_id')
                      ->orWhere('user_id', $userId);
            })
            ->whereNull('read_at')
            ->count();

        return [
            'notifications' => $notifications,
            'unreadCount'   => $unreadCount,
        ];
    }
}
?>

<div class="mt-8 pt-6 border-t border-slate-100 space-y-3">
    <div class="flex items-center justify-between px-3">
        <span class="text-[10px] font-black uppercase text-slate-400 tracking-wider flex items-center gap-1.5">
            <span class="w-1.5 h-1.5 rounded-full bg-rose-500 {{ $unreadCount > 0 ? 'animate-pulse' : '' }}"></span>
            {{ __('Thông báo hệ thống') }}
        </span>

        <div class="flex items-center gap-2">
            @if($unreadCount > 0)
                <button wire:click="markAllAsRead" title="Đọc tất cả" class="text-[10px] font-bold text-rose-500 hover:text-rose-700 transition-colors uppercase">
                    {{ __('Đọc tất cả') }}
                </button>
                <span class="bg-rose-500 text-white text-[9px] font-black px-2 py-0.5 rounded-full shadow-sm animate-bounce">
                    {{ $unreadCount }} mới
                </span>
            @endif
        </div>
    </div>

    <div class="max-h-[320px] overflow-y-auto space-y-2.5 p-2 scrollbar-thin scrollbar-thumb-slate-200">
        @forelse($notifications as $noti)
            @php
                $isUnread = is_null($noti->read_at);
                $styles = match ($noti->type) {
                    'success' => [
                        'bg' => 'bg-green-50/50 hover:bg-green-50',
                        'border' => 'border-green-100',
                        'text' => 'text-green-700',
                        'title' => 'text-green-800',
                    ],
                    'warning' => [
                        'bg' => 'bg-amber-50/50 hover:bg-amber-50',
                        'border' => 'border-amber-100',
                        'text' => 'text-amber-700',
                        'title' => 'text-amber-800',
                    ],
                    'danger' => [
                        'bg' => 'bg-rose-50/50 hover:bg-rose-50',
                        'border' => 'border-rose-100',
                        'text' => 'text-rose-700',
                        'title' => 'text-rose-800',
                    ],
                    default => [
                        'bg' => 'bg-blue-50/50 hover:bg-blue-50',
                        'border' => 'border-blue-100',
                        'text' => 'text-blue-700',
                        'title' => 'text-blue-800',
                    ],
                };
            @endphp

            @if($noti->action_url)
                <button wire:click="markAsRead('{{ $noti->id }}')"
                   class="w-full text-left mx-0 p-3.5 {{ $styles['bg'] }} border {{ $styles['border'] }} rounded-xl flex items-start gap-3 transition-all duration-300 group shadow-sm hover:shadow-md relative {{ $isUnread ? 'ring-2 ring-rose-400/40 bg-white' : '' }}">
            @else
                <div class="mx-0 p-3.5 {{ $styles['bg'] }} border {{ $styles['border'] }} rounded-xl flex items-start gap-3 transition-all duration-300 relative {{ $isUnread ? 'ring-2 ring-rose-400/40 bg-white' : '' }}">
            @endif

                @if($isUnread)
                    <span class="absolute top-3 right-3 w-2 h-2 rounded-full bg-rose-500 animate-pulse"></span>
                @endif

                <i class="fa-solid {{ $noti->icon ?? 'fa-bell' }} {{ $styles['text'] }} mt-0.5 text-xs {{ $noti->type === 'danger' ? 'animate-bounce' : '' }}"></i>

                <div class="flex-1 pr-3">
                    <div class="flex justify-between items-center">
                        <h4 class="text-[11px] font-black {{ $styles['title'] }} uppercase tracking-tight">
                            {{ $noti->title }}
                        </h4>
                        <span class="text-[9px] font-bold text-slate-400 italic">
                            {{ $noti->created_at->diffForHumans() }}
                        </span>
                    </div>
                    <p class="text-[11px] {{ $styles['text'] }} font-medium mt-0.5 leading-relaxed">
                        {{ $noti->content }}
                    </p>
                </div>

            @if($noti->action_url)
                </button>
            @else
                </div>
            @endif

        @empty
            <div class="mx-0 p-4 bg-slate-50 border border-slate-100 rounded-xl text-center">
                <p class="text-[11px] text-slate-400 font-bold italic">{{ __('7988f56f-6326-4261-9a5e-6a9c14a49bca') }} ✨</p>
            </div>
        @endforelse
    </div>

    <div class="pt-1 text-center">
        <a href="{{ route('user.notifications') }}" class="text-[11px] font-black text-slate-600 hover:text-rose-500 uppercase tracking-wider transition-colors inline-flex items-center gap-1.5">
            <span>{{ __('Xem tất cả thông báo') }}</span>
            <i class="fa-solid fa-arrow-right text-[9px]"></i>
        </a>
    </div>
</div>
