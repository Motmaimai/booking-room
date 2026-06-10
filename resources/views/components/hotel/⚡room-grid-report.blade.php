<?php

namespace App\Livewire\Merchant;

use Livewire\Component;
use App\Models\RoomType;
use App\Models\Booking;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
    public $selectedMonth;
    public $selectedYear;

    public function mount()
    {
        $this->selectedMonth = Carbon::now()->month;
        $this->selectedYear = Carbon::now()->year;
    }

    public function with()
    {
        $ownerId = Auth::id();

        // 1. Tạo dải ngày trong tháng
        $startOfMonth = Carbon::createFromDate($this->selectedYear, $this->selectedMonth, 1)->startOfMonth();
        $endOfMonth = $startOfMonth->copy()->endOfMonth();
        $daysInMonth = CarbonPeriod::create($startOfMonth, $endOfMonth);

        // 2. Lấy danh sách hạng phòng
        $roomTypes = RoomType::whereHas('hotel', function ($query) use ($ownerId) {
                $query->where('owner_id', $ownerId);
            })
            ->where('is_active', true)
            ->get();

        $totalRoomsCount = $roomTypes->sum('quantity');

        // 3. Lấy danh sách đơn đặt phòng liên quan đến tháng này
        $bookings = Booking::whereHas('hotel', function ($query) use ($ownerId) {
                $query->where('owner_id', $ownerId);
            })
            ->whereIn('status', ['confirmed', 'checked_in', 'checked_out'])
            ->where(function ($query) use ($startOfMonth, $endOfMonth) {
                $query->whereBetween('check_in_date', [$startOfMonth, $endOfMonth])
                      ->orWhereBetween('check_out_date', [$startOfMonth, $endOfMonth])
                      ->orWhere(function ($q) use ($startOfMonth, $endOfMonth) {
                          $q->where('check_in_date', '<=', $startOfMonth)
                            ->where('check_out_date', '>=', $endOfMonth);
                      });
            })
            ->get();

        // 4. THUẬT TOÁN CALCULATOR MATRIX: Xử lý gom nhóm & tính toán Spanning Days
        $matrixData = [];
        $totalCells = count($daysInMonth) * max($totalRoomsCount, 1);
        $occupiedCellsCount = 0;

        foreach ($roomTypes as $roomType) {
            $matrixData[$roomType->id] = [
                'info' => $roomType,
                'days' => []
            ];

            // Mảng đánh dấu ngày đã được xử lý gộp (để bỏ qua không render lặp)
            $skipDays = [];

            foreach ($daysInMonth as $day) {
                $dateStr = $day->format('Y-m-d');

                // Nếu ngày này nằm trong dải gộp của một đơn trước đó -> Bỏ qua
                if (in_array($dateStr, $skipDays)) {
                    continue;
                }

                // Kiểm tra xem ngày hiện tại có đơn đặt phòng nào bắt đầu ở không
                $activeBooking = $bookings->where('room_type_id', $roomType->id)
                    ->first(function ($booking) use ($dateStr) {
                        return $dateStr >= $booking->check_in_date->format('Y-m-d')
                            && $dateStr < $booking->check_out_date->format('Y-m-d');
                    });

                if ($activeBooking) {
                    // TÍNH TOÁN ĐỘ DÀI COLSPAN THỰC TẾ TRONG THÁNG
                    $bookingCheckIn = Carbon::parse($activeBooking->check_in_date);
                    $bookingCheckOut = Carbon::parse($activeBooking->check_out_date);

                    // Điểm bắt đầu tính dải gộp (nếu khách check-in từ tháng trước thì tính từ ngày 1 của tháng này)
                    $spanStart = $bookingCheckIn->lt($startOfMonth) ? $startOfMonth->copy() : $bookingCheckIn->copy();
                    // Điểm kết thúc dải gộp (nếu khách ở xuyên tháng sau thì gộp tới ngày cuối cùng của tháng này)
                    $spanEnd = $bookingCheckOut->gt($endOfMonth) ? $endOfMonth->copy() : $bookingCheckOut->copy();

                    // Số lượng cột cần gộp (colspan)
                    $colspan = $spanStart->diffInDays($spanEnd);
                    if ($colspan < 1) $colspan = 1; // Đảm bảo tối thiểu chiếm 1 ô

                    // Đăng ký danh sách các ngày tiếp theo vào mảng skip để không render trùng
                    for ($i = 0; $i < $colspan; $i++) {
                        $futureDate = $spanStart->copy()->addDays($i)->format('Y-m-d');
                        if ($futureDate !== $dateStr) {
                            $skipDays[] = $futureDate;
                        }
                        $occupiedCellsCount++; // Cộng dồn hiệu suất
                    }

                    $matrixData[$roomType->id]['days'][$dateStr] = [
                        'status' => 'occupied',
                        'colspan' => $colspan,
                        'booking_code' => $activeBooking->booking_code,
                        'customer' => $activeBooking->customer_name,
                        'phone' => $activeBooking->customer_phone,
                        'nights' => $bookingCheckIn->diffInDays($bookingCheckOut),
                        'period' => $bookingCheckIn->format('d/m') . ' - ' . $bookingCheckOut->format('d/m'),
                        'color' => $activeBooking->status == 'checked_in'
                            ? 'bg-emerald-500 text-white border-emerald-600 shadow-sm shadow-emerald-100'
                            : 'bg-blue-500 text-white border-blue-600 shadow-sm shadow-blue-100'
                    ];

                } else {
                    // Ô trống bình thường không gộp
                    $matrixData[$roomType->id]['days'][$dateStr] = [
                        'status' => 'available',
                        'colspan' => 1,
                        'color' => 'bg-slate-50/40 hover:bg-rose-50 text-slate-300'
                    ];
                }
            }
        }

        $averageOccupancy = $totalCells > 0 ? round(($occupiedCellsCount / $totalCells) * 100, 1) : 0;

        return [
            'daysInMonth' => $daysInMonth,
            'matrixData' => $matrixData,
            'totalRoomsCount' => $totalRoomsCount,
            'averageOccupancy' => $averageOccupancy,
        ];
    }

    public function changeMonth($offset)
    {
        $currentDate = Carbon::createFromDate($this->selectedYear, $this->selectedMonth, 1)->addMonths($offset);
        $this->selectedMonth = $currentDate->month;
        $this->selectedYear = $currentDate->year;
    }
};
?>

