<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\Hotel;
use App\Models\RoomType;
use Illuminate\Support\Facades\Storage;

new class extends Component {
    public Hotel $hotel;

    public $roomImages = [];
    public $currentImageIndex = 0;

    public function mount($hotel)
    {
        $this->hotel = $hotel;
    }

    public function openRoomSlider($roomTypeId)
    {
        $roomType = RoomType::with('images')->find($roomTypeId);

        if ($roomType && $roomType->images->count() > 0) {
            $this->roomImages = $roomType->images->sortByDesc('is_primary')
                ->map(fn($img) => Storage::url($img->image))
                ->values()
                ->toArray();

            $this->currentImageIndex = 0;
        }
    }

    public function closeRoomSlider()
    {
        $this->roomImages = [];
        $this->currentImageIndex = 0;
    }

    public function nextImage()
    {
        if (count($this->roomImages) > 0) {
            $this->currentImageIndex = ($this->currentImageIndex + 1) % count($this->roomImages);
        }
    }

    public function prevImage()
    {
        if (count($this->roomImages) > 0) {
            $this->currentImageIndex = ($this->currentImageIndex - 1 + count($this->roomImages)) % count($this->roomImages);
        }
    }

    public function with(): array
    {
        return [
            'roomTypes' => $this->hotel->roomTypes
        ];
    }
}
?>

@php
    $user = auth()->user();
    $isGuestUser = $user && $user->hasRole('user');
    $isOwner = $user && $user->hasRole('hotel_owner');
@endphp

