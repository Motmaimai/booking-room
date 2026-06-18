<?php

use Livewire\Component;
use App\Models\Booking;
use Illuminate\Support\Facades\Auth;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    protected $paginationTheme = 'tailwind';
    // Các biến điều khiển Modal
    public $showDetailModal = false;
    public $showPaymentModal = false;
    public $selectedBooking = null;
    public $cancelReason = '';
    public $showCancelModal = false;
    public $showCheckInModal = false;

    public function with(): array
    {
        return [
            'bookings' => Booking::where('user_id', Auth::id())
                ->with(['hotel', 'roomType.images'])
                ->latest()
                ->paginate(5),
        ];
    }

    public function confirmCheckIn($id)
    {
        $this->selectedBooking = Booking::findOrFail($id);
        $this->showCheckInModal = true;
    }

    // Hiển thị chi tiết
    public function openDetail($id)
    {
        $this->selectedBooking = Booking::with(['hotel', 'roomType'])->findOrFail($id);
        $this->showDetailModal = true;
    }

    // Hiển thị thanh toán
    public function openPayment($id)
    {
        $this->selectedBooking = Booking::findOrFail($id);
        $this->showPaymentModal = true;
    }

    // Hủy đơn (Chỉ cho phép nếu trạng thái là pending)
    public function cancelBooking($id)
    {
        $booking = Booking::where('user_id', Auth::id())
            ->where('status', 'pending')
            ->findOrFail($id);

        $booking->update(['status' => 'cancelled']);

        $this->showDetailModal = false;
        $this->dispatch('notify', message: __('4afb4542-8e81-4218-b782-636c920af558').' 🗑️', type: 'info');
    }

    // Mở modal xác nhận hủy
    public function confirmCancel($id)
    {
        $this->selectedBooking = Booking::findOrFail($id);
        $this->cancelReason = ''; // Reset lý do
        $this->showCancelModal = true;
        $this->showDetailModal = false; // Đóng modal chi tiết nếu đang mở
    }

    // Thực hiện hủy và lưu vào note
    public function processCancel()
    {
        $this->validate([
            'cancelReason' => 'required|min:5|max:255'
        ], [
            'cancelReason.required' => __('5d7c85bb-1e5a-460d-83b7-3f34f09c0b4f'),
            'cancelReason.min' => __('6c95afad-beee-47ab-85aa-9f6b81706800')
        ]);

        $booking = Booking::where('user_id', Auth::id())
            ->where('status', 'pending')
            ->findOrFail($this->selectedBooking->id);

        // Cộng dồn nội dung hủy vào note hiện tại
        $newNote = "LÝ DO HỦY: " . $this->cancelReason . " | " . ($booking->note ?? '');

        $booking->update([
            'status' => 'cancelled',
            'note' => $newNote
        ]);

        $this->closeModal();
        $this->dispatch('notify', message: __('05a646a5-b564-410e-93f7-3e5e716ba40c').' 🗑️', type: 'info');
    }

    public function closeModal()
    {
        $this->showDetailModal = false;
        $this->showPaymentModal = false;
        $this->showCheckInModal = false;
        $this->selectedBooking = null;
    }

    public function getStatusColor($status)
    {
        return match ($status) {
            'pending' => 'bg-amber-50 text-amber-600 border-amber-100',
            'confirmed' => 'bg-blue-50 text-blue-600 border-blue-100',
            'completed' => 'bg-green-50 text-green-600 border-green-100',
            'cancelled' => 'bg-rose-50 text-rose-600 border-rose-100',
            default => 'bg-gray-50 text-gray-600 border-gray-100',
        };
    }

    public function checkInBooking($id)
    {
        $booking = Booking::where('user_id', Auth::id())
            ->where('status', 'confirmed')
            ->findOrFail($id);

        // Cập nhật trạng thái thành completed hoặc trạng thái checkin riêng tùy logic hệ thống của anh
        // Ở đây tôi dùng 'completed' dựa theo bảng màu match có sẵn của anh
        $booking->update(['status' => 'checked_in']);

        $this->dispatch('notify', message: __('044eb02e-3e4d-4d2f-b3d7-c2e5499e9124').' 🎉', type: 'info');
        $this->closeModal();
    }

    // Xác nhận Check-out cho khách hàng (Chỉ cho phép khi đang ở trạng thái completed)
    public function checkOutBooking($id)
    {
        $booking = Booking::where('user_id', Auth::id())
            ->where('status', 'checked_in')
            ->findOrFail($id);

        // Thêm note hoặc xử lý bổ sung nếu cần
        $newNote = __('4baa9b42-2711-4d60-8b23-74827a80bfdb') . now()->format('H:i d/m/Y') . " | " . ($booking->note ?? '');

        $booking->update([
            'status' => 'checked_out', // Giữ nguyên trạng thái completed hoặc tùy biến riêng
            'note' => $newNote
        ]);

        $this->dispatch('notify', message: __('cb73354b-1255-45b5-a94a-f0d63592ca3f').' 🏨', type: 'info');
    }

}; ?>

