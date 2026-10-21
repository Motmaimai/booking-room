<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\Auth;
use App\Models\Place;
use App\Models\Province;
use Illuminate\Support\Facades\DB;
use App\Traits\HasTravelRank;

new class extends Component {
    use HasTravelRank;

    public $totalProvinces = 63;
    public $visitedCount = 0;
    public $progressPercentage = 0;
    public $visitedProvinces = [];
    public $rankTitle = "";

    public $totalPlacesCount = 0;
    public $userLevel = 1;
    public $levelTitle = 'Sơ Cấp';

    public $categoryStats = [];

    public function mount()
    {
        $this->rankTitle = __('d6acefed-2a8c-4d5d-8d53-9383c85afecf') . ' 📍';
        $this->totalProvinces = Province::count();
        $this->calculateProgress();
    }

    public function calculateProgress()
    {
        if (!Auth::check()) {
            return;
        }

        $user = Auth::user();

        $userPlaces = Place::with(['province.translations', 'category.translations'])
            ->where('user_id', $user->id)
            ->where('is_published', true)
            ->get();

        $this->visitedProvinces = $userPlaces
            ->filter(fn($place) => $place->province !== null)
            ->map(fn($place) => $place->province->name)
            ->unique()
            ->values()
            ->toArray();

        $this->visitedCount = count($this->visitedProvinces);

        if ($this->totalProvinces > 0) {
            $this->progressPercentage = round(($this->visitedCount / $this->totalProvinces) * 100, 1);
        }

        $this->totalPlacesCount = $userPlaces->count();

        $this->categoryStats = $userPlaces
            ->filter(fn($place) => $place->category !== null)
            ->groupBy(fn($place) => $place->category->name)
            ->map(fn($group) => $group->count())
            ->toArray();

        $this->determineRank();
        $this->determineLevel();
    }

    private function determineRank()
    {
        $this->rankTitle = $this->getRankTitle($this->progressPercentage);
    }

    private function determineLevel()
    {
        $data = $this->getLevelData($this->totalPlacesCount);
        $this->userLevel = $data['level'];
        $this->levelTitle = $data['title'];
    }

    public function with(): array
    {
        $userId = Auth::id();

        $provincesData = Place::with('province.translations')
            ->where('user_id', $userId)
            ->where('is_published', true)
            ->get()
            ->pluck('province')
            ->filter()
            ->unique('id')
            ->mapWithKeys(function ($province) {
                return [$province->id => $province->name];
            })
            ->toArray();

        $categoriesData = Place::with('category.translations')
            ->where('user_id', $userId)
            ->where('is_published', true)
            ->get()
            ->pluck('category')
            ->filter()
            ->unique('id')
            ->mapWithKeys(function ($category) {
                return [
                    $category->id => [
                        'label' => $category->name,
                        'icon' => $category->icon ?? '📍'
                    ]
                ];
            })
            ->toArray();

        return [
            'allProvinces' => $provincesData,
            'checkinTypes' => $categoriesData
        ];
    }
};
?>

@php
    $stampTones = [
        'border-rose-400/80 text-rose-300',
        'border-stamp-gold/80 text-stamp-gold',
        'border-teal-300/70 text-teal-200',
        'border-sky-300/70 text-sky-200',
    ];
    $stampTilts = ['-rotate-12', 'rotate-6', '-rotate-3', 'rotate-12', 'rotate-3', '-rotate-6'];
@endphp

