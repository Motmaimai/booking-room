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

    public function with(): array
    {
        return [
            'bookings' => Booking::where('user_id', Auth::id())
                ->with(['hotel', 'roomType.images'])
                ->latest()
                ->paginate(5),
        ];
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
        session()->flash('message', 'Đã hủy đơn đặt phòng thành công! 🗑️');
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
            'cancelReason.required' => 'Nhất vui lòng nhập lý do hủy phòng.',
            'cancelReason.min' => 'Lý do quá ngắn, vui lòng ghi rõ hơn.'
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
        session()->flash('message', 'Đã hủy đơn hàng và lưu lại lý do! 🗑️');
    }

    public function closeModal()
    {
        $this->showDetailModal = false;
        $this->showPaymentModal = false;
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

        session()->flash('message', 'Chúc mừng anh Nhất đã check-in thành công! 🎉');
    }

    // Xác nhận Check-out cho khách hàng (Chỉ cho phép khi đang ở trạng thái completed)
    public function checkOutBooking($id)
    {
        $booking = Booking::where('user_id', Auth::id())
            ->where('status', 'checked_in')
            ->findOrFail($id);

        // Thêm note hoặc xử lý bổ sung nếu cần
        $newNote = "Đã Check-out lúc: " . now()->format('H:i d/m/Y') . " | " . ($booking->note ?? '');

        $booking->update([
            'status' => 'checked_out', // Giữ nguyên trạng thái completed hoặc tùy biến riêng
            'note' => $newNote
        ]);

        session()->flash('message', 'Đã xác nhận check-out thành công! Chúc anh một chuyến đi vui vẻ! 🏨');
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
                            <span class="text-[10px] font-black uppercase text-rose-500 tracking-widest mb-1 block">Mã đơn: #{{ $booking->booking_code }}</span>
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
                            <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest mb-1">Check-in</p>
                            <p class="text-xs font-bold text-gray-900">{{ $booking->check_in_date->format('d/m/Y') }}</p>
                        </div>
                        <div>
                            <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest mb-1">Check-out</p>
                            <p class="text-xs font-bold text-gray-900">{{ $booking->check_out_date->format('d/m/Y') }}</p>
                        </div>
                        <div>
                            <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest mb-1">Số phòng</p>
                            <p class="text-xs font-bold text-gray-900">{{ $booking->rooms }} Phòng</p>
                        </div>
                        <div>
                            <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest mb-1">Khách đặt</p>
                            <p class="text-xs font-bold text-gray-900">
                                {{ $booking->adults }} NL @if($booking->children > 0) - {{ $booking->children }} TE @endif
                            </p>
                        </div>
                        <div>
                            <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest mb-1">Thanh toán</p>
                            <p class="text-[10px] font-black text-{{ $booking->payment_method == 'platform' ? 'blue' : 'gray' }}-600 uppercase">
                                {{ $booking->payment_method == 'platform' ? 'Nền tảng' : 'Trực tiếp' }}
                            </p>
                        </div>
                        <div class="col-span-2 md:col-span-1">
                            <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest mb-1">Tổng tiền</p>
                            <p class="text-sm font-black text-gray-900">₫{{ number_format($booking->total_price, 0, ',', '.') }}</p>
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 flex-wrap">
                        <button wire:click="openDetail('{{ $booking->id }}')"
                                class="px-6 py-3 bg-white border border-gray-100 rounded-xl text-[10px] font-black uppercase tracking-widest text-gray-400 hover:bg-gray-50 transition-all">
                            Chi tiết
                        </button>

                        {{-- Nút Thanh toán --}}
                        @if($booking->status == 'pending')
                            @if($booking->payment_method == 'platform')
                                {{-- Nếu là thanh toán nền tảng -> Hiện nút Thanh toán --}}
                                <button wire:click="openPayment('{{ $booking->id }}')"
                                        class="px-6 py-3 bg-rose-500 text-white rounded-xl text-[10px] font-black uppercase tracking-widest shadow-lg shadow-rose-100 hover:bg-rose-600 transition-all">
                                    Thanh toán ngay
                                </button>
                            @else
                                {{-- Nếu là thanh toán tại khách sạn -> Hiện nút xác nhận/thông tin --}}
                                <div class="px-6 py-3 bg-gray-100 text-gray-600 rounded-xl text-[10px] font-black uppercase tracking-widest cursor-default">
                                    Thanh toán tại khách sạn
                                </div>
                            @endif
                        @endif

                        {{-- Nút Xác nhận Check-in cho Khách (Chỉ hiển thị khi đã Confirmed) --}}
                        @if($booking->status == 'confirmed')
                            <button wire:click="checkInBooking('{{ $booking->id }}')"
                                    wire:confirm="Anh Nhất chắc chắn muốn xác nhận Check-in cho phòng này chứ?"
                                    class="px-6 py-3 bg-blue-600 text-white rounded-xl text-[10px] font-black uppercase tracking-widest shadow-lg shadow-blue-100 hover:bg-blue-700 transition-all">
                                <i class="fa-solid fa-hotel mr-1"></i> Xác nhận Check-in
                            </button>
                        @endif

                        {{-- Nút Xác nhận Check-out cho Khách (Hiển thị khi đang Completed / Check-in) --}}
                        @if($booking->status == 'checked_in')
                            <button wire:click="checkOutBooking('{{ $booking->id }}')"
                                    wire:confirm="Xác nhận hoàn tất thủ tục Check-out trả phòng?"
                                    class="px-6 py-3 bg-emerald-600 text-white rounded-xl text-[10px] font-black uppercase tracking-widest shadow-lg shadow-emerald-100 hover:bg-emerald-700 transition-all">
                                <i class="fa-solid fa-door-open mr-1"></i> Xác nhận Check-out
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="py-20 text-center bg-gray-50 rounded-[3rem] border-2 border-dashed border-gray-200">
            <p class="text-gray-400 font-bold uppercase tracking-widest text-sm">Nhất chưa có lịch sử đặt phòng nào.</p>
        </div>
    @endforelse
    <div class="mt-8">
        {{ $bookings->links('livewire.pagination.custom-pagination') }}
    </div>
    {{-- MODAL CHI TIẾT --}}
    @if($showDetailModal && $selectedBooking)
        <div class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-gray-900/60 backdrop-blur-sm">
            <div class="bg-white rounded-[2.5rem] shadow-2xl w-full max-w-lg overflow-hidden border border-gray-100">
                <div class="p-8 border-b border-gray-50 bg-gray-50/50 flex justify-between items-center">
                    <h3 class="text-2xl font-black text-gray-900 tracking-tight uppercase">Chi tiết đặt phòng</h3>
                    <button wire:click="closeModal" class="text-gray-400 hover:text-gray-900 transition-colors text-3xl font-light">&times;</button>
                </div>
                <div class="p-8 space-y-4 text-sm font-bold">
                    <div class="flex justify-between border-b border-dashed pb-2">
                        <span class="text-gray-400 uppercase text-[10px]">Khách hàng:</span>
                        <span>{{ $selectedBooking->customer_name }}</span>
                    </div>
                    <div class="flex justify-between border-b border-dashed pb-2">
                        <span class="text-gray-400 uppercase text-[10px]">Số điện thoại:</span>
                        <span>{{ $selectedBooking->customer_phone }}</span>
                    </div>
                    <div class="flex justify-between border-b border-dashed pb-2">
                        <span class="text-gray-400 uppercase text-[10px]">Email:</span>
                        <span>{{ $selectedBooking->customer_email }}</span>
                    </div>
                    <div class="flex justify-between border-b border-dashed pb-2">
                        <span class="text-gray-400 uppercase text-[10px]">Số lượng khách:</span>
                        <span>{{ $selectedBooking->adults }} Người lớn {{ $selectedBooking->children > 0 ? ', ' . $selectedBooking->children . ' Trẻ em' : '' }}</span>
                    </div>
                    <div class="flex justify-between border-b border-dashed pb-2">
                        <span class="text-gray-400 uppercase text-[10px]">Ghi chú:</span>
                        <span class="italic text-gray-500">{{ $selectedBooking->note ?: 'Không có' }}</span>
                    </div>

                    @if($selectedBooking->status == 'pending')
                        <div class="pt-4">
                            <button wire:click="confirmCancel('{{ $selectedBooking->id }}')"
                                    class="w-full py-4 rounded-2xl border-2 border-rose-100 text-rose-500 text-[10px] font-black uppercase tracking-widest hover:bg-rose-50 transition-all">
                                <i class="fa-solid fa-trash-can mr-2"></i> Hủy đơn đặt phòng này
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL THANH TOÁN (QR & INFO) --}}
    @if($showPaymentModal && $selectedBooking)
        @php
            // Tạo URL VietQR đầy đủ thông tin (Logo + Account + Amount)
            $qrUrl = "https://img.vietqr.io/image/" .
                    settings()->bank_name . "-" .
                    settings()->bank_account_number . "-vietqr_logo.png?" .
                    http_build_query([
                        'amount'      => round($selectedBooking->total_price),
                        'addInfo'     => $selectedBooking->booking_code,
                        'accountName' => settings()->bank_account_name,
                        'template'    => 'compact'
                    ]);
        @endphp
        <div class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-gray-900/60 backdrop-blur-sm">
            <div class="bg-white rounded-[2.5rem] shadow-2xl w-full max-w-[400px] overflow-hidden border border-gray-100 text-center p-8">
                <div class="mb-6">
                    <h3 class="text-2xl font-black text-gray-900 tracking-tight uppercase mb-2">Thanh toán</h3>
                    <p class="text-xs text-gray-400 font-bold italic">Chuyển khoản để xác nhận đặt phòng</p>
                </div>

                <div class="bg-gray-50 rounded-3xl p-4 mb-6 inline-block mx-auto">
                    <img src="{{ $qrUrl }}"
                        class="w-56 h-56 object-contain rounded-2xl">
                </div>

                <div class="space-y-4 text-left bg-gray-50 p-6 rounded-3xl mb-6">
                    <div class="flex justify-between items-center">
                        <span class="text-[9px] font-black text-gray-400 uppercase">Số tiền</span>
                        <span class="font-bold text-rose-500 text-sm">₫{{ number_format($selectedBooking->total_price, 0, ',', '.') }}</span>
                    </div>

                    <div class="border-t border-gray-200"></div>

                    <div class="flex flex-col">
                        <span class="text-[9px] font-black text-gray-400 uppercase">Ngân hàng</span>
                        <span class="text-sm font-black uppercase">{{ settings()->bank_name }}</span>
                    </div>
                    <div class="flex flex-col">
                        <span class="text-[9px] font-black text-gray-400 uppercase">Số tài khoản</span>
                        <span class="text-sm font-black font-mono select-all cursor-pointer text-blue-600"
                            onclick="navigator.clipboard.writeText('{{ settings()->bank_account_number }}')">
                            {{ settings()->bank_account_number }}
                        </span>
                    </div>
                    <div class="flex flex-col">
                        <span class="text-[9px] font-black text-gray-400 uppercase">Nội dung CK</span>
                        <span class="text-sm font-black text-slate-900">{{ $selectedBooking->booking_code }}</span>
                    </div>
                </div>

                <button wire:click="closeModal" class="w-full py-4 bg-gray-900 text-white rounded-2xl text-[10px] font-black uppercase tracking-widest hover:bg-black transition-all">
                    Đã chuyển tiền, chờ xác nhận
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

                    <h3 class="text-2xl font-black text-gray-900 uppercase tracking-tighter mb-2">Xác nhận hủy đơn</h3>
                    <p class="text-xs text-gray-400 font-bold mb-8">Đơn hàng #{{ $selectedBooking->booking_code }} sẽ bị hủy vĩnh viễn.</p>

                    <div class="text-left space-y-2 mb-8">
                        <label class="text-[10px] font-black uppercase tracking-widest text-gray-400 ml-2">Lý do hủy phòng</label>
                        <textarea wire:model="cancelReason"
                                  placeholder="Ví dụ: Thay đổi kế hoạch đột xuất..."
                                  class="w-full px-6 py-4 bg-gray-50 border-none rounded-2xl text-sm font-bold focus:ring-2 focus:ring-rose-500/20 transition-all resize-none h-32"></textarea>
                        @error('cancelReason') <span class="text-[10px] text-rose-500 font-bold ml-2">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <button wire:click="closeModal" class="py-4 text-[10px] font-black uppercase tracking-widest text-gray-400 bg-gray-50 rounded-2xl hover:bg-gray-100 transition-all">
                            Quay lại
                        </button>
                        <button wire:click="processCancel" class="py-4 text-[10px] font-black uppercase tracking-widest text-white bg-rose-500 rounded-2xl shadow-lg shadow-rose-200 hover:bg-rose-600 transition-all">
                            Xác nhận hủy
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
