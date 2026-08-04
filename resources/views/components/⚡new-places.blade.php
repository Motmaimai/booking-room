<?php

use Livewire\Component;
use App\Models\Place;
use App\Models\Hotel;
use App\Models\Province;
use App\Models\PlaceComment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

new class extends Component {
    public $perPage = 5;
    public $hasMorePages = true;

    public $selectedProvince = null;

    protected $listeners = ['load-more' => 'loadMore'];

    public function mount()
    {
        $this->checkHasMore();
    }

    public function selectProvince($provinceId)
    {
        $this->selectedProvince = $this->selectedProvince === $provinceId ? null : $provinceId;
        $this->perPage = 5;
        $this->checkHasMore();
    }

    public function loadMore()
    {
        if (!$this->hasMorePages) return;

        $this->perPage += 5;
        $this->checkHasMore();
    }

    private function checkHasMore()
    {
        $query = Place::query()->where('is_published', true);
        if ($this->selectedProvince) {
            $query->where('province_id', $this->selectedProvince);
        }

        $total = $query->count();
        $this->hasMorePages = $this->perPage < $total;
    }


    public function with(): array
    {
        if (!session()->has('homepage_random_seed')) {
            session()->put('homepage_random_seed', rand(1, 99999));
        }
        $seed = session()->get('homepage_random_seed');

        $placesQuery = Place::with(['user', 'primaryImage', 'images', 'comments.user', 'province.translations'])
            ->where('is_published', true);

        $hotelsQuery = Hotel::with(['images', 'reviews'])
            ->where('is_active', true);

        if ($this->selectedProvince) {
            $placesQuery->where('province_id', $this->selectedProvince)->inRandomOrder($seed);
            $hotelsQuery->where('province_id', $this->selectedProvince)->inRandomOrder($seed);
        }

        $places = $placesQuery->take($this->perPage)->get();

        $neededHotelsCount = ceil($places->count() / 4);
        $hotels = $hotelsQuery->take($neededHotelsCount)->get();

        $feedItems = collect();
        $placeIndex = 0;
        $hotelIndex = 0;

        while ($placeIndex < $places->count()) {
            for ($i = 0; $i < 4 && $placeIndex < $places->count(); $i++) {
                $feedItems->push($places[$placeIndex]);
                $placeIndex++;
            }
            if ($hotelIndex < $hotels->count()) {
                $feedItems->push($hotels[$hotelIndex]);
                $hotelIndex++;
            }
        }

        $provinces = Province::with('translations')->get()->mapWithKeys(function ($province) {
            return [$province->id => $province->name];
        })->toArray();

        return [
            'feedItems' => $feedItems,
            'provinces' => $provinces
        ];
    }

    public function getCityFromCoordinates($lat, $lng)
    {
        try {
            $response = Http::get("https://nominatim.openstreetmap.org/reverse", [
                'lat' => $lat,
                'lon' => $lng,
                'format' => 'json',
                'accept-language' => 'vi'
            ]);

            $data = $response->json();

            if (isset($data['address'])) {
                $rawProvinceName = $data['address']['state'] ?? $data['address']['city'] ?? $data['address']['province'] ?? '';

                $provinces = Province::with('translations')->get();

                foreach ($provinces as $province) {
                    $provinceLabel = $province->name;
                    if (mb_stripos(mb_strtolower($rawProvinceName), mb_strtolower(str_replace(['Tỉnh ', 'Thành phố '], '', $provinceLabel))) !== false) {
                        $this->selectedProvince = $province->id;
                        $this->checkHasMore();
                        break;
                    }
                }
            }
        } catch (\Exception $e) {
            report($e);
        }
    }

}; ?>

