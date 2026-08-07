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

<div class="max-w-[1600px] mx-auto">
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
    <div class="flex flex-col lg:flex-row items-center gap-4 mb-8">
        <div class="flex flex-col sm:flex-row items-center gap-4 w-full">
            <div class="relative w-full sm:flex-1 lg:max-w-[300px]"
                x-data="{ open: false }"
                @click.away="open = false">

                <i class="fa-solid fa-location-dot absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 text-sm z-10"></i>

                <input type="text"
                    wire:model.live.debounce.200ms="searchCityLabel"
                    @focus="open = true; if($wire.searchCityLabel === __('ae528168-40d4-4695-a29e-5bddd265ec18')) { $wire.set('searchCityLabel', ''); }"
                    @input="open = true"
                    @blur="setTimeout(() => { if(!$wire.searchCityLabel) { $wire.set('searchCityLabel', __('ae528168-40d4-4695-a29e-5bddd265ec18')); $wire.set('searchCity', ''); } }, 200)"
                    @keydown.escape="open = false"
                    placeholder="{{ __('0d8603dd-8eb8-4e37-8f0d-c3981bccf3db') }}"
                    class="w-full pl-11 pr-10 py-4 bg-gray-50 border border-gray-100 rounded-2xl focus:ring-2 focus:ring-rose-500/20 focus:bg-white text-sm font-bold text-gray-900 transition-all outline-none">

                <i class="fa-solid fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-gray-300 text-[10px] pointer-events-none transition-transform duration-200"
                :class="open ? 'rotate-180 text-rose-500' : ''"></i>

                <div x-show="open"
                    x-transition:enter="transition ease-out duration-100"
                    x-transition:enter-start="opacity-0 transform scale-95 mt-0"
                    x-transition:enter-end="opacity-100 transform scale-100 mt-2"
                    x-transition:leave="transition ease-in duration-75"
                    x-transition:leave-start="opacity-100 transform scale-100 mt-2"
                    x-transition:leave-end="opacity-0 transform scale-95 mt-0"
                    class="absolute z-50 left-0 right-0 sm:right-auto sm:w-[300px] max-h-60 overflow-y-auto bg-white border border-gray-100 rounded-2xl shadow-xl p-2 custom-scrollbar"
                    style="display: none;">

                    <button type="button"
                            @mousedown="open = false; $wire.set('searchCity', ''); $wire.set('searchCityLabel', __('ae528168-40d4-4695-a29e-5bddd265ec18'));"
                            class="w-full flex items-center gap-3 px-4 py-3 hover:bg-gray-50 text-gray-500 rounded-xl transition-all font-semibold text-xs uppercase tracking-wider mb-1">
                        <i class="fa-solid fa-globe text-gray-400"></i>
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
                        <button type="button"
                                @mousedown="open = false; $wire.set('searchCity', '{{ $province->id }}'); $wire.set('searchCityLabel', '{{ $province->name }}');"
                                class="w-full flex items-center gap-3 px-4 py-3 hover:bg-rose-50 text-gray-700 rounded-xl transition-all group text-left">
                            <i class="fa-solid fa-location-dot text-gray-400 group-hover:text-rose-500 transition-colors"></i>
                            <span class="font-medium text-sm">{{ $province->name }}</span>
                        </button>
                    @empty
                        <div class="p-4 text-center text-xs text-gray-400 italic">
                            {{ __('d8792c23-07a8-41a7-8bb1-d5924727d4dd') }}
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="relative w-full sm:flex-[2]">
                <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                <input type="text" wire:model.live.debounce.300ms="search"
                    placeholder="{{ __('01b3bc82-ba2a-4198-afce-77af0a963e02') }}"
                    class="w-full pl-11 pr-4 py-4 bg-gray-50 border border-rose-300 rounded-2xl focus:ring-2 focus:ring-rose-500/20 focus:bg-white text-sm font-medium transition-all">
            </div>
        </div>

        <a href="{{ route('user.places.create') }}" class="w-full lg:w-auto bg-rose-500 text-white px-8 py-4 rounded-2xl font-bold text-sm hover:bg-gray-800 transition-all shadow-lg shadow-black/5 shrink-0 text-center">
            {{ __('e299b05c-bb94-480f-8fa3-580bc9d52f6a') }}
        </a>
    </div>

    <div class="flex items-center gap-3 overflow-x-auto no-scrollbar mb-10 pb-2">
        <button wire:click="setCategory(null)"
            class="flex items-center gap-2 px-5 py-2.5 rounded-xl border transition-all shrink-0 font-bold text-xs uppercase tracking-wider
            {{ is_null($category) ? 'bg-black text-white border-black' : 'bg-white text-gray-500 border-gray-100 hover:border-gray-300' }}">
            <i class="fa-solid fa-border-all"></i>
            {{ __('000fdc2d-b1a1-4135-8027-0b025b7433db') }}
        </button>

        @foreach(Category::all() as $cat)
            <button wire:click="setCategory('{{ $cat->id }}')"
                wire:loading.attr="disabled"
                wire:target="setCategory"
                class="flex items-center gap-2 px-5 py-2.5 rounded-xl border transition-all shrink-0 font-bold text-xs uppercase tracking-wider
                {{ $category === $cat->id ? 'bg-black text-white border-black' : 'bg-white text-gray-500 border-gray-100 hover:border-gray-300' }}">

                <i wire:loading wire:target="setCategory('{{ $cat->id }}')" class="fa-solid fa-spinner fa-spin mr-1"></i>

                @if($cat->icon)
                    <span>{{ $cat->icon }}</span>
                @endif
                {{ $cat->name }}
            </button>
        @endforeach
    </div>

    <div class="relative">
        <div wire:loading.delay.short wire:target="setCategory, searchCity, search"
            class="absolute inset-0 z-50 flex items-center justify-center bg-white/70 backdrop-blur-sm rounded-[2rem]">
            <div class="flex flex-col items-center gap-3">
                <i class="fa-solid fa-spinner fa-spin text-rose-500 text-3xl"></i>
                <span class="text-xs font-black text-rose-500 uppercase tracking-widest">Đang tải dữ liệu...</span>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5 gap-x-6 gap-y-10">
            @forelse($places as $place)
                <div class="group cursor-pointer">
                    <div class="relative aspect-[3/4] overflow-hidden rounded-[2rem] bg-gray-100 shadow-sm transition-all group-hover:shadow-xl">
                        <a href="{{ route('place.detail', ['slug' => $place->slug]) }}" class="absolute inset-0 z-0">
                            <img src="{{ $place->primaryImage ? Storage::url($place->primaryImage->image) : 'https://picsum.photos/600/800' }}"
                                class="object-cover w-full h-full group-hover:scale-110 transition-transform duration-500">
                        </a>

                        <div class="absolute inset-x-0 bottom-0 p-6 bg-gradient-to-t from-black/80 via-black/20 to-transparent text-white">
                            <a href="{{ route('user.profile', $place->user->id) }}" class="flex items-center gap-2 mb-2">
                                <img src="{{ $place->user->avatar_url }}" class="w-6 h-6 rounded-full border border-white/50">

                                <div class="flex items-center gap-1">
                                    <span class="text-[10px] font-bold uppercase tracking-widest">{{ $place->user->name }}</span>

                                    @if($place->user->is_verified)
                                        <i class="fa-solid fa-circle-check text-rose-500 text-[10px]" title="Đã xác thực"></i>
                                    @endif
                                </div>
                            </a>

                            <a href="{{ route('place.detail', ['slug' => $place->slug]) }}" class="font-black text-lg leading-tight line-clamp-2 uppercase tracking-tight hover:text-rose-200 transition-colors">
                                {{ $place->title }}
                            </a>

                            <p class="text-[11px] font-medium text-gray-300 mt-1 flex items-center gap-1">
                                <i class="fa-solid fa-location-dot text-[10px]"></i> {{ $place->province ? $place->province->name : '' }}
                            </p>
                        </div>
                        <button
                            wire:click.stop="toggleFavorite('{{ $place->id }}')"
                            class="absolute top-4 left-4 px-3.5 py-2 backdrop-blur-md rounded-full flex items-center gap-1.5 transition-all z-25 shadow-lg transform active:scale-90
                            {{ $place->isFavoritedBy(auth()->user()) ? 'bg-amber-500 text-white shadow-amber-500/40' : 'bg-black/40 text-white hover:bg-black/60 border border-white/10' }}">
                            <i class="fa-solid fa-bookmark text-xs {{ $place->isFavoritedBy(auth()->user()) ? 'text-white' : 'text-amber-400' }}"></i>
                            <span class="text-xs font-black tracking-wide">{{ $place->favoritePlaces->count() }}</span>
                        </button>
                        <div class="absolute top-4 right-4 flex items-center gap-2 z-25">
                            <button
                                wire:click.stop="toggleLike('{{ $place->id }}')"
                                class="px-3.5 py-2 backdrop-blur-md rounded-full flex items-center gap-1.5 transition-all shadow-lg transform active:scale-90
                                {{ $place->isLikedBy(auth()->user()) ? 'bg-rose-500 text-white shadow-rose-500/40' : 'bg-black/40 text-white hover:bg-black/60 border border-white/10' }}">
                                <i class="fa-solid fa-heart text-xs {{ $place->isLikedBy(auth()->user()) ? 'text-white animate-heartbeat' : 'text-rose-400' }}"></i>
                                <span class="text-xs font-black tracking-wide">{{ $place->likes->count() }}</span>
                            </button>

                            <button
                                wire:click.stop="sharePlace('{{ $place->id }}')"
                                class="w-9 h-9 backdrop-blur-md rounded-full flex items-center justify-center transition-all shadow-lg transform active:scale-90 bg-black/40 text-white hover:bg-black/60 border border-white/10"
                                title="Chia sẻ địa điểm">
                                <i class="fa-solid fa-share text-xs text-slate-200"></i>
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center gap-4 mt-4 px-2">
                        <div class="flex items-center gap-1.5 text-gray-400 text-xs font-bold">
                            <i class="fa-solid fa-eye text-gray-300"></i>
                            <span>{{ $place->views ?? 0 }}</span>
                        </div>

                        <div class="flex items-center gap-1.5 text-gray-400 text-xs font-bold">
                            <i class="fa-solid fa-comment text-gray-300"></i>
                            <span>{{ $place->comments->count() }}</span>
                        </div>

                        <div class="ml-auto">
                            <span class="text-[10px] font-black text-gray-300 uppercase tracking-widest">{{ $place->created_at->diffForHumans() }}</span>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full py-20 text-center">
                    <div class="w-20 h-20 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fa-solid fa-map-pin text-3xl text-gray-200"></i>
                    </div>
                    <p class="text-gray-400 font-medium">{{ __('b192811d-1da9-4460-951d-974385a2db7c') }}</p>
                </div>
            @endforelse

        </div>
    </div>

    <livewire:common.share-modal />

    @if($places->isNotEmpty())
        <div class="p-8 border-t border-gray-50 bg-gray-50/30 flex justify-center">
            {{ $places->links('livewire.pagination.custom-pagination') }}
        </div>
    @endif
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