<div>
    @if (session()->has('message'))
        <div class="p-4 bg-green-50 border border-green-100 text-green-600 rounded-2xl font-bold mb-4">
            {{ session('message') }}
        </div>
    @endif

    @forelse($bookings as $booking)
        <div class="group bg-white border border-gray-100 rounded-[2.5rem] p-6 hover:shadow-2xl hover:shadow-gray-200/50 transition-all duration-500">
            <div class="flex flex-col md:flex-row gap-8 items-center">
                {{-- Image --}}
                <div class="w-full md:w-48 h-48 rounded-[2rem] overflow-hidden bg-gray-50 shrink-0">
                    @php
                        $roomImg = $booking->roomType->images->where('is_primary', true)->first() ?? $booking->roomType->images->first();
                    @endphp
                    <img src="{{ $roomImg ? Storage::url($roomImg->image) : 'https://picsum.photos/seed/'.$booking->id.'/400/400' }}"
                         class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700">
                </div>

                {{-- Info --}}
                <div class="flex-1 w-full">
                    <div class="flex justify-between items-start mb-4">
                        <div>
                            <span class="text-[10px] font-black uppercase text-rose-500 tracking-widest mb-1 block">{{ __('f3a6b2fb-95ec-4399-84d3-0476a801772c') }} #{{ $booking->booking_code }}</span>
                            <h3 class="text-xl font-black text-gray-900 uppercase tracking-tighter">{{ $booking->hotel->name }}</h3>
                            <p class="text-xs font-bold text-gray-400 uppercase tracking-tight">{{ $booking->roomType->name }}</p>
                        </div>
                        <span class="px-4 py-2 rounded-xl border text-[10px] font-black uppercase tracking-widest {{ $this->getStatusColor($booking->status) }}">
                            {{ $booking->status_title }}
                        </span>
                    </div>

                    {{-- Cập nhật Grid hiển thị thêm Số lượng người --}}
                    <div class="grid grid-cols-2 md:grid-cols-6 gap-4 mb-6 bg-gray-50 p-4 rounded-2xl">
                        <div>
                            <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest mb-1">{{ __('672d0cea-587e-4dc6-9cf4-2a8dfbd05882') }}</p>
                            <p class="text-xs font-bold text-gray-900">{{ $booking->check_in_date->format('d/m/Y') }}</p>
                        </div>
                        <div>
                            <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest mb-1">{{ __('3de4e917-b691-4471-b298-5fbbd5c03791') }}</p>
                            <p class="text-xs font-bold text-gray-900">{{ $booking->check_out_date->format('d/m/Y') }}</p>
                        </div>
                        <div>
                            <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest mb-1">{{ __('a40f2081-9258-47ed-a717-acbd6c8b88f4') }}</p>
                            <p class="text-xs font-bold text-gray-900">{{ $booking->rooms }} {{ __('bb047313-6259-419c-a7fb-ec5fd95bfb36') }}</p>
                        </div>
                        <div>
                            <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest mb-1">{{ __('59735a76-f1c9-4bf0-a79d-cf8d706f597d') }}</p>
                            <p class="text-xs font-bold text-gray-900">
                                {{ $booking->adults }} NL @if($booking->children > 0) - {{ $booking->children }} TE @endif
                            </p>
                        </div>
                        <div>
                            <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest mb-1">{{ __('52b4cc4b-a633-49ce-b05f-0ad42e734c0a') }}</p>
                            <p class="text-[10px] font-black text-{{ $booking->payment_method == 'platform' ? 'blue' : 'gray' }}-600 uppercase">
                                {{ $booking->payment_method == 'platform' ? __('0e6b16d6-c656-4d60-a22e-00ae847cc3ca') : __('995fc91e-e305-4c92-8999-3f9aea194ac3') }}
                            </p>
                        </div>
                        <div class="col-span-2 md:col-span-1">
                            <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest mb-1">{{ __('ad0e3205-d212-4302-a239-d0866fe65cb0') }}</p>
                            <p class="text-sm font-black text-gray-900">₫{{ number_format($booking->total_price, 0, ',', '.') }}</p>
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 flex-wrap">
                        <button wire:click="openDetail('{{ $booking->id }}')"
                                class="px-6 py-3 bg-white border border-gray-100 rounded-xl text-[10px] font-black uppercase tracking-widest text-gray-400 hover:bg-gray-50 transition-all">
                            {{ __('f19ab848-55ea-4251-a1a3-a294c5c804d1') }}
                        </button>

                        {{-- Nút Thanh toán --}}
                        @if($booking->status == 'pending')
                            @if($booking->payment_method == 'platform')
                                {{-- Nếu là thanh toán nền tảng -> Hiện nút Thanh toán --}}
                                <button wire:click="openPayment('{{ $booking->id }}')"
                                        class="px-6 py-3 bg-rose-500 text-white rounded-xl text-[10px] font-black uppercase tracking-widest shadow-lg shadow-rose-100 hover:bg-rose-600 transition-all">
                                    {{ __('a815afb7-2fc2-494c-9224-1cf677851f9f') }}
                                </button>
                            @else
                                {{-- Nếu là thanh toán tại khách sạn -> Hiện nút xác nhận/thông tin --}}
                                <div class="px-6 py-3 bg-gray-100 text-gray-600 rounded-xl text-[10px] font-black uppercase tracking-widest cursor-default">
                                    {{ __('b3483a12-5a4a-4069-9817-3a98247dd460') }}
                                </div>
                            @endif
                        @endif

                        {{-- Nút Xác nhận Check-in cho Khách (Chỉ hiển thị khi đã Confirmed) --}}
                        @if($booking->status == 'confirmed')
                            <button wire:click="confirmCheckIn('{{ $booking->id }}')"
                                    class="px-6 py-3 bg-blue-600 text-white rounded-xl text-[10px] font-black uppercase tracking-widest shadow-lg shadow-blue-100 hover:bg-blue-700 transition-all">
                                <i class="fa-solid fa-hotel mr-1"></i> {{ __('1f3c6dbe-a526-477b-98d9-f0e9a3371fd0') }}
                            </button>
                        @endif

                        {{-- Nút Xác nhận Check-out cho Khách (Hiển thị khi đang Completed / Check-in) --}}
                        @if($booking->status == 'checked_in')
                            <button wire:click="checkOutBooking('{{ $booking->id }}')"
                                    wire:confirm="Xác nhận hoàn tất thủ tục Check-out trả phòng?"
                                    class="px-6 py-3 bg-emerald-600 text-white rounded-xl text-[10px] font-black uppercase tracking-widest shadow-lg shadow-emerald-100 hover:bg-emerald-700 transition-all">
                                <i class="fa-solid fa-door-open mr-1"></i> {{ __('ea95a7a6-1946-4ac2-afa0-bfdb3b8058e3') }}
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="py-20 text-center bg-gray-50 rounded-[3rem] border-2 border-dashed border-gray-200">
            <p class="text-gray-400 font-bold uppercase tracking-widest text-sm">{{ Auth()->user()->name }} {{ __('641f827e-7289-46fc-8343-8a6fc361dbe9') }}</p>
        </div>
    @endforelse
    @if($bookings->hasPages())
    <div class="mt-8">
        {{ $bookings->links('livewire.pagination.custom-pagination') }}
    </div>
    @endif
    {{-- MODAL CHI TIẾT --}}
    @if($showDetailModal && $selectedBooking)
        <div class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-gray-900/60 backdrop-blur-sm">
            <div class="bg-white rounded-[2.5rem] shadow-2xl w-full max-w-lg overflow-hidden border border-gray-100">
                <div class="p-8 border-b border-gray-50 bg-gray-50/50 flex justify-between items-center">
                    <h3 class="text-2xl font-black text-gray-900 tracking-tight uppercase">{{ __('29e37189-efe6-473e-a20a-399d34d72f9c') }}</h3>
                    <button wire:click="closeModal" class="text-gray-400 hover:text-gray-900 transition-colors text-3xl font-light">&times;</button>
                </div>
                <div class="p-8 space-y-4 text-sm font-bold">
                    <div class="flex justify-between border-b border-dashed pb-2">
                        <span class="text-gray-400 uppercase text-[10px]">{{ __('43b7da10-3365-4113-80be-43ee109307aa') }}:</span>
                        <span>{{ $selectedBooking->customer_name }}</span>
                    </div>
                    <div class="flex justify-between border-b border-dashed pb-2">
                        <span class="text-gray-400 uppercase text-[10px]">{{ __('d912c2fe-7963-46fe-89f3-ffb5bfa6a1f0') }}:</span>
                        <span>{{ $selectedBooking->customer_phone }}</span>
                    </div>
                    <div class="flex justify-between border-b border-dashed pb-2">
                        <span class="text-gray-400 uppercase text-[10px]">{{ __('97f72851-4636-44c1-b46d-35e705d0a63e') }}:</span>
                        <span>{{ $selectedBooking->customer_email }}</span>
                    </div>
                    <div class="flex justify-between border-b border-dashed pb-2">
                        <span class="text-gray-400 uppercase text-[10px]">{{ __('45d47615-c1bc-4de0-97e5-6f423425c4d1') }}:</span>
                        <span>{{ $selectedBooking->adults }} {{ __('25d1ab24-2033-4113-bdff-bbbeeb3b5247') }} {{ $selectedBooking->children > 0 ? ', ' . $selectedBooking->children . ' ' . __('7b4dc270-a321-482a-a1a4-94b670747c8d') : '' }}</span>
                    </div>
                    <div class="flex justify-between border-b border-dashed pb-2">
                        <span class="text-gray-400 uppercase text-[10px]">Ghi chú:</span>
                        <span class="italic text-gray-500">{{ $selectedBooking->note ?: __('5aa6fba3-cd9b-42b3-84d2-2a97d954f371') }}</span>
                    </div>

                    @if($selectedBooking->status == 'pending')
                        <div class="pt-4">
                            <button wire:click="confirmCancel('{{ $selectedBooking->id }}')"
                                    class="w-full py-4 rounded-2xl border-2 border-rose-100 text-rose-500 text-[10px] font-black uppercase tracking-widest hover:bg-rose-50 transition-all">
                                <i class="fa-solid fa-trash-can mr-2"></i> {{ __('bbc2fc51-4902-4078-9f64-77705ee7bf57') }}
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL THANH TOÁN (QR & INFO) --}}
    @if($showPaymentModal && $selectedBooking)
        <div class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-gray-900/60 backdrop-blur-sm">
            <div class="bg-white rounded-[2.5rem] shadow-2xl w-full max-w-[400px] overflow-hidden border border-gray-100 text-center p-8">
                <div class="mb-6">
                    <h3 class="text-2xl font-black text-gray-900 tracking-tight uppercase mb-2">{{ __('5775631a-ffb0-4a90-ba29-bdb4a129e043') }}</h3>
                    <p class="text-xs text-gray-400 font-bold italic">{{ __('96cc5428-9031-4b61-8806-6a510c23c3ed') }}</p>
                </div>

                <div class="bg-gray-50 rounded-3xl p-4 mb-6 inline-block mx-auto">
                    <img src="{{ $selectedBooking->viet_qr_url }}"
                        class="w-56 h-56 object-contain rounded-2xl">
                </div>

                <div class="space-y-4 text-left bg-gray-50 p-6 rounded-3xl mb-6">
                    <div class="flex justify-between items-center">
                        <span class="text-[9px] font-black text-gray-400 uppercase">{{ __('95dcbd0c-4568-4f4b-8e96-a1433f84d3a9') }}</span>
                        <span class="font-bold text-rose-500 text-sm">₫{{ number_format($selectedBooking->total_price, 0, ',', '.') }}</span>
                    </div>

                    <div class="border-t border-gray-200"></div>

                    <div class="flex flex-col">
                        <span class="text-[9px] font-black text-gray-400 uppercase">{{ __('4a7d91da-c09c-4aa4-b974-6b8a5fff0b6a') }}</span>
                        <span class="text-sm font-black uppercase">{{ settings()->bank_name }}</span>
                    </div>
                    <div class="flex flex-col">
                        <span class="text-[9px] font-black text-gray-400 uppercase">{{ __('e78919c5-2dee-4049-aa53-239122109a77') }}</span>
                        <span class="text-sm font-black font-mono select-all cursor-pointer text-blue-600"
                            onclick="navigator.clipboard.writeText('{{ settings()->bank_account_number }}')">
                            {{ settings()->bank_account_number }}
                        </span>
                    </div>
                    <div class="flex flex-col">
                        <span class="text-[9px] font-black text-gray-400 uppercase">{{ __('786fc0f8-1350-4849-9e53-b1df503b1c31') }}</span>
                        <span class="text-sm font-black text-slate-900">{{ $selectedBooking->booking_code }}</span>
                    </div>
                </div>

                <button wire:click="closeModal" class="w-full py-4 bg-gray-900 text-white rounded-2xl text-[10px] font-black uppercase tracking-widest hover:bg-black transition-all">
                    {{ __('e2c21ea4-6c9c-4ec1-96c6-8da9a0bd0fd2') }}
                </button>
            </div>
        </div>
    @endif

    {{-- MODAL HỦY ĐƠN --}}
    @if($showCancelModal && $selectedBooking)
        <div class="fixed inset-0 z-[70] flex items-center justify-center p-4 bg-gray-900/80 backdrop-blur-md">
            <div class="bg-white rounded-[2.5rem] shadow-2xl w-full max-w-md overflow-hidden border border-gray-100">
                <div class="p-8 text-center">
                    <div class="w-20 h-20 bg-rose-50 text-rose-500 rounded-3xl flex items-center justify-center mx-auto mb-6 text-3xl">
                        <i class="fa-solid fa-circle-exclamation"></i>
                    </div>

                    <h3 class="text-2xl font-black text-gray-900 uppercase tracking-tighter mb-2">{{ __('ce1fc352-bbf8-43a2-bf0f-abf9d12f0058') }}</h3>
                    <p class="text-xs text-gray-400 font-bold mb-8">{{ __('a4bae893-dfdb-4b44-a5e7-9852a4126b6c') }} #{{ $selectedBooking->booking_code }} {{__('621bd9bd-e2d8-4ed2-9848-a67abbda1518') }}</p>

                    <div class="text-left space-y-2 mb-8">
                        <label class="text-[10px] font-black uppercase tracking-widest text-gray-400 ml-2">{{ __('7b6281c9-11f9-41ed-beac-b50361db08f4') }}</label>
                        <textarea wire:model="cancelReason"
                                  placeholder="{{ __('fb3a27b4-0f7d-41cc-b279-4c82b6c9e269') }}"
                                  class="w-full px-6 py-4 bg-gray-50 border-none rounded-2xl text-sm font-bold focus:ring-2 focus:ring-rose-500/20 transition-all resize-none h-32"></textarea>
                        @error('cancelReason') <span class="text-[10px] text-rose-500 font-bold ml-2">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <button wire:click="closeModal" class="py-4 text-[10px] font-black uppercase tracking-widest text-gray-400 bg-gray-50 rounded-2xl hover:bg-gray-100 transition-all">
                            {{ __('a62fd315-b928-4ed8-829f-a2a462016faf') }}
                        </button>
                        <button wire:click="processCancel" class="py-4 text-[10px] font-black uppercase tracking-widest text-white bg-rose-500 rounded-2xl shadow-lg shadow-rose-200 hover:bg-rose-600 transition-all">
                            {{ __('2dfee081-9116-4d4f-8aaa-9b7a06ba4c5d') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL XÁC NHẬN CHECK-IN --}}
    @if($showCheckInModal && $selectedBooking)
        <div class="fixed inset-0 z-[70] flex items-center justify-center p-4 bg-gray-900/80 backdrop-blur-md">
            <div class="bg-white rounded-[2.5rem] shadow-2xl w-full max-w-sm overflow-hidden border border-gray-100">
                <div class="p-8 text-center">
                    <div class="w-20 h-20 bg-blue-50 text-blue-600 rounded-3xl flex items-center justify-center mx-auto mb-6 text-3xl">
                        <i class="fa-solid fa-calendar-check"></i>
                    </div>

                    <h3 class="text-xl font-black text-gray-900 uppercase tracking-tighter mb-2">{{ __('0a067b7a-dc0d-48c9-9214-559bb9c7ff27') }}</h3>
                    <p class="text-xs text-gray-400 font-bold mb-8">{{ __('edaa3adc-564f-46c5-8e0c-8e277772d0b0') }} <b>#{{ $selectedBooking->booking_code }}</b> {{ __('e808fda4-8fb5-48a7-898a-b0875a2fa346') }}</p>

                    <div class="grid grid-cols-2 gap-4">
                        <button wire:click="closeModal" class="py-4 text-[10px] font-black uppercase tracking-widest text-gray-400 bg-gray-50 rounded-2xl hover:bg-gray-100 transition-all">
                            {{ __('cc7a46a5-a5b0-454c-9fc2-b6daeaa964db') }}
                        </button>
                        <button wire:click="checkInBooking('{{ $selectedBooking->id }}')"
                                class="py-4 text-[10px] font-black uppercase tracking-widest text-white bg-blue-600 rounded-2xl shadow-lg shadow-blue-200 hover:bg-blue-700 transition-all">
                            {{ __('4ee10299-2d31-46cc-82cd-1d3f1a4b4fae') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
