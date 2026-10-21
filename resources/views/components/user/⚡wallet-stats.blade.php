<?php

use Livewire\Component;
use App\Models\Wallet;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
    public function with(): array
    {
        $wallet = Wallet::where('user_id', Auth::id())
                        ->where('type', 'customer')
                        ->first();

        return [
            'balance' => $wallet ? $wallet->balance : 0,
            'frozen'  => $wallet ? $wallet->frozen_balance : 0,
        ];
    }
};
?>

<section aria-labelledby="wallet-title" class="relative overflow-hidden rounded-3xl bg-ink p-5 text-white shadow-[0_25px_50px_-25px_rgba(14,24,48,0.6)] sm:p-6">
    <div class="pointer-events-none absolute inset-0 opacity-[0.07]" aria-hidden="true"
         style="background-image: repeating-radial-gradient(circle at 100% 0, #fff 0 1px, transparent 1px 14px);"></div>
    <div class="relative flex items-start justify-between gap-3">
        <div>
            <h2 id="wallet-title" class="text-[10px] font-bold uppercase tracking-[0.25em] text-stamp-gold"><i class="fa-solid fa-wallet mr-1" aria-hidden="true"></i>{{ __('6367ef54-ec30-48cb-a782-39f2203fa40f') }}</h2>
            <p class="mt-3 text-[11px] font-semibold text-white/60">{{ __('a7f276e3-8de9-49ad-8ef1-bdf964e705af') }}</p>
            <p class="font-display text-3xl font-semibold tabular-nums">₫{{ number_format($balance, 0, ',', '.') }}</p>
        </div>
        <span class="ck-postmark h-16 w-16 shrink-0 border-stamp-gold/70 text-stamp-gold" aria-hidden="true"><i class="fa-solid fa-coins text-lg"></i></span>
    </div>

    <div class="relative mt-4 rounded-2xl bg-white/5 p-3 ring-1 ring-white/10">
        <div class="flex items-center justify-between gap-2">
            <p class="text-[11px] font-semibold text-white/60"><i class="fa-solid fa-shield-halved mr-1 text-rose-300" aria-hidden="true"></i>{{ __('614e5935-d81f-4738-a33d-46ba6566d112') }}</p>
            <p class="font-display text-lg font-semibold text-rose-200 tabular-nums">₫{{ number_format($frozen, 0, ',', '.') }}</p>
        </div>
        <p class="mt-1 text-[11px] leading-snug text-white/45">{{ __('a906c8e5-802d-4968-a2e6-bd0eb784681c') }}</p>
    </div>

    @if($balance > 0)
        <button type="button" class="relative mt-4 w-full rounded-xl bg-stamp-gold py-3 text-sm font-bold text-ink transition hover:brightness-110 focus:outline-none focus-visible:ring-2 focus-visible:ring-white">
            <i class="fa-solid fa-money-bill-transfer mr-1" aria-hidden="true"></i>{{ __('141bcd4b-80b1-4c53-a23e-053548c99b4d') }}
        </button>
    @endif
</section>
