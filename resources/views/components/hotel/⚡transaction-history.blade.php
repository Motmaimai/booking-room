<?php

namespace App\Livewire\Merchant;

use Livewire\Component;
use App\Models\Transaction;
use App\Models\Wallet;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\Auth;

new class extends Component
{

    public $wallet;

    public function mount(Wallet $wallet)
    {
        $this->wallet = $wallet;
    }

    public function with()
    {
        $ownerId = Auth::id();

        $transactions = Transaction::where('wallet_id', $this->wallet->id)
        ->latest()
        ->paginate(10);

        return [
            'transactions' => $transactions,
        ];
    }
};
?>

<div class="bg-white rounded-[2.5rem] border border-gray-100 p-8 shadow-sm">
    <h2 class="text-xl font-black text-gray-900 uppercase tracking-tighter mb-6">{{ __('898027ad-086c-49c2-8c4c-2229cce7bd80') }}</h2>

    <div class="overflow-x-auto">
        <table class="w-full text-left">
            <thead>
                <tr class="text-[9px] font-black text-gray-400 uppercase tracking-widest border-b border-gray-100">
                    <th class="pb-4">ID</th>
                    <th class="pb-4">{{ __('8b9c667b-ef5e-48f1-9af9-f74eeaef4bba') }}</th>
                    <th class="pb-4">{{ __('4b56270a-eccd-4934-9637-91c9f5339dc6') }}</th>
                    <th class="pb-4">{{ __('0b173379-db68-48ef-b5fb-76142b5c3b3a') }}</th>
                    <th class="pb-4">{{ __('34680e06-3bb9-4a96-9235-69c883a6bfa6') }}</th>
                    <th class="pb-4">{{ __('aba908a4-bb65-4b06-a573-9a0025753f16') }}</th>
                    <th class="pb-4">{{ __('36104447-17f8-4e4d-a8b8-0c84d537fc24') }}</th>
                </tr>
            </thead>

            <tbody class="text-xs font-bold text-gray-600">
                @forelse($transactions as $tx)
                <tr class="border-b border-gray-50 last:border-0 hover:bg-gray-50 transition-colors">
                    {{-- ID --}}
                    <td class="py-4 text-gray-400 font-mono text-[10px]">
                        {{ substr($tx->id, 0, 8) }}...
                    </td>

                    {{-- BOOKING --}}
                    <td class="py-4">
                        <p class="text-gray-900">
                            #{{ $tx->booking->booking_code ?? '---' }}
                        </p>
                        <p class="text-[9px] text-gray-400 uppercase">
                            {{ str_replace('_', ' ', $tx->type) }}
                        </p>
                    </td>

                    {{-- GROSS AMOUNT --}}
                    <td class="py-4 text-gray-900">
                        {{ number_format($tx->gross_amount ?? 0, 0, ',', '.') }}đ
                    </td>

                    {{-- FEE + TAX --}}
                    <td class="py-4 text-rose-500">
                        @php
                            $fee = ($tx->fee_amount ?? 0) + ($tx->tax_amount ?? 0);
                        @endphp

                        {{ $fee > 0 ? '-' . number_format($fee, 0, ',', '.') . 'đ' : '-' }}
                    </td>

                    {{-- NET AMOUNT --}}
                    <td class="py-4 font-semibold text-emerald-600">
                        {{ number_format($tx->net_amount ?? 0, 0, ',', '.') }}đ
                    </td>

                    {{-- STATUS --}}
                    <td class="py-4">
                        <span class="px-2 py-1 rounded-lg text-[9px] uppercase
                            {{ $tx->status === 'success'
                                ? 'bg-emerald-100 text-emerald-600'
                                : ($tx->status === 'pending'
                                    ? 'bg-yellow-100 text-yellow-600'
                                    : 'bg-gray-100 text-gray-600') }}">
                            {{ $tx->status }}
                        </span>
                    </td>

                    {{-- TIME --}}
                    <td class="py-4 text-gray-400">
                        {{ $tx->created_at->format('H:i d/m/Y') }}
                    </td>

                </tr>
                @empty
                <tr>
                    <td colspan="6" class="py-10 text-center text-gray-400 italic">
                        {{ __('No transactions') }}
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>


    {{-- Phân trang --}}
    @if($transactions->isNotEmpty())
        <div class="mt-6">
            {{ $transactions->links('livewire.pagination.custom-pagination') }}
        </div>
    @endif
</div>
