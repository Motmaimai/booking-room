<?php
use Livewire\Component;
use Livewire\WithFileUploads;
use App\Services\Media\ImageUploadService;
use App\Models\Place;
use App\Models\Itinerary;
use App\Models\PlaceLike;
use App\Models\PlaceComment;
use App\Models\Province;
use App\Models\Category;
use Illuminate\Support\Facades\Auth;
use App\Traits\HasTravelRank;
use App\Services\User\ProfileService;

new class extends Component {
    use WithFileUploads, HasTravelRank;

    public $avatar;
    public $coverPhoto;

    public $rankTitle = "";
    public $userLevel = 1;
    public $levelTitle = 'Sơ Cấp';
    public $progressPercentage = 0;
    public $totalProvinces = 0;
    public $visitedProvinces = [];
    public $visitedCount = 0;
    public $totalPlacesCount = 0;
    public $categoryStats = [];

    public $activeTab = 'places';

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

        $userPlaces = Place::select('province_id', 'category_id')
            ->where('user_id', $user->id)
            ->where('is_published', true)
            ->get();

        $this->visitedProvinces = $userPlaces->whereNotNull('province_id')->pluck('province_id')->unique()->toArray();
        $this->visitedCount = count($this->visitedProvinces);

        if ($this->totalProvinces > 0) {
            $this->progressPercentage = round(($this->visitedCount / $this->totalProvinces) * 100, 1);
        }

        $this->totalPlacesCount = $userPlaces->count();

        $this->categoryStats = $userPlaces->groupBy('category_id')
            ->mapWithKeys(function ($group, $key) {
                return [$key => $group->count()];
            })->toArray();

        $this->determineRank();
        $this->determineLevel();
    }

    public function setActiveTab($tab)
    {
        $this->activeTab = $tab;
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

    public function updatedAvatar(ProfileService $profiles)
    {
        $this->validate(
            [
                'avatar' => [...ImageUploadService::rules('avatar'), 'mimes:jpeg,png,webp'],
            ],
            [
                'avatar.image' => __('3d79c74e-0cc7-445e-8ff7-0c235acf4330'),
                'avatar.max'   => __('2367acaf-87a1-40dd-9e81-06b3e1c6598d'),
                'avatar.mimes' => __('66db6f67-8892-408c-bd98-4e4dc13c4122'),
            ]
        );

        $profiles->updateAvatar(Auth::user(), $this->avatar);

        $this->dispatch('notify', message: __('7d1182ad-f1b1-4972-9faa-8f4c5751f51a').' ✨', type: 'info');
    }

    public function updatedCoverPhoto(ProfileService $profiles)
    {
        $this->validate(
            [
                'coverPhoto' => [...ImageUploadService::rules('cover'), 'mimes:jpeg,png,webp'],
            ],
            [
                'coverPhoto.image' => __('7a36ce5f-6903-4bdb-be3c-11051f7613f0'),
                'coverPhoto.max'   => __('7fa4c957-36fd-4d13-a81f-acd0dae7712f'),
                'coverPhoto.mimes' => __('9dfbe237-1102-4e87-a6d7-cb154d61349a'),
            ]
        );

        $profiles->updateCoverPhoto(Auth::user(), $this->coverPhoto);

        $this->dispatch('notify', message: __('17dd8cd1-22e8-40a9-8932-1c244d4255cf').' 📸', type: 'info');
    }

    public function with(): array
    {
        $userId = Auth::id();
        $totalItineraries = Itinerary::where('user_id', $userId)->count();
        $totalPlaces = Place::where('user_id', $userId)->count();
        $totalViews = Place::where('user_id', $userId)->sum('views');

        $totalLikes = PlaceLike::whereIn('place_id', function($query) use ($userId) {
            $query->select('id')->from('places')->where('user_id', $userId);
        })->count();

        $recentPlaces = Place::where('user_id', $userId)
            ->with(['primaryImage', 'province', 'category'])
            ->latest()
            ->take(4)
            ->get();

        return [
            'totalPlaces' => $totalPlaces,
            'totalViews' => $totalViews,
            'totalLikes' => $totalLikes,
            'totalItineraries' => $totalItineraries,
            'recentPlaces' => $recentPlaces,
            'user' => Auth::user(),
        ];
    }
}; ?>

