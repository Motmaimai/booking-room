<?php

use Livewire\Component;
use App\Models\Booking;
use Illuminate\Support\Facades\Auth;
use Livewire\WithPagination;
use App\Exceptions\BusinessException;
use App\Services\Booking\BookingCancellationService;
use App\Services\Booking\BookingStatusService;

new class extends Component {
    use WithPagination;

    protected $paginationTheme = 'tailwind';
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
        $this->selectedBooking = $this->ownBooking($id);
        $this->showCheckInModal = true;
    }

    public function openDetail($id)
    {
        $this->selectedBooking = $this->ownBooking($id, ['hotel', 'roomType']);
        $this->showDetailModal = true;
    }

    public function openPayment($id)
    {
        $this->selectedBooking = $this->ownBooking($id);
        $this->showPaymentModal = true;
    }

    public function cancelBooking(BookingCancellationService $cancellations, $id)
    {
        if (! $this->guard(fn () => $cancellations->cancelByGuest($this->ownBooking($id)))) {
            return;
        }

        $this->showDetailModal = false;
        $this->dispatch('notify', message: __('4afb4542-8e81-4218-b782-636c920af558').' 🗑️', type: 'info');
    }

    public function confirmCancel($id)
    {
        $this->selectedBooking = $this->ownBooking($id);
        $this->cancelReason = '';
        $this->showCancelModal = true;
        $this->showDetailModal = false;
    }

    public function processCancel(BookingCancellationService $cancellations)
    {
        $this->validate([
            'cancelReason' => 'required|min:5|max:255'
        ], [
            'cancelReason.required' => __('5d7c85bb-1e5a-460d-83b7-3f34f09c0b4f'),
            'cancelReason.min' => __('6c95afad-beee-47ab-85aa-9f6b81706800')
        ]);

        if (! $this->guard(fn () => $cancellations->cancelByGuest($this->ownBooking($this->selectedBooking->id), $this->cancelReason))) {
            return;
        }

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

    public function checkInBooking(BookingStatusService $statuses, $id)
    {
        if (! $this->guard(fn () => $statuses->checkInByGuest($this->ownBooking($id)))) {
            return;
        }

        $this->dispatch('notify', message: __('044eb02e-3e4d-4d2f-b3d7-c2e5499e9124').' 🎉', type: 'info');
        $this->closeModal();
    }

    public function checkOutBooking(BookingStatusService $statuses, $id)
    {
        if (! $this->guard(fn () => $statuses->checkOutByGuest($this->ownBooking($id)))) {
            return;
        }

        $this->dispatch('notify', message: __('cb73354b-1255-45b5-a94a-f0d63592ca3f').' 🏨', type: 'info');
    }

    /** Đơn của chính khách đang đăng nhập (không cho xem / thao tác đơn người khác). */
    private function ownBooking($id, array $with = []): Booking
    {
        return Booking::with($with)->where('user_id', Auth::id())->findOrFail($id);
    }

    /** Chạy thao tác nghiệp vụ; báo lỗi thân thiện nếu đơn không còn ở trạng thái phù hợp. */
    private function guard(callable $action): bool
    {
        try {
            $action();
        } catch (BusinessException $e) {
            $this->dispatch('notify', message: $e->getMessage(), type: 'error');

            return false;
        }

        return true;
    }

}; ?>

@php
    $statusStyles = [
        'pending'     => ['chip' => 'bg-amber-50 text-amber-700 ring-amber-200', 'stamp' => 'border-amber-400 text-amber-600', 'icon' => 'fa-hourglass-half'],
        'confirmed'   => ['chip' => 'bg-sky-50 text-sky-700 ring-sky-200', 'stamp' => 'border-sky-400 text-sky-600', 'icon' => 'fa-circle-check'],
        'checked_in'  => ['chip' => 'bg-emerald-50 text-emerald-700 ring-emerald-200', 'stamp' => 'border-emerald-500 text-emerald-600', 'icon' => 'fa-key'],
        'checked_out' => ['chip' => 'bg-ink/5 text-ink/70 ring-ink/10', 'stamp' => 'border-ink/40 text-ink/60', 'icon' => 'fa-suitcase-rolling'],
        'completed'   => ['chip' => 'bg-emerald-50 text-emerald-700 ring-emerald-200', 'stamp' => 'border-emerald-500 text-emerald-600', 'icon' => 'fa-flag-checkered'],
        'cancelled'   => ['chip' => 'bg-rose-50 text-rose-700 ring-rose-200', 'stamp' => 'border-rose-400 text-rose-500', 'icon' => 'fa-ban'],
    ];
    $dialogShell = 'fixed inset-0 z-[70] flex items-center justify-center bg-ink/70 p-4 backdrop-blur-sm';