<div class="max-w-7xl mx-auto font-sans text-slate-100 min-h-screen">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">

        <div class="lg:col-span-2 space-y-6 order-2 lg:order-1">
            <h2 class="text-2xl font-black uppercase tracking-wider text-rose-500 mb-6 flex items-center gap-2">
                <span>📰</span> {{ __('609adc3e-30e3-461f-bda7-f87acfe6d1d0') }}
            </h2>

            @forelse($feedItems as $item)
                @if($item instanceof \App\Models\Place)
                    <livewire:common.place-card :item="$item" :key="$item->id" />
                @elseif($item instanceof \App\Models\Hotel)
                    <livewire:common.hotel-card :item="$item" :key="$item->id" />
                @endif
            @empty
                <div class="text-center py-12 bg-slate-900/40 rounded-2xl border border-white/[0.06]">
                    <span class="text-4xl">🏝️</span>
                    <p class="mt-2 text-white/80 ">{{ __('0153275f-e562-463a-bf4e-98a320e08610') }}</p>
                </div>
            @endforelse

            @if($hasMorePages)
                <div x-data="{
                    init() {
                        let observer = new IntersectionObserver((entries) => {
                            if (entries[0].isIntersecting) {
                                @this.call('loadMore')
                            }
                        }, { threshold: 0.5 });
                        observer.observe($el);
                    }
                }" class="flex justify-center py-6">
                    <div class="animate-spin rounded-full h-6 w-6 border-2 border-rose-500 border-t-transparent"></div>
                </div>
            @else
                @if(count($feedItems) > 0)
                    <div class="text-center text-xs text-slate-500 font-bold py-6 uppercase tracking-wider">
                        ✨ {{ __('010a395c-0335-4ea1-8435-30ffbb14714e') }} ✨
                    </div>
                @endif
            @endif
        </div>

        <div class="space-y-4 order-1 lg:order-2 lg:sticky lg:top-6">
            <div x-data="{
                    searchQuery: '',
                    provinces: @js($provinces),
                    match(name) {
                        if (!this.searchQuery) return true;
                        return name.toLowerCase().normalize('NFC').includes(this.searchQuery.toLowerCase().normalize('NFC'));
                    }
                }"
                class="bg-white/[0.03] border border-white/[0.08] rounded-3xl p-5 backdrop-blur-2xl shadow-2xl shadow-rose-950/20 relative overflow-hidden">

                <h3 class="text-sm font-black uppercase tracking-widest text-slate-800 border-b border-slate-100 pb-3 mb-4 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="flex items-center justify-center w-6 h-6 rounded-lg bg-rose-50 text-xs shadow-sm shadow-rose-500/5">🗺️</span>
                        <span class="tracking-wide">{{ __('9f406c1e-9d22-4bd0-ab7e-391625e5518e') }}</span>
                    </div>

                    @if($selectedProvince && isset($provinces[$selectedProvince]))
                        <span class="text-xs font-bold text-rose-500 bg-rose-50 px-2.5 py-1 rounded-lg border border-rose-100 animate-pulse">
                            📍 {{ $provinces[$selectedProvince] }}
                        </span>
                    @endif
                </h3>

               <div class="relative mb-4 group">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-sm text-rose-400/60 group-focus-within:text-rose-500 transition-colors">🔍</span>

                    <input type="text"
                        x-model="searchQuery"
                        placeholder="{{ __('771e9ec1-3361-468f-a0a8-194de88761e3') }}"
                        class="w-full bg-slate-50/80 border border-slate-200 focus:border-rose-400 focus:ring-4 focus:ring-rose-500/10 text-slate-700 placeholder-slate-400 rounded-xl pl-10 pr-9 py-2.5 text-xs outline-none transition-all shadow-sm group-hover:bg-white">

                    <button x-show="searchQuery"
                        @click="searchQuery = ''"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-500 hover:bg-rose-50 transition-all rounded-lg w-6 h-6 flex items-center justify-center"
                        style="display: none;">
                        <span class="text-[10px] font-bold">✕</span>
                    </button>
                </div>

                <button wire:click="selectProvince(null)"
                        class="w-full text-left px-3 py-2.5 rounded-xl text-xs font-bold transition-all mb-2 flex items-center justify-between group flex-shrink-0
                        {{ is_null($selectedProvince)
                            ? 'bg-gradient-to-r from-rose-500 to-pink-600 text-white shadow-md shadow-rose-500/20'
                            : 'text-slate-300 hover:bg-slate-800/40 hover:text-white' }}">
                    <span class="flex items-center gap-2 whitespace-nowrap">
                        <span class="text-sm">🌏</span> {{ __('9384fdf4-5ae4-4455-85b0-e02b4f9c3ad6') }}
                    </span>
                    @if(is_null($selectedProvince))
                        <span class="text-[10px] bg-white/20 px-1.5 py-0.5 rounded-md">✓</span>
                    @endif
                </button>

                <div class="flex flex-row overflow-x-auto lg:flex-col gap-1.5 lg:max-h-[380px] lg:overflow-y-auto pb-2 lg:pb-0 pr-1 custom-scrollbar snap-x no-scrollbar">
                    @foreach($provinces as $id => $name)
                        <button wire:click="selectProvince('{{ $id }}')"
                                x-show="match('{{ $name }}')"
                                x-transition:enter="transition ease-out duration-100"
                                x-transition:enter-start="opacity-0 scale-95"
                                x-transition:enter-end="opacity-100 scale-100"
                                class="flex-shrink-0 snap-start text-left px-3 py-2 rounded-xl text-xs font-medium transition-all flex items-center justify-between border group whitespace-nowrap
                                {{ $selectedProvince === $id
                                    ? 'bg-rose-500/10 border-rose-500/30 text-rose-400 font-bold'
                                    : 'border-slate-800/60 lg:border-transparent text-slate-400 bg-slate-950/20 lg:bg-transparent hover:bg-slate-800/30 hover:text-slate-200' }}">

                            <span class="truncate flex items-center gap-2">
                                <span class="opacity-60 group-hover:opacity-100 transition-opacity {{ $selectedProvince === $id ? 'opacity-100' : '' }}">📍</span>
                                <span class="tracking-wide">{{ $name }}</span>
                            </span>

                            @if($selectedProvince === $id)
                                <span class="text-[9px] bg-rose-500 text-white font-extrabold rounded-md px-1.5 py-0.5 shadow-sm uppercase tracking-wider ml-2 hidden lg:inline-block">Đang chọn</span>
                            @endif
                        </button>
                    @endforeach

                    <div x-show="Object.values(provinces).filter(name => match(name)).length === 0"
                        class="text-center py-4 lg:py-8 text-xs text-slate-500 font-semibold whitespace-nowrap px-4 w-full"
                        style="display: none;">
                        🚫 {{ __('38dae0d8-1279-4311-9264-49862aaba19a') }}
                    </div>
                </div>

                <div class="mt-8 pt-6 border-t border-white/[0.06]">
                    <div class="relative overflow-hidden bg-gradient-to-br from-rose-500/[0.15] via-pink-500/[0.05] to-transparent p-5 rounded-2xl border border-rose-500/30 shadow-xl shadow-rose-950/20 group">

                        <div class="absolute -bottom-6 -left-6 w-20 h-20 bg-rose-500/20 rounded-full blur-2xl group-hover:bg-rose-500/30 transition-all duration-500"></div>
                        <div class="absolute top-2 right-2 flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-rose-500"></span>
                        </div>

                        <div class="flex items-start gap-3 mb-3">
                            <div class="p-2.5 bg-gradient-to-br from-rose-500 to-pink-600 rounded-xl text-lg text-white shadow-md shadow-rose-500/20 transform group-hover:rotate-6 transition-transform">
                                📸
                            </div>
                            <div class="flex-1">
                                <h4 class="text-xs font-black uppercase tracking-wider text-rose-400">
                                    {{ __('fa30488a-2926-4706-8bad-4460f375ff82') }}
                                </h4>
                                <p class="text-[10px] text-slate-500 font-bold mt-0.5">
                                    {{ __('28a216e2-be46-47a8-b99b-9f2a4ad3b852') }}
                                </p>
                            </div>
                        </div>

                        <p class="text-xs text-slate-300 leading-relaxed font-medium mb-4">
                            {{ __('c94c14e8-c29e-46b9-9e53-fc631592b4e9') }} 🚀
                        </p>

                        <a href="{{ route('user.dashboard') }}"
                        class="block w-full text-center py-3 bg-gradient-to-r from-rose-500 to-pink-600 text-white text-xs font-black uppercase tracking-wider rounded-xl transition-all duration-300 transform active:scale-98 hover:brightness-110 shadow-lg shadow-rose-500/20 hover:shadow-rose-500/40 border border-white/10">
                            {{ __('d88e9ff7-a662-41bd-bda7-7faa6051eb7b') }} 🌟
                        </a>

                    </div>
                </div>

            </div>
        </div>

    </div>

    <style>
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }

        .custom-scrollbar::-webkit-scrollbar {
            width: 5px;
            height: 5px;
        }
        .custom-scrollbar::-webkit-scrollbar-track {
            background: rgba(15, 23, 42, 0.3);
            border-radius: 10px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: rgba(244, 63, 94, 0.2);
            border-radius: 10px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background: rgba(244, 63, 94, 0.4);
        }
    </style>
    @push('scripts')
    <script>
        document.addEventListener('livewire:navigated', () => {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition((position) => {
                    @this.call('getCityFromCoordinates', position.coords.latitude, position.coords.longitude);
                });
            }
        });
    </script>
    @endpush
</div>
