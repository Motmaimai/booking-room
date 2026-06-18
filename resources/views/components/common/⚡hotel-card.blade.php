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

<div class="border border-amber-500/30 rounded-2xl shadow-xl overflow-hidden backdrop-blur-md relative">

    <!-- Badge thông báo tài trợ/quảng cáo nhỏ gọn chuyên nghiệp -->
    <div class="absolute top-3 right-3 z-10 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider rounded-md bg-amber-500 text-slate-950 shadow-sm flex items-center gap-1 animate-pulse">
        <span>⭐</span> {{ __('b3a3b642-4262-4e03-907c-3cde7e6e92d2') }}
    </div>

    <div class="p-4 flex items-center gap-3">
        <div class="w-10 h-10 rounded-full bg-amber-500/20 border border-amber-500/40 flex items-center justify-center text-lg shadow-inner">
            🏨
        </div>
        <div>
            <div class="flex items-center gap-1.5">
                <h4 class="font-bold text-amber-400 text-sm tracking-wide">{{ __('e1878c82-6869-4582-aac2-e1c96cc9a1a5') }}</h4>
            </div>
            <span class="text-[11px] text-slate-500 font-semibold flex items-center gap-1">
                📍 {{ __('2dd2ece7-11bc-43c3-8b23-62381b7cd6c3') }}
            </span>
        </div>
    </div>

    @php
        $hotelImages = $item->images->take(5);
        $hotelImageCount = $hotelImages->count();
    @endphp

    @if($hotelImageCount > 0)
    <div x-data="{
            openHotelModal: false,
            currentHotelImg: '',
            showHotelImage(path) {
                this.currentHotelImg = path;
                this.openHotelModal = true;
            }
        }" class="relative border-y border-amber-500/20 overflow-hidden">

        <div class="grid gap-0.5 {{ $hotelImageCount === 1 ? 'grid-cols-1' : ($hotelImageCount === 2 ? 'grid-cols-2' : 'grid-cols-2') }} h-[240px] md:h-[350px]">
            @foreach($hotelImages as $index => $img)
                @php $imgUrl = asset('storage/' . $img->image); @endphp
                <div class="relative group cursor-pointer overflow-hidden
                    {{ $hotelImageCount === 3 && $index === 0 ? 'row-span-2' : '' }}
                    {{ $hotelImageCount === 4 && $index === 0 ? 'row-span-2' : '' }}
                    {{ $hotelImageCount >= 5 && $index === 0 ? 'row-span-2' : '' }}
                    {{ $hotelImageCount >= 5 && $index === 1 ? 'row-span-1' : '' }}
                " @click="showHotelImage('{{ $imgUrl }}')">

                    <img src="{{ $imgUrl }}" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105" alt="{{ $item->name }}">

                    @if($index === 4 && $item->images->count() > 5)
                        <div class="absolute inset-0 bg-black/70 flex items-center justify-center backdrop-blur-sm">
                            <span class="text-amber-400 text-xl font-black">+{{ $item->images->count() - 5 }} Ảnh</span>
                        </div>
                    @endif
                    <div class="absolute inset-0 bg-white/5 opacity-0 group-hover:opacity-100 transition-opacity"></div>
                </div>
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
                @keydown.escape.window="openHotelModal = false"
                style="display: none;">

                <button @click="openHotelModal = false" class="absolute top-6 right-6 text-amber-400/70 hover:text-amber-400 text-3xl z-[1002] transition-transform hover:rotate-90">✕</button>

                <div class="relative max-w-5xl w-full h-full flex items-center justify-center" @click.away="openHotelModal = false">
                    <img :src="currentHotelImg" class="max-w-full max-h-full object-contain shadow-2xl rounded-sm border border-amber-500/20">
                </div>
            </div>
        </template>
    </div>
    @endif

    <div class="p-5">
        <div class="flex items-start justify-between gap-4 mb-2">
            <h3 class="text-xl font-extrabold text-amber-400 tracking-wide hover:text-amber-300 transition-colors">
                <a href="{{ route('hotel.detail', ['slug' => $item->slug]) }}">{{ $item->name }}</a>
            </h3>

            <!-- Star Rating -->
            <div class="flex text-amber-400 text-xs gap-0.5 flex-shrink-0 pt-1.5">
                @for($i = 1; $i <= 5; $i++)
                    <span>{{ $i <= $item->star_rating ? '★' : '☆' }}</span>
                @endfor
            </div>
        </div>

        <!-- Địa chỉ & Đánh giá -->
        <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-400 mb-3 font-medium">
            <span class="flex items-center gap-1">📍 {{ $item->address }}, {{ __(config('locations.vne_provinces.' . $item->city, $item->city)) }}</span>
            @if($item->average_rating > 0)
                <span class="text-amber-400 flex items-center gap-0.5">
                    ✨ {{ $item->average_rating }}/5 ({{ $item->reviews->count() }} {{ __('37c8d25b-a45e-419d-8c36-a47e0d5122c5') }})
                </span>
            @endif
        </div>

        <p class="text-slate-500 text-xs leading-relaxed line-clamp-2 mb-4">
            {{ $item->description }}
        </p>

        <!-- Tiện ích nổi bật của khách sạn (Lấy nhanh tối đa 4 cái) -->
        @if($item->amenities->count() > 0)
            <div class="flex flex-wrap gap-1.5 mb-5">
                @foreach($item->amenities->take(4) as $amenity)
                    <span class="px-2 py-0.5 text-[10px] font-semibold rounded bg-slate-800/80 text-slate-400 border border-slate-700/50">
                        {{ $amenity->name }}
                    </span>
                @endforeach
            </div>
        @endif

        <!-- Nút CTA để kích thích click ăn tiền % hoa hồng hoa múp -->
        <div class="flex items-center justify-between pt-3 border-t border-amber-500/10">
            <div class="text-xs text-slate-500">
                {{ __('7ef4ed1c-ddd5-4a5d-b24a-5fed5260310c') }} <span class="text-rose-400 font-extrabold text-sm block md:inline md:ml-1">{{ __('601f45e9-ca87-4f82-bdca-eb45f13199a9') }}</span>
            </div>
            <a href="{{ route('hotel.detail', ['slug' => $item->slug]) }}"
                class="px-5 py-2 bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-600 hover:to-amber-700 text-slate-950 font-black text-xs uppercase tracking-wider rounded-xl shadow-lg shadow-amber-500/10 active:scale-98 transition-all">
                {{ __('0f3dc1e5-9efc-486a-92e2-0712bd006b9f') }} ⚡
            </a>
        </div>
    </div>

</div>
