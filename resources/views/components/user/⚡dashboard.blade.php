<?php
use Livewire\Component;
use Livewire\WithFileUploads;
use App\Models\Place;
use App\Models\Itinerary;
use App\Models\PlaceLike;
use App\Models\PlaceComment;
use App\Models\Province;
use App\Models\Category;
use Illuminate\Support\Facades\Auth;
use App\Traits\HasTravelRank;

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
        // Đếm tổng số tỉnh thành từ bảng provinces thay vì config cũ
        $this->totalProvinces = Province::count();
        $this->calculateProgress();
    }

    public function calculateProgress()
    {
        if (!Auth::check()) {
            return;
        }

        $user = Auth::user();

        // Lấy các Place kèm theo khóa ngoại province_id và category_id
        $userPlaces = Place::select('province_id', 'category_id')
            ->where('user_id', $user->id)
            ->where('is_published', true)
            ->get();

        // Lấy danh sách các tỉnh thành đã check-in duy nhất
        $this->visitedProvinces = $userPlaces->whereNotNull('province_id')->pluck('province_id')->unique()->toArray();
        $this->visitedCount = count($this->visitedProvinces);

        if ($this->totalProvinces > 0) {
            $this->progressPercentage = round(($this->visitedCount / $this->totalProvinces) * 100, 1);
        }

        $this->totalPlacesCount = $userPlaces->count();

        // Thống kê theo category_id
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

    public function updatedAvatar()
    {
        $this->validate(
            [
                'avatar' => 'image|max:2048|mimes:jpeg,png,jpg,webp',
            ],
            [
                'avatar.image' => __('3d79c74e-0cc7-445e-8ff7-0c235acf4330'),
                'avatar.max'   => __('2367acaf-87a1-40dd-9e81-06b3e1c6598d'),
                'avatar.mimes' => __('66db6f67-8892-408c-bd98-4e4dc13c4122'),
            ]
        );

        $user = Auth::user();
        $path = $this->avatar->store('avatars', 'public');

        $user->update([
            'avatar' => $path
        ]);

        $this->dispatch('notify', message: __('7d1182ad-f1b1-4972-9faa-8f4c5751f51a').' ✨', type: 'info');
    }

    public function updatedCoverPhoto()
    {
        $this->validate(
            [
                'coverPhoto' => 'image|max:5120|mimes:jpeg,png,jpg,webp', // Tối đa 5MB
            ],
            [
                'coverPhoto.image' => __('7a36ce5f-6903-4bdb-be3c-11051f7613f0'),
                'coverPhoto.max'   => __('7fa4c957-36fd-4d13-a81f-acd0dae7712f'),
                'coverPhoto.mimes' => __('9dfbe237-1102-4e87-a6d7-cb154d61349a'),
            ]
        );

        $user = Auth::user();
        $path = $this->coverPhoto->store('covers', 'public');

        $user->update([
            'cover_photo' => $path
        ]);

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

<div class="min-h-screen antialiased">

    <div class="relative bg-slate-950 h-64 overflow-hidden shadow-inner group/cover">

        @if($user->cover_photo)
            <img src="{{ $coverPhoto ? $coverPhoto->temporaryUrl() :  $user->cover_photo_url }}"
                 wire:loading.class="opacity-50" wire:target="coverPhoto"
                 class="absolute inset-0 w-full h-full object-cover transition-opacity duration-300">
        @else
            <div class="absolute inset-0 bg-gradient-to-r from-slate-900 to-indigo-950"></div>
        @endif
        <div class="absolute inset-0 bg-gradient-to-t from-[#f6f8fa] via-slate-950/40 to-slate-950/20"></div>

        <label class="absolute top-4 right-4 bg-black/60 hover:bg-black/80 text-white text-[11px] font-bold px-3 py-2 rounded-xl cursor-pointer backdrop-blur-md transition-all shadow-lg flex items-center gap-2 opacity-0 group-hover/cover:opacity-100 transform translate-y-1 group-hover/cover:translate-y-0 duration-200 z-20 select-none">
            <span wire:loading.remove wire:target="coverPhoto"><i class="fa-solid fa-camera"></i> {{ __('1eb31088-5aac-461b-afcd-35c142c14a47') }}</span>
            <span wire:loading wire:target="coverPhoto"><i class="fa-solid fa-spinner animate-spin"></i>{{ __('0d9e9fe6-7a71-4f0a-8924-d410502e4e23') }}</span>
            <input type="file" wire:model="coverPhoto" class="hidden" accept=".jpg,.jpeg,.png,.webp">
        </label>

        <div class="max-w-7xl mx-auto h-full px-4 md:px-8 flex items-end pb-6 relative z-10">
            <div class="flex flex-col md:flex-row items-center md:items-end justify-between w-full gap-4">
                <div class="flex flex-col md:flex-row items-center md:items-end gap-5 text-center md:text-left">

                    <div class="w-24 h-24 rounded-3xl bg-white p-1 shadow-2xl -mb-2 border border-white/20 relative group/avatar">
                        <img src="{{ $avatar ? $avatar->temporaryUrl() : $user->avatar_url }}"
                             wire:loading.class="opacity-40" wire:target="avatar"
                             class="w-full h-full rounded-[1.3rem] object-cover transition-all">

                        <label class="absolute inset-1 rounded-[1.3rem] bg-black/50 opacity-0 group-hover/avatar:opacity-100 flex flex-col items-center justify-center text-white text-[9px] font-black uppercase tracking-wider cursor-pointer transition-opacity duration-200 select-none">
                            <span wire:loading.remove wire:target="avatar" class="flex flex-col items-center gap-1">
                                <i class="fa-solid fa-camera text-sm"></i>
                                {{ __('8ee246f0-3b4b-4bb0-a028-3595e8634752') }}
                            </span>
                            <span wire:loading wire:target="avatar">
                                <i class="fa-solid fa-spinner animate-spin text-sm"></i>
                            </span>
                            <input type="file" wire:model="avatar" class="hidden" accept=".jpg,.jpeg,.png,.webp">
                        </label>
                    </div>

                    <div class="mb-2">
                        <h1 class="text-2xl font-black text-white tracking-tight drop-shadow-sm flex items-center gap-2 justify-center md:justify-start">
                            {{ $user->name }}
                            @if($user->is_verified)
                                <i class="fa-solid fa-circle-check text-rose-500 text-lg"></i>
                            @endif
                            <span class="text-xs bg-amber-400/90 text-slate-900 px-2 py-0.5 rounded-full font-black uppercase tracking-wider shadow-sm">
                                {{ $rankTitle }}
                            </span>
                        </h1>
                        <p class="text-slate-300 font-medium text-xs mt-1">
                            {{ __('59a47d18-03ba-4f80-acd6-0ae257b48a8f') }}
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <a href="{{ route('user.itinerary.create') }}" class="inline-flex items-center gap-2 px-5 py-3 bg-slate-900/80 hover:bg-slate-900 backdrop-blur text-white rounded-2xl font-bold text-xs uppercase tracking-wider transition-all shadow-lg active:scale-95 border border-white/10">
                        <i class="fa-solid fa-map-location-dot"></i>
                        <span>{{ __('Tạo lịch trình') }}</span>
                    </a>
                    <a href="{{ route('user.places.create') }}" class="inline-flex items-center gap-2 px-5 py-3 bg-rose-500 hover:bg-rose-600 text-white rounded-2xl font-bold text-xs uppercase tracking-wider transition-all shadow-lg active:scale-95">
                        <i class="fa-solid fa-circle-plus"></i>
                        <span>{{ __('9193ef61-95fa-4440-96be-7f2bdf9eedbd') }}</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 md:px-8 mt-4">
        @error('avatar') <div class="bg-rose-50 text-rose-600 text-xs font-bold px-4 py-2.5 rounded-xl border border-rose-100">⚠️ {{ $message }}</div> @enderror
        @error('coverPhoto') <div class="bg-rose-50 text-rose-600 text-xs font-bold px-4 py-2.5 rounded-xl border border-rose-100 mt-2">⚠️ {{ $message }}</div> @enderror
    </div>

    <div class="max-w-7xl mx-auto px-4 md:px-8 -mt-4">

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">

            <div class="lg:col-span-8 space-y-8">

                <div class="space-y-4 mt-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div class="bg-gradient-to-br from-slate-900 via-slate-900 to-slate-950 p-5 rounded-3xl border border-slate-800 shadow-lg relative overflow-hidden group">
                            <div class="absolute -right-4 -bottom-4 text-sky-500/10 text-6xl font-black group-hover:scale-110 transition-transform duration-300">
                                <i class="fa-solid fa-eye"></i>
                            </div>
                            <div class="flex items-center justify-between mb-2 relative z-10">
                                <span class="text-[10px] font-black text-sky-400 uppercase tracking-widest">
                                    {{ __('eb95082d-9a28-4b9c-b5da-2b94607fb4c1') }}
                                </span>
                                <div class="w-7 h-7 rounded-xl bg-sky-500/15 text-sky-400 flex items-center justify-center border border-sky-500/20 shadow-inner">
                                    <i class="fa-solid fa-eye text-xs"></i>
                                </div>
                            </div>
                            <span class="text-2xl sm:text-3xl font-black text-white tracking-tight relative z-10">{{ number_format($totalViews) }}</span>
                        </div>

                        <div class="bg-gradient-to-br from-slate-900 via-slate-900 to-slate-950 p-5 rounded-3xl border border-slate-800 shadow-lg relative overflow-hidden group">
                            <div class="absolute -right-4 -bottom-4 text-rose-500/10 text-6xl font-black group-hover:scale-110 transition-transform duration-300">
                                <i class="fa-solid fa-heart"></i>
                            </div>
                            <div class="flex items-center justify-between mb-2 relative z-10">
                                <span class="text-[10px] font-black text-rose-400 uppercase tracking-widest">
                                    {{ __('36c7f0b1-3435-4158-8fda-3c881990329f') }}
                                </span>
                                <div class="w-7 h-7 rounded-xl bg-rose-500/15 text-rose-400 flex items-center justify-center border border-rose-500/20 shadow-inner">
                                    <i class="fa-solid fa-heart text-xs"></i>
                                </div>
                            </div>
                            <span class="text-2xl sm:text-3xl font-black text-white tracking-tight relative z-10">{{ $totalLikes }}</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <button type="button" wire:click="setActiveTab('places')"
                            class="p-5 rounded-3xl border-2 transition-all duration-300 relative overflow-hidden group text-left shadow-md
                            {{ $activeTab === 'places'
                                ? 'border-rose-500 bg-rose-50/70 shadow-rose-200/50 ring-4 ring-rose-500/10'
                                : 'border-slate-200/90 bg-white hover:border-slate-300 hover:shadow-lg' }}">

                            <div class="flex justify-between items-center mb-2">
                                <span class="text-[10px] font-black uppercase tracking-widest {{ $activeTab === 'places' ? 'text-rose-600' : 'text-slate-500' }}">
                                    {{ __('bdc12464-b1d1-4743-b75a-eecf8ca9b7e7') }}
                                </span>
                                <div class="w-7 h-7 rounded-xl flex items-center justify-center transition-transform group-hover:scale-110 {{ $activeTab === 'places' ? 'bg-rose-500 text-white shadow-md shadow-rose-500/30' : 'bg-slate-100 text-slate-600' }}">
                                    <i class="fa-solid fa-arrow-right text-xs"></i>
                                </div>
                            </div>
                            <span class="text-3xl font-black text-slate-900 tracking-tight">{{ $totalPlaces }}</span>
                        </button>

                        <button type="button" wire:click="setActiveTab('itineraries')"
                            class="p-5 rounded-3xl border-2 transition-all duration-300 relative overflow-hidden group text-left shadow-md
                            {{ $activeTab === 'itineraries'
                                ? 'border-rose-500 bg-rose-50/70 shadow-rose-200/50 ring-4 ring-rose-500/10'
                                : 'border-slate-200/90 bg-white hover:border-slate-300 hover:shadow-lg' }}">

                            <div class="flex justify-between items-center mb-2">
                                <span class="text-[10px] font-black uppercase tracking-widest {{ $activeTab === 'itineraries' ? 'text-rose-600' : 'text-slate-500' }}">
                                    Lịch trình
                                </span>
                                <div class="w-7 h-7 rounded-xl flex items-center justify-center transition-transform group-hover:scale-110 {{ $activeTab === 'itineraries' ? 'bg-rose-500 text-white shadow-md shadow-rose-500/30' : 'bg-slate-100 text-slate-600' }}">
                                    <i class="fa-solid fa-arrow-right text-xs"></i>
                                </div>
                            </div>
                            <span class="text-3xl font-black text-slate-900 tracking-tight">{{ $totalItineraries }}</span>
                        </button>
                    </div>
                </div>

                <div>
                    @if($activeTab === 'places')
                        <livewire:user.place-list />
                    @else
                        <livewire:user.itinerary-list />
                    @endif
                </div>

            </div>

            <div class="lg:col-span-4 space-y-6">

                <div class="bg-white rounded-2xl border border-slate-100 p-5 shadow-sm space-y-4 mt-4">
                    <div class="flex items-center gap-3 border-b border-slate-50 pb-3">
                        <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-500 flex items-center justify-center text-sm shadow-inner">
                            <i class="fa-solid fa-trophy"></i>
                        </div>
                        <div>
                            <h4 class="text-xs font-black text-slate-800 uppercase tracking-tight">{{ __('e9c6cd8d-036d-4846-94af-f67aadbb793d') }}</h4>
                            <p class="text-[10px] text-slate-400 font-medium">{{ __('9bbd8ac3-685a-4049-9f0a-c9b7f6965acb') }}</p>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <div class="flex justify-between text-[11px] font-bold text-slate-500">
                            <span>{{ $levelTitle }}</span>
                            <span>Level {{ $userLevel }}</span>
                        </div>
                        <div class="w-full bg-slate-100 h-2 rounded-full overflow-hidden">
                            <div class="bg-gradient-to-r from-rose-400 to-rose-500 h-full rounded-full" style="width: {{ $progressPercentage }}%"></div>
                        </div>
                        <p class="text-[10px] text-slate-400 italic font-medium pt-1">{{ __('732d7c58-543d-4024-93bd-8a9673afc939') }}</p>
                    </div>
                </div>

                <div class="bg-slate-900 rounded-2xl p-6 text-white relative overflow-hidden shadow-xl shadow-slate-950/10">
                    <div class="absolute -right-6 -top-6 w-24 h-24 bg-rose-500/20 rounded-full blur-2xl"></div>
                    <div class="absolute -left-6 -bottom-6 w-20 h-20 bg-amber-500/10 rounded-full blur-xl"></div>

                    <div class="relative z-10 space-y-3">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-amber-400 animate-pulse"></span>
                            <span class="text-[9px] font-black uppercase tracking-[0.2em] text-slate-400">{{ __('a8abf430-4cd6-41b3-97df-310b0a6349bf') }}</span>
                        </div>
                        <p class="text-xs font-medium leading-relaxed text-slate-300">
                            {{ __('5c882006-dcb3-40fd-becd-7d5439237c01') }} <span class="text-white font-black italic">{{ __('af750c14-a940-4fa7-b7ba-83af5cae9d64') }}</span> {{ __('86bc2c61-1898-4ad1-b7c8-2ff40444fb7d') }} <span class="text-amber-400 font-bold">{{ __('e8148477-4be9-4886-895f-327a701a58ae') }}</span> {{ __(('2035fd31-289d-44a9-a901-ff0027f481d8')) }}
                        </p>
                    </div>
                </div>

                @if(Auth::user()->hasRole('user'))
                    <div class="lg:col-span-4 lg:sticky lg:top-6 space-y-6 bg-slate-900 rounded-2xl">
                        <livewire:travel-map :user="Auth::user()" />
                    </div>
                @endif
            </div>

        </div>

    </div>
</div>
