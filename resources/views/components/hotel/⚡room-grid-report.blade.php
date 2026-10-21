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
        $this->selectedMonth = $this->selectedMonth ?? Carbon::now()->month;
        $this->selectedYear = $this->selectedYear ?? Carbon::now()->year;
    }

    public function with()
    {
        $ownerId = Auth::id();

        $startOfMonth = Carbon::createFromDate($this->selectedYear, $this->selectedMonth, 1)->startOfMonth();
        $endOfMonth = $startOfMonth->copy()->endOfMonth();
        $daysInMonth = CarbonPeriod::create($startOfMonth, $endOfMonth);

        $monthDates = [];
        foreach ($daysInMonth as $day) {
            $monthDates[] = $day->format('Y-m-d');
        }

        $roomTypes = RoomType::whereHas('hotel', function ($query) use ($ownerId) {
                $query->where('owner_id', $ownerId);
            })
            ->where('is_active', true)
            ->get();

        $totalRoomsCount = $roomTypes->sum('quantity');

        $bookings = Booking::whereHas('hotel', function ($query) use ($ownerId) {
                $query->where('owner_id', $ownerId);
            })
            ->whereIn('status', ['confirmed', 'checked_in'])
            ->where(function ($query) use ($startOfMonth, $endOfMonth) {
                $query->where('check_in_date', '<=', $endOfMonth->format('Y-m-d'))
                      ->where('check_out_date', '>=', $startOfMonth->format('Y-m-d'));
            })
            ->orderBy('check_in_date', 'asc')
            ->orderByRaw('DATEDIFF(check_out_date, check_in_date) DESC')
            ->get();

        $dailyAvailableCount = [];
        foreach ($monthDates as $dateStr) {
            $totalOccupiedToday = $bookings->filter(function ($booking) use ($dateStr) {
                $in = Carbon::parse($booking->check_in_date)->format('Y-m-d');
                $out = Carbon::parse($booking->check_out_date)->format('Y-m-d');
                return $dateStr >= $in && $dateStr < $out;
            })->count();

            $dailyAvailableCount[$dateStr] = max($totalRoomsCount - $totalOccupiedToday, 0);
        }

        $matrixData = [];
        $occupiedCellsCount = 0;

        foreach ($roomTypes as $roomType) {
            $roomTypeBookings = $bookings->where('room_type_id', $roomType->id)->values();

            $rows = [];

            foreach ($roomTypeBookings as $booking) {
                $bookingIn = Carbon::parse($booking->check_in_date);
                $bookingOut = Carbon::parse($booking->check_out_date);

                $spanStart = $bookingIn->lt($startOfMonth) ? $startOfMonth->copy() : $bookingIn->copy();
                $spanEnd = $bookingOut->gt($endOfMonth) ? $endOfMonth->copy()->addDay() : $bookingOut->copy();

                if ($spanStart->gte($spanEnd)) {
                    continue;
                }

                $bookingPeriod = CarbonPeriod::create($spanStart->format('Y-m-d'), $spanEnd->copy()->subDay()->format('Y-m-d'));
                $occupiedDates = [];
                foreach ($bookingPeriod as $pDay) {
                    $occupiedDates[] = $pDay->format('Y-m-d');
                }

                if (empty($occupiedDates)) {
                    continue;
                }

                $targetRowIndex = 0;
                while (true) {
                    $hasConflict = false;
                    if (isset($rows[$targetRowIndex])) {
                        foreach ($occupiedDates as $dateStr) {
                            if (isset($rows[$targetRowIndex][$dateStr]) && $rows[$targetRowIndex][$dateStr]['status'] !== 'available') {
                                $hasConflict = true;
                                break;
                            }
                        }
                    }

                    if (!$hasConflict) {
                        break;
                    }
                    $targetRowIndex++;
                }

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

                $colspan = count($occupiedDates);
                $firstDateStr = $occupiedDates[0];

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

                for ($i = 1; $i < $colspan; $i++) {
                    $rows[$targetRowIndex][$occupiedDates[$i]] = [
                        'status' => 'shadow'
                    ];
                }
            }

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

@php
    $todayOffset = (now()->year - (int) $selectedYear) * 12 + (now()->month - (int) $selectedMonth);
    $monthLabel = str_pad($selectedMonth, 2, '0', STR_PAD_LEFT) . ' / ' . $selectedYear;
@endphp

<div class="p-4 sm:p-6 md:p-8" x-data="{ detail: null }">

    <div class="mb-6 flex flex-col gap-4 pr-12 md:flex-row md:items-end md:justify-between">
        <div class="space-y-1.5">
            <span class="ck-eyebrow">{{ __('ba3c03aa-6982-428d-855e-f4e9c71ac515') }}</span>
            <h3 class="ck-heading text-2xl md:text-3xl">{{ __('b9a65ffb-8f4a-454c-9b1d-67d9f1a31100') }}</h3>
            <p class="text-xs text-ink/50">{{ __('67f2efdf-92f6-4c34-8eb1-f47e0ea2bd80') }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" wire:click="changeMonth({{ $todayOffset }})" x-on:click="detail = null" @disabled($todayOffset === 0)
                class="ck-focus rounded-full bg-white px-3.5 py-2 text-xs font-bold text-rose-600 shadow-sm ring-1 ring-paper-300 transition hover:bg-rose-500 hover:text-white disabled:hidden">
                {{ __('ca9b5d4d-df36-4f08-8070-768c08e98fd6') }}
            </button>
            <div class="flex items-center gap-1 rounded-full bg-white p-1 shadow-sm ring-1 ring-paper-300">
                <button type="button" wire:click="changeMonth(-1)" x-on:click="detail = null" aria-label="{{ __('6878df14-4c3a-497a-b351-b22f1a7f5aff') }}"
                    class="ck-focus flex h-9 w-9 items-center justify-center rounded-full text-ink/60 transition hover:bg-paper-100 hover:text-rose-600">
                    <i class="fa-solid fa-chevron-left text-xs" aria-hidden="true"></i>
                </button>
                <span class="min-w-[8.5rem] text-center text-sm font-bold tabular-nums text-ink" aria-live="polite">
                    <span wire:loading.remove wire:target="changeMonth">{{ __('c235abc5-161d-44da-8c85-674a0c57242b') }} {{ $monthLabel }}</span>
                    <span wire:loading wire:target="changeMonth"><i class="fa-solid fa-circle-notch animate-spin text-rose-500" aria-hidden="true"></i></span>
                </span>
                <button type="button" wire:click="changeMonth(1)" x-on:click="detail = null" aria-label="{{ __('6afb0f40-cd56-449b-a742-299de858f296') }}"
                    class="ck-focus flex h-9 w-9 items-center justify-center rounded-full text-ink/60 transition hover:bg-paper-100 hover:text-rose-600">
                    <i class="fa-solid fa-chevron-right text-xs" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </div>

    {{-- Chỉ số tháng --}}
    <div class="mb-6 grid grid-cols-2 gap-3 md:grid-cols-3 md:gap-4">
        <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-paper-300">
            <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-ink/50">{{ __('681c68a4-bbdc-4f40-ad59-4380af7492b0') }}</p>
            <p class="mt-2 font-display text-3xl font-semibold tabular-nums text-rose-600">{{ $averageOccupancy }}%</p>
            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-paper-100" role="progressbar" aria-valuenow="{{ $averageOccupancy }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ __('681c68a4-bbdc-4f40-ad59-4380af7492b0') }}">
                <span class="block h-full rounded-full bg-rose-500" style="width: {{ min($averageOccupancy, 100) }}%"></span>
            </div>
        </div>
        <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-paper-300">
            <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-ink/50">{{ __('784c29ab-b853-4eb7-8547-19252d762880') }}</p>
            <p class="mt-2 font-display text-3xl font-semibold tabular-nums text-stamp-teal">{{ $totalRoomsCount }}</p>
            <p class="mt-1 text-[11px] text-ink/50">{{ __('2c8bbae2-0125-44f2-b7f9-453faf538872') }}</p>
        </div>
        <div class="col-span-2 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-paper-300 md:col-span-1">
            <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-ink/50">{{ __('6912a824-51b6-4938-8f2d-794a8b8316f0') }}</p>
            <ul class="mt-3 flex flex-wrap gap-x-4 gap-y-2 text-xs font-semibold text-ink/70">
                <li class="flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-blue-500" aria-hidden="true"></span> {{ __('2cdf4939-3f4c-4292-802f-e0c22fd5585f') }}</li>
                <li class="flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-emerald-500" aria-hidden="true"></span> {{ __('6bc5dd6d-70ab-43e0-96e2-e51dab5541f8') }}</li>
                <li class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border border-dashed border-ink/25 bg-white" aria-hidden="true"></span> {{ __('b4d9cab9-1de8-4da8-91b4-4db1453b63e6') }}</li>
            </ul>
        </div>
    </div>

    {{-- Chi tiết đơn đang chọn --}}
    <div x-show="detail" x-transition style="display: none;" class="mb-4" role="status" aria-live="polite">
        <div class="ck-ticket flex flex-wrap items-center gap-x-6 gap-y-2 rounded-2xl bg-ink px-5 py-4 pr-14 text-sm text-white relative" style="--ck-notch: 50%">
            <span class="font-mono font-bold text-rose-300">🎫 <span x-text="detail?.code"></span></span>
            <span><span class="text-white/50">{{ __('b3a7e652-b57c-44db-8cd0-c342ccc61c9c') }}:</span> <span class="font-semibold" x-text="detail?.customer"></span></span>
            <span><span class="text-white/50">{{ __('052dbd37-1b40-4789-8036-26c0ae03328e') }}:</span> <a class="font-semibold underline decoration-white/30 underline-offset-2" :href="detail?.phone ? 'tel:' + detail.phone : null" x-text="detail?.phone || '—'"></a></span>
            <span class="text-amber-200"><i class="fa-regular fa-calendar mr-1" aria-hidden="true"></i><span x-text="detail?.period"></span> · <span x-text="detail?.nights"></span> {{ __('51cacb81-7279-4edd-8fd3-3331d227b883') }}</span>
            <button type="button" x-on:click="detail = null" aria-label="{{ __('f7e49856-a1fe-4f86-8b98-a77a040e5bcc') }}"
                class="ck-focus absolute right-3 top-1/2 flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-full bg-white/10 text-white hover:bg-rose-500 focus-visible:ring-offset-ink">
                <i class="fa-solid fa-xmark text-xs" aria-hidden="true"></i>
            </button>
        </div>
    </div>

    @if(empty($matrixData))
        <div class="flex flex-col items-center gap-2 rounded-[1.5rem] border-2 border-dashed border-paper-300 bg-white/60 px-6 py-14 text-center">
            <i class="fa-solid fa-door-closed text-3xl text-ink/25" aria-hidden="true"></i>
            <p class="font-display text-lg font-semibold text-ink">{{ __('107dc982-1256-497e-83a1-e7f5b48b872b') }}</p>
            <a href="{{ route('hotel.info') }}" class="ck-focus mt-1 inline-flex items-center gap-1.5 rounded-full bg-ink px-4 py-2 text-xs font-bold text-white hover:bg-rose-500">
                <i class="fa-solid fa-plus text-[10px]" aria-hidden="true"></i> {{ __('e1738e77-3d9a-488b-8e8c-7de09eced7ab') }}
            </a>
        </div>
    @else
        <p class="mb-2 flex items-center gap-1.5 text-[11px] font-medium text-ink/40 md:hidden">
            <i class="fa-solid fa-hand-pointer" aria-hidden="true"></i> {{ __('90f899e0-1055-4339-97c8-a2ab6834f85f') }}
        </p>
        <div class="relative max-h-[60vh] w-full overflow-auto rounded-2xl bg-white ring-1 ring-paper-300 transition-opacity"
            wire:loading.class="opacity-50" wire:target="changeMonth"
            x-data="{ toToday() { const t = $el.querySelector('[data-today]'); if (t) $el.scrollLeft = Math.max(0, t.offsetLeft - $el.clientWidth / 2) } }"
            x-init="$nextTick(() => toToday())"
            x-on:report-opened.window="$nextTick(() => toToday())">
            <table class="w-full min-w-[1400px] table-fixed border-collapse text-left">
                <caption class="sr-only">{{ __('b9a65ffb-8f4a-454c-9b1d-67d9f1a31100') }} — {{ $monthLabel }}</caption>
                <thead>
                    <tr class="sticky top-0 z-20 bg-paper-50">
                        <th scope="col" class="sticky left-0 z-30 w-36 border-b border-r border-paper-300 bg-paper-50 p-3 text-[10px] font-bold uppercase tracking-[0.16em] text-ink/50 md:w-48">
                            {{ __('d25451eb-391e-4670-96f8-b917c47bbe29') }}
                        </th>
                        @foreach($daysInMonth as $day)
                            @php $dateKey = $day->format('Y-m-d'); $free = $dailyAvailableCount[$dateKey]; @endphp
                            <th scope="col" @if($day->isToday()) data-today aria-current="date" @endif
                                class="w-12 min-w-[46px] border-b border-r border-paper-200 p-1.5 text-center {{ $day->isToday() ? 'bg-rose-50' : ($day->isWeekend() ? 'bg-paper-100' : '') }}">
                                <span class="block text-[9px] font-bold uppercase {{ $day->isToday() ? 'text-rose-500' : 'text-ink/40' }}">{{ $day->isoFormat('dd') }}</span>
                                <span class="block text-xs font-bold {{ $day->isToday() ? 'text-rose-600' : 'text-ink/80' }}">{{ $day->format('d') }}</span>
                                <span class="mt-1 block rounded-md py-0.5 text-[9px] font-bold tabular-nums {{ $free > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-100 text-rose-600' }}"
                                    title="{{ $free }} {{ __('e8ee22b1-2b09-4497-a3c6-d8a3a99f95b0') }}">{{ $free }}</span>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($matrixData as $roomTypeId => $data)
                        @php $rowCount = count($data['rows']); @endphp
                        @foreach($data['rows'] as $rowIndex => $dayCells)
                            <tr class="h-14 {{ $rowIndex === $rowCount - 1 ? 'border-b border-paper-300' : '' }}">
                                @if($rowIndex === 0)
                                    <th scope="rowgroup" rowspan="{{ $rowCount }}" class="sticky left-0 z-10 border-r border-paper-300 bg-white p-3 align-top text-left">
                                        <span class="block truncate text-xs font-bold text-ink" title="{{ $data['info']->name }}">{{ $data['info']->name }}</span>
                                        <span class="mt-0.5 block text-[10px] font-medium text-ink/40">{{ $data['info']->quantity }} {{ __('a2d192a9-f5a8-4d1d-88e3-bc5a101feaa1') }} · ₫{{ number_format($data['info']->base_price / 1000, 0) }}k</span>
                                    </th>
                                @endif

                                @foreach($dayCells as $dateStr => $dayInfo)
                                    {{-- Ô "shadow" đã được gộp vào colspan của ô đơn phía trước (không dùng @continue để giữ marker morph của Livewire cân bằng) --}}
                                    @if($dayInfo['status'] !== 'shadow')
                                    <td class="border-r border-paper-200 p-1 {{ $dateStr === now()->format('Y-m-d') ? 'bg-rose-50/40' : '' }}" colspan="{{ $dayInfo['colspan'] }}">
                                        @if($dayInfo['status'] == 'occupied')
                                            <button type="button"
                                                x-on:click="detail = @js(['code' => $dayInfo['booking_code'], 'customer' => $dayInfo['customer'], 'phone' => $dayInfo['phone'], 'period' => $dayInfo['period'], 'nights' => $dayInfo['nights']])"
                                                class="ck-focus flex h-10 w-full items-center justify-between gap-1 rounded-xl border px-2.5 text-[11px] font-bold transition hover:brightness-110 active:scale-[0.99] {{ $dayInfo['color'] }}"
                                                aria-label="{{ $dayInfo['customer'] }} — {{ $dayInfo['period'] }} ({{ $dayInfo['booking_code'] }})"
                                                title="{{ $dayInfo['customer'] }} · {{ $dayInfo['period'] }}">
                                                <span class="truncate">{{ $dayInfo['customer'] }}</span>
                                                <span class="shrink-0 rounded bg-white/20 px-1 font-mono text-[9px]">#{{ substr($dayInfo['booking_code'], -4) }}</span>
                                            </button>
                                        @else
                                            <div class="h-10 w-full rounded-xl border border-dashed border-paper-300" aria-hidden="true"></div>
                                        @endif
                                    </td>
                                    @endif
                                @endforeach
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