@php
    // Ước tính cột mốc cấp kế tiếp từ chính quy tắc trong HasTravelRank
    $levelStartAt = 0;
    for ($n = $totalPlacesCount; $n >= 0; $n--) {
        if ($this->getLevelData($n)['level'] != $userLevel) { $levelStartAt = $n + 1; break; }
    }
    $nextLevelAt = null;
    for ($n = $totalPlacesCount + 1; $n <= $totalPlacesCount + 200; $n++) {
        if ($this->getLevelData($n)['level'] != $userLevel) { $nextLevelAt = $n; break; }
    }
    $levelPercent = $nextLevelAt
        ? round((($totalPlacesCount - $levelStartAt) / max(1, $nextLevelAt - $levelStartAt)) * 100)
        : 100;

    $categoryNames = Category::with('translations')->whereIn('id', array_keys($categoryStats))->get()->keyBy('id');
    $coverUrl = null;
    try { $coverUrl = $coverPhoto ? $coverPhoto->temporaryUrl() : null; } catch (\Throwable $e) { $coverUrl = null; }
    $avatarUrl = null;
    try { $avatarUrl = $avatar ? $avatar->temporaryUrl() : null; } catch (\Throwable $e) { $avatarUrl = null; }
    $avatarUrl = $avatarUrl ?: $user->avatar_url;
    $tabs = [
        'places' => ['label' => __('14ab1aae-be95-414b-a236-8e9a376e0c44'), 'count' => $totalPlaces, 'icon' => 'fa-camera-retro'],
        'itineraries' => ['label' => __('d7fc76df-1674-4b9d-93d0-b50fcbf4f89d'), 'count' => $totalItineraries, 'icon' => 'fa-book-open'],
    ];
@endphp