@endphp

<div>
    <div class="relative">
        <div wire:loading.flex wire:target="gotoPage, nextPage, previousPage" class="absolute inset-0 z-20 items-start justify-center bg-paper/60 pt-24" role="status">
            <i class="fa-solid fa-spinner fa-spin text-2xl text-rose-500" aria-hidden="true"></i>
        </div>

        @if($bookings->isNotEmpty())
            <ul class="space-y-6">
                @foreach($bookings as $booking)
                    @php
                        $style = $statusStyles[$booking->status] ?? $statusStyles['checked_out'];
                        $roomImg = $booking->roomType?->images->where('is_primary', true)->first() ?? $booking->roomType?->images->first();
                        $nights = max(1, $booking->check_in_date->diffInDays($booking->check_out_date));
                        $daysLeft = (int) now()->startOfDay()->diffInDays($booking->check_in_date->copy()->startOfDay(), false);
                        $cancelled = $booking->status === 'cancelled';
                    @endphp
                    <li wire:key="booking-{{ $booking->id }}" class="drop-shadow-[0_16px_26px_rgba(20,33,61,0.14)]">
                        <article aria-labelledby="booking-title-{{ $booking->id }}"
                                 class="md:ck-ticket-v grid grid-cols-1 overflow-hidden rounded-3xl bg-white md:grid-cols-[1fr_14rem] {{ $cancelled ? 'opacity-80' : '' }}"
                                 style="--ck-notch-x: calc(100% - 14rem)">

                            {{-- thân vé --}}
                            <div class="grid grid-cols-1 gap-4 p-4 sm:grid-cols-[8.5rem_1fr] sm:p-5">
                                <div class="relative h-40 overflow-hidden rounded-2xl bg-paper-200 sm:h-auto sm:min-h-[8.5rem]">
                                    <span class="absolute inset-0 flex items-center justify-center text-ink/20" aria-hidden="true"><i class="fa-solid fa-bed text-3xl"></i></span>
                                    @if($roomImg)
                                        <x-common.responsive-image :path="$roomImg->image" sizes="(min-width: 640px) 136px, 100vw" onerror="this.remove()"
                                             class="relative h-full w-full object-cover {{ $cancelled ? 'grayscale' : '' }}" />
                                    @endif
                                    <span class="ck-postmark absolute bottom-2 right-2 h-[70px] w-[70px] bg-white/90 p-1 text-[8px] {{ $style['stamp'] }}" aria-hidden="true">
                                        <i class="fa-solid {{ $style['icon'] }} mb-0.5 text-xs"></i>
                                        <span class="line-clamp-2 leading-tight">{{ $booking->status_title }}</span>
                                    </span>
                                </div>

                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-rose-500"><i class="fa-solid fa-hotel mr-1" aria-hidden="true"></i>{{ __('5a9ad279-8ab4-41a7-8942-7727a594e2ca') }}</span>
                                        <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold ring-1 {{ $style['chip'] }}">
                                            <i class="fa-solid {{ $style['icon'] }} mr-0.5" aria-hidden="true"></i>{{ $booking->status_title }}
                                        </span>
                                    </div>
                                    <h3 id="booking-title-{{ $booking->id }}" class="mt-1 font-display text-xl font-semibold leading-tight text-ink sm:text-2xl {{ $cancelled ? 'line-through decoration-rose-400/60' : '' }}">
                                        {{ $booking->hotel?->name }}
                                    </h3>
                                    <p class="text-xs font-semibold text-ink/50">{{ $booking->roomType?->name }}</p>

                                    {{-- hành trình ngày --}}
                                    <div class="mt-4 flex items-center gap-3">
                                        <div class="min-w-0">
                                            <p class="text-[10px] font-bold uppercase tracking-wider text-ink/40">{{ __('672d0cea-587e-4dc6-9cf4-2a8dfbd05882') }}</p>
                                            <p class="font-display text-lg font-semibold leading-none text-ink">{{ $booking->check_in_date->format('d/m') }}</p>
                                            <p class="text-[11px] capitalize text-ink/45">{{ $booking->check_in_date->locale(app()->getLocale())->isoFormat('ddd, YYYY') }}</p>
                                        </div>
                                        <div class="flex flex-1 items-center gap-1.5 text-ink/30" aria-hidden="true">
                                            <span class="h-px flex-1 border-t-2 border-dashed border-paper-300"></span>
                                            <span class="whitespace-nowrap rounded-full bg-paper-100 px-2 py-0.5 text-[10px] font-bold text-ink/60"><i class="fa-solid fa-moon mr-0.5"></i>{{ __('b1c56a80-03df-423f-837b-f273c1fedfd0', ['n' => $nights]) }}</span>
                                            <span class="h-px flex-1 border-t-2 border-dashed border-paper-300"></span>
                                        </div>
                                        <div class="min-w-0 text-right">
                                            <p class="text-[10px] font-bold uppercase tracking-wider text-ink/40">{{ __('3de4e917-b691-4471-b298-5fbbd5c03791') }}</p>
                                            <p class="font-display text-lg font-semibold leading-none text-ink">{{ $booking->check_out_date->format('d/m') }}</p>
                                            <p class="text-[11px] capitalize text-ink/45">{{ $booking->check_out_date->locale(app()->getLocale())->isoFormat('ddd, YYYY') }}</p>
                                        </div>
                                    </div>

                                    <dl class="mt-4 flex flex-wrap gap-x-5 gap-y-1 text-xs">
                                        <div class="flex gap-1"><dt class="text-ink/45">{{ __('a40f2081-9258-47ed-a717-acbd6c8b88f4') }}:</dt><dd class="font-semibold text-ink">{{ $booking->rooms }}</dd></div>
                                        <div class="flex gap-1"><dt class="text-ink/45">{{ __('29fc2fac-8b8e-44fb-838b-aa27a8946f3d') }}:</dt>
                                            <dd class="font-semibold text-ink">{{ __('b94ae3f2-fe6f-4c20-aa87-51fda394c4f0', ['n' => $booking->adults]) }}@if($booking->children > 0), {{ __('43fe3964-45c9-40f9-89c6-6547b8f9f749', ['n' => $booking->children]) }}@endif</dd></div>
                                        <div class="flex gap-1"><dt class="text-ink/45">{{ __('52b4cc4b-a633-49ce-b05f-0ad42e734c0a') }}:</dt>
                                            <dd class="font-semibold {{ $booking->payment_method == 'platform' ? 'text-sky-700' : 'text-ink' }}">{{ $booking->payment_method == 'platform' ? __('0e6b16d6-c656-4d60-a22e-00ae847cc3ca') : __('995fc91e-e305-4c92-8999-3f9aea194ac3') }}</dd></div>
                                    </dl>

                                    @if(in_array($booking->status, ['pending', 'confirmed']) && $daysLeft > 0)
                                        <p class="mt-3 font-hand text-xl text-rose-600"><i class="fa-solid fa-plane-departure mr-1 text-sm" aria-hidden="true"></i>{{ __('61a102b2-6e86-4bdd-a154-a335a3df3a69', ['n' => $daysLeft]) }}</p>
                                    @elseif(in_array($booking->status, ['pending', 'confirmed']) && $daysLeft === 0)
                                        <p class="mt-3 font-hand text-xl text-rose-600"><i class="fa-solid fa-sun mr-1 text-sm" aria-hidden="true"></i>{{ __('bf961ea6-9155-4ef5-9905-9c5ffb5afdb2') }}</p>
                                    @elseif($booking->status === 'checked_in')
                                        <p class="mt-3 font-hand text-xl text-emerald-700"><i class="fa-solid fa-umbrella-beach mr-1 text-sm" aria-hidden="true"></i>{{ __('d223cc40-7953-454d-a28d-d06bd60ded89', ['date' => $booking->check_out_date->format('d/m')]) }}</p>
                                    @elseif(in_array($booking->status, ['checked_out', 'completed']))
                                        <p class="mt-3 font-hand text-xl text-ink/50"><i class="fa-solid fa-camera-retro mr-1 text-sm" aria-hidden="true"></i>{{ __('7bac20ee-ee1b-402f-9151-f04abb1872b9') }}</p>
                                    @endif
                                </div>
                            </div>

                            {{-- cuống vé --}}
                            <div class="flex flex-col gap-3 border-t-2 border-dashed border-paper-300 bg-paper-50 p-4 sm:p-5 md:border-l-2 md:border-t-0">
                                <div>
                                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-ink/40">{{ __('f3a6b2fb-95ec-4399-84d3-0476a801772c') }}</p>
                                    <p class="font-mono text-base font-bold tracking-wider text-ink">#{{ $booking->booking_code }}</p>
                                    <span class="ck-barcode mt-1.5 block h-8 w-full text-ink/80" aria-hidden="true"></span>
                                </div>
                                <div>
                                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-ink/40">{{ __('ad0e3205-d212-4302-a239-d0866fe65cb0') }}</p>
                                    <p class="font-display text-2xl font-semibold text-ink tabular-nums">₫{{ number_format($booking->total_price, 0, ',', '.') }}</p>
                                </div>

                                <div class="mt-auto flex flex-col gap-2">
                                    @if($booking->status == 'pending')
                                        @if($booking->payment_method == 'platform')
                                            <button type="button" wire:click="openPayment('{{ $booking->id }}')" wire:loading.attr="disabled" wire:target="openPayment('{{ $booking->id }}')"
                                                class="ck-focus inline-flex items-center justify-center gap-2 rounded-xl bg-rose-500 px-4 py-2.5 text-xs font-bold text-white shadow-md shadow-rose-500/25 transition hover:bg-rose-600 disabled:opacity-70">
                                                <i class="fa-solid fa-qrcode" aria-hidden="true"></i> {{ __('a815afb7-2fc2-494c-9224-1cf677851f9f') }}
                                            </button>
                                        @else
                                            <p class="rounded-xl bg-white px-3 py-2 text-center text-[11px] font-bold text-ink/60 ring-1 ring-paper-300">
                                                <i class="fa-solid fa-money-bill-wave mr-1" aria-hidden="true"></i>{{ __('b3483a12-5a4a-4069-9817-3a98247dd460') }}
                                            </p>
                                        @endif
                                    @endif

                                    @if($booking->status == 'confirmed')
                                        <button type="button" wire:click="confirmCheckIn('{{ $booking->id }}')" wire:loading.attr="disabled" wire:target="confirmCheckIn('{{ $booking->id }}')"
                                            class="ck-focus inline-flex items-center justify-center gap-2 rounded-xl bg-sky-600 px-4 py-2.5 text-xs font-bold text-white shadow-md shadow-sky-600/25 transition hover:bg-sky-700 disabled:opacity-70">
                                            <i class="fa-solid fa-key" aria-hidden="true"></i> {{ __('1f3c6dbe-a526-477b-98d9-f0e9a3371fd0') }}
                                        </button>
                                    @endif

                                    @if($booking->status == 'checked_in')
                                        <button type="button" wire:click="checkOutBooking('{{ $booking->id }}')"
                                            wire:confirm="Xác nhận hoàn tất thủ tục Check-out trả phòng?"
                                            wire:loading.attr="disabled" wire:target="checkOutBooking('{{ $booking->id }}')"
                                            class="ck-focus inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white shadow-md shadow-emerald-600/25 transition hover:bg-emerald-700 disabled:opacity-70">
                                            <i wire:loading.remove wire:target="checkOutBooking('{{ $booking->id }}')" class="fa-solid fa-door-open" aria-hidden="true"></i>
                                            <i wire:loading wire:target="checkOutBooking('{{ $booking->id }}')" class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                            {{ __('ea95a7a6-1946-4ac2-afa0-bfdb3b8058e3') }}
                                        </button>
                                    @endif

                                    <button type="button" wire:click="openDetail('{{ $booking->id }}')" wire:loading.attr="disabled" wire:target="openDetail('{{ $booking->id }}')"
                                        class="ck-focus inline-flex items-center justify-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-bold text-ink ring-1 ring-ink/10 transition hover:bg-paper-100">
                                        <i class="fa-regular fa-file-lines" aria-hidden="true"></i> {{ __('f19ab848-55ea-4251-a1a3-a294c5c804d1') }}
                                    </button>
                                </div>
                            </div>
                        </article>
                    </li>
                @endforeach
            </ul>

            <div class="mt-8">
                {{ $bookings->links('livewire.pagination.custom-pagination') }}
            </div>
        @else
            <div class="flex flex-col items-center gap-4 rounded-3xl border-2 border-dashed border-paper-300 bg-white/60 px-6 py-14 text-center">
                <div class="drop-shadow-md" aria-hidden="true">
                    <div class="ck-ticket flex h-24 w-56 -rotate-3 items-center gap-3 rounded-2xl bg-white px-5" style="--ck-notch: 50%">
                        <i class="fa-solid fa-ticket text-3xl text-ink/20"></i>
                        <span class="ck-barcode h-10 flex-1 text-ink/15"></span>
                    </div>
                </div>
                <h3 class="font-display text-xl font-semibold text-ink">{{ __('7a93510a-c590-4f69-82c4-7ab16b8cf037') }}</h3>
                <p class="max-w-sm text-sm text-ink/55">{{ __('75abf029-4b9b-4215-b665-e92c0ebe9ff1') }}</p>
                <a href="{{ route('hotel.index') }}" class="ck-focus inline-flex items-center gap-2 rounded-full bg-rose-500 px-5 py-2.5 text-xs font-bold text-white transition hover:bg-rose-600">
                    <i class="fa-solid fa-bed" aria-hidden="true"></i> {{ __('ff343008-f433-47a0-920e-4646ce5fedcc') }}
                </a>
            </div>
        @endif
    </div>

    {{-- ============ CHI TIẾT ============ --}}
    @if($showDetailModal && $selectedBooking)
        <div class="{{ $dialogShell }}" role="dialog" aria-modal="true" aria-labelledby="booking-detail-title"
             x-data x-init="$nextTick(() => $refs.close.focus())" @keydown.escape.window="$wire.closeModal()">
            <div class="w-full max-w-md overflow-hidden rounded-3xl bg-white shadow-2xl" @click.outside="$wire.closeModal()">
                <div class="ck-paper flex items-center justify-between border-b-2 border-dashed border-paper-300 px-6 py-4">
                    <div>
                        <p class="font-mono text-xs font-bold text-rose-500">#{{ $selectedBooking->booking_code }}</p>
                        <h3 id="booking-detail-title" class="ck-heading text-xl">{{ __('29e37189-efe6-473e-a20a-399d34d72f9c') }}</h3>
                    </div>
                    <button type="button" x-ref="close" wire:click="closeModal" aria-label="{{ __('aadc93cd-84ad-4935-96d6-8f8dfc36775d') }}" class="ck-focus flex h-10 w-10 items-center justify-center rounded-full bg-white text-ink/60 ring-1 ring-ink/10 transition hover:text-rose-600">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>
                <dl class="divide-y divide-dashed divide-paper-300 px-6 py-3 text-sm">
                    @foreach([
                        ['43b7da10-3365-4113-80be-43ee109307aa', $selectedBooking->customer_name],
                        ['d912c2fe-7963-46fe-89f3-ffb5bfa6a1f0', $selectedBooking->customer_phone],
                        ['97f72851-4636-44c1-b46d-35e705d0a63e', $selectedBooking->customer_email],
                        ['45d47615-c1bc-4de0-97e5-6f423425c4d1', $selectedBooking->adults . ' ' . __('25d1ab24-2033-4113-bdff-bbbeeb3b5247') . ($selectedBooking->children > 0 ? ', ' . $selectedBooking->children . ' ' . __('7b4dc270-a321-482a-a1a4-94b670747c8d') : '')],
                    ] as [$labelKey, $value])
                        <div class="flex justify-between gap-4 py-2.5">
                            <dt class="text-xs font-semibold text-ink/45">{{ __($labelKey) }}</dt>
                            <dd class="text-right font-semibold text-ink break-all">{{ $value }}</dd>
                        </div>
                    @endforeach
                    <div class="py-2.5">
                        <dt class="text-xs font-semibold text-ink/45">Ghi chú</dt>
                        <dd class="mt-1 font-hand text-xl leading-snug text-ink/70 break-words">{{ $selectedBooking->note ?: __('5aa6fba3-cd9b-42b3-84d2-2a97d954f371') }}</dd>
                    </div>
                </dl>
                @if($selectedBooking->status == 'pending')
                    <div class="bg-paper-50 px-6 py-4">
                        <button type="button" wire:click="confirmCancel('{{ $selectedBooking->id }}')"
                            class="ck-focus w-full rounded-2xl border-2 border-rose-200 bg-white py-3 text-sm font-bold text-rose-600 transition hover:bg-rose-50">
                            <i class="fa-regular fa-trash-can mr-1.5" aria-hidden="true"></i> {{ __('bbc2fc51-4902-4078-9f64-77705ee7bf57') }}
                        </button>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- ============ THANH TOÁN ============ --}}
    @if($showPaymentModal && $selectedBooking)
        <div class="{{ $dialogShell }}" role="dialog" aria-modal="true" aria-labelledby="booking-pay-title"
             x-data="{ qrFailed: false, copied: false }" x-init="$nextTick(() => $refs.done.focus())" @keydown.escape.window="$wire.closeModal()">
            <div class="max-h-[92vh] w-full max-w-sm overflow-y-auto rounded-3xl bg-white p-6 text-center shadow-2xl" @click.outside="$wire.closeModal()">
                <h3 id="booking-pay-title" class="ck-heading text-2xl">{{ __('5775631a-ffb0-4a90-ba29-bdb4a129e043') }}</h3>
                <p class="mt-1 text-xs text-ink/50">{{ __('96cc5428-9031-4b61-8806-6a510c23c3ed') }}</p>

                <div class="relative mx-auto mt-5 w-fit -rotate-1 bg-white p-3 pb-8 shadow-md ring-1 ring-ink/5">
                    <span class="absolute -top-2.5 left-1/2 h-5 w-14 -translate-x-1/2 -rotate-3 bg-paper-200/90 shadow-sm" aria-hidden="true"></span>
                    <img x-show="!qrFailed" src="{{ $selectedBooking->viet_qr_url }}" alt="VietQR #{{ $selectedBooking->booking_code }}"
                         x-on:error="qrFailed = true" class="h-52 w-52 object-contain">
                    <div x-show="qrFailed" style="display: none;" class="flex h-52 w-52 flex-col items-center justify-center gap-2 bg-paper-50 p-4 text-xs text-ink/55" role="alert">
                        <i class="fa-solid fa-qrcode text-3xl text-ink/25" aria-hidden="true"></i>{{ __('b95f3b2c-ccb1-40c9-a39e-e5d1994ac7f3') }}
                    </div>
                    <span class="absolute inset-x-0 bottom-1.5 font-hand text-lg text-ink/60">#{{ $selectedBooking->booking_code }}</span>
                </div>

                <dl class="mt-5 space-y-3 rounded-2xl bg-paper-50 p-4 text-left ring-1 ring-paper-200">
                    <div class="flex items-center justify-between">
                        <dt class="text-[11px] font-bold uppercase text-ink/45">{{ __('95dcbd0c-4568-4f4b-8e96-a1433f84d3a9') }}</dt>
                        <dd class="font-display text-xl font-semibold text-rose-600">₫{{ number_format($selectedBooking->total_price, 0, ',', '.') }}</dd>
                    </div>
                    <div class="border-t border-dashed border-paper-300"></div>
                    <div>
                        <dt class="text-[11px] font-bold uppercase text-ink/45">{{ __('4a7d91da-c09c-4aa4-b974-6b8a5fff0b6a') }}</dt>
                        <dd class="text-sm font-bold uppercase text-ink">{{ settings()->bank_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-bold uppercase text-ink/45">{{ __('e78919c5-2dee-4049-aa53-239122109a77') }}</dt>
                        <dd class="flex items-center justify-between gap-2">
                            <span class="select-all font-mono text-sm font-bold text-sky-700">{{ settings()->bank_account_number }}</span>
                            <button type="button"
                                @click="navigator.clipboard?.writeText(@js((string) settings()->bank_account_number)).then(() => { copied = true; setTimeout(() => copied = false, 1800) })"
                                class="ck-focus rounded-lg bg-white px-2.5 py-1 text-[11px] font-bold text-ink/70 ring-1 ring-ink/10 transition hover:text-rose-600">
                                <span x-show="!copied"><i class="fa-regular fa-copy mr-1" aria-hidden="true"></i>{{ __('196ba610-1c8c-44ce-85b5-203faac0c3ac') }}</span>
                                <span x-show="copied" style="display: none;" class="text-emerald-600" role="status"><i class="fa-solid fa-check mr-1" aria-hidden="true"></i>{{ __('8625fde8-5980-45ad-a959-6f022162b832') }}</span>
                            </button>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-bold uppercase text-ink/45">{{ __('786fc0f8-1350-4849-9e53-b1df503b1c31') }}</dt>
                        <dd class="font-mono text-sm font-bold text-ink">{{ $selectedBooking->booking_code }}</dd>
                    </div>
                </dl>

                <button type="button" x-ref="done" wire:click="closeModal" class="ck-focus mt-5 w-full rounded-2xl bg-ink py-3.5 text-sm font-bold text-white transition hover:bg-ink-700">
                    {{ __('e2c21ea4-6c9c-4ec1-96c6-8da9a0bd0fd2') }}
                </button>
            </div>
        </div>
    @endif

    {{-- ============ HUỶ ĐƠN ============ --}}
    @if($showCancelModal && $selectedBooking)
        <div class="{{ $dialogShell }}" role="alertdialog" aria-modal="true" aria-labelledby="booking-cancel-title" aria-describedby="booking-cancel-desc"
             x-data x-init="$nextTick(() => $refs.reason.focus())" @keydown.escape.window="$wire.closeModal()">
            <form wire:submit.prevent="processCancel" class="w-full max-w-md overflow-hidden rounded-3xl bg-white shadow-2xl">
                <div class="px-6 pb-4 pt-7 text-center">
                    <span class="ck-postmark mx-auto mb-4 h-20 w-20 border-rose-400 text-rose-500" aria-hidden="true"><i class="fa-solid fa-ban text-2xl"></i></span>
                    <h3 id="booking-cancel-title" class="font-display text-2xl font-semibold text-ink">{{ __('ce1fc352-bbf8-43a2-bf0f-abf9d12f0058') }}</h3>
                    <p id="booking-cancel-desc" class="mt-1 text-sm text-ink/55">{{ __('a4bae893-dfdb-4b44-a5e7-9852a4126b6c') }} <span class="font-mono font-bold text-ink">#{{ $selectedBooking->booking_code }}</span> {{ __('621bd9bd-e2d8-4ed2-9848-a67abbda1518') }}</p>
                </div>
                <div class="px-6 pb-5 text-left">
                    <label for="cancel-reason" class="mb-1 block text-xs font-bold text-ink/60">{{ __('7b6281c9-11f9-41ed-beac-b50361db08f4') }}</label>
                    <textarea id="cancel-reason" x-ref="reason" wire:model="cancelReason" rows="3" maxlength="255"
                        placeholder="{{ __('fb3a27b4-0f7d-41cc-b279-4c82b6c9e269') }}"
                        @error('cancelReason') aria-invalid="true" aria-describedby="cancel-reason-error" @enderror
                        class="ck-ruled w-full resize-none rounded-2xl border-paper-300 px-4 py-2 text-sm leading-[28px] text-ink placeholder:text-ink/40 focus:border-rose-400 focus:ring-4 focus:ring-rose-500/10"></textarea>
                    @error('cancelReason') <p id="cancel-reason-error" class="mt-1 text-xs font-semibold text-rose-600" role="alert">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-2 gap-2 bg-paper-50 p-4">
                    <button type="button" wire:click="closeModal" class="ck-focus rounded-2xl bg-white py-3 text-sm font-bold text-ink ring-1 ring-ink/10 transition hover:bg-paper-100">
                        {{ __('a62fd315-b928-4ed8-829f-a2a462016faf') }}
                    </button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="processCancel"
                        class="ck-focus inline-flex items-center justify-center gap-2 rounded-2xl bg-rose-500 py-3 text-sm font-bold text-white shadow-lg shadow-rose-500/25 transition hover:bg-rose-600 disabled:opacity-70">
                        <i wire:loading wire:target="processCancel" class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                        {{ __('2dfee081-9116-4d4f-8aaa-9b7a06ba4c5d') }}
                    </button>
                </div>
            </form>
        </div>
    @endif

    {{-- ============ CHECK-IN ============ --}}
    @if($showCheckInModal && $selectedBooking)
        <div class="{{ $dialogShell }}" role="alertdialog" aria-modal="true" aria-labelledby="booking-checkin-title" aria-describedby="booking-checkin-desc"
             x-data x-init="$nextTick(() => $refs.confirm.focus())" @keydown.escape.window="$wire.closeModal()">
            <div class="w-full max-w-sm overflow-hidden rounded-3xl bg-white shadow-2xl" @click.outside="$wire.closeModal()">
                <div class="px-6 pb-5 pt-7 text-center">
                    <span class="ck-postmark mx-auto mb-4 h-20 w-20 border-sky-400 text-sky-600" aria-hidden="true"><i class="fa-solid fa-key text-2xl"></i></span>
                    <h3 id="booking-checkin-title" class="font-display text-2xl font-semibold text-ink">{{ __('0a067b7a-dc0d-48c9-9214-559bb9c7ff27') }}</h3>
                    <p id="booking-checkin-desc" class="mt-1 text-sm text-ink/55">{{ __('edaa3adc-564f-46c5-8e0c-8e277772d0b0') }} <span class="font-mono font-bold text-ink">#{{ $selectedBooking->booking_code }}</span> {{ __('e808fda4-8fb5-48a7-898a-b0875a2fa346') }}</p>
                </div>
                <div class="grid grid-cols-2 gap-2 bg-paper-50 p-4">
                    <button type="button" wire:click="closeModal" class="ck-focus rounded-2xl bg-white py-3 text-sm font-bold text-ink ring-1 ring-ink/10 transition hover:bg-paper-100">
                        {{ __('cc7a46a5-a5b0-454c-9fc2-b6daeaa964db') }}
                    </button>
                    <button type="button" x-ref="confirm" wire:click="checkInBooking('{{ $selectedBooking->id }}')" wire:loading.attr="disabled" wire:target="checkInBooking"
                        class="ck-focus inline-flex items-center justify-center gap-2 rounded-2xl bg-sky-600 py-3 text-sm font-bold text-white shadow-lg shadow-sky-600/25 transition hover:bg-sky-700 disabled:opacity-70">
                        <i wire:loading wire:target="checkInBooking" class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                        {{ __('4ee10299-2d31-46cc-82cd-1d3f1a4b4fae') }}
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
