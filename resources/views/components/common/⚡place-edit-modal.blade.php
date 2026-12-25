<?php

use Livewire\Component;

use Livewire\WithFileUploads;
use App\Models\Place;
use App\Models\PlaceImage;
use App\Models\Province;
use App\Models\Category;
use App\Services\Place\PlaceService;
use App\Services\Media\ImageUploadService;
use Livewire\Attributes\On;
use App\Traits\GeocodingTrait;

new class extends Component
{
    use WithFileUploads, GeocodingTrait;

    public $showModal = false;
    public $placeId;

    public $lat;
    public $lng;
    public $title = '';
    public $province_id = '';
    public $address = '';
    public $description = '';
    public $category_id = '';
    public $searchProvince = '';

    public $newImages = [];
    public $existingImages = [];

    public $useCurrentLocation = false;

    protected $rules = [
        'title' => 'required|string|max:255',
        'province_id' => 'required',
        'category_id' => 'required',
    ];

    protected PlaceService $places;

    public function boot(PlaceService $places)
    {
        $this->places = $places;
    }

    #[On('openPlaceEditModal')]
    public function openModal($id)
    {
        $place = Place::with(['province', 'category'])->findOrFail($id);
        $this->authorize('update', $place);

        $this->placeId = $id;
        $this->title = $place->title;
        $this->province_id = $place->province_id;
        $this->address = $place->address;
        $this->description = $place->description;
        $this->category_id = $place->category_id;
        $this->lat = $place->lat;
        $this->lng = $place->lng;

        $this->existingImages = $place->images()->get()->toArray();

        $this->searchProvince = $place->province->name ?? '';

        $this->newImages = [];
        $this->showModal = true;
    }

    public function closeModal()
    {
        $this->showModal = false;
        $this->reset(['placeId', 'title', 'province_id', 'address', 'description', 'category_id', 'searchProvince', 'newImages', 'existingImages']);
    }

    public function setPrimary($imageId)
    {
        $place = $this->editablePlace();
        $this->places->setPrimaryImage($place, (string) $imageId);
        $this->existingImages = $place->images()->get()->toArray();
    }

    public function deleteImage($imageId)
    {
        $place = $this->editablePlace();
        $this->places->deleteImage($place, (string) $imageId);
        $this->existingImages = $place->images()->get()->toArray();
    }

    public function updatePlace()
    {
        $place = $this->editablePlace();
        $this->validate([
            ...$this->rules,
            'newImages' => 'array|max:'.PlaceService::MAX_IMAGES,
            'newImages.*' => [...ImageUploadService::rules('checkin'), 'mimes:jpeg,png,gif,webp'],
        ]);

        $this->places->update($place, [
            'title' => $this->title,
            'province_id' => $this->province_id,
            'address' => $this->address,
            'description' => $this->description,
            'category_id' => $this->category_id,
        ], $this->newImages ?: []);

        $this->dispatch('notify', message: 'Cập nhật địa điểm thành công! 🎉', type: 'success');

        $this->dispatch('placeUpdated');

        $this->closeModal();
    }

    /** Địa điểm đang sửa — luôn kiểm tra lại quyền vì placeId là public property. */
    private function editablePlace(): Place
    {
        $place = Place::findOrFail($this->placeId);
        $this->authorize('update', $place);

        return $place;
    }
};
?>

