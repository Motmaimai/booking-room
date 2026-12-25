<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\User;
use App\Models\Place;
use App\Models\Province;
use App\Models\Category;
use Illuminate\Support\Facades\Auth;
use App\Traits\HasTravelRank;

new class extends Component {
    use HasTravelRank;

    public $user;
    public $isFollowing = false;

    public $totalProvinces = 63;
    public $visitedCount = 0;
    public $totalPlacesCount = 0;
    public $progressPercentage = 0;
    public $userLevel = 1;
    public $levelTitle = 'Sơ Cấp';
    public $rankTitle = 'Tân Thủ 📍';
    public $visitedProvinces = [];
    public $categoryStats = [];

    public function mount(User $user)
    {
        $this->user = $user;

        $this->rankTitle = __('d6acefed-2a8c-4d5d-8d53-9383c85afecf') . ' 📍';

        $this->totalProvinces = Province::count();

        $this->calculateProgress();
    }

    public function calculateProgress()
    {
        $user = $this->user;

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

    private function determineLevel()
    {
        $data = $this->getLevelData($this->totalPlacesCount);

        $this->userLevel = $data['level'];
        $this->levelTitle = $data['title'];
    }

    private function determineRank()
    {
        $this->rankTitle = $this->getRankTitle($this->progressPercentage);
    }

    public function toggleFollow()
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        if (Auth::id() === $this->user->id) return;

        Auth::user()->toggleFollow($this->user);

        $this->isFollowing = !$this->isFollowing;
    }

    public function with(): array
    {
        // Lấy danh sách categories kèm translations để hiển thị tên chuẩn đa ngôn ngữ và icon
        $categories = Category::with('translations')->get();

        return [
            'categories' => $categories
        ];
    }
}
?>

@php
    // ===== Cá nhân hoá: mọi thứ dưới đây chỉ đọc từ dữ liệu sẵn có của checker =====
    $provinceStats = Place::where('user_id', $user->id)->where('is_published', true)->whereNotNull('province_id')
        ->selectRaw('province_id, count(*) as total')->groupBy('province_id')->orderByDesc('total')->get();
    $provinceNames = Province::with('translations')->whereIn('id', $provinceStats->pluck('province_id'))->get()->keyBy('id');
    $topProvince = $provinceStats->first() ? ($provinceNames[$provinceStats->first()->province_id] ?? null) : null;
    $firstCheckin = Place::where('user_id', $user->id)->where('is_published', true)->min('created_at');
    $latestPlace = Place::with('province.translations')->where('user_id', $user->id)->where('is_published', true)->latest()->first();
    $itineraryCount = $user->itineraries()->count();

    $favCategoryId = collect($categoryStats)->sortDesc()->keys()->first();
    $favCategory = $favCategoryId ? $categories->firstWhere('id', $favCategoryId) : null;

    $themes = [
        ['name' => __('c1d146a1-6bd9-426c-8916-4edb233736cc'), 'icon' => '🌅', 'cover' => 'from-rose-500 via-orange-400 to-amber-300', 'text' => 'text-rose-500', 'border' => 'border-rose-400', 'soft' => 'bg-rose-50', 'solid' => 'bg-rose-500'],
        ['name' => __('8574ccd4-e12d-45e1-8b48-40139904db82'), 'icon' => '🌊', 'cover' => 'from-sky-600 via-cyan-500 to-teal-300', 'text' => 'text-sky-600', 'border' => 'border-sky-400', 'soft' => 'bg-sky-50', 'solid' => 'bg-sky-600'],
        ['name' => __('7d61e905-e7f6-46d6-84bb-bd7d3c204aca'), 'icon' => '⛰️', 'cover' => 'from-emerald-700 via-emerald-500 to-lime-300', 'text' => 'text-emerald-600', 'border' => 'border-emerald-400', 'soft' => 'bg-emerald-50', 'solid' => 'bg-emerald-600'],
        ['name' => __('3ff71608-5300-4f45-af2a-4da1fc984655'), 'icon' => '🏮', 'cover' => 'from-amber-600 via-yellow-500 to-orange-300', 'text' => 'text-amber-600', 'border' => 'border-amber-400', 'soft' => 'bg-amber-50', 'solid' => 'bg-amber-500'],
        ['name' => __('23183029-68a1-4deb-b094-da5efca16d1c'), 'icon' => '✨', 'cover' => 'from-indigo-800 via-violet-700 to-fuchsia-500', 'text' => 'text-violet-600', 'border' => 'border-violet-400', 'soft' => 'bg-violet-50', 'solid' => 'bg-violet-600'],
    ];
    // Tông màu gắn với chính checker và gu check-in của họ (ổn định giữa các lần xem)
    $theme = $themes[crc32($user->id . '|' . $favCategoryId) % count($themes)];
    $tilts = ['-rotate-6', 'rotate-3', '-rotate-2', 'rotate-6', 'rotate-1', '-rotate-3'];
    $isOwner = auth()->id() === $user->id;
