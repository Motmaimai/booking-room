<?php

namespace App\Livewire\User;

use Livewire\Component;
use App\Models\Notification;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
    public function with()
    {
        $notifications = Notification::query()
            ->where(function ($query) {
                $query->whereNull('user_id')
                      ->orWhere('user_id', Auth::id());
            })
            ->latest()
            ->take(5)
            ->get();

        return [
            'notifications' => $notifications
        ];
    }
}
?>

<div class="mt-8 pt-6 border-t border-slate-100 space-y-3">
    <span class="text-[10px] font-black uppercase text-slate-400 tracking-wider block px-3 flex items-center gap-1.5">
        <span class="w-1.5 h-1.5 rounded-full bg-rose-500 {{ $notifications->count() > 0 ? 'animate-pulse' : '' }}"></span>
        Thông báo hệ thống ({{ $notifications->count() }})
    </span>

    @forelse($notifications as $noti)
        @php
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
            <a href="{{ $noti->action_url }}"
               class="mx-3 p-3.5 {{ $styles['bg'] }} border {{ $styles['border'] }} rounded-xl flex items-start gap-3 transition-all duration-300 block group shadow-sm hover:shadow-md">
        @else
            <div class="mx-3 p-3.5 {{ $styles['bg'] }} border {{ $styles['border'] }} rounded-xl flex items-start gap-3 transition-all duration-300">
        @endif

            <i class="fa-solid {{ $noti->icon ?? 'fa-bell' }} {{ $styles['text'] }} mt-0.5 text-xs {{ $noti->type === 'danger' ? 'animate-bounce' : '' }}"></i>

            <div class="flex-1">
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
            </a>
        @else
            </div>
        @endif

    @empty
        <div class="mx-3 p-4 bg-slate-50 border border-slate-100 rounded-xl text-center">
            <p class="text-[11px] text-slate-400 font-bold italic">{{ __('7988f56f-6326-4261-9a5e-6a9c14a49bca') }} ✨</p>
        </div>
    @endforelse
</div>