<div>
    @if($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-ink/70 backdrop-blur-sm"
             role="dialog" aria-modal="true" aria-labelledby="place-edit-title"
             x-data x-init="$nextTick(() => document.getElementById('place-edit-name')?.focus())"
             @keydown.escape.window="$wire.closeModal()">
            <div class="relative flex max-h-[92vh] w-full max-w-5xl flex-col overflow-hidden rounded-[1.75rem] bg-white shadow-2xl ring-1 ring-ink/5">

                <!-- Modal Header -->
                <div class="ck-paper flex shrink-0 items-center justify-between border-b-2 border-dashed border-paper-300 px-5 py-4 sm:px-8">
                    <h3 id="place-edit-title" class="ck-heading text-xl sm:text-2xl"><i class="fa-solid fa-pen-to-square mr-2 text-rose-500" aria-hidden="true"></i>{{ __('c3726997-eeee-4c24-9850-2071187ebd6c') }}</h3>
                    <button type="button" wire:click="closeModal" aria-label="{{ __('b4640c3f-6f8a-4043-b9df-eda1749f1ae1') }}" class="ck-focus flex h-10 w-10 items-center justify-center rounded-full bg-white text-ink/60 shadow-sm ring-1 ring-ink/10 transition hover:text-rose-600"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                </div>

                <!-- Scrollable Body Form -->
                <div class="overflow-y-auto p-5 sm:p-8 space-y-6 custom-scrollbar">
                    <form wire:submit.prevent="updatePlace" id="updatePlaceForm" class="grid grid-cols-1 lg:grid-cols-12 gap-6 sm:gap-8">

                        <!-- Left Column: Basic Info & Images -->
                        <div class="lg:col-span-6 space-y-5">
                            <div class="space-y-2">
                                <label for="place-edit-name" class="ml-1 text-xs font-bold text-ink/60">Tên địa điểm <span class="text-rose-500">*</span></label>
                                <input id="place-edit-name" type="text" wire:model="title" @error('title') aria-invalid="true" @enderror class="w-full rounded-2xl border-paper-300 bg-paper-50 px-4 py-3 font-display text-lg font-semibold text-ink transition focus:border-rose-400 focus:bg-white focus:ring-4 focus:ring-rose-500/10">
                                @error('title') <span class="text-rose-500 text-[10px] font-bold">{{ $message }}</span> @enderror
                            </div>

                            <div class="space-y-2"
                                x-data="{
                                    open: false,
                                    searchLabel: @entangle('searchProvince'),

                                    selectItem(id, name) {
                                        this.searchLabel = name;
                                        this.open = false;
                                        $wire.set('province_id', id);
                                        $wire.set('searchProvince', name);
                                    }
                                }"
                                @click.away="open = false">

                                <label for="place-edit-province" class="ml-1 text-xs font-bold text-ink/60">Thành phố <span class="text-rose-500">*</span></label>

                                <div class="relative">
                                    <input id="place-edit-province" type="text" autocomplete="off"
                                        wire:model.live.debounce.200ms="searchProvince"
                                        x-model="searchLabel"
                                        @focus="open = true"
                                        @input="open = true"
                                        @keydown.escape="open = false"
                                        placeholder="{{ __('af872e6b-f295-4195-b026-fb6969a79b2c') }}"
                                        class="w-full rounded-2xl border-paper-300 bg-paper-50 px-4 py-3 text-sm font-semibold text-ink transition focus:border-rose-400 focus:bg-white focus:ring-4 focus:ring-rose-500/10">

                                    <div x-show="open"
                                        x-transition
                                        class="absolute z-50 left-0 right-0 mt-2 max-h-56 overflow-y-auto bg-white border border-slate-100 rounded-2xl shadow-xl p-2 custom-scrollbar"
                                        style="display: none;">

                                        @php
                                            $keyword = $searchProvince ?? '';

                                            $filteredProvinces = Province::with('translations')
                                                ->when($keyword, function($query) use ($keyword) {
                                                    $query->whereHas('translations', function($q) use ($keyword) {
                                                        $q->where('name', 'like', '%' . $keyword . '%');
                                                    });
                                                })
                                                ->limit(50)
                                                ->get();
                                        @endphp

                                        @forelse($filteredProvinces as $province)
                                            <button type="button"
                                                    @mousedown="selectItem('{{ $province->id }}', @js($province->name))"
                                                    class="w-full flex items-center gap-3 px-3 py-2.5 hover:bg-rose-50 text-slate-700 rounded-xl transition-all group text-left">
                                                <i class="fa-solid fa-location-dot text-slate-400 group-hover:text-rose-500 transition-colors text-xs"></i>
                                                <span class="font-medium text-xs sm:text-sm">{{ $province->name }}</span>
                                            </button>
                                        @empty
                                            <div class="p-3 text-center text-xs text-slate-400 italic">
                                                Không tìm thấy thành phố nào
                                            </div>
                                        @endforelse
                                    </div>
                                </div>
                                @error('province_id') <span class="text-rose-500 text-[11px] font-bold block mt-1">⚠️ {{ $message }}</span> @enderror
                            </div>

                            <div class="space-y-2">
                                <p class="ml-1 text-xs font-bold text-ink/60">Phân loại <span class="text-rose-500">*</span></p>
                                <div class="flex flex-wrap gap-1.5 pt-0.5 max-h-36 overflow-y-auto p-1 bg-slate-50/50 rounded-2xl border border-slate-100 custom-scrollbar">
                                    @foreach(Category::with(['translations' => function($q) {
                                        $q->where('locale', auth()->user()->locale ?? app()->getLocale())->orWhere('locale', 'vi');
                                    }])->get() as $category)
                                        <button type="button"
                                            wire:click="$set('category_id', '{{ $category->id }}')"
                                            class="px-3 py-2 rounded-xl text-[11px] font-bold border transition-all transform active:scale-95 flex items-center gap-1
                                            {{ $category_id == $category->id
                                                ? 'bg-rose-500 text-white border-rose-500 shadow-sm shadow-rose-500/20'
                                                : 'bg-white text-slate-600 border-slate-200/80 hover:bg-slate-100 hover:text-slate-900'
                                            }}">
                                            @if($category->icon)
                                                <span>{{ $category->icon }}</span>
                                            @endif
                                            <span>{{ $category->name }}</span>
                                        </button>
                                    @endforeach
                                </div>
                                @error('category_id') <span class="text-rose-500 text-[11px] font-bold block mt-1">⚠️ {{ $message }}</span> @enderror
                            </div>

                            <div class="space-y-3">
                                <p class="ml-1 text-xs font-bold text-ink/60">
                                    Album hình ảnh (Tối đa 5 ảnh)
                                </p>

                                <div class="grid grid-cols-5 gap-2 sm:gap-3">
                                    @foreach($existingImages as $img)
                                        <div wire:key="edit-img-{{ $img['id'] }}" class="relative aspect-square overflow-hidden rounded-xl ring-2 transition {{ $img['is_primary'] ? 'ring-rose-500 shadow-md' : 'ring-transparent' }}">
                                            <img src="{{ ImageUploadService::publicUrl(ImageUploadService::variantPath($img['image'], 320)) }}" alt="" decoding="async" width="84" height="84" class="h-full w-full bg-paper-200 object-cover">

                                            @if($img['is_primary'])
                                                <span class="absolute inset-x-0 bottom-0 bg-rose-500 py-0.5 text-center text-[9px] font-bold uppercase text-white">{{ __('922320ba-c8d9-4ec7-bd13-86d595885871') }}</span>
                                            @else
                                                <button type="button" wire:click="setPrimary('{{ $img['id'] }}')"
                                                        aria-label="{{ __('fd5c43e9-76cb-49f6-8db8-0dc60b59a49c') }}" title="{{ __('fd5c43e9-76cb-49f6-8db8-0dc60b59a49c') }}"
                                                        class="absolute bottom-1 left-1 flex h-6 w-6 items-center justify-center rounded-md bg-white/90 text-amber-500 shadow-sm transition hover:bg-amber-500 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500">
                                                    <i class="fa-solid fa-star text-[10px]" aria-hidden="true"></i>
                                                </button>
                                            @endif

                                            <button type="button"
                                                    wire:click="deleteImage('{{ $img['id'] }}')"
                                                    wire:loading.attr="disabled" wire:target="deleteImage('{{ $img['id'] }}')"
                                                    aria-label="{{ __('3844fa0e-a6f5-4190-8157-95a507351526') }}" title="{{ __('3844fa0e-a6f5-4190-8157-95a507351526') }}"
                                                    class="absolute right-1 top-1 flex h-6 w-6 items-center justify-center rounded-md bg-white/90 text-rose-500 shadow-sm transition hover:bg-rose-500 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500">
                                                <i class="fa-solid fa-xmark text-[10px]" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    @endforeach

                                    @if($newImages)
                                        @foreach($newImages as $index => $image)
                                            <div class="relative aspect-square rounded-xl overflow-hidden border-2 border-rose-200">
                                                @php try { $previewUrl = $image->temporaryUrl(); } catch (\Throwable $e) { $previewUrl = null; } @endphp
                                                @if($previewUrl)<img src="{{ $previewUrl }}" alt="" class="w-full h-full object-cover opacity-60">@endif
                                                <div class="absolute inset-0 flex items-center justify-center">
                                                    <i class="fa-solid fa-cloud-arrow-up text-rose-500 animate-pulse text-xs"></i>
                                                </div>
                                            </div>
                                        @endforeach
                                    @endif

                                    @if(count($existingImages) + count($newImages) < 5)
                                        <label class="flex aspect-square cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border-2 border-dashed border-paper-300 bg-paper-50 text-ink/40 transition hover:border-rose-400 hover:text-rose-500 focus-within:ring-2 focus-within:ring-rose-500">
                                            <i wire:loading.remove wire:target="newImages" class="fa-solid fa-plus" aria-hidden="true"></i>
                                            <i wire:loading wire:target="newImages" class="fa-solid fa-spinner fa-spin text-rose-500" aria-hidden="true"></i>
                                            <span class="sr-only">{{ __('632bf1c1-3d50-4b07-a3b6-7ebe5104b08a') }}</span>
                                            <input type="file" {!! image_upload_attributes('checkin') !!} wire:model="newImages" class="sr-only" multiple accept=".jpg,.jpeg,.png,.gif,.webp">
                                        </label>
                                    @endif
                                </div>
                                @error('newImages.*') <span class="text-rose-500 text-[10px] font-bold">{{ $message }}</span> @enderror
                                @error('newImages') <span class="text-rose-500 text-[10px] font-bold">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <!-- Right Column: Location, Map & Description -->
                        <div class="lg:col-span-6 space-y-5">
                            <div class="space-y-1.5"
                                x-data="{
                                    lat: @entangle('lat'),
                                    lng: @entangle('lng'),
                                    useLocation: @entangle('useCurrentLocation'),
                                    geoError: false,

                                    getLocation() {
                                        if (!this.useLocation) return;

                                        if (navigator.geolocation) {
                                            this.geoError = false;
                                            navigator.geolocation.getCurrentPosition((position) => {
                                                $wire.call('getAddressFromCoordinates', position.coords.latitude, position.coords.longitude)
                                                    .catch(() => { this.geoError = true; this.useLocation = false; });
                                            }, () => { this.geoError = true; this.useLocation = false; });
                                        } else {
                                            this.geoError = true; this.useLocation = false;
                                        }
                                    },

                                    toggleLocationMode() {
                                        this.useLocation = !this.useLocation;
                                        if (this.useLocation) {
                                            this.getLocation();
                                        } else {
                                            this.lat = null;
                                            this.lng = null;
                                        }
                                    }
                                }">

                                <div class="flex items-center justify-between ml-1 mb-1">
                                    <label for="place-edit-address" class="text-xs font-bold text-ink/60">
                                        Địa chỉ <span class="text-rose-500">*</span>
                                    </label>

                                    <div class="flex items-center gap-2 cursor-pointer" @click="toggleLocationMode()" role="switch" :aria-checked="(!!useLocation).toString()" tabindex="0" @keydown.enter.prevent="toggleLocationMode()" @keydown.space.prevent="toggleLocationMode()">
                                        <span class="text-[10px] font-bold" :class="useLocation ? 'text-rose-500' : 'text-slate-400'">
                                            <span x-text="useLocation ? 'Đang dùng GPS' : 'Tự nhập địa chỉ'"></span>
                                        </span>
                                        <button type="button" class="w-8 h-4 flex items-center rounded-full p-1 transition-colors duration-300"
                                            :class="useLocation ? 'bg-rose-500' : 'bg-slate-300'">
                                            <div class="bg-white w-3 h-3 rounded-full shadow-md transform transition-transform duration-300"
                                                :class="useLocation ? 'translate-x-4' : 'translate-x-0'"></div>
                                        </button>
                                    </div>
                                </div>

                                <div class="relative">
                                    <input id="place-edit-address" type="text"
                                        wire:model.live.debounce.1000ms="address"
                                        x-on:blur="if(!useLocation) { $wire.searchAddress($el.value) }"
                                        x-on:keydown.enter.prevent="if(!useLocation) { $wire.searchAddress($el.value) }"
                                        :readonly="useLocation"
                                        :class="useLocation ? 'bg-slate-100 text-slate-500 cursor-not-allowed' : 'bg-slate-50/60 text-slate-800'"
                                        placeholder="Nhập địa chỉ chi tiết..."
                                        class="w-full px-4 py-3 border border-slate-200/60 rounded-xl focus:outline-none focus:border-rose-400 transition-all text-xs font-semibold placeholder-slate-400 pr-10">

                                    <button type="button" @click="getLocation()" x-show="useLocation" aria-label="Lấy lại vị trí hiện tại"
                                            class="absolute right-3 top-3 text-rose-500 hover:text-rose-600 transition-colors" title="Lấy lại vị trí hiện tại">
                                        <i class="fa-solid fa-location-crosshairs"></i>
                                    </button>
                                </div>

                                <p class="text-[10px] text-slate-400 italic ml-1">
                                    <span x-show="useLocation">💡 Đang tự động lấy tọa độ GPS. Bật sang "Tự nhập địa chỉ" nếu muốn gõ tay chỉnh sửa.</span>
                                    <span x-show="!useLocation">💡 Bạn đang ở chế độ tự nhập. Nhập địa chỉ xong bấm Enter hoặc click ra ngoài để hệ thống ghim bản đồ.</span>
                                </p>

                                <p x-show="geoError" style="display: none;" class="ml-1 text-xs font-semibold text-amber-700" role="alert"><i class="fa-solid fa-triangle-exclamation mr-1" aria-hidden="true"></i>{{ __('0d507124-7b63-4ed6-a2c3-a45824ad1f07') }}</p>
                                @error('address') <span class="text-rose-500 text-[11px] font-bold block mt-1">⚠️ {{ $message }}</span> @enderror

                                <div class="mt-3 overflow-hidden rounded-2xl border border-slate-200"
                                    x-show="lat && lng"
                                    x-cloak>
                                    <div class="h-44 sm:h-52 w-full">
                                        <iframe
                                            width="100%"
                                            height="100%"
                                            frameborder="0"
                                            style="border:0"
                                            :src="'https://www.openstreetmap.org/export/embed.html?bbox=' + (parseFloat(lng)-0.01) + ',' + (parseFloat(lat)-0.01) + ',' + (parseFloat(lng)+0.01) + ',' + (parseFloat(lat)+0.01) + '&layer=mapnik&marker=' + lat + ',' + lng"
                                            allowfullscreen>
                                        </iframe>
                                    </div>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <label for="place-edit-desc" class="ml-1 text-xs font-bold text-ink/60">{{ __('15fe66f1-9b3d-44f7-8acb-ddb0e867fe7c') }}</label>
                                <textarea id="place-edit-desc" wire:model="description" rows="4" placeholder="{{ __('875de347-88c1-44ee-88e6-d4131760cfef') }}"
                                    class="w-full resize-none rounded-2xl border-paper-300 bg-paper-50 px-4 py-3 text-sm leading-relaxed text-ink placeholder:text-ink/40 transition focus:border-rose-400 focus:bg-white focus:ring-4 focus:ring-rose-500/10"></textarea>
                            </div>
                        </div>

                    </form>
                </div>

                <!-- Modal Footer Actions -->
                <div class="flex shrink-0 items-center justify-between gap-3 border-t border-paper-300 bg-paper-50 px-5 py-4 sm:px-8">
                    <p class="text-xs text-slate-400 italic hidden sm:block">{{ __('0e1ca07f-9450-426a-ba93-6d872c1b1a5d') }}</p>
                    <div class="flex items-center gap-2.5 w-full sm:w-auto">
                        <button type="button" wire:click="closeModal" class="ck-focus flex-1 rounded-xl bg-white px-5 py-3 text-sm font-bold text-ink/60 ring-1 ring-ink/10 transition hover:text-ink sm:flex-none">
                            {{ __('aa779e5d-7d99-4197-a55b-83bb449f78f8') }}
                        </button>
                        <button type="submit" form="updatePlaceForm" wire:loading.attr="disabled" wire:target="updatePlace, newImages"
                            class="ck-focus inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-rose-500 px-6 py-3 text-sm font-bold text-white shadow-lg shadow-rose-500/25 transition hover:bg-rose-600 active:scale-95 disabled:opacity-70 sm:flex-none">
                            <i wire:loading wire:target="updatePlace" class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                            <span wire:loading.remove wire:target="updatePlace">{{ __('62ad97ca-4ef2-4d08-9148-9b13472b3896') }}</span>
                            <span wire:loading wire:target="updatePlace">{{ __('4ff51369-a35c-487f-a477-928135363866') }}</span>
                        </button>
                    </div>
                </div>

            </div>
        </div>
    @endif
</div>