<div class="h-full">
    @auth
        <article class="relative h-full overflow-hidden rounded-3xl bg-ink text-white shadow-[0_25px_50px_-20px_rgba(14,24,48,0.6)]">
            {{-- hoa văn guilloche mờ của trang hộ chiếu --}}
            <div class="pointer-events-none absolute inset-0 opacity-[0.07]" aria-hidden="true"
                 style="background-image: repeating-radial-gradient(circle at 0 100%, #fff 0 1px, transparent 1px 14px);"></div>

            <div class="relative grid grid-cols-1 lg:grid-cols-2">

                {{-- Trang trái: danh tính & tiến độ --}}
                <div class="p-5 md:p-8 space-y-6 lg:border-r lg:border-dashed lg:border-white/15">
                    <div class="flex items-center justify-between gap-3">
                        <p class="min-w-0 truncate text-[10px] font-bold uppercase tracking-[0.3em] text-stamp-gold">
                            <i class="fa-solid fa-passport mr-1" aria-hidden="true"></i> {{ __('57a00acf-7933-4bda-a1f6-df9e49155441') }}
                        </p>
                        <span class="shrink-0 text-[10px] font-mono text-white/40">VNM · {{ strtoupper(substr(str_pad((string) Auth::id(), 6, '0', STR_PAD_LEFT), -6)) }}</span>
                    </div>

                    <div class="flex items-center gap-4">
                        <img src="{{ Auth::user()->avatar_url }}" alt="{{ Auth::user()->name }}"
                             class="h-16 w-16 md:h-20 md:w-20 rounded-2xl object-cover ring-2 ring-stamp-gold/60 shadow-lg">
                        <div class="min-w-0 space-y-1">
                            <h3 class="font-display text-xl md:text-2xl font-semibold truncate">{{ Auth::user()->name }}</h3>
                            <p class="text-xs text-white/60">
                                {{ __('ead36fe7-ff95-4c80-a7a5-2b7bb025d3cc') }}
                                <span class="font-bold text-stamp-gold">{{ $rankTitle }}</span>
                            </p>
                            <p class="text-xs text-white/60">
                                {{ __('3f5c49c3-d8c2-48eb-bd0b-9ab3c09a7b09') }}
                                <span class="font-bold text-emerald-300">{{ $levelTitle }}</span>
                                <span class="font-bold">· Lv.{{ $userLevel }}</span>
                            </p>
                        </div>
                    </div>

                    <div class="flex items-end gap-4">
                        <span class="font-display text-5xl md:text-6xl font-semibold leading-none text-white">
                            {{ $progressPercentage }}<span class="text-2xl text-rose-400">%</span>
                        </span>
                        <span class="pb-1 text-[11px] font-semibold uppercase tracking-wider text-white/50">{{ __('a8f37de3-977d-48d8-8800-486686b83eab') }}</span>
                    </div>

                    <div class="space-y-2">
                        <div class="flex justify-between text-[11px] text-white/60">
                            <span>{{ __('674f0f69-bcb4-4147-a74c-d1638056403e') }}</span>
                            <span class="font-bold text-white/80">{{ $visitedCount }} / {{ $totalProvinces }} {{ __('b341740a-7948-4b84-b1ea-cb753168c555') }}</span>
                        </div>
                        <div class="h-2.5 w-full rounded-full bg-white/10 p-0.5" role="progressbar"
                             aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progressPercentage }}"
                             aria-label="{{ __('a8f37de3-977d-48d8-8800-486686b83eab') }}">
                            <div class="h-full rounded-full bg-gradient-to-r from-rose-500 to-stamp-gold transition-all duration-1000 ease-out"
                                 style="width: {{ $progressPercentage }}%"></div>
                        </div>
                    </div>

                    <dl class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                        <div class="rounded-2xl bg-white/5 px-3 py-2.5">
                            <dt class="text-[10px] font-bold uppercase tracking-wide text-white/50">{{ __('461a480e-429e-4391-832b-dee72e19e63b') }}</dt>
                            <dd class="text-sm font-bold">🗺️ {{ $visitedCount }}/{{ $totalProvinces }}</dd>
                        </div>
                        <div class="rounded-2xl bg-white/5 px-3 py-2.5">
                            <dt class="text-[10px] font-bold uppercase tracking-wide text-white/50">{{ __('cce91598-a9b6-4118-ba60-218690e7c568') }}</dt>
                            <dd class="text-sm font-bold">📸 {{ $totalPlacesCount }} <span class="text-[10px] font-normal text-white/50">{{ __('c4337ee6-77d1-407a-a35e-6c81169c2ddf') }}</span></dd>
                        </div>
                        @foreach(array_slice($checkinTypes, 0, 4, true) as $key => $type)
                            <div class="rounded-2xl bg-white/5 px-3 py-2.5">
                                <dt class="text-[10px] font-bold uppercase tracking-wide text-white/50 truncate">{{ __($type['label']) }}</dt>
                                <dd class="text-sm font-bold">{{ $type['icon'] ?? '📍' }} {{ $categoryStats[$type['label']] ?? 0 }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>

                {{-- Trang phải: các con dấu tỉnh thành --}}
                <div class="p-5 md:p-8 flex flex-col gap-5 bg-white/[0.03]">
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-[10px] font-bold uppercase tracking-[0.3em] text-white/50">Visa · Stamps</p>
                        <span class="rounded-full border border-rose-400/40 px-2.5 py-0.5 text-[11px] font-semibold text-rose-300">
                            {{ $visitedCount }} {{ __('b341740a-7948-4b84-b1ea-cb753168c555') }}
                        </span>
                    </div>

                    @if(count($visitedProvinces) > 0)
                        <ul class="grid grid-cols-3 sm:grid-cols-4 lg:grid-cols-3 xl:grid-cols-4 gap-3 max-h-[300px] overflow-y-auto pr-1 [scrollbar-width:thin]">
                            @foreach($visitedProvinces as $i => $provinceName)
                                <li class="flex justify-center py-1">
                                    <span class="ck-postmark h-[76px] w-[76px] p-1.5 {{ $stampTones[$i % 4] }} {{ $stampTilts[$i % 6] }}" title="{{ $provinceName }}">
                                        <span class="text-[7px] tracking-widest opacity-70">Check-in</span>
                                        <span class="my-0.5 line-clamp-2 text-[10px] leading-tight normal-case">{{ $provinceName }}</span>
                                        <span class="text-[8px]">✓</span>
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <div class="flex flex-1 flex-col items-center justify-center gap-4 py-6 text-center">
                            <div class="flex gap-3" aria-hidden="true">
                                @for($i = 0; $i < 3; $i++)
                                    <span class="ck-postmark h-16 w-16 border-white/20 text-white/20 {{ $stampTilts[$i] }}">
                                        <i class="fa-solid fa-location-dot"></i>
                                    </span>
                                @endfor
                            </div>
                            <p class="max-w-xs text-xs text-white/60">{{ __('1873307e-85a1-4804-9f6e-ffb7917b6120') }}</p>
                        </div>
                    @endif

                    <a href="{{ route('user.places.create') }}"
                       class="mt-auto group/box flex items-center justify-between gap-3 rounded-2xl bg-rose-500 px-4 py-3 font-semibold text-white shadow-lg shadow-rose-500/30 transition hover:bg-rose-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-white">
                        <span class="flex items-center gap-3">
                            <i class="fa-solid fa-stamp text-lg" aria-hidden="true"></i>
                            <span>
                                <span class="block text-sm">{{ __('bc400b52-66da-4c71-8f4f-ab7fb95d5816') }}</span>
                                <span class="block text-[11px] font-normal text-white/80">{{ __('1873307e-85a1-4804-9f6e-ffb7917b6120') }}</span>
                            </span>
                        </span>
                        <i class="fa-solid fa-arrow-right transition-transform group-hover/box:translate-x-1" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
        </article>
    @else
        {{-- Bìa hộ chiếu (chưa đăng nhập) --}}
        <article class="relative h-full overflow-hidden rounded-3xl bg-ink px-6 py-10 md:px-12 md:py-14 text-white shadow-[0_25px_50px_-20px_rgba(14,24,48,0.6)]">
            <div class="pointer-events-none absolute inset-0 opacity-[0.07]" aria-hidden="true"
                 style="background-image: repeating-radial-gradient(circle at 100% 0, #fff 0 1px, transparent 1px 14px);"></div>
            <div class="pointer-events-none absolute -right-4 -bottom-6 hidden sm:flex gap-3 opacity-80" aria-hidden="true">
                <span class="ck-postmark h-24 w-24 border-rose-400/70 text-rose-300 text-[9px]">Hà Giang<span class="text-[7px] mt-1">✓</span></span>
                <span class="ck-postmark h-24 w-24 border-stamp-gold/70 text-stamp-gold text-[9px] rotate-6">Đà Lạt<span class="text-[7px] mt-1">✓</span></span>
            </div>

            <div class="relative max-w-lg space-y-5">
                <div class="flex h-14 w-14 items-center justify-center rounded-full border-2 border-stamp-gold text-stamp-gold">
                    <i class="fa-solid fa-earth-asia text-2xl" aria-hidden="true"></i>
                </div>
                <h3 class="font-display text-2xl md:text-3xl font-semibold leading-tight">{{ __('8247ceb0-9698-4f33-a8f9-b2fc12703725') }}</h3>
                <p class="text-sm leading-relaxed text-white/70">{{ __('881e60b1-8514-497c-9069-9c71d437f312') }}</p>
                <a href="{{ route('login') }}"
                   class="inline-flex items-center gap-2 rounded-xl bg-stamp-gold px-6 py-3 text-sm font-bold text-ink shadow-lg shadow-black/20 transition hover:brightness-110 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-white">
                    <i class="fa-solid fa-passport" aria-hidden="true"></i> {{ __('9d408e1c-f5dd-4041-bbc8-b60007218614') }}
                </a>
            </div>
        </article>
    @endauth
</div>
