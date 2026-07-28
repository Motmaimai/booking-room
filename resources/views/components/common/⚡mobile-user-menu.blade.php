<?php

namespace App\Livewire\Common;

use Livewire\Component;
use App\Models\Notification;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
    protected $listeners = ['notification-read' => '$refresh'];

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

<div class="pt-4 mt-4 border-t border-gray-100 px-4">
    @auth
        <div class="flex items-center justify-between mb-3">
            <div>
                <div class="font-bold text-base text-rose-600">{{ Auth::user()->name }}</div>
                <div class="text-sm text-gray-500">{{ Auth::user()->email }}</div>
            </div>

            <a href="{{ route('user.notifications') }}" class="relative flex items-center justify-center w-10 h-10 rounded-full bg-rose-50 hover:bg-rose-100 text-rose-600 transition-colors" title="Thông báo của bạn">
                <i class="fa-solid fa-bell text-sm"></i>
                @if($unreadCount > 0)
                    <span class="absolute -top-1 -right-1 flex h-5 w-5 items-center justify-center rounded-full bg-rose-500 text-[10px] font-black text-white shadow-sm animate-pulse">
                        {{ $unreadCount > 9 ? '9+' : $unreadCount }}
                    </span>
                @endif
            </a>
        </div>

        <div class="space-y-1">
            <x-responsive-nav-link :href="route(Auth::user()->hasRole('hotel_owner') ? 'hotel.dashboard' : 'user.dashboard')">{{ __('bf804072-8e8b-488a-9ccf-0cdf0d5a75b0') }}</x-responsive-nav-link>
            <x-responsive-nav-link :href="route('profile.edit')">{{ __('9cf52ffd-b23b-4484-bdce-473737935c07') }}</x-responsive-nav-link>
            @if (Auth::user()->hasRole('user'))
            <x-responsive-nav-link :href="route('user.my-bookings')">{{ __('e5bd938f-d1e0-4fb9-933a-7ee7d1ff0b01') }}</x-responsive-nav-link>
            @endif
        </div>

        <div class="pt-4 mt-4 border-t border-gray-100">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <x-responsive-nav-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();" class="text-red-600">{{ __('7f5fe694-2d6a-4215-a92e-1f895c013b32') }}</x-responsive-nav-link>
            </form>
        </div>
    @else
        <div class="grid grid-cols-2 gap-2">
            <a href="{{ route('login') }}" class="flex justify-center items-center py-2 bg-gray-100 rounded-xl font-bold text-gray-700">{{ __('bbc3a135-a41d-4b8c-b875-5194b680c558') }}</a>
            <a href="{{ route('register') }}" class="flex justify-center items-center py-2 bg-rose-500 rounded-xl font-bold text-white">{{ __('2f6513bc-7c92-4eb3-ad4b-6ef9fce4e940') }}</a>
        </div>
    @endauth
</div>
