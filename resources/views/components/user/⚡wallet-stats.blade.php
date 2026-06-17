<?php

use Livewire\Component;
use App\Models\Wallet;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
    public function with(): array
    {
        // Lấy ví của user hiện tại
        $wallet = Wallet::where('user_id', Auth::id())
                        ->where('type', 'customer') // Dựa trên hằng số đã thống nhất
                        ->first();

        return [
            'balance' => $wallet ? $wallet->balance : 0,
            'frozen'  => $wallet ? $wallet->frozen_balance : 0,
        ];
    }
};
?>

<div class="space-y-6">
    <div class="bg-white p-6 rounded-[2rem] border border-gray-100 shadow-sm">
        <div class="flex justify-between items-start">
            <div>
                <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest">{{ __('a7f276e3-8de9-49ad-8ef1-bdf964e705af') }}</p>
                <p class="text-3xl font-black text-gray-900 mt-1">₫{{ number_format($balance, 0, ',', '.') }}</p>
            </div>
            <div class="w-10 h-10 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-wallet"></i>
            </div>
        </div>

        @if($balance > 0)
        <button class="w-full mt-6 py-3 bg-gray-900 text-white text-[10px] font-black uppercase tracking-widest rounded-xl hover:bg-black transition-all">
            {{ __('141bcd4b-80b1-4c53-a23e-053548c99b4d') }}
        </button>
        @endif
    </div>

    <div class="bg-rose-50 p-6 rounded-[2rem] border border-rose-100 flex justify-between items-center">
        <div>
            <p class="text-[10px] font-black text-rose-500 uppercase tracking-widest">{{ __('614e5935-d81f-4738-a33d-46ba6566d112') }}</p>
            <p class="text-xl font-black text-rose-600 mt-1">₫{{ number_format($frozen, 0, ',', '.') }}</p>
        </div>
        <div class="w-10 h-10 rounded-2xl bg-white text-rose-500 flex items-center justify-center shrink-0 shadow-sm">
            <i class="fa-solid fa-shield-halved"></i>
        </div>
    </div>
</div>
