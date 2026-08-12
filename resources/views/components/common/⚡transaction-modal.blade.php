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
     x-show="show"
     class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/50 backdrop-blur-sm"
     x-transition>

    <div @click.away="show = false"
         class="bg-white w-full max-w-7xl rounded-[2.5rem] p-8 shadow-2xl">

        <div class="flex justify-between items-center mb-6">
            <h3 class="text-xl font-black uppercase tracking-tighter">Lịch sử giao dịch khách sạn</h3>
            <button @click="show = false" class="text-gray-400 hover:text-gray-900">
                <i class="fa-solid fa-xmark text-xl"></i>
            </button>
        </div>

        @if($showModal)
            <div class="bg-white rounded-[2.5rem] border border-gray-100 shadow-sm p-6">
                <h2 class="text-xl font-black text-gray-900 uppercase tracking-tighter mb-6">{{ __('898027ad-086c-49c2-8c4c-2229cce7bd80') }}</h2>

                <!-- Đưa scroll và max-height vào đây để cuộn bên trong khung -->
                <div class="overflow-x-auto overflow-y-auto max-h-[60vh] pr-2">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="text-[9px] font-black text-gray-400 uppercase tracking-widest border-b border-gray-100 sticky top-0 bg-white z-10">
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
                            @forelse($this->transactions as $tx)
                            <tr class="border-b border-gray-50 last:border-0 hover:bg-gray-50 transition-colors">
                                <td class="py-4 text-gray-400 font-mono text-[10px]">
                                    {{ substr($tx->id, 0, 8) }}...
                                </td>

                                <td class="py-4">
                                    <p class="text-gray-900">
                                        #{{ $tx->booking->booking_code ?? '---' }}
                                    </p>
                                    <p class="text-[9px] text-gray-400 uppercase">
                                        {{ str_replace('_', ' ', $tx->type) }}
                                    </p>
                                </td>

                                <td class="py-4 text-gray-900">
                                    {{ number_format($tx->gross_amount ?? 0, 0, ',', '.') }}đ
                                </td>

                                <td class="py-4 text-rose-500">
                                    @php
                                        $fee = ($tx->fee_amount ?? 0) + ($tx->tax_amount ?? 0);
                                    @endphp

                                    {{ $fee > 0 ? '-' . number_format($fee, 0, ',', '.') . 'đ' : '-' }}
                                </td>

                                <td class="py-4 font-semibold text-emerald-600">
                                    {{ number_format($tx->net_amount ?? 0, 0, ',', '.') }}đ
                                </td>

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

                                <td class="py-4 text-gray-400">
                                    {{ $tx->created_at->format('H:i d/m/Y') }}
                                </td>

                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="py-10 text-center text-gray-400 italic">
                                    {{ __('No transactions') }}
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($this->transactions->isNotEmpty())
                    <div class="mt-6">
                        {{ $this->transactions->links('livewire.pagination.custom-pagination') }}
                    </div>
                @endif
            </div>
        @endif
    </div>
</div>
