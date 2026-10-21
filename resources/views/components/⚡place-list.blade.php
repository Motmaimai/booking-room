<?php

use Livewire\Component;
use App\Models\Place;
use App\Models\PlaceLike;
use App\Models\FavoritePlace;
use App\Models\Notification;
use App\Models\Province;
use App\Models\Category;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Livewire\WithPagination;
use Illuminate\Support\Str;

new class extends Component
{
    use WithPagination;

    public $search = '';
    public $searchCityLabel = '';
    public $searchCity = '';
    public $category = null;
    public $province = '';
    public $userCurrentProvince = null;

    public function mount(Request $request)
    {
        if (empty($this->searchCityLabel)) {
            $this->searchCityLabel = __('ae528168-40d4-4695-a29e-5bddd265ec18');
        }
    }

    public function sharePlace($placeId)
    {
        $place = Place::findOrFail($placeId);
        $url = route('place.detail', ['slug' => $place->slug]);
        $this->dispatch('openShareModal', url: $url, title: $place->title);
    }

    public function with()
    {
        $query = Place::with(['user', 'images', 'likes', 'comments', 'category', 'province'])
            ->where('is_published', true);

        $priorityProvince = session('user_province') ?? $this->userCurrentProvince;

        if ($this->search) {
            $query->where('title', 'like', '%' . $this->search . '%');
        }

        if ($this->searchCity) {
            $query->where('province_id', $this->searchCity);
        }

        if ($priorityProvince) {
            $query->leftJoin('provinces', 'places.province_id', '=', 'provinces.id')
                  ->orderByRaw("CASE WHEN provinces.slug = ? THEN 0 ELSE 1 END", [$priorityProvince])
                  ->select('places.*');
        }

        if ($this->category) {
            $query->where('category_id', $this->category);
        }

        return [
            'places'        => $query->latest()->paginate(50),
            'allProvinces'  => Province::with('translations')->get()
        ];
    }

    public function toggleFavorite($placeId)
    {
        if (!Auth::check()) {
            return $this->redirect(route('login'), navigate: true);
        }

        $userId = Auth::id();
        $place = Place::with('user')->findOrFail($placeId);

        $favorite = FavoritePlace::where('user_id', $userId)
                                ->where('place_id', $placeId)
                                ->first();

        $actionUrl = route('place.detail', ['slug' => $place->slug]);

        if ($favorite) {
            if ($place->user_id && $place->user_id !== $userId) {
                Notification::where('user_id', $place->user_id)
                    ->where('action_url', $actionUrl)
                    ->where('type', Notification::TYPE_INFO)
                    ->where('content', 'like', '%' . Auth::user()->name . '%')
                    ->where('title', 'like', '%Lưu địa điểm%')
                    ->delete();
            }

            $favorite->delete();

            $this->dispatch('notify', message: 'Đã xóa địa điểm checkin khỏi mục yêu thích 🗑️', type: 'info');
        } else {
            FavoritePlace::create([
                'user_id' => $userId,
                'place_id' => $placeId
            ]);

            if ($place->user_id && $place->user_id !== $userId) {
                $actorName = Auth::user()->name;
                $postTitle = Str::limit($place->title, 25);

                $recentNotification = Notification::where('user_id', $place->user_id)
                    ->where('action_url', $actionUrl)
                    ->where('title', 'like', '%Lưu địa điểm%')
                    ->where('created_at', '>=', now()->subHours(24))
                    ->first();

                if ($recentNotification) {
                    $recentNotification->update([
                        'content'    => "$actorName và những người khác đã lưu địa điểm của bạn: \"$postTitle\"",
                        'created_at' => now(),
                        'read_at'    => null
                    ]);
                } else {
                    Notification::create([
                        'user_id'    => $place->user_id,
                        'title'      => 'Lưu địa điểm mới 📌',
                        'content'    => "$actorName đã lưu địa điểm của bạn: \"$postTitle\"",
                        'icon'       => 'fa-solid fa-bookmark text-amber-500',
                        'type'       => Notification::TYPE_INFO,
                        'action_url' => $actionUrl,
                    ]);
                }
            }

            $this->dispatch('notify', message: 'Đã thêm địa điểm checkin vào mục yêu thích 🎉', type: 'info');
        }
        $this->dispatch('favoriteUpdated');
    }

    public function toggleLike($placeId)
    {
        if (!Auth::check()) {
            return $this->redirect(route('login'), navigate: true);
        }

        $userId = Auth::id();
        $place = Place::with('user')->findOrFail($placeId);

        $like = PlaceLike::where('user_id', $userId)
                         ->where('place_id', $placeId)
                         ->first();

        $actionUrl = route('place.detail', ['slug' => $place->slug]);

        if ($like) {
            if ($place->user_id && $place->user_id !== $userId) {
                Notification::where('user_id', $place->user_id)
                    ->where('action_url', $actionUrl)
                    ->where('type', Notification::TYPE_INFO)
                    ->where('content', 'like', '%' . Auth::user()->name . '%')
                    ->delete();
            }

            $like->delete();
        } else {
            PlaceLike::create([
                'user_id' => $userId,
                'place_id' => $placeId
            ]);

            if ($place->user_id && $place->user_id !== $userId) {
                $actorName = Auth::user()->name;
                $postTitle = Str::limit($place->title, 25);

                $recentNotification = Notification::where('user_id', $place->user_id)
                    ->where('action_url', $actionUrl)
                    ->where('created_at', '>=', now()->subHours(24))
                    ->first();

                if ($recentNotification) {
                    $recentNotification->update([
                        'content'    => "$actorName và những người khác đã thích bài viết của bạn: \"$postTitle\"",
                        'created_at' => now(),
                        'read_at'    => null
                    ]);
                } else {
                    Notification::create([
                        'user_id'    => $place->user_id,
                        'title'      => 'Lượt thích mới ❤️',
                        'content'    => "$actorName đã thích bài viết của bạn: \"$postTitle\"",
                        'icon'       => 'fa-solid fa-heart text-rose-500',
                        'type'       => Notification::TYPE_INFO,
                        'action_url' => $actionUrl,
                    ]);
                }
            }
        }
    }

    public function setCategory($cat)
    {
        $this->category = ($this->category === $cat) ? '' : $cat;
    }

    public function getCityFromCoordinates($lat, $lng)
    {
        try {
            $response = Http::withHeaders([
                'User-Agent' => 'CheckinNao/1.0'
            ])->get("https://nominatim.openstreetmap.org/reverse", [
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
                    $cleanProvinceLabel = str_replace(['Tỉnh ', 'Thành phố '], '', $provinceLabel);
                    $cleanProvinceLocal = str_replace(['Tỉnh ', 'Thành phố '], '', $rawProvinceName);

                    if (mb_stripos(mb_strtolower($cleanProvinceLocal), mb_strtolower($cleanProvinceLabel)) !== false) {
                        $this->userCurrentProvince = $province->slug;
                        session(['user_province' => $province->slug]);
                        break;
                    }
                }
            }
        } catch (\Exception $e) {
            report($e);
        }
    }

};
?>