@endphp

<div class="max-w-7xl mx-auto">

    {{-- ============ ẢNH BÌA ============ --}}
    <div class="relative h-44 sm:h-64 md:h-72 overflow-hidden rounded-[2rem] bg-gradient-to-br {{ $theme['cover'] }}">
        @if($user->cover_photo)
            <x-common.responsive-image :path="$user->cover_photo" sizes="(min-width: 1280px) 1280px, 100vw" priority onerror="this.remove()" class="absolute inset-0 h-full w-full object-cover" />
        @else
            <div class="absolute inset-0 opacity-25" aria-hidden="true"
                 style="background-image: repeating-radial-gradient(circle at 15% 120%, #fff 0 1px, transparent 1px 18px);"></div>
            <span class="pointer-events-none absolute -bottom-6 right-6 select-none font-hand text-[6rem] leading-none text-white/25 sm:text-[9rem]" aria-hidden="true">{{ $theme['icon'] }}</span>
        @endif
        <div class="absolute inset-0 bg-gradient-to-t from-ink/60 via-transparent to-transparent" aria-hidden="true"></div>
        <span class="absolute left-4 top-4 inline-flex items-center gap-1.5 rounded-full bg-white/85 px-3 py-1 text-[11px] font-bold text-ink shadow-sm backdrop-blur">
            <span aria-hidden="true">{{ $theme['icon'] }}</span> {{ __('e2a79d19-b489-4512-b4c0-0c141cb2e36d') }}: {{ $theme['name'] }}
        </span>
    </div>

    {{-- ============ HỘ CHIẾU ============ --}}
    <section aria-labelledby="profile-name"
             class="relative z-10 mx-2 -mt-16 overflow-hidden rounded-[1.75rem] bg-white shadow-[0_24px_50px_-26px_rgba(20,33,61,0.5)] ring-1 ring-ink/5 sm:mx-6 sm:-mt-20 md:mx-10">
        <span class="absolute inset-x-0 top-0 h-1.5 {{ $theme['solid'] }}" aria-hidden="true"></span>

        <div class="flex flex-col items-center gap-5 p-5 pt-7 text-center sm:p-7 md:flex-row md:items-start md:text-left">
            <div class="relative shrink-0 -rotate-3 bg-white p-2 pb-8 shadow-[3px_10px_22px_-8px_rgba(20,33,61,0.55)] ring-1 ring-ink/5">
                <span class="absolute -top-2.5 left-1/2 z-10 h-5 w-14 -translate-x-1/2 -rotate-3 bg-paper-200/90 shadow-sm" aria-hidden="true"></span>
                <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="h-28 w-28 bg-paper-200 object-cover sm:h-32 sm:w-32">
                <span class="absolute inset-x-1 bottom-1 truncate text-center font-hand text-lg {{ $theme['text'] }}" aria-hidden="true">{{ $user->name }}</span>
            </div>

            <div class="min-w-0 flex-1 space-y-2.5">
                <p class="text-[10px] font-bold uppercase tracking-[0.3em] {{ $theme['text'] }}">
                    <i class="fa-solid fa-passport mr-1" aria-hidden="true"></i>{{ __('eff45d23-1014-4ca8-ba64-736055e04b42') }}
                    <span class="ml-1 font-mono tracking-normal text-ink/30">· VNM {{ strtoupper(substr((string) $user->id, -6)) }}</span>
                </p>
                <h1 id="profile-name" class="ck-heading flex flex-wrap items-center justify-center gap-2 text-3xl sm:text-4xl md:justify-start">
                    <span class="break-words">{{ $user->name }}</span>
                    @if($user->is_verified)
                        <i class="fa-solid fa-circle-check text-xl text-rose-500" title="Thành viên uy tín" aria-label="Thành viên uy tín"></i>
                    @endif
                </h1>
                <div class="flex flex-wrap items-center justify-center gap-2 md:justify-start">
                    <span class="rounded-full bg-stamp-gold px-3 py-1 text-[11px] font-bold text-ink">{{ $rankTitle }}</span>
                    <span class="rounded-full bg-emerald-50 px-3 py-1 text-[11px] font-bold text-emerald-700">{{ $levelTitle }} · Lv.{{ $userLevel }}</span>
                </div>

                <ul class="flex flex-wrap justify-center gap-x-4 gap-y-1 text-xs font-semibold text-ink/60 md:justify-start">
                    <li>
                        @if($favCategory)
                            <span aria-hidden="true">{{ $favCategory->icon ?? '📍' }}</span> {{ __('fbdd5920-5a6c-40a9-9cdd-48df6a3ed495', ['name' => $favCategory->name]) }}
                        @else
                            <span aria-hidden="true">🌱</span> {{ __('9e10730b-f72e-4b60-a17e-65758ff9d948') }}
                        @endif
                    </li>
                    @if($topProvince)
                        <li><i class="fa-solid fa-location-dot {{ $theme['text'] }}" aria-hidden="true"></i> {{ __('9cc81748-465b-4853-b892-9b1911e0c903', ['name' => $topProvince->name]) }}</li>
                    @endif
                    @if($firstCheckin)
                        <li><i class="fa-regular fa-calendar {{ $theme['text'] }}" aria-hidden="true"></i> {{ __('21092713-9444-47ad-9f2d-e86fbca1c875', ['date' => \Illuminate\Support\Carbon::parse($firstCheckin)->format('m/Y')]) }}</li>
                    @endif
                    @if($latestPlace?->province)
                        <li><i class="fa-solid fa-plane-arrival {{ $theme['text'] }}" aria-hidden="true"></i> {{ __('b788042c-dcb5-459f-8247-373b814d2db5', ['name' => $latestPlace->province->name]) }}</li>
                    @endif
                </ul>

                <p class="max-w-2xl font-hand text-2xl leading-snug text-ink/75">
                    “{{ $user->bio ?: __('310a3325-4b38-47ec-aacd-bb192d73fcb6') }}”
                </p>
            </div>

            <div class="flex shrink-0 flex-col items-center gap-3">
                <span class="ck-postmark h-24 w-24 bg-white {{ $theme['border'] }} {{ $theme['text'] }}" aria-hidden="true">
                    <span class="font-display text-2xl normal-case tabular-nums">{{ $progressPercentage }}%</span>
                    <span class="mt-0.5 text-[7px] tracking-widest">{{ __('c77993fe-c46a-4fd1-b22e-41428e5ab656') }}</span>
                </span>
                @if($isOwner)
                    <div class="flex gap-2">
                        <a href="{{ route('profile.edit') }}" class="ck-focus inline-flex items-center gap-1.5 rounded-xl bg-ink px-3.5 py-2 text-xs font-bold text-white transition hover:bg-ink-700">
                            <i class="fa-solid fa-user-pen" aria-hidden="true"></i> {{ __('c1a90404-6c42-48bf-a133-a193a6fed163') }}
                        </a>
                        <a href="{{ route('user.dashboard') }}" class="ck-focus inline-flex items-center gap-1.5 rounded-xl bg-paper-100 px-3.5 py-2 text-xs font-bold text-ink transition hover:bg-paper-200" title="{{ __('229339ab-3d8e-4a25-a72b-9891a1c60605') }}">
                            <i class="fa-solid fa-gauge" aria-hidden="true"></i><span class="sr-only">{{ __('229339ab-3d8e-4a25-a72b-9891a1c60605') }}</span>
                        </a>
                    </div>
                @endif
            </div>
        </div>

        {{-- số liệu --}}
        <dl class="grid grid-cols-2 gap-px border-t-2 border-dashed border-paper-300 bg-paper-200 sm:grid-cols-4">
            @foreach([
                [__('99941e9d-0db3-47a8-a529-1217c0b623e2'), $visitedCount . '/' . $totalProvinces, 'fa-map'],
                [__('d67132a0-8e21-4cae-b7de-7fd74c3f9e3e'), $totalPlacesCount, 'fa-camera-retro'],
                [__('64fe00f9-99de-4e5e-a89f-e133a199885b'), $itineraryCount, 'fa-book-open'],
                [__('a4d908e7-2c10-4acc-bdbf-45a77853948f'), $favCategory ? (($favCategory->icon ?? '') . ' ' . $favCategory->name) : '—', 'fa-heart'],
            ] as [$label, $value, $icon])
                <div class="bg-white px-4 py-3 text-center sm:text-left">
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-ink/45"><i class="fa-solid {{ $icon }} mr-1 {{ $theme['text'] }}" aria-hidden="true"></i>{{ $label }}</dt>
                    <dd class="mt-0.5 truncate font-display text-xl font-semibold text-ink tabular-nums">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    {{-- ============ TRANG VISA ============ --}}
    <section aria-labelledby="visa-title" class="mx-2 mt-8 sm:mx-6 md:mx-10">
        <div class="mb-4 flex flex-wrap items-end justify-between gap-2">
            <div>
                <h2 id="visa-title" class="ck-heading text-2xl">{{ __('d7895ee6-9b43-499e-a433-cd7919120d5f') }}</h2>
                <p class="text-sm text-ink/50">{{ __('7278c78d-c332-43ef-a413-3bf1cf311491') }}</p>
            </div>
            @if($provinceStats->isNotEmpty() && $totalProvinces > $visitedCount)
                <p class="font-hand text-xl {{ $theme['text'] }}">{{ __('974dd09c-9c7f-40be-956f-fd0a2945f131', ['n' => $totalProvinces - $visitedCount]) }}</p>
            @endif
        </div>

        <div class="rounded-3xl bg-white/70 p-4 ring-1 ring-paper-300 sm:p-6"
             style="background-image: repeating-linear-gradient(-45deg, transparent 0 14px, rgba(20,33,61,0.025) 14px 15px);">
            @if($provinceStats->isNotEmpty())
                <ul class="no-scrollbar -mx-1 flex gap-4 overflow-x-auto px-1 py-2 sm:flex-wrap sm:overflow-visible">
                    @foreach($provinceStats as $i => $stat)
                        @php $prov = $provinceNames[$stat->province_id] ?? null; @endphp
                        @if($prov)
                            <li class="shrink-0">
                                <span class="ck-postmark h-[88px] w-[88px] bg-white/80 p-1.5 {{ $theme['border'] }} {{ $theme['text'] }} {{ $tilts[$i % count($tilts)] }}" title="{{ $prov->name }}">
                                    <span class="text-[7px] tracking-widest opacity-70">Check-in</span>
                                    <span class="my-0.5 line-clamp-2 text-[11px] leading-tight normal-case">{{ $prov->name }}</span>
                                    <span class="text-[8px] normal-case">{{ __('cd49b232-7748-4408-98eb-58b1b46d1e0e', ['n' => $stat->total]) }}</span>
                                </span>
                            </li>
                        @endif
                    @endforeach
                </ul>
            @else
                <div class="flex flex-col items-center gap-3 py-6 text-center">
                    <div class="flex gap-3" aria-hidden="true">
                        @for($i = 0; $i < 3; $i++)
                            <span class="ck-postmark h-16 w-16 border-ink/15 text-ink/20 {{ $tilts[$i] }}"><i class="fa-solid fa-location-dot"></i></span>
                        @endfor
                    </div>
                    <p class="text-sm text-ink/50">{{ __('9157cf24-d6bb-46bb-b70b-1355d610ea27') }}</p>
                </div>
            @endif
        </div>

        @php $usedCategories = $categories->filter(fn ($c) => ($categoryStats[$c->id] ?? 0) > 0)->sortByDesc(fn ($c) => $categoryStats[$c->id]); @endphp
        @if($usedCategories->isNotEmpty())
            <div class="mt-4 flex flex-wrap items-center gap-2">
                <span class="mr-1 font-hand text-xl text-ink/60">{{ __('71d9a6cb-47b7-4f26-bb4d-c8671de11c3d') }}:</span>
                @foreach($usedCategories as $category)
                    <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-bold text-ink ring-1 ring-ink/5 {{ $loop->first ? $theme['soft'] : 'bg-white' }}">
                        <span aria-hidden="true">{{ $category->icon ?? '📍' }}</span> {{ $category->name }}
                        <span class="rounded-full bg-white px-1.5 text-[10px] tabular-nums {{ $theme['text'] }}">{{ $categoryStats[$category->id] }}</span>
                    </span>
                @endforeach
            </div>
        @endif
    </section>

    <style>
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
</div>
