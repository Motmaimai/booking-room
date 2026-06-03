<?php

use Livewire\Component;
use App\Models\Booking;
use App\Models\Hotel;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;

new class extends Component {
    use WithPagination;

    public $search = '';
    public $statusFilter = '';

    public function with(): array
    {
        $hotel = Hotel::where('owner_id', Auth::id())->first();

        if (!$hotel) {
            return ['bookings' => collect([])];
        }

        $query = Booking::where('hotel_id', $hotel->id)
            ->with(['roomType'])
            ->latest();

        if ($this->search) {
            $query->where(function($q) {
                $q->where('booking_code', 'like', '%' . $this->search . '%')
                  ->orWhere('customer_name', 'like', '%' . $this->search . '%')
                  ->orWhere('customer_phone', 'like', '%' . $this->search . '%');
            });
        }

        if ($this->statusFilter) {
            $query->where('status', $this->statusFilter);
        }

        return [
            'bookings' => $query->paginate(10),
            'hotel' => $hotel
        ];
    }

    // Chỉ cập nhật trạng thái
    public function updateStatus($bookingId, $newStatus)
    {
        $allowedStatus = ['pending', 'confirmed', 'checked_in', 'checked_out', 'cancelled'];
        if (!in_array($newStatus, $allowedStatus)) {
            session()->flash('error', __('bc2a40da-b58a-43d3-9d17-f464aa21eca1'));
            return;
        }
        $booking = Booking::whereHas('hotel', function($q) {
            $q->where('owner_id', Auth::id());
        })->findOrFail($bookingId);

        $booking->update(['status' => $newStatus]);

        session()->flash('message', __('184c04c7-bcde-493b-a288-dff73074aa45') . " {$booking->booking_code} " . __('910f6d71-796b-432f-a905-71523b83296e') . " " . strtoupper($newStatus));
    }

    public function updatingSearch() { $this->resetPage(); }
}; ?>

