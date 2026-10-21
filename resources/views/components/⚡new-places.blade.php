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

<section aria-labelledby="home-feed-title" class="max-w-7xl mx-auto font-sans text-ink">
    <div class="mb-6 md:mb-10 flex flex-col gap-2 md:flex-row md:items-end md:justify-between">
        <div class="max-w-2xl space-y-2">
            <span class="ck-eyebrow">03 — {{ __('609adc3e-30e3-461f-bda7-f87acfe6d1d0') }}</span>
            <h2 id="home-feed-title" class="ck-heading text-2xl md:text-4xl">{{ __('a8aac660-07c0-4e3a-a2c7-1ea297dedca2') }}</h2>
            <p class="text-sm text-ink/60 leading-relaxed">{{ __('d63d6b3f-6011-4993-92bb-81a9b2625c58') }}</p>
        </div>
        <a href="{{ route('place.index') }}" class="ck-focus inline-flex w-fit items-center gap-2 rounded-full border border-ink/15 bg-white px-4 py-2 text-xs font-bold text-ink transition hover:border-rose-300 hover:text-rose-600">
            {{ __('3a9d2531-19e1-4282-8f5e-b7e91ad76e12') }} <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">

        {{-- ===== Bộ lọc tỉnh thành dạng thẻ hành lý ===== --}}
        <aside class="lg:col-span-4 xl:col-span-3 space-y-4 lg:sticky lg:top-24">
            <div x-data="{
                    searchQuery: '',
                    provinces: @js($provinces),
                    match(name) {
                        if (!this.searchQuery) return true;
                        return name.toLowerCase().normalize('NFC').includes(this.searchQuery.toLowerCase().normalize('NFC'));
                    }
                }"
                class="relative rounded-3xl bg-white p-4 md:p-5 shadow-[0_18px_40px_-24px_rgba(20,33,61,0.35)] ring-1 ring-ink/5">

                {{-- lỗ xỏ dây của thẻ hành lý --}}
                <span class="absolute right-5 top-5 hidden lg:block h-3 w-3 rounded-full bg-paper ring-2 ring-paper-300" aria-hidden="true"></span>

                <div class="mb-3 flex items-center justify-between gap-2">
                    <h3 class="flex items-center gap-2 text-sm font-bold text-ink">
                        <i class="fa-solid fa-map-location-dot text-rose-500" aria-hidden="true"></i>
                        {{ __('9f406c1e-9d22-4bd0-ab7e-391625e5518e') }}
                    </h3>
                    @if($selectedProvince && isset($provinces[$selectedProvince]))
                        <span class="lg:hidden max-w-[50%] truncate rounded-full bg-rose-50 px-2.5 py-0.5 text-[11px] font-bold text-rose-600">
                            📍 {{ $provinces[$selectedProvince] }}
                        </span>
                    @endif
                </div>
                <p class="mb-3 hidden lg:block text-[11px] text-ink/50">{{ __('97d3d6c9-42cc-4844-b0de-fc34fdd3444e') }}</p>

                <div class="relative mb-3">
                    <label for="province-search" class="sr-only">{{ __('771e9ec1-3361-468f-a0a8-194de88761e3') }}</label>
                    <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-ink/30" aria-hidden="true"></i>
                    <input id="province-search" type="text"
                        x-model="searchQuery"
                        placeholder="{{ __('771e9ec1-3361-468f-a0a8-194de88761e3') }}"
                        class="w-full rounded-xl border-paper-300 bg-paper-50 py-2 pl-9 pr-8 text-sm text-ink placeholder-ink/40 transition focus:border-rose-400 focus:ring-4 focus:ring-rose-500/10">
                    <button type="button" x-show="searchQuery" @click="searchQuery = ''"
                        aria-label="Xoá"
                        class="absolute right-2 top-1/2 flex h-6 w-6 -translate-y-1/2 items-center justify-center rounded-lg text-ink/40 transition hover:bg-rose-50 hover:text-rose-500"
                        style="display: none;">
                        <i class="fa-solid fa-xmark text-xs" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="no-scrollbar -mx-1 flex snap-x gap-2 overflow-x-auto px-1 pb-1 lg:mx-0 lg:max-h-[360px] lg:flex-col lg:gap-1 lg:overflow-x-visible lg:overflow-y-auto lg:px-0 lg:pr-1 custom-scrollbar"
                     role="group" aria-label="{{ __('9f406c1e-9d22-4bd0-ab7e-391625e5518e') }}">
                    <button type="button" wire:click="selectProvince(null)"
                            aria-pressed="{{ is_null($selectedProvince) ? 'true' : 'false' }}"
                            class="ck-focus flex shrink-0 snap-start items-center justify-between gap-2 whitespace-nowrap rounded-full lg:rounded-xl border px-3.5 py-2 text-xs font-bold transition
                            {{ is_null($selectedProvince)
                                ? 'border-ink bg-ink text-white'
                                : 'border-paper-300 bg-paper-50 text-ink/70 hover:border-rose-200 hover:text-rose-600' }}">
                        <span class="flex items-center gap-2"><i class="fa-solid fa-earth-asia" aria-hidden="true"></i> {{ __('9384fdf4-5ae4-4455-85b0-e02b4f9c3ad6') }}</span>
                        @if(is_null($selectedProvince))
                            <i class="fa-solid fa-check hidden lg:inline text-[10px]" aria-hidden="true"></i>
                        @endif
                    </button>

                    @foreach($provinces as $id => $name)
                        <button type="button" wire:click="selectProvince('{{ $id }}')"
                                x-show="match(@js($name))"
                                aria-pressed="{{ $selectedProvince == $id ? 'true' : 'false' }}"
                                class="ck-focus flex shrink-0 snap-start items-center justify-between gap-2 whitespace-nowrap rounded-full lg:rounded-xl border px-3.5 py-2 text-xs transition
                                {{ $selectedProvince == $id
                                    ? 'border-rose-500 bg-rose-500 font-bold text-white shadow-md shadow-rose-500/25'
                                    : 'border-paper-300 lg:border-transparent bg-paper-50 lg:bg-transparent font-medium text-ink/70 hover:bg-rose-50 hover:text-rose-600' }}">
                            <span class="flex items-center gap-2 truncate">
                                <i class="fa-solid fa-location-dot {{ $selectedProvince == $id ? 'text-white' : 'text-rose-400' }}" aria-hidden="true"></i>
                                <span class="truncate">{{ $name }}</span>
                            </span>
                            @if($selectedProvince == $id)
                                <span class="hidden lg:inline rounded bg-white/20 px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wider">{{ __('3327a344-071e-4b25-b8b0-7c8042996f30') }}</span>
                            @endif
                        </button>
                    @endforeach

                    <div x-show="Object.values(provinces).filter(name => match(name)).length === 0"
                        class="w-full whitespace-nowrap px-4 py-4 text-center text-xs font-semibold text-ink/40"
                        style="display: none;">
                        🚫 {{ __('38dae0d8-1279-4311-9264-49862aaba19a') }}
                    </div>
                </div>
            </div>

            {{-- Lời mời gửi bưu thiếp --}}
            <div class="relative hidden lg:block overflow-hidden rounded-3xl bg-rose-500 p-5 text-white shadow-lg shadow-rose-500/25">
                <span class="ck-postmark absolute -right-4 -top-4 h-24 w-24 border-white/40 text-white/60 text-[9px]" aria-hidden="true">
                    CheckinNao<span class="mt-1 text-lg">✈</span>
                </span>
                <p class="font-hand text-2xl leading-none">{{ __('fa30488a-2926-4706-8bad-4460f375ff82') }}</p>
                <p class="mt-1 text-[11px] font-semibold uppercase tracking-wider text-white/70">{{ __('28a216e2-be46-47a8-b99b-9f2a4ad3b852') }}</p>
                <p class="mt-3 text-xs leading-relaxed text-white/90">{{ __('c94c14e8-c29e-46b9-9e53-fc631592b4e9') }}</p>
                <a href="{{ route('user.dashboard') }}"
                   class="mt-4 flex w-full items-center justify-center gap-2 rounded-xl bg-white py-2.5 text-xs font-bold uppercase tracking-wider text-rose-600 transition hover:bg-paper-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-rose-500">
                    <i class="fa-solid fa-camera-retro" aria-hidden="true"></i> {{ __('d88e9ff7-a662-41bd-bda7-7faa6051eb7b') }}
                </a>
            </div>
        </aside>

        {{-- ===== Lưới bưu thiếp ===== --}}
        <div class="lg:col-span-8 xl:col-span-9">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-start" wire:loading.class="opacity-60" wire:target="selectProvince">
                @forelse($feedItems as $item)
                    @if($item instanceof \App\Models\Place)
                        <livewire:common.place-card :item="$item" :key="'place-'.$item->id" />
                    @elseif($item instanceof \App\Models\Hotel)
                        <div class="md:col-span-2">
                            <livewire:common.hotel-card :item="$item" :key="'hotel-'.$item->id" />
                        </div>
                    @endif
                @empty
                    <div class="md:col-span-2 flex flex-col items-center gap-3 rounded-3xl border-2 border-dashed border-paper-300 bg-white/60 px-6 py-14 text-center">
                        <span class="ck-postmark h-20 w-20 border-ink/20 text-ink/30 text-2xl" aria-hidden="true">🏝️</span>
                        <p class="max-w-sm text-sm font-medium text-ink/60">{{ __('0153275f-e562-463a-bf4e-98a320e08610') }}</p>
                        @if($selectedProvince)
                            <button type="button" wire:click="selectProvince(null)" class="ck-focus rounded-full bg-ink px-4 py-2 text-xs font-bold text-white transition hover:bg-ink-700">
                                <i class="fa-solid fa-earth-asia mr-1" aria-hidden="true"></i> {{ __('9384fdf4-5ae4-4455-85b0-e02b4f9c3ad6') }}
                            </button>
                        @endif
                    </div>
                @endforelse
            </div>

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
                }" class="flex items-center justify-center gap-3 py-8 text-xs font-semibold text-ink/50" role="status">
                    <span class="h-5 w-5 animate-spin rounded-full border-2 border-rose-500 border-t-transparent" aria-hidden="true"></span>
                    {{ __('2f28343f-7579-40ab-b986-9b7f4065ffec') }}
                </div>
            @else
                @if(count($feedItems) > 0)
                    <div class="flex items-center gap-4 py-10 text-[11px] font-bold uppercase tracking-[0.2em] text-ink/40">
                        <span class="ck-perforation flex-1" aria-hidden="true"></span>
                        ✈ {{ __('010a395c-0335-4ea1-8435-30ffbb14714e') }}
                        <span class="ck-perforation flex-1" aria-hidden="true"></span>
                    </div>
                @endif
            @endif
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
        @media (min-width: 1024px) {
            .custom-scrollbar::-webkit-scrollbar {
                display: block;
                width: 5px;
            }
            .custom-scrollbar {
                scrollbar-width: thin;
                scrollbar-color: rgba(244, 63, 94, 0.3) transparent;
            }
            .custom-scrollbar::-webkit-scrollbar-thumb {
                background: rgba(244, 63, 94, 0.3);
                border-radius: 10px;
            }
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
</section>
