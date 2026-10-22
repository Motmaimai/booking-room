<?php

use Livewire\Component;
use Livewire\WithPagination;
use App\Services\Notification\UserNotificationService;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
    use WithPagination;

    protected UserNotificationService $notifications;

    public function boot(UserNotificationService $notifications)
    {
        $this->notifications = $notifications;
    }

    public function markAsRead($notificationId)
    {
        $notification = $this->markRead($notificationId);

        if ($notification && $notification->action_url) {
            return redirect()->to($notification->action_url);
        }
    }

    public function markAsReadOnly($notificationId)
    {
        $this->markRead($notificationId);
    }

    public function markAllAsRead()
    {
        if ($this->notifications->markAllAsRead(Auth::user())) {
            $this->dispatch('notification-read');
        }
    }

    public function with()
    {
        return [
            'notifications' => $this->notifications->paginate(Auth::user(), 10),
            'unreadCount'   => $this->notifications->unreadCount(Auth::user()),
        ];
    }

    private function markRead($notificationId)
    {
        $notification = $this->notifications->markAsRead(Auth::user(), (string) $notificationId);

        if ($notification?->wasChanged('read_at')) {
            $this->dispatch('notification-read'); // Đồng bộ badge nút avatar tổng
        }

        return $notification;
    }
};
?>

<div class="max-w-4xl mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8 bg-white p-6 rounded-[2.5rem] border border-slate-100 shadow-sm">
        <div>
            <h1 class="text-2xl font-black text-slate-900 uppercase tracking-tight flex items-center gap-3">
                <span class="w-3 h-3 rounded-full bg-rose-500 animate-pulse"></span>
                {{ __('Trung tâm thông báo') }}
            </h1>
            <p class="text-xs text-slate-400 font-bold mt-1">
                {{ __('Quản lý toàn bộ các thông báo, hoạt động và hệ thống của bạn') }}
            </p>
        </div>

        <div class="flex items-center gap-3">
            @if($unreadCount > 0)
                <button wire:click="markAllAsRead" class="px-4 py-2 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-2xl text-xs font-black uppercase tracking-wider transition-colors inline-flex items-center gap-2">
                    <i class="fa-solid fa-check-double text-[10px]"></i>
                    <span>{{ __('Đọc tất cả') }}</span>
                </button>
            @endif
        </div>
    </div>

    <div class="space-y-4">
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

            <div class="relative p-5 {{ $styles['bg'] }} border {{ $styles['border'] }} rounded-[2rem] transition-all duration-300 shadow-sm hover:shadow-md flex items-start gap-4 {{ $isUnread ? 'ring-2 ring-rose-400/40 bg-white' : 'bg-white' }}">

                @if($isUnread)
                    <span class="absolute top-5 right-5 w-2.5 h-2.5 rounded-full bg-rose-500 animate-pulse"></span>
                @endif

                <div class="w-10 h-10 rounded-2xl bg-white shadow-sm border border-slate-100 flex items-center justify-center shrink-0">
                    <i class="fa-solid {{ $noti->icon ?? 'fa-bell' }} {{ $styles['text'] }} text-sm"></i>
                </div>

                <div class="flex-1 pr-6">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 mb-1">
                        <h4 class="text-xs font-black {{ $styles['title'] }} uppercase tracking-tight">
                            {{ $noti->title }}
                        </h4>
                        <span class="text-[10px] font-bold text-slate-400 italic">
                            {{ $noti->created_at->format('d/m/Y H:i') }} ({{ $noti->created_at->diffForHumans() }})
                        </span>
                    </div>
                    <p class="text-xs {{ $styles['text'] }} font-medium leading-relaxed mb-3">
                        {{ $noti->content }}
                    </p>

                    <div class="flex items-center gap-3">
                        @if($noti->action_url)
                            <button wire:click="markAsRead('{{ $noti->id }}')" class="px-4 py-1.5 bg-slate-900 hover:bg-rose-500 text-white rounded-xl text-[10px] font-black uppercase tracking-wider transition-colors shadow-sm inline-flex items-center gap-1.5">
                                <span>{{ __('Chi tiết') }}</span>
                                <i class="fa-solid fa-arrow-right text-[9px]"></i>
                            </button>
                        @endif

                        @if($isUnread)
                            <button wire:click="markAsReadOnly('{{ $noti->id }}')" class="text-[10px] font-bold text-slate-500 hover:text-slate-800 uppercase transition-colors">
                                {{ __('Đánh dấu đã đọc') }}
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="text-center py-16 bg-white border border-slate-100 rounded-[2.5rem]">
                <div class="w-16 h-16 bg-slate-50 text-slate-300 rounded-full flex items-center justify-center mx-auto mb-4 text-xl">
                    <i class="fa-solid fa-bell-slash"></i>
                </div>
                <p class="text-sm text-slate-400 font-bold italic">{{ __('Không có thông báo nào.') }} ✨</p>
            </div>
        @endforelse
    </div>

    <div class="mt-8">
        {{ $notifications->links('livewire.pagination.custom-pagination') }}
    </div>
</div>
