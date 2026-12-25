<?php

use Livewire\Component;
use App\Models\Hotel;

new class extends Component
{
    public Hotel $item;

    public function mount(Hotel $item)
    {
        $this->item = $item;
    }
};
?>

@php
    $hotelImages = $item->images->take(3);
    $hotelImageCount = $hotelImages->count();
@endphp

<article class="drop-shadow-[0_18px_30px_rgba(20,33,61,0.16)]">
    <div class="ck-ticket md:[-webkit-mask:none] md:[mask:none] grid grid-cols-1 md:grid-cols-12 overflow-hidden rounded-[1.75rem] bg-white" style="--ck-notch: 250px">

        {{-- Ảnh khách sạn --}}
        <div class="relative md:col-span-7">
            @if($hotelImageCount > 0)
            <div x-data="{
                    openHotelModal: false,
                    currentHotelImg: '',
                    showHotelImage(path) {
                        this.currentHotelImg = path;
                        this.openHotelModal = true;
                    }
                }" class="relative h-full">

                <div class="grid h-[250px] md:h-full md:min-h-[320px] gap-0.5 {{ $hotelImageCount === 1 ? 'grid-cols-1' : 'grid-cols-2' }} {{ $hotelImageCount === 3 ? 'grid-rows-2' : '' }}">
                    @foreach($hotelImages as $index => $img)
                        @php $imgUrl = asset('storage/' . $img->image); @endphp
                        <button type="button"
                            class="relative overflow-hidden group focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-amber-400
                            {{ $hotelImageCount === 3 && $index === 0 ? 'row-span-2' : '' }}"
                            @click="showHotelImage('{{ $imgUrl }}')"
                            aria-label="{{ $item->name }} — {{ $index + 1 }}/{{ $item->images->count() }}">
                            <x-common.responsive-image :path="$img->image" sizes="(min-width: 768px) 30vw, 50vw" class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105" />
                            @if($index === $hotelImageCount - 1 && $item->images->count() > $hotelImageCount)
                                <span class="absolute inset-0 flex items-center justify-center bg-ink/60 text-lg font-bold text-white backdrop-blur-sm">
                                    +{{ $item->images->count() - $hotelImageCount }} Ảnh
                                </span>
                            @endif
                        </button>
                    @endforeach
                </div>

                <template x-teleport="body">
                    <div x-show="openHotelModal"
                        x-transition:enter="transition ease-out duration-300"
                        x-transition:enter-start="opacity-0"
                        x-transition:enter-end="opacity-100"
                        x-transition:leave="transition ease-in duration-200"
                        x-transition:leave-start="opacity-100"
                        x-transition:leave-end="opacity-0"
                        class="fixed inset-0 z-[1000] flex items-center justify-center bg-black/95 p-4"
                        role="dialog" aria-modal="true" aria-label="{{ $item->name }}"
                        @keydown.escape.window="openHotelModal = false"
                        style="display: none;">

                        <button type="button" @click="openHotelModal = false" aria-label="Đóng" class="absolute top-6 right-6 text-white/70 hover:text-white text-3xl z-[1002] transition-transform hover:rotate-90">✕</button>

                        <div class="relative max-w-5xl w-full h-full flex items-center justify-center" @click.away="openHotelModal = false">
                            <img :src="currentHotelImg" alt="{{ $item->name }}" class="max-w-full max-h-full object-contain shadow-2xl rounded-sm">
                        </div>
                    </div>
                </template>
            </div>
            @else
                <div class="flex h-[200px] md:h-full items-center justify-center bg-amber-50 text-5xl" aria-hidden="true">🏨</div>
            @endif

            <span class="pointer-events-none absolute left-3 top-3 inline-flex items-center gap-1.5 rounded-full bg-white/95 px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-amber-700 shadow-sm">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                {{ __('b3a3b642-4262-4e03-907c-3cde7e6e92d2') }}
            </span>
        </div>

        {{-- Phần cuống vé --}}
        <div class="relative flex flex-col p-5 md:col-span-5 md:p-6 md:border-l-2 md:border-dashed md:border-paper-300">
            <p class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-[0.2em] text-amber-600">
                <i class="fa-solid fa-bed" aria-hidden="true"></i> {{ __('e1878c82-6869-4582-aac2-e1c96cc9a1a5') }}
            </p>

            <div class="mt-2 flex items-start justify-between gap-3">
                <h3 class="font-display text-2xl font-semibold leading-tight text-ink">
                    <a href="{{ route('hotel.detail', ['slug' => $item->slug]) }}" class="hover:text-amber-700 focus:outline-none focus-visible:underline">{{ $item->name }}</a>
                </h3>
            </div>

            <div class="mt-1 flex text-sm text-amber-500" aria-label="{{ $item->star_rating }}/5">
                @for($i = 1; $i <= 5; $i++)
                    <span aria-hidden="true">{{ $i <= $item->star_rating ? '★' : '☆' }}</span>
                @endfor
            </div>

            <div class="mt-3 space-y-1 text-xs text-ink/60">
                <p class="flex items-start gap-1.5">
                    <i class="fa-solid fa-location-dot mt-0.5 text-rose-400" aria-hidden="true"></i>
                    <span>{{ $item->address }}{{ $item->province ? ', ' . $item->province->name : '' }}</span>
                </p>
                @if($item->average_rating > 0)
                    <p class="font-semibold text-amber-700">
                        ✨ {{ $item->average_rating }}/5 ({{ $item->reviews->count() }} {{ __('37c8d25b-a45e-419d-8c36-a47e0d5122c5') }})
                    </p>
                @endif
            </div>

            @if($item->description)
                <p class="mt-3 text-sm leading-relaxed text-ink/60 line-clamp-2">{{ $item->description }}</p>
            @endif

            @if($item->amenities->count() > 0)
                <ul class="mt-3 flex flex-wrap gap-1.5">
                    @foreach($item->amenities->take(4) as $amenity)
                        <li class="rounded-full bg-paper-100 px-2.5 py-0.5 text-[10px] font-semibold text-ink/60">{{ $amenity->name }}</li>
                    @endforeach
                </ul>
            @endif

            <div class="mt-auto flex flex-wrap items-end justify-between gap-3 pt-5">
                <div class="text-[11px] text-ink/50">
                    {{ __('7ef4ed1c-ddd5-4a5d-b24a-5fed5260310c') }}
                    <span class="block text-sm font-bold text-rose-500">{{ __('601f45e9-ca87-4f82-bdca-eb45f13199a9') }}</span>
                </div>
                <a href="{{ route('hotel.detail', ['slug' => $item->slug]) }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-ink px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-white shadow-md transition hover:bg-ink-700 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400 focus-visible:ring-offset-2">
                    {{ __('0f3dc1e5-9efc-486a-92e2-0712bd006b9f') }} <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    </div>
</article>