@php
    $hasFilters = filled($search) || filled($searchCity) || filled($category);
    $frameRatios = ['aspect-[4/5]', 'aspect-square', 'aspect-[3/4]', 'aspect-[4/3]', 'aspect-[4/5]', 'aspect-[3/4]'];
    $frameTilts = ['-rotate-1', 'rotate-1', 'rotate-0', '-rotate-[0.5deg]', 'rotate-[0.75deg]'];
@endphp

<div x-data class="ck-paper -mx-4 md:mx-0 -mt-4 min-h-screen px-4 md:px-6 lg:px-8 pt-6 md:pt-10 pb-12">
    @push('meta_seo')
        <title>Khám Phá Địa Điểm Check-in Đẹp & Hot Nhất Việt Nam | CheckinNao</title>
        <meta name="description" content="Tổng hợp hàng ngàn tọa độ check-in, địa điểm sống ảo cực hot tại khắp các tỉnh thành Việt Nam. Cập nhật mới nhất từ cộng đồng CheckinNao.">
        <meta name="keywords" content="địa điểm check-in, tọa độ sống ảo, du lịch việt nam, review địa điểm đẹp, checkinnao, top điểm đến, du lịch trải nghiệm">

        <link rel="canonical" href="{{ url()->current() }}">

        <meta property="og:type" content="website">
        <meta property="og:title" content="Khám Phá Địa Điểm Check-in Đẹp & Hot Nhất Việt Nam | CheckinNao">
        <meta property="og:description" content="Tổng hợp hàng ngàn tọa độ check-in, địa điểm sống ảo cực hot tại khắp các tỉnh thành Việt Nam.">
        <meta property="og:image" content="{{ asset('og-image.png') }}">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="og:site_name" content="CheckinNao">

        <script type="application/ld+json">
        {
            "@@context": "https://schema.org",
            "@@type": "CollectionPage",
            "name": "Danh sách địa điểm check-in tại CheckinNao",
            "description": "Tổng hợp các địa điểm du lịch, check-in sống ảo được cộng đồng chia sẻ.",
            "url": "{{ url()->current() }}",
            "mainEntity": {
                "@@type": "ItemList",
                "itemListElement": [
                    @foreach($places as $index => $place)
                    {
                        "@@type": "ListItem",
                        "position": {{ ($places->currentPage() - 1) * $places->perPage() + $loop->iteration }},
                        "name": "{{ addslashes($place->title) }}",
                        "url": "{{ route('place.detail', ['slug' => $place->slug]) }}",
                        "image": "{{ $place->primaryImage ? url(Storage::url($place->primaryImage->image)) : url('default-place.jpg') }}"
                    }{{ !$loop->last ? ',' : '' }}
                    @endforeach
                ]
            }
        }
        </script>
    @endpush

    <div class="max-w-[1500px] mx-auto">

        {{-- ============ BÌA ALBUM ============ --}}
        <header class="mb-6 md:mb-8 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl space-y-3">
                <span class="ck-eyebrow">{{ __('94c04707-6358-47a7-9b3a-eeeae436432f') }}</span>
                <h1 class="ck-heading text-3xl sm:text-4xl lg:text-5xl">{{ __('ae4675d8-0f3c-4f97-9017-6fcbf728dd47') }}</h1>
                <p class="text-sm md:text-base leading-relaxed text-ink/60">{{ __('5d791231-3697-442d-9419-c2d655019ce2') }}</p>
            </div>

            <div class="flex items-center gap-4">
                <span class="ck-postmark h-20 w-20 shrink-0 border-rose-400 bg-white/70 text-rose-500" aria-hidden="true">
                    <span class="font-display text-xl normal-case tabular-nums">{{ number_format($places->total()) }}</span>
                    <span class="mt-0.5 text-[7px] tracking-widest">{{ __('57588853-5ed8-4a8b-bef9-0b551ff8ba85') }}</span>
                </span>
                <p class="sr-only">{{ number_format($places->total()) }} {{ __('57588853-5ed8-4a8b-bef9-0b551ff8ba85') }}</p>
                <p class="hidden sm:block max-w-[200px] -rotate-2 font-hand text-xl leading-tight text-ink/60">
                    ↙ {{ __('0c7e2168-23b8-4eec-85f4-3317c639d9a3') }}
                </p>
            </div>
        </header>

        {{-- ============ THANH TÌM KIẾM ============ --}}
        <div class="relative z-30 rounded-3xl bg-white p-2.5 md:p-3 shadow-[0_18px_40px_-24px_rgba(20,33,61,0.35)] ring-1 ring-ink/5">
            <div class="flex flex-col gap-2.5 lg:flex-row lg:items-center">
                <div class="flex flex-1 flex-col gap-2.5 sm:flex-row">
                    <div class="relative w-full sm:w-[280px] sm:shrink-0"
                        x-data="{ open: false }"
                        @click.away="open = false">

                        <label for="place-city-filter" class="sr-only">{{ __('0d8603dd-8eb8-4e37-8f0d-c3981bccf3db') }}</label>
                        <i class="fa-solid fa-location-dot pointer-events-none absolute left-4 top-1/2 z-10 -translate-y-1/2 text-sm text-rose-500" aria-hidden="true"></i>

                        <input id="place-city-filter" type="text" autocomplete="off"
                            role="combobox" aria-controls="place-city-options" :aria-expanded="open.toString()"
                            wire:model.live.debounce.200ms="searchCityLabel"
                            @focus="open = true; if($wire.searchCityLabel === @js(__('ae528168-40d4-4695-a29e-5bddd265ec18'))) { $wire.set('searchCityLabel', ''); }"
                            @input="open = true"
                            @blur="setTimeout(() => { if(!$wire.searchCityLabel) { $wire.set('searchCityLabel', @js(__('ae528168-40d4-4695-a29e-5bddd265ec18'))); $wire.set('searchCity', ''); } }, 200)"
                            @keydown.escape="open = false"
                            placeholder="{{ __('0d8603dd-8eb8-4e37-8f0d-c3981bccf3db') }}"
                            class="w-full rounded-2xl border-paper-300 bg-paper-50 py-3.5 pl-11 pr-10 text-sm font-bold text-ink transition placeholder:font-medium placeholder:text-ink/40 focus:border-rose-400 focus:bg-white focus:ring-4 focus:ring-rose-500/10">

                        <i class="fa-solid fa-chevron-down pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 text-[10px] text-ink/30 transition-transform duration-200"
                        :class="open ? 'rotate-180 text-rose-500' : ''" aria-hidden="true"></i>

                        <div x-show="open" id="place-city-options" role="listbox"
                            x-transition:enter="transition ease-out duration-100"
                            x-transition:enter-start="opacity-0 scale-95"
                            x-transition:enter-end="opacity-100 scale-100"
                            x-transition:leave="transition ease-in duration-75"
                            x-transition:leave-start="opacity-100 scale-100"
                            x-transition:leave-end="opacity-0 scale-95"
                            class="custom-scrollbar absolute left-0 right-0 z-50 mt-2 max-h-64 overflow-y-auto rounded-2xl bg-white p-2 shadow-xl ring-1 ring-ink/5 sm:right-auto sm:w-[300px]"
                            style="display: none;">

                            <button type="button" role="option"
                                    @mousedown="open = false; $wire.set('searchCity', ''); $wire.set('searchCityLabel', @js(__('ae528168-40d4-4695-a29e-5bddd265ec18')));"
                                    class="mb-1 flex w-full items-center gap-3 rounded-xl px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-ink/60 transition hover:bg-paper-100">
                                <i class="fa-solid fa-earth-asia text-ink/40" aria-hidden="true"></i>
                                <span>{{ __('ff9dcee0-0f9a-4e40-8ecd-59042e4f3a03') }}</span>
                            </button>

                            @php
                                $keyword = trim($searchCityLabel ?? '');
                                $provincesList = $allProvinces ?? [];

                                $filteredProvinces = ($keyword === __('ae528168-40d4-4695-a29e-5bddd265ec18') || empty($keyword))
                                    ? $provincesList
                                    : $provincesList->filter(function($province) use ($keyword) {
                                        return mb_stripos($province->name, $keyword) !== false;
                                    });
                            @endphp

                            @forelse($filteredProvinces as $province)
                                <button type="button" role="option" aria-selected="{{ $searchCity == $province->id ? 'true' : 'false' }}"
                                        @mousedown="open = false; $wire.set('searchCity', '{{ $province->id }}'); $wire.set('searchCityLabel', @js($province->name));"
                                        class="group flex w-full items-center gap-3 rounded-xl px-4 py-2.5 text-left transition hover:bg-rose-50
                                        {{ $searchCity == $province->id ? 'bg-rose-50 text-rose-600' : 'text-ink/80' }}">
                                    <i class="fa-solid fa-location-dot text-ink/30 transition-colors group-hover:text-rose-500" aria-hidden="true"></i>
                                    <span class="text-sm font-medium">{{ $province->name }}</span>
                                </button>
                            @empty
                                <div class="p-4 text-center text-xs italic text-ink/40">
                                    {{ __('d8792c23-07a8-41a7-8bb1-d5924727d4dd') }}
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <div class="relative w-full sm:flex-1">
                        <label for="place-title-search" class="sr-only">{{ __('01b3bc82-ba2a-4198-afce-77af0a963e02') }}</label>
                        <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-sm text-ink/30" aria-hidden="true"></i>
                        <input id="place-title-search" type="search" wire:model.live.debounce.300ms="search"
                            placeholder="{{ __('01b3bc82-ba2a-4198-afce-77af0a963e02') }}"
                            class="w-full rounded-2xl border-paper-300 bg-paper-50 py-3.5 pl-11 pr-4 text-sm font-medium text-ink transition placeholder:text-ink/40 focus:border-rose-400 focus:bg-white focus:ring-4 focus:ring-rose-500/10">
                    </div>
                </div>

                <a href="{{ route('user.places.create') }}"
                   class="ck-focus flex shrink-0 items-center justify-center gap-2 rounded-2xl bg-rose-500 px-7 py-3.5 text-sm font-bold text-white shadow-lg shadow-rose-500/25 transition hover:bg-rose-600">
                    <i class="fa-solid fa-camera-retro" aria-hidden="true"></i> {{ __('e299b05c-bb94-480f-8fa3-580bc9d52f6a') }}
                </a>
            </div>
        </div>

        {{-- ============ TAB DANH MỤC (như mép phân trang của cuốn sổ) ============ --}}
        <nav aria-label="{{ __('abd60b48-a223-4434-a560-4def6b312f06') }}" class="no-scrollbar -mx-4 mt-5 flex items-end gap-2 overflow-x-auto px-4 pb-1 md:mx-0 md:px-0">
            <button type="button" wire:click="setCategory(null)"
                aria-pressed="{{ blank($category) ? 'true' : 'false' }}"
                class="ck-focus flex shrink-0 items-center gap-2 rounded-full border px-4 py-2 text-xs font-bold transition
                {{ blank($category) ? 'border-ink bg-ink text-white' : 'border-paper-300 bg-white/70 text-ink/60 hover:border-rose-200 hover:text-rose-600' }}">
                <i class="fa-solid fa-book-open" aria-hidden="true"></i>
                {{ __('000fdc2d-b1a1-4135-8027-0b025b7433db') }}
            </button>

            @foreach(Category::all() as $cat)
                <button type="button" wire:click="setCategory('{{ $cat->id }}')"
                    wire:loading.attr="disabled"
                    wire:target="setCategory"
                    aria-pressed="{{ $category == $cat->id ? 'true' : 'false' }}"
                    class="ck-focus flex shrink-0 items-center gap-2 rounded-full border px-4 py-2 text-xs font-bold transition disabled:opacity-60
                    {{ $category == $cat->id ? 'border-rose-500 bg-rose-500 text-white shadow-md shadow-rose-500/25' : 'border-paper-300 bg-white/70 text-ink/60 hover:border-rose-200 hover:text-rose-600' }}">

                    <i wire:loading wire:target="setCategory('{{ $cat->id }}')" class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>

                    @if($cat->icon)
                        <span aria-hidden="true">{{ $cat->icon }}</span>
                    @endif
                    {{ $cat->name }}
                </button>
            @endforeach
        </nav>

        {{-- ============ TRANG ALBUM ============ --}}
        <section class="relative mt-6 md:mt-8" aria-live="polite" aria-busy="false"
                 wire:loading.attr="aria-busy" wire:target="setCategory, searchCity, search, gotoPage, nextPage, previousPage">

            <div wire:loading.delay.short wire:target="setCategory, searchCity, search, gotoPage, nextPage, previousPage"
                class="absolute inset-0 z-20 rounded-[2rem] bg-paper/70 backdrop-blur-[2px]">
                <div class="sticky top-1/3 flex flex-col items-center gap-3 pt-24">
                    <span class="ck-postmark h-16 w-16 animate-spin border-rose-400 text-rose-500 [animation-duration:2.5s]" aria-hidden="true">
                        <i class="fa-solid fa-camera-retro"></i>
                    </span>
                    <span class="font-hand text-2xl text-ink/70">{{ __('f66d4170-d749-49c9-892a-d55b6e8e2e41') }}</span>
                </div>
            </div>

            @if($places->isNotEmpty())
                <div class="columns-2 gap-3 sm:gap-5 md:columns-3 xl:columns-4 2xl:columns-5 [column-fill:_balance]">
                    @foreach($places as $place)
                        @php
                            $isFavorited = $place->isFavoritedBy(auth()->user());
                            $isLiked = $place->isLikedBy(auth()->user());
                            $i = $loop->index;
                        @endphp

                        <div wire:key="album-{{ $place->id }}" class="break-inside-avoid pt-3 pb-3 sm:pb-5">
                        <article class="group ck-tape relative bg-white p-1.5 pb-2.5 sm:p-2.5 sm:pb-3 shadow-[0_12px_28px_-14px_rgba(20,33,61,0.45)] ring-1 ring-ink/5 transition duration-300 hover:z-10 hover:rotate-0 hover:shadow-[0_22px_40px_-18px_rgba(20,33,61,0.55)] {{ $frameTilts[$i % count($frameTilts)] }}">

                            {{-- Ảnh --}}
                            <div class="relative overflow-hidden bg-paper-200 {{ $frameRatios[$i % count($frameRatios)] }}">
                                <span class="absolute inset-0 flex items-center justify-center text-ink/20" aria-hidden="true">
                                    <i class="fa-solid fa-mountain-sun text-3xl"></i>
                                </span>
                                <a href="{{ route('place.detail', ['slug' => $place->slug]) }}" class="ck-focus absolute inset-0 block" tabindex="-1" aria-hidden="true">
                                    @if($place->primaryImage)
                                        <img src="{{ Storage::url($place->primaryImage->image) }}" alt="" loading="lazy"
                                             onerror="this.remove()"
                                             class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-105">
                                    @endif
                                </a>

                                <button type="button"
                                    wire:click.stop="toggleFavorite('{{ $place->id }}')"
                                    aria-pressed="{{ $isFavorited ? 'true' : 'false' }}"
                                    aria-label="{{ __('81f9caf3-0462-49b1-98e9-6bf4bd7a1fbc') }}: {{ $place->title }}"
                                    title="{{ __('81f9caf3-0462-49b1-98e9-6bf4bd7a1fbc') }}"
                                    class="absolute right-1.5 top-1.5 sm:right-2 sm:top-2 flex items-center gap-1 rounded-full px-2 py-1 sm:px-2.5 sm:py-1.5 text-[10px] sm:text-xs font-bold shadow-md backdrop-blur-md transition active:scale-90 focus:outline-none focus-visible:ring-2 focus-visible:ring-white
                                    {{ $isFavorited ? 'bg-amber-500 text-white' : 'bg-ink/50 text-white hover:bg-ink/70' }}">
                                    <i class="{{ $isFavorited ? 'fa-solid' : 'fa-regular' }} fa-bookmark" aria-hidden="true"></i>
                                    <span class="tabular-nums">{{ $place->favoritePlaces->count() }}</span>
                                </button>

                                @if($place->category)
                                    <span class="pointer-events-none absolute bottom-1.5 left-1.5 sm:bottom-2 sm:left-2 max-w-[80%] truncate rounded-full bg-white/90 px-2 py-0.5 text-[9px] sm:text-[10px] font-bold uppercase tracking-wider text-ink">
                                        {{ $place->category->name }}
                                    </span>
                                @endif
                            </div>

                            {{-- Chú thích viết tay --}}
                            <div class="px-1 pt-2 sm:px-1.5 sm:pt-3">
                                <h2 class="font-hand text-lg sm:text-2xl leading-[1.1] text-ink line-clamp-2">
                                    <a href="{{ route('place.detail', ['slug' => $place->slug]) }}" class="hover:text-rose-600 focus:outline-none focus-visible:underline">{{ $place->title }}</a>
                                </h2>
                                <p class="mt-1 flex items-center gap-1 text-[10px] sm:text-[11px] font-semibold uppercase tracking-wider text-ink/40">
                                    @if($place->province)
                                        <i class="fa-solid fa-location-dot text-rose-400" aria-hidden="true"></i>
                                        <span class="truncate">{{ $place->province->name }}</span>
                                        <span aria-hidden="true">·</span>
                                    @endif
                                    <span class="shrink-0 normal-case tracking-normal font-medium">{{ $place->created_at->diffForHumans() }}</span>
                                </p>

                                <a href="{{ route('user.profile', $place->user->id) }}" class="ck-focus group/author mt-2 flex items-center gap-1.5 rounded-lg">
                                    <img src="{{ $place->user->avatar_url }}" alt="" class="h-5 w-5 sm:h-6 sm:w-6 shrink-0 rounded-full object-cover ring-1 ring-paper-300">
                                    <span class="truncate text-[11px] sm:text-xs font-semibold text-ink/70 group-hover/author:text-rose-600">{{ $place->user->name }}</span>
                                    @if($place->user->is_verified)
                                        <i class="fa-solid fa-circle-check text-[10px] text-rose-500" title="Đã xác thực" aria-label="Đã xác thực"></i>
                                    @endif
                                </a>

                                <div class="ck-perforation my-2" aria-hidden="true"></div>

                                <div class="flex items-center gap-1 text-[11px] sm:text-xs font-bold text-ink/50">
                                    <button type="button"
                                        wire:click.stop="toggleLike('{{ $place->id }}')"
                                        aria-pressed="{{ $isLiked ? 'true' : 'false' }}"
                                        aria-label="{{ __('6c953ff5-10b9-4513-a8cc-036d8d0cae46') }}: {{ $place->title }}"
                                        class="ck-focus flex items-center gap-1 rounded-lg px-1.5 py-1 transition active:scale-90
                                        {{ $isLiked ? 'bg-rose-50 text-rose-600' : 'hover:bg-paper-100 hover:text-rose-500' }}">
                                        <i class="{{ $isLiked ? 'fa-solid animate-heartbeat' : 'fa-regular' }} fa-heart" aria-hidden="true"></i>
                                        <span class="tabular-nums">{{ $place->likes->count() }}</span>
                                    </button>

                                    <span class="flex items-center gap-1 px-1.5 py-1" title="{{ __('85a774a8-098e-48ae-986b-e071d335d8ab') }}">
                                        <i class="fa-regular fa-comment" aria-hidden="true"></i>
                                        <span class="tabular-nums">{{ $place->comments->count() }}</span>
                                        <span class="sr-only">{{ __('85a774a8-098e-48ae-986b-e071d335d8ab') }}</span>
                                    </span>

                                    <span class="hidden sm:flex items-center gap-1 px-1.5 py-1" title="{{ __('cf689f2a-821c-49a9-a8a8-cc3d5c34c07f') }}">
                                        <i class="fa-regular fa-eye" aria-hidden="true"></i>
                                        <span class="tabular-nums">{{ $place->views ?? 0 }}</span>
                                        <span class="sr-only">{{ __('cf689f2a-821c-49a9-a8a8-cc3d5c34c07f') }}</span>
                                    </span>

                                    <button type="button"
                                        wire:click.stop="sharePlace('{{ $place->id }}')"
                                        aria-label="{{ __('181393c6-f893-49a7-8a31-9581eec1ea0e') }}: {{ $place->title }}"
                                        title="{{ __('181393c6-f893-49a7-8a31-9581eec1ea0e') }}"
                                        class="ck-focus ml-auto flex h-7 w-7 items-center justify-center rounded-lg transition hover:bg-paper-100 hover:text-rose-500 active:scale-90">
                                        <i class="fa-solid fa-share-nodes" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>
                        </article>
                        </div>
                    @endforeach
                </div>

                {{-- Lật trang --}}
                <footer class="mt-6 flex flex-col items-center gap-1 border-t-2 border-dashed border-paper-300 pt-6">
                    <p class="font-hand text-2xl text-ink/60">
                        — {{ __('1a8bfd5b-9fe7-4453-af39-56e0170838d0') }} {{ $places->currentPage() }} / {{ $places->lastPage() }} —
                    </p>
                    {{ $places->links('livewire.pagination.custom-pagination') }}
                </footer>
            @else
                {{-- Trang album trống --}}
                <div class="flex flex-col items-center gap-5 rounded-[2rem] border-2 border-dashed border-paper-300 bg-white/50 px-6 py-14 md:py-20 text-center">
                    <div class="flex gap-3" aria-hidden="true">
                        @foreach(['-rotate-6', 'rotate-2', '-rotate-1'] as $tilt)
                            <span class="flex h-24 w-20 sm:h-28 sm:w-24 items-center justify-center border-2 border-dashed border-ink/15 bg-white/70 p-2 pb-6 text-ink/20 {{ $tilt }}">
                                <i class="fa-regular fa-image text-2xl"></i>
                            </span>
                        @endforeach
                    </div>
                    <div class="space-y-1">
                        <h2 class="font-display text-xl md:text-2xl font-semibold text-ink">{{ __('678d48e4-c73f-4a13-bd6e-c462b3120330') }}</h2>
                        <p class="max-w-md text-sm text-ink/60">{{ __('b192811d-1da9-4460-951d-974385a2db7c') }}</p>
                    </div>
                    <div class="flex flex-wrap justify-center gap-2">
                        @if($hasFilters)
                            <button type="button"
                                @click="$wire.set('search', ''); $wire.set('searchCity', ''); $wire.set('searchCityLabel', @js(__('ae528168-40d4-4695-a29e-5bddd265ec18'))); $wire.set('category', null)"
                                class="ck-focus inline-flex items-center gap-2 rounded-full border border-ink/15 bg-white px-4 py-2 text-xs font-bold text-ink transition hover:border-ink">
                                <i class="fa-solid fa-rotate-left" aria-hidden="true"></i> {{ __('42ddf42a-2f76-4890-a9d9-cdf113eac1c0') }}
                            </button>
                        @endif
                        <a href="{{ route('user.places.create') }}" class="ck-focus inline-flex items-center gap-2 rounded-full bg-rose-500 px-4 py-2 text-xs font-bold text-white transition hover:bg-rose-600">
                            <i class="fa-solid fa-camera-retro" aria-hidden="true"></i> {{ __('e299b05c-bb94-480f-8fa3-580bc9d52f6a') }}
                        </a>
                    </div>
                </div>
            @endif
        </section>
    </div>

    <style>
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        @keyframes heartbeat {
            0% { transform: scale(1); }
            25% { transform: scale(1.3); }
            50% { transform: scale(1); }
            75% { transform: scale(1.2); }
            100% { transform: scale(1); }
        }
        .animate-heartbeat { animation: heartbeat 0.6s ease-in-out; }
    </style>

    @push('scripts')
    <script>
        document.addEventListener('livewire:navigated', () => {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition((position) => {
                    @this.call('getCityFromCoordinates', position.coords.latitude, position.coords.longitude);
                }, (error) => {
                    console.log("Người dùng từ chối chia sẻ vị trí hoặc có lỗi xảy ra");
                });
            }
        });
    </script>
    @endpush
</div>
