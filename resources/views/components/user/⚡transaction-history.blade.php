<?php

use Livewire\Component;
use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Support\Facades\Auth;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    protected $paginationTheme = 'tailwind';

    public function with(): array
    {
        $wallet = Wallet::where('user_id', Auth::id())->where('type', 'customer')->first();

        $transactions = $wallet
            ? Transaction::where('wallet_id', $wallet->id)->latest()->paginate(10)
            : collect();

        return [
            'transactions' => $transactions,
        ];
    }
};
?>

@php
    $typeLabels = [
        'deposit' => ['50cd9a02-5de3-4dfc-8b61-bb1c079a2302', 'fa-credit-card'], 'payout' => ['74713142-b7e2-49bc-bf96-bb7078c2032a', 'fa-money-bill-transfer'],
        'refund' => ['e3f4fe34-6065-4d05-bf20-81e83dad684f', 'fa-rotate-left'], 'debit_frozen' => ['0a722059-b7f3-4ca6-8bd8-44f715120529', 'fa-lock'],
        'credit_frozen' => ['8bf581bb-76cf-4c88-8807-dd50c7e8f11a', 'fa-hourglass-half'], 'platform_fee' => ['0ebde504-189e-4b3b-93cc-a308fc7717cb', 'fa-percent'],
    ];
    $statusLabels = [
        'pending' => ['f8168849-d494-4a30-ba51-f4a573087b73', 'bg-amber-50 text-amber-700'],
        'success' => ['7e23fefd-8a20-4728-9b69-117e66f133ca', 'bg-emerald-50 text-emerald-700'],
        'failed'  => ['ece1022c-7ba9-49fb-ac11-ab14277f4a55', 'bg-rose-50 text-rose-700'],
    ];
@endphp

<section aria-labelledby="tx-title" class="rounded-3xl bg-white p-5 shadow-[0_18px_40px_-26px_rgba(20,33,61,0.35)] ring-1 ring-ink/5 sm:p-6">
    <h2 id="tx-title" class="mb-4 font-hand text-2xl leading-none text-ink">{{ __('0322727e-0805-4121-aea7-128a00c66e1c') }}</h2>

    <div class="relative">
        <div wire:loading.flex wire:target="gotoPage, nextPage, previousPage" class="absolute inset-0 z-10 items-center justify-center bg-white/70" role="status">
            <i class="fa-solid fa-spinner fa-spin text-xl text-rose-500" aria-hidden="true"></i>
        </div>

        @if($transactions->isNotEmpty())
            <ul class="divide-y divide-dashed divide-paper-300">
                @foreach($transactions as $tx)
                    @php
                        // Bảng transactions không có cột amount: dùng net/gross, dấu theo direction
                        $amount = $tx->amount ?? $tx->net_amount ?? $tx->gross_amount ?? 0;
                        $isIn = ($tx->direction ?? ($amount >= 0 ? 'in' : 'out')) === 'in';
                        [$typeLabel, $typeIcon] = $typeLabels[$tx->type] ?? [$tx->type, 'fa-receipt'];
                        [$statusLabel, $statusClass] = $statusLabels[$tx->status] ?? [$tx->status, 'bg-paper-100 text-ink/60'];
                    @endphp
                    <li wire:key="tx-{{ $tx->id }}" class="flex items-center gap-3 py-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $isIn ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-500' }}" aria-hidden="true">
                            <i class="fa-solid {{ $typeIcon }}"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-bold text-ink">{{ __($typeLabel) }}</p>
                            <p class="truncate text-[11px] text-ink/45">
                                <span class="font-mono">#{{ $tx->booking->booking_code ?? 'N/A' }}</span> · {{ $tx->created_at->format('H:i d/m/Y') }}
                            </p>
                        </div>
                        <div class="shrink-0 text-right">
                            <p class="font-display text-base font-semibold tabular-nums {{ $isIn ? 'text-emerald-600' : 'text-ink' }}">
                                {{ $isIn ? '+' : '−' }}{{ number_format(abs($amount), 0, ',', '.') }}đ
                            </p>
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $statusClass }}">{{ __($statusLabel) }}</span>
                        </div>
                    </li>
                @endforeach
            </ul>
            <div class="mt-4">
                {{ $transactions->links('livewire.pagination.custom-pagination') }}
            </div>
        @else
            <div class="flex flex-col items-center gap-2 rounded-2xl border-2 border-dashed border-paper-300 bg-paper-50 px-4 py-8 text-center">
                <i class="fa-solid fa-receipt text-2xl text-ink/20" aria-hidden="true"></i>
                <p class="text-sm text-ink/50">{{ __('9f0fe90e-79b2-4c9d-badf-d7ba1e82c8af') }}</p>
            </div>
        @endif
    </div>
</section>
