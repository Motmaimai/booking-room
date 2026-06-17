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
                    <th class="pb-4">{{ __('3b492ecc-1bf6-43d7-a665-d4d3fdf18de0') }}</th>
                    <th class="pb-4">{{ __('f272d07a-fda5-4079-bdfb-f231de7a20e2') }}</th>
                    <th class="pb-4">{{ __('2d47bbab-786d-4213-8bb7-a73776cf40ba') }}</th>
                    <th class="pb-4">{{ __('ed4c670a-65a0-47ca-b150-17b6faf394ec') }}</th>
                    <th class="pb-4">{{ __('b70d808a-b32d-41fc-bd30-dbcc9b524f80') }}</th>
                    <th class="pb-4">{{ __('8d50ffe1-9d07-4194-82c9-06ae856211a3') }}</th>
                </tr>
            </thead>
            <tbody class="text-xs font-bold text-gray-600">
                @forelse($transactions as $tx)
                <tr class="border-b border-gray-50 last:border-0 hover:bg-gray-50 transition-colors">
                    <td class="py-4">
                        <p class="text-gray-900">#{{ $tx->booking->booking_code ?? '---' }}</p>
                        <p class="text-[9px] text-gray-400 uppercase">{{ str_replace('_', ' ', $tx->type) }}</p>
                    </td>
                    <td class="py-4 {{ $tx->amount > 0 ? 'text-rose-500' : 'text-gray-900' }}">
                        {{ $tx->amount > 0 ? '+' : '' }}{{ number_format($tx->amount, 0, ',', '.') }}đ
                    </td>
                    <td class="py-4 text-gray-500">
                        {{ $tx->fee > 0 ? number_format($tx->fee, 0, ',', '.') . 'đ' : '-' }}
                    </td>
                    <td class="py-4 font-mono text-gray-400 text-[10px]">
                        {{ $tx->reference_code ?? '---' }}
                    </td>
                    <td class="py-4">
                        <span class="px-2 py-1 rounded-lg bg-gray-100 uppercase text-[9px] text-gray-600">
                            {{ $tx->status }}
                        </span>
                    </td>
                    <td class="py-4 text-gray-400">{{ $tx->created_at->format('H:i d/m/Y') }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="py-10 text-center text-gray-400 italic">{{ __('4f7fb2aa-fe3a-414f-9ffd-03f32087d24b') }}</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Phân trang --}}
    @if($transactions instanceof \Illuminate\Pagination\LengthAwarePaginator)
        <div class="mt-6">
            {{ $transactions->links('livewire.pagination.custom-pagination') }}
        </div>
    @endif
</div>
