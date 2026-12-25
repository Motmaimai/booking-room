<?php

use Livewire\Component;
use App\Models\RoomType;

new class extends Component
{
    public RoomType $room;
    public $checkIn;
    public $checkOut;

    public function mount(RoomType $room, $checkIn, $checkOut)
    {
        $this->room = $room;
        $this->checkIn = $checkIn;
        $this->checkOut = $checkOut;
    }

    public function openRoomSlider()
    {
        $this->dispatch('open-room-slider', roomTypeId: $this->room->id);
    }

    public function notifyRestricted()
    {
        $this->dispatch('notify', [
            'message' => __('98b3eeeb-d62e-4923-bacd-23cac7bd39f3'),
            'type' => 'error'
        ]);
    }
};
?>

@php
    $roomImg = $room->images->where('is_primary', true)->first() ?? $room->images->first();
    $photoCount = $room->images->count();
    $user = auth()->user();
    $canBook = $user && $user->hasRole('user');
    $fewLeft = $room->available_count < 3;
@endphp

<article class="group drop-shadow-[0_16px_26px_rgba(20,33,61,0.12)]">
    <div class="ck-ticket flex flex-col rounded-[1.75rem] bg-white" style="--ck-notch: calc(100% - 4.75rem)">
        <div class="flex flex-col md:flex-row">
            <button type="button" wire:click="openRoomSlider" @disabled($photoCount === 0)
                class="ck-focus relative m-2.5 aspect-[4/3] shrink-0 overflow-hidden rounded-[1.25rem] bg-paper-100 enabled:cursor-zoom-in md:mr-0 md:aspect-auto md:w-2/5 md:min-h-[15rem]"
                aria-label="{{ __('6001170d-1b14-47aa-baa3-86b20a59649d') }}: {{ $room->name }} ({{ $photoCount }})">
                @if($roomImg)
                    <x-common.responsive-image :path="$roomImg->image" sizes="(min-width: 1024px) 27vw, (min-width: 768px) 40vw, 100vw" alt="{{ $room->name }}"
                        class="absolute inset-0 h-full w-full object-cover transition-transform duration-700 group-hover:scale-105" onerror="this.remove()" />
                @else
                    <span class="absolute inset-0 flex items-center justify-center text-4xl text-ink/15" aria-hidden="true"><i class="fa-solid fa-bed"></i></span>
                @endif
                <span class="absolute left-3 top-3 inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-bold shadow-sm {{ $fewLeft ? 'bg-rose-500 text-white' : 'bg-white/95 text-emerald-700' }}">
                    <i class="fa-solid fa-door-open text-[10px]" aria-hidden="true"></i>
                    {{ __('a8c58b05-7dd7-40d5-9a80-ba9258dc9dd8') }} {{ $room->available_count }} {{ __('25cb0fe5-e045-4bbf-aea6-2209fa423950') }}
                </span>
                @if($photoCount > 0)
                    <span class="absolute bottom-3 left-3 inline-flex items-center gap-1.5 rounded-full bg-ink/70 px-2.5 py-1 text-[11px] font-bold text-white backdrop-blur">
                        <i class="fa-solid fa-images text-[10px]" aria-hidden="true"></i> {{ $photoCount }}
                    </span>
                @endif
            </button>

            <div class="flex min-w-0 flex-1 flex-col px-5 pb-5 pt-3 md:px-6 md:pt-5">
                <p class="flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-[0.2em] text-rose-500">
                    <i class="fa-solid fa-key" aria-hidden="true"></i> {{ __('956b954b-136d-4eec-89de-de8bd911f093') }}
                </p>
                <h3 class="mt-1 font-display text-xl font-semibold leading-snug text-ink md:text-2xl">{{ $room->name }}</h3>

                <ul class="mt-3 flex flex-wrap gap-x-4 gap-y-1.5 text-xs text-ink/70">
                    <li class="flex items-center gap-1.5"><i class="fa-solid fa-user-group text-rose-400" aria-hidden="true"></i> {{ $room->max_adults }} {{ __('425c98a9-79f0-4814-b8af-808a9ec51a17') }}</li>
                    <li class="flex items-center gap-1.5"><i class="fa-solid fa-bed text-rose-400" aria-hidden="true"></i> {{ $room->beds }} {{ __('fb0a3ca2-6691-42a4-bbb1-b31ff06acc88') }}</li>
                    <li class="flex items-center gap-1.5"><i class="fa-solid fa-bath text-rose-400" aria-hidden="true"></i> {{ $room->bathrooms }} {{ __('23001977-6810-43aa-beca-1de7a2790041') }}</li>
                    @if($room->room_size)
                        <li class="flex items-center gap-1.5"><i class="fa-solid fa-maximize text-rose-400" aria-hidden="true"></i> {{ $room->room_size }} m²</li>
                    @endif
                </ul>

                {{-- Lịch giá trong tuần --}}
                <div class="mt-4">
                    <p class="mb-1.5 text-[10px] font-bold uppercase tracking-[0.18em] text-ink/40">{{ __('a3e16580-4ae2-4320-8241-5b4213cdae05') }}</p>
                    <ol class="grid grid-cols-7 gap-1">
                        @foreach(['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'] as $dIndex => $dayLabel)
                            @php
                                $price = $room->prices->firstWhere('day_of_week', $dIndex);
                                $isWeekend = ($dIndex === 0 || $dIndex === 6);
                            @endphp
                            <li class="rounded-lg px-0.5 py-1 text-center text-[10px] leading-tight ring-1 {{ $isWeekend ? 'bg-rose-50 ring-rose-200' : 'bg-paper-50 ring-paper-300' }}">
                                <span class="block font-bold {{ $isWeekend ? 'text-rose-600' : 'text-ink/40' }}">{{ $dayLabel }}</span>
                                <span class="block font-semibold tabular-nums {{ $isWeekend ? 'text-rose-700' : 'text-ink/70' }}">{{ $price ? number_format($price->price/1000, 0) : number_format($room->base_price/1000, 0) }}k</span>
                            </li>
                        @endforeach
                    </ol>
                </div>

                @if($room->amenities->isNotEmpty())
                    <ul class="mt-4 flex flex-wrap gap-1.5" aria-label="{{ __('3e2126d2-f85b-46d7-997b-41333c51bb6c') }}">
                        @foreach($room->amenities->take(6) as $amenity)
                            <li class="inline-flex items-center gap-1.5 rounded-full bg-paper-100 px-2.5 py-1 text-[11px] font-semibold text-ink/70 ring-1 ring-paper-300">
                                <i class="{{ $amenity->icon }} text-[10px] text-rose-400" aria-hidden="true"></i> {{ $amenity->name }}
                            </li>
                        @endforeach
                        @if($room->amenities->count() > 6)
                            <li class="px-1.5 py-1 text-[11px] font-bold text-ink/40">+{{ $room->amenities->count() - 6 }}</li>
                        @endif
                    </ul>
                @endif

                @if($room->description)
                    <p class="mt-3 line-clamp-2 font-hand text-lg leading-snug text-ink/60">“{{ $room->description }}”</p>
                @endif
            </div>
        </div>

        <div class="ck-perforation mx-5" aria-hidden="true"></div>

        <div class="flex h-[4.75rem] items-center justify-between gap-3 px-5 md:px-6">
            <div class="min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-ink/40">{{ __('1eccad5f-65a6-4c33-8a87-d4bb04dfef08') }}</p>
                <p class="whitespace-nowrap font-display text-lg font-semibold text-ink sm:text-xl">₫{{ number_format($room->base_price, 0, ',', '.') }}<span class="ml-1 font-sans text-[11px] font-medium text-ink/40">/ {{ __('90e3462a-ede9-441e-a08b-e3987e0e56f6') }}</span></p>
            </div>

            @if($canBook)
                <a href="{{ route('hotel.booking', ['id' => $room->id, 'checkin' => $checkIn, 'checkout' => $checkOut]) }}"
                    class="ck-focus inline-flex shrink-0 items-center gap-1.5 rounded-full bg-rose-500 px-5 py-3 text-xs font-bold text-white shadow-lg shadow-rose-500/25 transition hover:bg-rose-600">
                    {{ __('dbd62bc8-5702-46b0-9d24-95fa21629b54') }}
                    <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                </a>
            @elseif($user && $user->hasRole('hotel_owner'))
                <button type="button" wire:click="notifyRestricted" aria-disabled="true"
                    class="inline-flex shrink-0 cursor-not-allowed items-center rounded-full bg-paper-100 px-4 py-3 text-xs font-bold text-ink/40">
                    {{ __('e0448367-571d-42f4-9076-b736a9d07b58') }}
                </button>
            @else
                <a href="{{ route('login') }}"
                    class="ck-focus inline-flex shrink-0 items-center gap-1.5 rounded-full bg-ink px-4 py-3 text-xs font-bold text-white transition hover:bg-rose-500">
                    <i class="fa-solid fa-right-to-bracket text-[10px]" aria-hidden="true"></i>
                    {{ __('7e9e66ab-ed16-4abf-9aa5-126b2146ac52') }}
                </a>
            @endif
        </div>
    </div>
</article>