<div class="bg-white border border-slate-200/80 rounded-2xl p-6 shadow-sm">

    <div class="flex flex-col md:flex-row justify-between items-start md:items-center pb-6 border-b border-slate-100 gap-4 mb-6">
        <div>
            <h3 class="text-lg font-black text-slate-900 flex items-center gap-2">
                <span>📊</span> Lịch Phân Bổ & Công Suất Phòng Chi Tiết
            </h3>
            <p class="text-xs text-slate-400 mt-0.5">Ma trận timeline kéo dài nâng cao giúp theo dõi trực quan dải thời gian đặt phòng.</p>
        </div>

        <div class="flex items-center gap-3 bg-slate-50 border border-slate-200 p-1.5 rounded-xl">
            <button wire:click="changeMonth(-1)" class="w-8 h-8 rounded-lg bg-white shadow-sm border border-slate-200 flex items-center justify-center text-slate-600 hover:text-rose-500 transition-colors">
                <i class="fa-solid fa-chevron-left text-xs"></i>
            </button>
            <span class="text-xs font-black uppercase tracking-wider text-slate-700 px-3 min-w-[120px] text-center">
                Tháng {{ str_pad($selectedMonth, 2, '0', STR_PAD_LEFT) }} / {{ $selectedYear }}
            </span>
            <button wire:click="changeMonth(1)" class="w-8 h-8 rounded-lg bg-white shadow-sm border border-slate-200 flex items-center justify-center text-slate-600 hover:text-rose-500 transition-colors">
                <i class="fa-solid fa-chevron-right text-xs"></i>
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-rose-50/50 border border-rose-100 rounded-xl p-4 flex flex-col justify-between">
            <span class="text-[10px] uppercase font-bold text-rose-500 tracking-wider">Hiệu suất lấp đầy trung bình</span>
            <div class="flex items-baseline gap-1 mt-2">
                <span class="text-2xl font-black text-rose-600">{{ $averageOccupancy }}%</span>
                <span class="text-[10px] text-rose-400 font-medium">diện tích lịch</span>
            </div>
        </div>
        <div class="bg-emerald-50/40 border border-emerald-100 rounded-xl p-4 flex flex-col justify-between">
            <span class="text-[10px] uppercase font-bold text-emerald-600 tracking-wider">Tổng quỹ phòng vận hành</span>
            <div class="flex items-baseline gap-1 mt-2">
                <span class="text-2xl font-black text-emerald-700">{{ str_pad($totalRoomsCount, 2, '0', STR_PAD_LEFT) }}</span>
                <span class="text-[10px] text-emerald-500 font-medium">phòng có sẵn</span>
            </div>
        </div>
        <div class="bg-slate-50 border border-slate-100 rounded-xl p-4 flex flex-col justify-between">
            <span class="text-[10px] uppercase font-bold text-slate-500 tracking-wider">Chú thích trạng thái ô</span>
            <div class="flex gap-3 items-center mt-3">
                <div class="flex items-center gap-1.5 text-[10px] font-bold text-slate-600">
                    <span class="w-3 h-3 rounded bg-blue-500 block"></span> Đã Xác Nhận
                </div>
                <div class="flex items-center gap-1.5 text-[10px] font-bold text-slate-600">
                    <span class="w-3 h-3 rounded bg-emerald-500 block"></span> Đã Check-in
                </div>
                <div class="flex items-center gap-1.5 text-[10px] font-bold text-slate-600">
                    <span class="w-3 h-3 rounded bg-slate-50 border border-dashed border-slate-200 block"></span> Trống
                </div>
            </div>
        </div>
    </div>

    <div class="w-full overflow-x-auto border border-slate-200/60 rounded-xl relative max-h-[550px]">
        <table class="w-full text-left border-collapse table-fixed min-w-[1200px]">
            <thead>
                <tr class="bg-slate-50/80 border-b border-slate-200 sticky top-0 z-20 backdrop-blur-md">
                    <th class="sticky left-0 bg-slate-50 font-black text-[10px] text-slate-500 uppercase tracking-widest p-3.5 w-48 shadow-[2px_0_5px_-2px_rgba(0,0,0,0.05)] border-r border-slate-200 z-30">
                        Hạng Phòng
                    </th>
                    @foreach($daysInMonth as $day)
                        <th class="p-2 text-center border-r border-slate-200/60 w-12 min-w-[44px] {{ $day->isToday() ? 'bg-rose-50/80 text-rose-600 font-black' : 'text-slate-600 font-bold' }}">
                            <span class="block text-[9px] uppercase font-bold text-slate-400 tracking-tighter">{{ $day->isoFormat('dd') }}</span>
                            <span class="block text-xs mt-0.5">{{ $day->format('d') }}</span>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($matrixData as $roomTypeId => $data)
                    <tr class="h-14">
                        <td class="sticky left-0 bg-white font-black text-xs text-slate-800 p-3 shadow-[2px_0_5px_-2px_rgba(0,0,0,0.05)] border-r border-slate-200 z-10">
                            <span class="block truncate max-w-[160px]" title="{{ $data['info']->name }}">{{ $data['info']->name }}</span>
                            <span class="block text-[9px] text-slate-400 font-normal mt-0.5">SL: {{ $data['info']->quantity }} phòng • ₫{{ number_format($data['info']->base_price / 1000, 0) }}k</span>
                        </td>

                        @foreach($data['days'] as $dateStr => $dayInfo)
                            <td class="p-1 border-r border-slate-200/60 text-center relative" colspan="{{ $dayInfo['colspan'] }}">
                                @if($dayInfo['status'] == 'occupied')
                                    <div class="group relative w-full h-10 hover:z-30 transition-none">

                                        <div class="w-full h-full rounded-xl flex items-center justify-between px-3 text-[11px] font-black tracking-tight cursor-pointer transition-all duration-200 hover:brightness-105 border active:scale-[0.99] {{ $dayInfo['color'] }}">
                                            <span class="truncate max-w-[70%]">👤 {{ $dayInfo['customer'] }}</span>
                                            <span class="font-mono text-[10px] bg-white/20 px-1.5 py-0.5 rounded-md">#{{ substr($dayInfo['booking_code'], -5) }}</span>
                                        </div>

                                        <div class="absolute left-full top-0 ml-3 hidden group-hover:block w-56 bg-slate-900 text-white rounded-xl p-3 text-xs leading-relaxed shadow-2xl z-[999] pointer-events-none text-left">

                                            <div class="absolute right-full top-3.5 border-4 border-transparent border-r-slate-900"></div>

                                            <p class="font-black text-rose-400 flex items-center justify-between">
                                                <span>🎫 Mã: {{ $dayInfo['booking_code'] }}</span>
                                            </p>
                                            <div class="h-px bg-white/10 my-1.5"></div>
                                            <p class="font-bold text-slate-200">Khách hàng: <span class="text-white font-black">{{ $dayInfo['customer'] }}</span></p>
                                            <p class="text-slate-300 mt-0.5">SĐT: {{ $dayInfo['phone'] ?? 'Không có' }}</p>
                                            <p class="text-[11px] text-amber-300 font-bold mt-1">🗓️ Thời gian: {{ $dayInfo['period'] }} ({{ $dayInfo['nights'] }} đêm)</p>
                                        </div>

                                    </div>
                                @else
                                    <div class="w-full h-10 rounded-xl border border-dashed border-slate-200 flex items-center justify-center text-slate-300 font-bold cursor-default transition-colors {{ $dayInfo['color'] }}">
                                    </div>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

</div>