<div class="min-h-screen bg-[#f8fafc] p-4 md:p-8">
    <div class="max-w-7xl mx-auto">
        {{-- Header --}}
        <div class="flex flex-col md:flex-row justify-between items-center mb-8 gap-4">
            <div>
                <h2 class="text-3xl font-black tracking-tight text-gray-900 uppercase">{{ __('934292ba-ec62-4cb1-b433-0483743b0e66') }}</h2>
                <p class="text-gray-500 text-sm font-bold mt-1 uppercase tracking-widest">{{ __('665dca40-2d67-410a-bd41-ae2ba53e501e') }}</p>
            </div>

            <div class="flex gap-3 w-full md:w-auto">
                <input type="text" wire:model.live="search" placeholder="Tìm tên, mã code..."
                    class="flex-1 md:w-64 px-6 py-3 bg-white border border-gray-100 rounded-2xl text-sm font-bold focus:ring-2 focus:ring-rose-500/20 outline-none shadow-sm">

                <select wire:model.live="statusFilter" class="px-4 py-3 bg-white border border-gray-100 rounded-2xl text-xs font-black uppercase tracking-widest outline-none shadow-sm text-gray-600">
                    <option value="">{{ __('9ed4a482-760d-425b-a96b-f2c7de4be89e') }}</option>
                    <option value="pending">{{ __('c0b9b2f2-1193-44f1-b16d-5b10c1ab7e1c') }}</option>
                    <option value="confirmed">{{ __('655c647e-e66a-4bb5-805c-8a212d13d946') }}</option>
                    <option value="checked_in">{{ __('ede6a677-f041-4540-a0bf-f9331db489ff') }}</option>
                    <option value="checked_out">{{ __('74df8736-8be2-469b-9a3d-f1ce3be5afd7') }}</option>
                    <option value="cancelled">{{ __('40e6c28a-f5ee-408f-b3c9-551c9f94bb25') }}</option>
                </select>
            </div>
        </div>

        @if (session()->has('message'))
            <div class="mb-6 p-4 bg-emerald-50 border border-emerald-100 text-emerald-600 rounded-2xl font-bold text-sm">
                <i class="fa-solid fa-circle-check mr-2"></i> {{ session('message') }}
            </div>
        @endif

        {{-- Table Card --}}
        <div class="bg-white rounded-[2.5rem] border border-gray-100 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50/50">
                            <th class="px-8 py-5 text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">{{ __('610f8df9-397e-477a-b037-4a4692c836e5') }}</th>
                            <th class="px-8 py-5 text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">{{ __('af6faff8-3167-49a1-bb51-b41425dd68d4') }}</th>
                            <th class="px-8 py-5 text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">{{ __('4881b156-d768-4980-bf50-bb1b1c0ff282') }}</th>
                            <th class="px-8 py-5 text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">{{ __('63cd6eac-048c-4b19-9abc-6371aa965ebc') }}</th>
                            <th class="px-8 py-5 text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">{{ __('00aa158f-3bd0-4223-8c10-fa62dd381741') }}</th>
                            <th class="px-8 py-5 text-[10px] font-black text-gray-400 uppercase tracking-[0.2em] text-center">{{ __('63d7634e-a518-4fec-a57c-8f0d295e5c8d') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse($bookings as $booking)
                            <tr class="hover:bg-gray-50/30 transition-all">
                                <td class="px-8 py-6">
                                    <div class="font-black text-gray-900 text-sm uppercase">{{ $booking->customer_name }}</div>
                                    <div class="text-[10px] text-gray-400 font-bold mt-1 tracking-wider">{{ $booking->customer_phone }}</div>
                                </td>
                                <td class="px-8 py-6">
                                    <div class="text-xs font-black text-gray-700 uppercase tracking-tighter">{{ $booking->roomType->name ?? 'N/A' }}</div>
                                    <div class="text-[10px] text-gray-400 font-bold mt-1 italic">{{ $booking->rooms }} {{ __('95d002d5-2554-4b69-acf5-8270a8a7fa78') }} - {{ $booking->adults }}NL/{{ $booking->children }}TE</div>
                                </td>
                                <td class="px-8 py-6">
                                    <div class="flex items-center gap-2">
                                        <div class="text-center bg-gray-50 px-2 py-1 rounded-lg border border-gray-100">
                                            <p class="text-[9px] font-black text-gray-400 uppercase">{{ __('93dbd924-ef9c-493b-a27d-e33922bd61a9') }}</p>
                                            <p class="text-xs font-black text-gray-900 leading-none">{{ $booking->check_in_date->format('d/m') }}</p>
                                        </div>
                                        <i class="fa-solid fa-arrow-right text-[10px] text-gray-300"></i>
                                        <div class="text-center bg-gray-50 px-2 py-1 rounded-lg border border-gray-100">
                                            <p class="text-[9px] font-black text-gray-400 uppercase">{{ __('005977b2-78a5-4b9a-90df-0f99940c517c') }}</p>
                                            <p class="text-xs font-black text-gray-900 leading-none">{{ $booking->check_out_date->format('d/m') }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-8 py-6">
                                    <p class="text-sm font-black text-rose-500">{{ __('c4e6aca5-9959-4850-8f93-0905ff329d7a') }} {{ number_format($booking->total_price, 0) }}</p>
                                    <p class="text-[9px] font-bold text-gray-400 uppercase tracking-widest mt-1">{{ $booking->booking_code }}</p>
                                </td>
                                <td class="px-8 py-6">
                                    <span class="px-3 py-1 text-[9px] font-black uppercase rounded-full
                                        {{ $booking->status == 'pending' ? 'bg-amber-50 text-amber-600' : '' }}
                                        {{ $booking->status == 'confirmed' ? 'bg-blue-50 text-blue-600' : '' }}
                                        {{ $booking->status == 'checked_in' ? 'bg-indigo-50 text-indigo-600' : '' }}
                                        {{ $booking->status == 'checked_out' ? 'bg-emerald-50 text-emerald-600' : '' }}
                                        {{ $booking->status == 'cancelled' ? 'bg-rose-50 text-rose-600' : '' }}">
                                        {{ $booking->status }}
                                    </span>
                                </td>
                                <td class="px-8 py-6">
                                    <div class="flex justify-center items-center gap-2">
                                        @if($booking->status == 'pending')
                                            <button wire:click="updateStatus('{{ $booking->id }}', 'confirmed')" class="w-8 h-8 flex items-center justify-center rounded-xl bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white transition-all shadow-sm" title="Xác nhận">
                                                <i class="fa-solid fa-check text-xs"></i>
                                            </button>
                                        @endif

                                        @if($booking->status == 'confirmed')
                                            <button wire:click="updateStatus('{{ $booking->id }}', 'checked_in')" class="w-8 h-8 flex items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 hover:bg-indigo-600 hover:text-white transition-all shadow-sm" title="Nhận phòng">
                                                <i class="fa-solid fa-key text-xs"></i>
                                            </button>
                                        @endif

                                        @if($booking->status == 'checked_in')
                                            {{-- Thay đổi từ completed thành checked_out ở đây --}}
                                            <button wire:click="updateStatus('{{ $booking->id }}', 'checked_out')" class="w-8 h-8 flex items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 hover:bg-emerald-600 hover:text-white transition-all shadow-sm" title="Trả phòng (Check-out)">
                                                <i class="fa-solid fa-right-from-bracket text-xs"></i>
                                            </button>
                                        @endif

                                        @if(in_array($booking->status, ['pending', 'confirmed']))
                                            <button wire:click="updateStatus('{{ $booking->id }}', 'cancelled')"
                                                wire:confirm="Bro chắc chắn muốn hủy đơn này chứ?"
                                                class="w-8 h-8 flex items-center justify-center rounded-xl bg-rose-50 text-rose-500 hover:bg-rose-600 hover:text-white transition-all shadow-sm" title="Hủy đơn">
                                                <i class="fa-solid fa-xmark text-xs"></i>
                                            </button>
                                        @endif

                                        @if(in_array($booking->status, ['checked_out', 'cancelled']))
                                            <i class="fa-solid fa-lock text-gray-200" title="Đã khóa"></i>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-8 py-20 text-center bg-white">
                                    <div class="w-20 h-20 bg-gray-50 rounded-[2rem] flex items-center justify-center mx-auto mb-4">
                                        <i class="fa-solid fa-calendar-xmark text-gray-200 text-3xl"></i>
                                    </div>
                                    <p class="text-gray-400 font-bold uppercase text-xs tracking-[0.3em]">{{ __('a3ba2558-1889-4d28-bc79-cb356cc8a5e0') }}</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($bookings->hasPages())
                <div class="p-8 border-t border-gray-50 bg-gray-50/30">
                    {{ $bookings->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