<div class="ck-paper -mx-4 md:mx-0 -mt-4 min-h-screen px-4 md:px-6 lg:px-8 pt-4 md:pt-6 pb-24 sm:pb-12">
    <div class="max-w-7xl mx-auto">

        {{-- ============ ẢNH BÌA ============ --}}
        <div class="relative h-44 sm:h-60 md:h-72 overflow-hidden rounded-[2rem] bg-ink">
            @if($coverUrl)
                <img src="{{ $coverUrl }}" alt="" onerror="this.remove()"
                     wire:loading.class="opacity-50" wire:target="coverPhoto"
                     class="absolute inset-0 h-full w-full object-cover transition-opacity duration-300">
            @elseif($user->cover_photo)
                <x-common.responsive-image :path="$user->cover_photo" sizes="(min-width: 1280px) 1280px, 100vw" priority onerror="this.remove()"
                     wire:loading.class="opacity-50" wire:target="coverPhoto"
                     class="absolute inset-0 h-full w-full object-cover transition-opacity duration-300" />
            @else
                <div class="absolute inset-0 opacity-[0.12]" aria-hidden="true"
                     style="background-image: repeating-radial-gradient(circle at 0 100%, #fff 0 1px, transparent 1px 16px);"></div>
                <div class="absolute -right-10 -top-10 h-56 w-56 rounded-full bg-rose-500/30 blur-3xl" aria-hidden="true"></div>
            @endif
            <div class="absolute inset-0 bg-gradient-to-t from-ink/70 via-ink/10 to-transparent" aria-hidden="true"></div>

            <label for="dashboard-cover-input"
                class="absolute right-3 top-3 z-20 inline-flex cursor-pointer items-center gap-2 rounded-full bg-ink/60 px-3.5 py-2 text-xs font-bold text-white shadow-lg backdrop-blur-md transition hover:bg-ink/80 focus-within:ring-2 focus-within:ring-white sm:right-4 sm:top-4">
                <span wire:loading.remove wire:target="coverPhoto"><i class="fa-solid fa-image mr-1" aria-hidden="true"></i>{{ __('d910fb11-869e-4967-86e7-ac8ef83bcc02') }}</span>
                <span wire:loading wire:target="coverPhoto" role="status"><i class="fa-solid fa-spinner fa-spin mr-1" aria-hidden="true"></i>{{ __('5d75d530-e3be-44ba-a650-0cf43889f1bc') }}</span>
                <input id="dashboard-cover-input" type="file" {!! image_upload_attributes('cover') !!} wire:model="coverPhoto" class="sr-only" accept=".jpg,.jpeg,.png,.webp"
                       @error('coverPhoto') aria-invalid="true" @enderror>
            </label>
        </div>

        {{-- ============ THẺ HỘ CHIẾU ============ --}}
        <section aria-labelledby="checker-name"
                 class="relative z-10 mx-2 -mt-16 rounded-[1.75rem] bg-white p-5 shadow-[0_24px_50px_-26px_rgba(20,33,61,0.5)] ring-1 ring-ink/5 sm:mx-6 sm:-mt-20 sm:p-7 md:mx-10">
            <div class="flex flex-col items-center gap-5 text-center md:flex-row md:items-end md:text-left">

                {{-- ảnh đại diện polaroid --}}
                <div class="relative -mt-16 shrink-0 -rotate-3 bg-white p-2 pb-3 shadow-[3px_10px_22px_-8px_rgba(20,33,61,0.55)] ring-1 ring-ink/5 sm:-mt-20 md:-mt-24">
                    <span class="absolute -top-2.5 left-1/2 z-10 h-5 w-14 -translate-x-1/2 -rotate-3 bg-paper-200/90 shadow-sm" aria-hidden="true"></span>
                    <img src="{{ $avatarUrl }}" alt="{{ $user->name }}"
                         wire:loading.class="opacity-40" wire:target="avatar"
                         class="h-28 w-28 object-cover transition sm:h-32 sm:w-32">
                    <span wire:loading.flex wire:target="avatar" class="absolute inset-2 bottom-3 items-center justify-center bg-white/60" role="status">
                        <i class="fa-solid fa-spinner fa-spin text-rose-500" aria-hidden="true"></i>
                        <span class="sr-only">{{ __('5d75d530-e3be-44ba-a650-0cf43889f1bc') }}</span>
                    </span>
                    <label for="dashboard-avatar-input" title="{{ __('96ed73ae-251e-4b8e-ae0f-2e1cb758104d') }}"
                        class="absolute -bottom-2 -right-2 z-10 flex h-10 w-10 cursor-pointer items-center justify-center rounded-full bg-rose-500 text-white shadow-lg ring-4 ring-white transition hover:bg-rose-600 focus-within:ring-rose-200">
                        <i class="fa-solid fa-camera text-sm" aria-hidden="true"></i>
                        <span class="sr-only">{{ __('96ed73ae-251e-4b8e-ae0f-2e1cb758104d') }}</span>
                        <input id="dashboard-avatar-input" type="file" {!! image_upload_attributes('avatar') !!} wire:model="avatar" class="sr-only" accept=".jpg,.jpeg,.png,.webp"
                               @error('avatar') aria-invalid="true" @enderror>
                    </label>
                </div>

                <div class="min-w-0 flex-1 space-y-2">
                    <p class="text-[10px] font-bold uppercase tracking-[0.3em] text-rose-500">
                        <i class="fa-solid fa-passport mr-1" aria-hidden="true"></i>{{ __('34472c02-20e0-49d8-9ad8-849e89a37e00') }}
                        <span class="ml-1 font-mono tracking-normal text-ink/30">· VNM {{ strtoupper(substr((string) $user->id, -6)) }}</span>
                    </p>
                    <h1 id="checker-name" class="ck-heading flex flex-wrap items-center justify-center gap-2 text-2xl sm:text-3xl md:justify-start">
                        <span class="break-words">{{ $user->name }}</span>
                        @if($user->is_verified)
                            <i class="fa-solid fa-circle-check text-lg text-rose-500" title="Đã xác thực" aria-label="Đã xác thực"></i>
                        @endif
                    </h1>
                    <div class="flex flex-wrap items-center justify-center gap-2 md:justify-start">
                        <span class="rounded-full bg-stamp-gold px-3 py-1 text-[11px] font-bold text-ink">{{ $rankTitle }}</span>
                        <span class="rounded-full bg-emerald-50 px-3 py-1 text-[11px] font-bold text-emerald-700">{{ $levelTitle }} · Lv.{{ $userLevel }}</span>
                        <span class="text-[11px] text-ink/40">{{ __('2187f76e-3528-4303-befc-5b9be0fd034a', ['date' => $user->created_at?->format('m/Y')]) }}</span>
                    </div>
                    <p class="font-hand text-xl text-ink/60">{{ __('59a47d18-03ba-4f80-acd6-0ae257b48a8f') }}</p>
                </div>

                <div class="flex w-full flex-col gap-2 sm:flex-row md:w-auto md:flex-col lg:flex-row">
                    <a href="{{ route('user.places.create') }}"
                       class="ck-focus inline-flex items-center justify-center gap-2 rounded-2xl bg-rose-500 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-rose-500/25 transition hover:bg-rose-600 active:scale-95">
                        <i class="fa-solid fa-camera-retro" aria-hidden="true"></i> {{ __('9193ef61-95fa-4440-96be-7f2bdf9eedbd') }}
                    </a>
                    <a href="{{ route('user.itinerary.create') }}"
                       class="ck-focus inline-flex items-center justify-center gap-2 rounded-2xl bg-ink px-5 py-3 text-sm font-bold text-white transition hover:bg-ink-700 active:scale-95">
                        <i class="fa-solid fa-pen-nib" aria-hidden="true"></i> {{ __('90485abc-fce3-4232-938e-6e12eb7ecabe') }}
                    </a>
                </div>
            </div>

            @if($errors->hasAny(['avatar', 'coverPhoto', 'cover_photo']))
                <div role="alert" class="mt-4 space-y-1 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-xs font-semibold text-rose-700">
                    @error('avatar') <p><i class="fa-solid fa-triangle-exclamation mr-1" aria-hidden="true"></i>{{ $message }}</p> @enderror
                    @error('coverPhoto') <p><i class="fa-solid fa-triangle-exclamation mr-1" aria-hidden="true"></i>{{ $message }}</p> @enderror
                    @error('cover_photo') <p><i class="fa-solid fa-triangle-exclamation mr-1" aria-hidden="true"></i>{{ $message }}</p> @enderror
                </div>
            @endif

            {{-- số liệu --}}
            <dl aria-label="{{ __('3c927c92-94ca-4624-bce8-ad4488c00e29') }}" class="mt-6 grid grid-cols-2 gap-3 border-t-2 border-dashed border-paper-300 pt-5 sm:grid-cols-4">
                @foreach([
                    ['label' => __('eb95082d-9a28-4b9c-b5da-2b94607fb4c1'), 'value' => number_format($totalViews), 'icon' => 'fa-eye', 'tone' => 'text-sky-600 bg-sky-50'],
                    ['label' => __('36c7f0b1-3435-4158-8fda-3c881990329f'), 'value' => number_format($totalLikes), 'icon' => 'fa-heart', 'tone' => 'text-rose-600 bg-rose-50'],
                    ['label' => __('bdc12464-b1d1-4743-b75a-eecf8ca9b7e7'), 'value' => number_format($totalPlaces), 'icon' => 'fa-location-dot', 'tone' => 'text-amber-700 bg-amber-50'],
                    ['label' => __('d7fc76df-1674-4b9d-93d0-b50fcbf4f89d'), 'value' => number_format($totalItineraries), 'icon' => 'fa-book-open', 'tone' => 'text-teal-700 bg-teal-50'],
                ] as $stat)
                    <div class="flex items-center gap-3 rounded-2xl bg-paper-50 px-3 py-3 ring-1 ring-paper-200">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $stat['tone'] }}" aria-hidden="true">
                            <i class="fa-solid {{ $stat['icon'] }}"></i>
                        </span>
                        <div class="min-w-0">
                            <dt class="text-[10px] font-bold uppercase leading-tight tracking-wider text-ink/50">{{ $stat['label'] }}</dt>
                            <dd class="font-display text-2xl font-semibold leading-tight text-ink tabular-nums">{{ $stat['value'] }}</dd>
                        </div>
                    </div>
                @endforeach
            </dl>
        </section>

        <div class="mt-8 md:mt-10 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

            {{-- ============ BÀI ĐÃ ĐĂNG (TAB) ============ --}}
            <div class="lg:col-span-8 min-w-0">
                <div role="tablist" aria-label="{{ __('56f4b804-26f6-4fb9-8cf7-41e8d2f18293') }}" class="mb-6 inline-flex w-full gap-1 rounded-2xl bg-white p-1.5 shadow-sm ring-1 ring-ink/5 sm:w-auto">
                    @foreach($tabs as $key => $tab)
                        @php $selected = $activeTab === $key; @endphp
                        <button type="button" role="tab" id="tab-{{ $key }}" aria-controls="dashboard-tabpanel"
                            aria-selected="{{ $selected ? 'true' : 'false' }}" tabindex="{{ $selected ? '0' : '-1' }}"
                            wire:click="setActiveTab('{{ $key }}')"
                            @keydown.arrow-right.prevent="$el.nextElementSibling?.click(); $nextTick(() => $el.nextElementSibling?.focus())"
                            @keydown.arrow-left.prevent="$el.previousElementSibling?.click(); $nextTick(() => $el.previousElementSibling?.focus())"
                            class="ck-focus flex flex-1 items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-bold transition sm:flex-none
                            {{ $selected ? 'bg-ink text-white shadow' : 'text-ink/60 hover:bg-paper-100 hover:text-ink' }}">
                            <i class="fa-solid {{ $tab['icon'] }}" aria-hidden="true"></i>
                            <span>{{ $tab['label'] }}</span>
                            <span class="rounded-full px-2 py-0.5 text-[11px] tabular-nums {{ $selected ? 'bg-white/15' : 'bg-paper-100' }}">{{ $tab['count'] }}</span>
                        </button>
                    @endforeach
                </div>

                <div id="dashboard-tabpanel" role="tabpanel" aria-labelledby="tab-{{ $activeTab }}" class="relative">
                    <div wire:loading.flex wire:target="setActiveTab" class="absolute inset-0 z-20 items-start justify-center rounded-3xl bg-paper/70 pt-24 backdrop-blur-[1px]">
                        <span class="flex items-center gap-2 font-hand text-2xl text-ink/70" role="status">
                            <i class="fa-solid fa-spinner fa-spin text-lg text-rose-500" aria-hidden="true"></i>{{ __('0612d2c7-28c8-4704-b555-8da2f2820e26') }}
                        </span>
                    </div>
                    @if($activeTab === 'places')
                        <livewire:user.place-list />
                    @else
                        <livewire:user.itinerary-list />
                    @endif
                </div>
            </div>

            {{-- ============ CỘT PHẢI ============ --}}
            <aside class="lg:col-span-4 space-y-6 lg:sticky lg:top-24">

                {{-- cột mốc --}}
                <section aria-labelledby="milestone-title" class="relative overflow-hidden rounded-3xl bg-ink p-5 text-white shadow-[0_25px_50px_-25px_rgba(14,24,48,0.6)] sm:p-6">
                    <div class="pointer-events-none absolute inset-0 opacity-[0.07]" aria-hidden="true"
                         style="background-image: repeating-radial-gradient(circle at 100% 0, #fff 0 1px, transparent 1px 14px);"></div>
                    <div class="relative flex items-start justify-between gap-3">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-[0.25em] text-stamp-gold">{{ __('e9c6cd8d-036d-4846-94af-f67aadbb793d') }}</p>
                            <h2 id="milestone-title" class="mt-1 font-display text-xl font-semibold">{{ __('9bbd8ac3-685a-4049-9f0a-c9b7f6965acb') }}</h2>
                        </div>
                        <span class="ck-postmark h-20 w-20 shrink-0 border-stamp-gold/80 text-stamp-gold" aria-hidden="true">
                            <span class="font-display text-xl normal-case tabular-nums">{{ $progressPercentage }}%</span>
                            <span class="mt-0.5 text-[6px] tracking-widest">VIỆT NAM</span>
                        </span>
                    </div>

                    <div class="relative mt-5 space-y-4">
                        <div>
                            <div class="mb-1.5 flex justify-between text-[11px] font-semibold text-white/70">
                                <span>{{ __('a7c0390d-5718-4d49-aaa0-f006ac33762a') }}</span>
                                <span class="tabular-nums">{{ $visitedCount }}/{{ $totalProvinces }} {{ __('64d1955a-d341-481a-9102-2beb997aba7f') }}</span>
                            </div>
                            <div class="h-2.5 rounded-full bg-white/10 p-0.5" role="progressbar" aria-label="{{ __('a7c0390d-5718-4d49-aaa0-f006ac33762a') }}"
                                 aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progressPercentage }}">
                                <div class="h-full rounded-full bg-gradient-to-r from-rose-500 to-stamp-gold" style="width: {{ max($progressPercentage, 2) }}%"></div>
                            </div>
                        </div>
                        <div>
                            <div class="mb-1.5 flex justify-between text-[11px] font-semibold text-white/70">
                                <span>{{ __('21228a1e-6842-44f3-a053-7fa4a6306666') }} · {{ $levelTitle }}</span>
                                <span>Lv.{{ $userLevel }}</span>
                            </div>
                            <div class="h-2.5 rounded-full bg-white/10 p-0.5" role="progressbar" aria-label="{{ __('21228a1e-6842-44f3-a053-7fa4a6306666') }}"
                                 aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $levelPercent }}">
                                <div class="h-full rounded-full bg-emerald-400" style="width: {{ max($levelPercent, 2) }}%"></div>
                            </div>
                            <p class="mt-2 font-hand text-lg text-white/80">
                                {{ $nextLevelAt ? __('04544e0e-86f6-48e5-8459-ac37acfc5730', ['n' => $nextLevelAt - $totalPlacesCount]) : __('65ce1c50-7cf0-4b60-a737-bf2930973d41') }}
                            </p>
                        </div>
                    </div>

                    @if(count($categoryStats))
                        <div class="relative mt-5 border-t border-dashed border-white/15 pt-4">
                            <p class="mb-2 text-[11px] font-semibold text-white/60">{{ __('30b3c77a-77c7-4243-8d11-df1be74bc698') }}</p>
                            <ul class="flex flex-wrap gap-1.5">
                                @foreach(collect($categoryStats)->sortDesc() as $catId => $count)
                                    @php $cat = $categoryNames[$catId] ?? null; @endphp
                                    @if($cat)
                                        <li class="rounded-full bg-white/10 px-2.5 py-1 text-[11px] font-semibold">
                                            @if($cat->icon)<span aria-hidden="true">{{ $cat->icon }}</span>@endif
                                            {{ $cat->name }} <span class="font-bold text-stamp-gold">{{ $count }}</span>
                                        </li>
                                    @endif
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </section>

                {{-- mới ghim gần đây --}}
                <section aria-labelledby="recent-title" class="rounded-3xl bg-white p-5 shadow-[0_18px_40px_-26px_rgba(20,33,61,0.35)] ring-1 ring-ink/5">
                    <h2 id="recent-title" class="mb-4 font-hand text-2xl leading-none text-ink">{{ __('021b2f57-bce2-45b2-8692-94167fb75682') }}</h2>
                    @if($recentPlaces->isNotEmpty())
                        <ul class="grid grid-cols-2 gap-x-3 gap-y-4">
                            @foreach($recentPlaces as $recent)
                                <li>
                                    <a href="{{ route('place.detail', $recent->slug) }}"
                                       class="ck-focus group block bg-white p-1.5 pb-2 shadow-[2px_6px_14px_-6px_rgba(20,33,61,0.5)] ring-1 ring-ink/5 transition hover:rotate-0 {{ $loop->odd ? '-rotate-2' : 'rotate-2' }}">
                                        <span class="relative block aspect-square overflow-hidden bg-paper-200">
                                            <span class="absolute inset-0 flex items-center justify-center text-ink/20" aria-hidden="true"><i class="fa-regular fa-image"></i></span>
                                            @if($recent->primaryImage)
                                                <x-common.responsive-image :path="$recent->primaryImage->image" sizes="(min-width: 640px) 25vw, 50vw" onerror="this.remove()"
                                                     class="relative h-full w-full object-cover transition-transform duration-500 group-hover:scale-105" />
                                            @endif
                                        </span>
                                        <span class="mt-1 block truncate font-hand text-base text-ink/80">{{ $recent->title }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="rounded-2xl border-2 border-dashed border-paper-300 bg-paper-50 px-4 py-5 text-center text-sm text-ink/50">{{ __('d47a5693-a25a-4211-9a6e-1ce4d8c784ba') }}</p>
                    @endif
                </section>

                {{-- mẹo --}}
                <section class="relative -rotate-1 bg-amber-100 px-5 py-4 shadow-md">
                    <span class="ck-pin text-rose-500" aria-hidden="true"></span>
                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-amber-700"><i class="fa-solid fa-lightbulb mr-1" aria-hidden="true"></i>{{ __('a8abf430-4cd6-41b3-97df-310b0a6349bf') }}</p>
                    <p class="mt-1 font-hand text-xl leading-snug text-ink/80">
                        {{ __('5c882006-dcb3-40fd-becd-7d5439237c01') }} <strong class="text-rose-600">{{ __('af750c14-a940-4fa7-b7ba-83af5cae9d64') }}</strong> {{ __('86bc2c61-1898-4ad1-b7c8-2ff40444fb7d') }} <strong class="text-rose-600">{{ __('e8148477-4be9-4886-895f-327a701a58ae') }}</strong> {{ __('2035fd31-289d-44a9-a901-ff0027f481d8') }}
                    </p>
                </section>

                @if(Auth::user()->hasRole('user'))
                    <div class="overflow-hidden rounded-3xl bg-ink shadow-lg">
                        <livewire:travel-map :user="Auth::user()" />
                    </div>
                @endif
            </aside>
        </div>
    </div>
</div>
