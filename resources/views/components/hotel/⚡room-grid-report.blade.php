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
        // Gán cứng hoặc tự động lấy theo thời gian thực tế hệ thống
        $this->selectedMonth = $this->selectedMonth ?? Carbon::now()->month;
        $this->selectedYear = $this->selectedYear ?? Carbon::now()->year;
    }

    public function with()
    {
        $ownerId = Auth::id();

        // 1. Khởi tạo dải ngày trong tháng được chọn
        $startOfMonth = Carbon::createFromDate($this->selectedYear, $this->selectedMonth, 1)->startOfMonth();
        $endOfMonth = $startOfMonth->copy()->endOfMonth();
        $daysInMonth = CarbonPeriod::create($startOfMonth, $endOfMonth);

        // Chuyển dải ngày trong tháng thành mảng chuỗi để loop cho nhanh và chính xác
        $monthDates = [];
        foreach ($daysInMonth as $day) {
            $monthDates[] = $day->format('Y-m-d');
        }

        // 2. Lấy danh sách hạng phòng
        $roomTypes = RoomType::whereHas('hotel', function ($query) use ($ownerId) {
                $query->where('owner_id', $ownerId);
            })
            ->where('is_active', true)
            ->get();

        $totalRoomsCount = $roomTypes->sum('quantity');

        // 3. Lấy toàn bộ đơn đặt phòng giao thoa với tháng này
        $bookings = Booking::whereHas('hotel', function ($query) use ($ownerId) {
                $query->where('owner_id', $ownerId);
            })
            ->whereIn('status', ['confirmed', 'checked_in'])
            ->where(function ($query) use ($startOfMonth, $endOfMonth) {
                $query->where('check_in_date', '<=', $endOfMonth->format('Y-m-d'))
                      ->where('check_out_date', '>=', $startOfMonth->format('Y-m-d'));
            })
            // Sắp xếp: Thằng nào ở trước xếp trước, thằng nào ở dài ngày hơn ưu tiên dòng trên
            ->orderBy('check_in_date', 'asc')
            ->orderByRaw('DATEDIFF(check_out_date, check_in_date) DESC')
            ->get();

        // --- THUẬT TOÁN 1: TÍNH QUỸ PHÒNG TRỐNG THỰC TẾ THEO TIÊU ĐỀ NGÀY ---
        $dailyAvailableCount = [];
        foreach ($monthDates as $dateStr) {
            $totalOccupiedToday = $bookings->filter(function ($booking) use ($dateStr) {
                $in = Carbon::parse($booking->check_in_date)->format('Y-m-d');
                $out = Carbon::parse($booking->check_out_date)->format('Y-m-d');
                return $dateStr >= $in && $dateStr < $out;
            })->count();

            $dailyAvailableCount[$dateStr] = max($totalRoomsCount - $totalOccupiedToday, 0);
        }

        // --- THUẬT TOÁN 2 & 3: XẾP TẦNG VÀ ĐỒNG BỘ Ô TRỐNG MA TRẬN ---
        $matrixData = [];
        $occupiedCellsCount = 0;

        foreach ($roomTypes as $roomType) {
            $roomTypeBookings = $bookings->where('room_type_id', $roomType->id)->values();

            // Mảng chứa các dòng đã phân chia: $rows[index] = [ '2026-06-01' => [...] ]
            $rows = [];

            foreach ($roomTypeBookings as $booking) {
                $bookingIn = Carbon::parse($booking->check_in_date);
                $bookingOut = Carbon::parse($booking->check_out_date);

                // Cắt dải ngày booking khớp với tháng hiện tại
                $spanStart = $bookingIn->lt($startOfMonth) ? $startOfMonth->copy() : $bookingIn->copy();
                $spanEnd = $bookingOut->gt($endOfMonth) ? $endOfMonth->copy()->addDay() : $bookingOut->copy();

                if ($spanStart->gte($spanEnd)) {
                    continue; // Nằm ngoài phạm vi tháng
                }

                // Tạo mảng danh sách các ngày thực tế mà booking này sẽ chiếm trong tháng
                $bookingPeriod = CarbonPeriod::create($spanStart->format('Y-m-d'), $spanEnd->copy()->subDay()->format('Y-m-d'));
                $occupiedDates = [];
                foreach ($bookingPeriod as $pDay) {
                    $occupiedDates[] = $pDay->format('Y-m-d');
                }

                if (empty($occupiedDates)) {
                    continue;
                }

                // Tìm tầng trống (Row Index) không chứa bất kỳ ngày nào trong mảng $occupiedDates
                $targetRowIndex = 0;
                while (true) {
                    $hasConflict = false;
                    if (isset($rows[$targetRowIndex])) {
                        foreach ($occupiedDates as $dateStr) {
                            // Nếu tại dòng này, ngày này đã có trạng thái khác trống -> Xung đột lịch
                            if (isset($rows[$targetRowIndex][$dateStr]) && $rows[$targetRowIndex][$dateStr]['status'] !== 'available') {
                                $hasConflict = true;
                                break;
                            }
                        }
                    }

                    if (!$hasConflict) {
                        break; // Khớp tầng thành công
                    }
                    $targetRowIndex++; // Nhảy tầng tiếp theo
                }

                // Khởi tạo dòng nếu tầng này chưa từng tồn tại
                if (!isset($rows[$targetRowIndex])) {
                    $rows[$targetRowIndex] = [];
                    foreach ($monthDates as $dStr) {
                        $rows[$targetRowIndex][$dStr] = [
                            'status' => 'available',
                            'colspan' => 1,
                            'color' => 'bg-slate-50/40 hover:bg-rose-50 text-slate-300'
                        ];
                    }
                }

                // Tính toán độ dài ô gộp (colspan)
                $colspan = count($occupiedDates);
                $firstDateStr = $occupiedDates[0];

                // Gán ô hiển thị chính
                $rows[$targetRowIndex][$firstDateStr] = [
                    'status' => 'occupied',
                    'colspan' => $colspan,
                    'booking_code' => $booking->booking_code,
                    'customer' => $booking->customer_name,
                    'phone' => $booking->customer_phone,
                    'nights' => $bookingIn->diffInDays($bookingOut),
                    'period' => $bookingIn->format('d/m') . ' - ' . $bookingOut->format('d/m'),
                    'color' => $booking->status == 'checked_in'
                        ? 'bg-emerald-500 text-white border-emerald-600 shadow-sm'
                        : 'bg-blue-500 text-white border-blue-600 shadow-sm'
                ];
                $occupiedCellsCount += $colspan;

                // Các ngày còn lại của booking trên dòng này chuyển trạng thái thành 'shadow'
                for ($i = 1; $i < $colspan; $i++) {
                    $rows[$targetRowIndex][$occupiedDates[$i]] = [
                        'status' => 'shadow'
                    ];
                }
            }

            // Nếu hạng phòng trống hoàn toàn, gán 1 dòng trống mặc định
            if (empty($rows)) {
                $defaultRow = [];
                foreach ($monthDates as $dStr) {
                    $defaultRow[$dStr] = [
                        'status' => 'available',
                        'colspan' => 1,
                        'color' => 'bg-slate-50/40 hover:bg-rose-50 text-slate-300'
                    ];
                }
                $rows[] = $defaultRow;
            }

            $matrixData[$roomType->id] = [
                'info' => $roomType,
                'rows' => $rows
            ];
        }

        $totalCells = count($monthDates) * max($totalRoomsCount, 1);
        $averageOccupancy = $totalCells > 0 ? round(($occupiedCellsCount / $totalCells) * 100, 1) : 0;

        return [
            'daysInMonth' => $daysInMonth,
            'matrixData' => $matrixData,
            'totalRoomsCount' => $totalRoomsCount,
            'averageOccupancy' => $averageOccupancy,
            'dailyAvailableCount' => $dailyAvailableCount,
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
                <span>📊</span> {{ __('b9a65ffb-8f4a-454c-9b1d-67d9f1a31100') }}
            </h3>
            <p class="text-xs text-slate-400 mt-0.5">{{ __('e76d8cd8-faf1-4e2b-9dcf-386c59a8f4ec') }}</p>
        </div>

        <div class="flex items-center gap-3 bg-slate-50 border border-slate-200 p-1.5 rounded-xl">
            <button wire:click="changeMonth(-1)" class="w-8 h-8 rounded-lg bg-white shadow-sm border border-slate-200 flex items-center justify-center text-slate-600 hover:text-rose-500 transition-colors">
                <i class="fa-solid fa-chevron-left text-xs"></i>
            </button>
            <span class="text-xs font-black uppercase tracking-wider text-slate-700 px-3 min-w-[120px] text-center">
                {{ __('c235abc5-161d-44da-8c85-674a0c57242b') }} {{ str_pad($selectedMonth, 2, '0', STR_PAD_LEFT) }} / {{ $selectedYear }}
            </span>
            <button wire:click="changeMonth(1)" class="w-8 h-8 rounded-lg bg-white shadow-sm border border-slate-200 flex items-center justify-center text-slate-600 hover:text-rose-500 transition-colors">
                <i class="fa-solid fa-chevron-right text-xs"></i>
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-rose-50/50 border border-rose-100 rounded-xl p-4 flex flex-col justify-between">
            <span class="text-[10px] uppercase font-bold text-rose-500 tracking-wider">{{ __('681c68a4-bbdc-4f40-ad59-4380af7492b0') }}</span>
            <div class="flex items-baseline gap-1 mt-2">
                <span class="text-2xl font-black text-rose-600">{{ $averageOccupancy }}%</span>
                <span class="text-[10px] text-rose-400 font-medium">{{ __('ac39c174-0971-4eac-b714-2c159b2361d4') }}</span>
            </div>
        </div>
        <div class="bg-emerald-50/40 border border-emerald-100 rounded-xl p-4 flex flex-col justify-between">
            <span class="text-[10px] uppercase font-bold text-emerald-600 tracking-wider">{{ __('784c29ab-b853-4eb7-8547-19252d762880') }}</span>
            <div class="flex items-baseline gap-1 mt-2">
                <span class="text-2xl font-black text-emerald-700">{{ str_pad($totalRoomsCount, 2, '0', STR_PAD_LEFT) }}</span>
                <span class="text-[10px] text-emerald-500 font-medium">{{ __('2c8bbae2-0125-44f2-b7f9-453faf538872') }}</span>
            </div>
        </div>
        <div class="bg-slate-50 border border-slate-100 rounded-xl p-4 flex flex-col justify-between">
            <span class="text-[10px] uppercase font-bold text-slate-500 tracking-wider">{{ __('d0d29536-b7d0-4c94-90ab-55209b8aa15f') }}</span>
            <div class="flex gap-3 items-center mt-3">
                <div class="flex items-center gap-1.5 text-[10px] font-bold text-slate-600">
                    <span class="w-3 h-3 rounded bg-blue-500 block"></span> {{ __('2cdf4939-3f4c-4292-802f-e0c22fd5585f') }}
                </div>
                <div class="flex items-center gap-1.5 text-[10px] font-bold text-slate-600">
                    <span class="w-3 h-3 rounded bg-emerald-500 block"></span> {{ __('6bc5dd6d-70ab-43e0-96e2-e51dab5541f8') }}
                </div>
                <div class="flex items-center gap-1.5 text-[10px] font-bold text-slate-600">
                    <span class="w-3 h-3 rounded bg-slate-50 border border-dashed border-slate-200 block"></span> {{ __('b4d9cab9-1de8-4da8-91b4-4db1453b63e6') }}
                </div>
            </div>
        </div>
    </div>

    <div class="w-full overflow-x-auto border border-slate-200/60 rounded-xl relative max-h-[600px]">
        <table class="w-full text-left border-collapse table-fixed min-w-[1400px]">
            <thead>
                <tr class="bg-slate-50/80 border-b border-slate-200 sticky top-0 z-20 backdrop-blur-md">
                    <th class="sticky left-0 bg-slate-50 font-black text-[10px] text-slate-500 uppercase tracking-widest p-3.5 w-48 shadow-[2px_0_5px_-2px_rgba(0,0,0,0.05)] border-r border-slate-200 z-30">
                        Hạng Phòng
                    </th>
                    @foreach($daysInMonth as $day)
                        @php $dateKey = $day->format('Y-m-d'); @endphp
                        <th class="p-2 text-center border-r border-slate-200/60 w-12 min-w-[46px] {{ $day->isToday() ? 'bg-rose-50/80 text-rose-600 font-black' : 'text-slate-600 font-bold' }}">
                            <span class="block text-[9px] uppercase font-bold text-slate-400 tracking-tighter">{{ $day->isoFormat('dd') }}</span>
                            <span class="block text-xs mt-0.5">{{ $day->format('d') }}</span>

                            <span class="block text-[9px] mt-1 px-0.5 py-0.5 rounded-md font-mono font-bold {{ $dailyAvailableCount[$dateKey] > 0 ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-600' }}">
                                🟢{{ $dailyAvailableCount[$dateKey] }}
                            </span>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($matrixData as $roomTypeId => $data)
                    @php $rowCount = count($data['rows']); @endphp
                    @foreach($data['rows'] as $rowIndex => $dayCells)
                        <tr class="h-14 hover:bg-slate-50/30">
                            @if($rowIndex === 0)
                                <td class="sticky left-0 bg-white font-black text-xs text-slate-800 p-3 shadow-[2px_0_5px_-2px_rgba(0,0,0,0.05)] border-r border-slate-200 z-10" rowspan="{{ $rowCount }}">
                                    <span class="block truncate max-w-[160px]" title="{{ $data['info']->name }}">{{ $data['info']->name }}</span>
                                    <span class="block text-[9px] text-slate-400 font-normal mt-0.5">SL: {{ $data['info']->quantity }} phòng • ₫{{ number_format($data['info']->base_price / 1000, 0) }}k</span>
                                </td>
                            @endif

                            @foreach($dayCells as $dateStr => $dayInfo)
                                @if($dayInfo['status'] === 'shadow')
                                    @continue
                                @endif

                                <td class="p-1 border-r border-slate-200/60 text-center relative" colspan="{{ $dayInfo['colspan'] }}">
                                    @if($dayInfo['status'] == 'occupied')
                                        <div class="group relative w-full h-10 hover:z-30 transition-none">
                                            <div class="w-full h-full rounded-xl flex items-center justify-between px-3 text-[11px] font-black tracking-tight cursor-pointer border hover:brightness-105 active:scale-[0.99] {{ $dayInfo['color'] }}">
                                                <span class="truncate max-w-[75%] text-left">👤 {{ $dayInfo['customer'] }}</span>
                                                <span class="font-mono text-[9px] bg-white/20 px-1 rounded-md">#{{ substr($dayInfo['booking_code'], -4) }}</span>
                                            </div>

                                            <div class="absolute left-1/2 -translate-x-1/2 bottom-full mb-2 hidden group-hover:block w-56 bg-slate-900 text-white rounded-xl p-3 text-xs leading-relaxed shadow-2xl z-[999] pointer-events-none text-left">
                                                <p class="font-black text-rose-400 flex items-center justify-between">
                                                    <span>🎫 {{ __('1160394b-e782-4d73-b2cc-ba146236d4d6') }}: {{ $dayInfo['booking_code'] }}</span>
                                                </p>
                                                <div class="h-px bg-white/10 my-1.5"></div>
                                                <p class="font-bold text-slate-200">{{ __('b3a7e652-b57c-44db-8cd0-c342ccc61c9c') }}: <span class="text-white font-black">{{ $dayInfo['customer'] }}</span></p>
                                                <p class="text-slate-300 mt-0.5">{{ __('052dbd37-1b40-4789-8036-26c0ae03328e') }}: {{ $dayInfo['phone'] ?? 'Không có' }}</p>
                                                <p class="text-[11px] text-amber-300 font-bold mt-1">🗓️ {{ __('3509b32e-4812-415b-9916-b5eaf09c5a7a') }}: {{ $dayInfo['period'] }} ({{ $dayInfo['nights'] }} đêm)</p>
                                            </div>
                                        </div>
                                    @else
                                        <div class="w-full h-10 rounded-xl border border-dashed border-slate-200 flex items-center justify-center text-slate-300 font-bold cursor-default {{ $dayInfo['color'] }}">
                                        </div>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
    </div>
</div>