<section aria-labelledby="hd-rooms-title" class="mt-14 md:mt-20">
    <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div class="max-w-2xl space-y-2">
            <span class="ck-eyebrow">{{ __('9fe0ae87-565a-495a-a1a5-55186b3c40fc') }}</span>
            <h2 id="hd-rooms-title" class="ck-heading text-2xl md:text-4xl">{{ __('b26bbfe1-787c-4947-b3ff-ebd401be9968') }}</h2>
            <p class="text-sm leading-relaxed text-ink/60">{{ __('b664bbd1-ff4b-4e7f-857f-998ca1d55b30') }}</p>
        </div>
        @if($roomTypes->isNotEmpty())
            <span class="font-hand text-2xl text-ink/60 -rotate-2">{{ $roomTypes->count() }} {{ __('81f8d5da-b811-467b-b51b-a2ca3c5d39c6') }}</span>
        @endif
    </div>

    @if($roomTypes->isEmpty())
        <div class="flex flex-col items-center gap-3 rounded-[2rem] border-2 border-dashed border-paper-300 bg-white/60 px-6 py-12 text-center">
            <i class="fa-solid fa-door-closed text-3xl text-ink/30" aria-hidden="true"></i>
            <p class="font-display text-lg font-semibold text-ink">{{ __('a3162c8a-65f1-4517-8198-ec5999db0a60') }}</p>
            <p class="text-sm text-ink/60">{{ __('adcf7811-210a-4228-9e94-98940e226e54') }}</p>
        </div>
    @else
        <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3 lg:gap-8">
            @foreach($roomTypes as $room)
                @php
                    $primaryRoomImage = $room->images->where('is_primary', true)->first() ?? $room->images->first();
                    $photoCount = $room->images->count();
                @endphp
                <article wire:key="rt-{{ $room->id }}" class="group drop-shadow-[0_16px_26px_rgba(20,33,61,0.12)]">
                    <div class="ck-ticket flex h-full flex-col rounded-[1.75rem] bg-white" style="--ck-notch: calc(100% - 4.75rem)">

                        <button type="button" wire:click="openRoomSlider('{{ $room->id }}')" @disabled($photoCount === 0)
                            class="ck-focus relative mx-2.5 mt-2.5 block aspect-[4/3] overflow-hidden rounded-[1.25rem] bg-paper-100 enabled:cursor-zoom-in"
                            aria-label="{{ __('44ad5204-5b77-41ed-b008-6cb80a845373') }}: {{ $room->name }} ({{ $photoCount }})">
                            @if($primaryRoomImage)
                                <x-common.responsive-image :path="$primaryRoomImage->image" sizes="(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw" alt="{{ $room->name }}"
                                    class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-105"
                                    onerror="this.remove()" />
                            @else
                                <span class="absolute inset-0 flex items-center justify-center text-4xl text-ink/15" aria-hidden="true"><i class="fa-solid fa-bed"></i></span>
                            @endif

                            @if($room->room_size)
                                <span class="absolute left-3 top-3 inline-flex items-center gap-1 rounded-full bg-white/95 px-2.5 py-1 text-[11px] font-bold text-ink shadow-sm">
                                    <i class="fa-solid fa-maximize text-[9px] text-rose-500" aria-hidden="true"></i> {{ $room->room_size }} m²
                                </span>
                            @endif
                            @if($photoCount > 0)
                                <span class="absolute bottom-3 left-3 inline-flex items-center gap-1.5 rounded-full bg-ink/70 px-2.5 py-1 text-[11px] font-bold text-white backdrop-blur">
                                    <i class="fa-solid fa-images text-[10px]" aria-hidden="true"></i> {{ $photoCount }}
                                </span>
                            @endif
                        </button>

                        <div class="flex flex-1 flex-col px-5 pb-5 pt-4">
                            <p class="flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-[0.2em] text-rose-500">
                                <i class="fa-solid fa-key" aria-hidden="true"></i> {{ __('956b954b-136d-4eec-89de-de8bd911f093') }}
                            </p>
                            <h3 class="mt-1 font-display text-xl font-semibold leading-snug text-ink">{{ $room->name }}</h3>

                            <dl class="mt-3 grid grid-cols-2 gap-x-3 gap-y-2 text-xs text-ink/70">
                                <div class="flex items-center gap-2">
                                    <dt><i class="fa-solid fa-user-group w-4 text-center text-rose-400" aria-hidden="true"></i><span class="sr-only">{{ __('f7ca9095-ba66-47e4-bdba-24889c71bf17') }}</span></dt>
                                    <dd>{{ $room->max_adults }} {{ __('2b1e807f-28bb-4b7f-81fa-ca112da077e0') }}, {{ $room->max_children }} {{ __('7b993554-4275-4fd3-8b09-182156923c03') }}</dd>
                                </div>
                                <div class="flex items-center gap-2">
                                    <dt><i class="fa-solid fa-bed w-4 text-center text-rose-400" aria-hidden="true"></i><span class="sr-only">{{ __('41a17d85-473f-492c-826f-4d76fcebf495') }}</span></dt>
                                    <dd>{{ $room->beds }} {{ __('41a17d85-473f-492c-826f-4d76fcebf495') }} · {{ $room->bedrooms }} {{ __('a9da1cb7-abe9-4702-882c-d5289bc23cfe') }}</dd>
                                </div>
                                <div class="flex items-center gap-2">
                                    <dt><i class="fa-solid fa-bath w-4 text-center text-rose-400" aria-hidden="true"></i><span class="sr-only">{{ __('23001977-6810-43aa-beca-1de7a2790041') }}</span></dt>
                                    <dd>{{ $room->bathrooms }} {{ __('23001977-6810-43aa-beca-1de7a2790041') }}</dd>
                                </div>
                                <div class="flex items-center gap-2">
                                    <dt><i class="fa-solid fa-door-open w-4 text-center text-rose-400" aria-hidden="true"></i><span class="sr-only">{{ __('52c74fbd-0ead-477f-ac06-5d898747ec64') }}</span></dt>
                                    <dd>{{ $room->quantity }} {{ __('27e22035-e628-4613-bac0-57cba8e695ad') }}</dd>
                                </div>
                            </dl>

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

                        <div class="ck-perforation mx-5" aria-hidden="true"></div>

                        <div class="flex h-[4.75rem] items-center justify-between gap-3 px-5">
                            <div class="min-w-0">
                                <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-ink/40">{{ __('1eccad5f-65a6-4c33-8a87-d4bb04dfef08') }}</p>
                                <p class="whitespace-nowrap font-display text-lg font-semibold text-ink sm:text-xl">₫{{ number_format($room->base_price, 0, ',', '.') }}<span class="ml-1 font-sans text-[11px] font-medium text-ink/40">/ {{ __('90e3462a-ede9-441e-a08b-e3987e0e56f6') }}</span></p>
                            </div>

                            @if($isGuestUser)
                                <a href="{{ route('hotel.booking', ['id' => $room->id]) }}"
                                    class="ck-focus inline-flex shrink-0 items-center gap-1.5 rounded-full bg-ink px-3.5 py-2.5 text-xs font-bold text-white transition hover:bg-rose-500">
                                    {{ __('0d5627f7-78ed-466c-8887-1c919e5c0fb0') }}
                                    <i class="fa-solid fa-arrow-right text-[10px] transition-transform group-hover:translate-x-0.5" aria-hidden="true"></i>
                                </a>
                            @elseif($isOwner)
                                <button type="button" disabled
                                    class="inline-flex shrink-0 cursor-not-allowed items-center rounded-full bg-paper-100 px-4 py-2.5 text-xs font-bold text-ink/40">
                                    {{ __('5b9ccee4-6d8e-4806-9b72-d7ad8bc1b063') }}
                                </button>
                            @else
                                <a href="{{ route('login') }}"
                                    class="ck-focus inline-flex shrink-0 items-center gap-1.5 rounded-full bg-ink px-3.5 py-2.5 text-xs font-bold text-white transition hover:bg-rose-500">
                                    <i class="fa-solid fa-right-to-bracket text-[10px]" aria-hidden="true"></i>
                                    {{ __('b9865408-7e60-40c6-b05d-27278f44a76b') }}
                                </a>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    @if(count($roomImages) > 0)
        <x-common.photo-viewer z="z-[110]" :src="$roomImages[$currentImageIndex]" :caption="$hotel->name"
            :index="$currentImageIndex" :total="count($roomImages)"
            close="closeRoomSlider" prev="prevImage" next="nextImage" />
    @endif
</section>
