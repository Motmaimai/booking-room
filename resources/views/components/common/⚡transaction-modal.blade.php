<?php

use Livewire\Component;
use Livewire\Attributes\On;
use App\Models\Transaction;
use Illuminate\Support\Facades\Auth;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public $showModal = false;
    public $walletId;

    #[On('openTransactionModal')]
    public function openModal($wallet = null)
    {
        $this->showModal = true;
        $this->walletId = $wallet['id'] ?? null;
    }

    public function closeModal()
    {
        $this->showModal = false;
    }

    public function getTransactionsProperty()
    {
        if (!$this->walletId) {
            return collect();
        }

        return Transaction::where('wallet_id', $this->walletId)
            ->latest()->paginate(10);
    }

};
?>

<div x-data="{ show: @entangle('showModal') }"
     x-show="show" style="display: none;"
     x-on:keydown.escape.window="show = false"
     x-effect="if (show) $nextTick(() => $refs.txClose?.focus())"
     class="fixed inset-0 z-50 flex items-end justify-center bg-ink/60 backdrop-blur-sm sm:items-center sm:p-4"
     role="dialog" aria-modal="true" aria-labelledby="tx-modal-title"
     x-transition.opacity>

    <div x-on:click.outside="show = false"
         class="flex max-h-[92vh] w-full max-w-5xl flex-col overflow-hidden rounded-t-[2rem] bg-paper shadow-2xl sm:rounded-[2rem]">

        <div class="flex items-start justify-between gap-4 px-5 pb-4 pt-6 sm:px-8">
            <div class="space-y-1">
                <span class="ck-eyebrow">{{ __('a9d24105-c66b-44e7-ad43-ce3b7bc5c52e') }}</span>
                <h3 id="tx-modal-title" class="ck-heading text-2xl">{{ __('898027ad-086c-49c2-8c4c-2229cce7bd80') }}</h3>
            </div>
            <button type="button" x-ref="txClose" x-on:click="show = false" aria-label="{{ __('f7e49856-a1fe-4f86-8b98-a77a040e5bcc') }}"
                class="ck-focus flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white text-ink/60 shadow-sm ring-1 ring-paper-300 transition hover:bg-rose-500 hover:text-white">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto px-5 pb-6 sm:px-8">
            @if($showModal)
                @php
                    $txStatus = [
                        'success' => ['bg-emerald-50 text-emerald-700 ring-emerald-200', __('f238f832-389f-48b2-acf2-548cec457383')],
                        'pending' => ['bg-amber-50 text-amber-700 ring-amber-200', __('7813d7e4-d7f8-4bda-94f9-c12e147aebb8')],
                        'failed' => ['bg-rose-50 text-rose-600 ring-rose-200', __('3a523105-b97f-4934-88e3-455b47318ec3')],
                    ];
                @endphp

                @if($this->transactions->isEmpty())
                    <div class="flex flex-col items-center gap-2 rounded-[1.5rem] border-2 border-dashed border-paper-300 bg-white/60 px-6 py-14 text-center">
                        <i class="fa-solid fa-receipt text-3xl text-ink/25" aria-hidden="true"></i>
                        <p class="font-display text-lg font-semibold text-ink">{{ __('a0e28172-b4d4-4e06-8507-94ef12c16649') }}</p>
                    </div>
                @else
                    <ul class="space-y-3" wire:loading.class="opacity-50">
                        @foreach($this->transactions as $tx)
                            @php
                                $isOut = $tx->direction === 'out';
                                $fee = ($tx->fee_amount ?? 0) + ($tx->tax_amount ?? 0);
                                [$tone, $label] = $txStatus[$tx->status] ?? ['bg-paper-100 text-ink/60 ring-paper-300', $tx->status];
                            @endphp
                            <li wire:key="tx-{{ $tx->id }}" class="flex flex-col gap-3 rounded-2xl bg-white px-4 py-4 shadow-sm ring-1 ring-paper-300 sm:flex-row sm:items-center sm:gap-5 sm:px-5">
                                <span class="hidden h-11 w-11 shrink-0 items-center justify-center rounded-xl sm:flex {{ $isOut ? 'bg-rose-50 text-rose-500' : 'bg-emerald-50 text-emerald-600' }}" aria-hidden="true">
                                    <i class="fa-solid {{ $isOut ? 'fa-arrow-up-from-bracket' : 'fa-arrow-down' }}"></i>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="flex flex-wrap items-center gap-2 text-sm font-semibold text-ink">
                                        {{ $tx->booking?->booking_code ? '#' . $tx->booking->booking_code : ($tx->reference_code ?? '—') }}
                                        <span class="rounded-full bg-paper-100 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-ink/50">{{ str_replace('_', ' ', $tx->type) }}</span>
                                    </p>
                                    <p class="mt-0.5 text-[11px] text-ink/40">
                                        <span class="font-mono">{{ substr($tx->id, 0, 8) }}</span> · <time datetime="{{ $tx->created_at->toIso8601String() }}">{{ $tx->created_at->format('H:i d/m/Y') }}</time>
                                    </p>
                                </div>
                                <dl class="grid grid-cols-3 gap-3 text-right text-xs sm:w-[22rem] sm:shrink-0">
                                    <div>
                                        <dt class="text-[10px] font-bold uppercase tracking-wider text-ink/40">{{ __('4b56270a-eccd-4934-9637-91c9f5339dc6') }}</dt>
                                        <dd class="mt-0.5 font-semibold tabular-nums text-ink/70">{{ $tx->gross_amount ? number_format($tx->gross_amount, 0, ',', '.') . 'đ' : '—' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-[10px] font-bold uppercase tracking-wider text-ink/40">{{ __('0b173379-db68-48ef-b5fb-76142b5c3b3a') }}</dt>
                                        <dd class="mt-0.5 font-semibold tabular-nums text-rose-500">{{ $fee > 0 ? '-' . number_format($fee, 0, ',', '.') . 'đ' : '—' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-[10px] font-bold uppercase tracking-wider text-ink/40">{{ __('34680e06-3bb9-4a96-9235-69c883a6bfa6') }}</dt>
                                        <dd class="mt-0.5 font-display text-sm font-semibold tabular-nums {{ $isOut ? 'text-rose-600' : 'text-emerald-600' }}">{{ $isOut ? '-' : '+' }}{{ number_format($tx->net_amount ?? 0, 0, ',', '.') }}đ</dd>
                                    </div>
                                </dl>
                                <span class="inline-flex w-fit shrink-0 rounded-full px-2.5 py-1 text-[11px] font-bold ring-1 {{ $tone }}">{{ $label }}</span>
                            </li>
                        @endforeach
                    </ul>

                    <div class="mt-6">
                        {{ $this->transactions->links('livewire.pagination.custom-pagination') }}
                    </div>
                @endif
            @endif
        </div>
    </div>
</div>
