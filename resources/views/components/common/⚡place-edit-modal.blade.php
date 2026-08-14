<?php

use Livewire\Component;

use Livewire\WithFileUploads;
use App\Models\Place;
use App\Models\PlaceImage;
use App\Models\Province;
use App\Models\Category;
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


    #[On('openPlaceEditModal')]
    public function openModal($id)
    {
        $place = Place::with(['province', 'category'])->findOrFail($id);
        $this->placeId = $id;
        $this->title = $place->title;
        $this->province_id = $place->province_id;
        $this->address = $place->address;
        $this->description = $place->description;
        $this->category_id = $place->category_id;
        $this->lat = $place->lat;
        $this->lng = $place->lng;

        $this->existingImages = PlaceImage::where('place_id', $id)->get()->toArray();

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
        PlaceImage::where('place_id', $this->placeId)->update(['is_primary' => false]);
        PlaceImage::where('id', $imageId)->update(['is_primary' => true]);
        $this->existingImages = PlaceImage::where('place_id', $this->placeId)->get()->toArray();
    }

    public function deleteImage($imageId)
    {
        $image = PlaceImage::find($imageId);
        if ($image) {
            $image->delete();
        }
        $this->existingImages = PlaceImage::where('place_id', $this->placeId)->get()->toArray();
    }

    public function updatePlace()
    {
        $this->validate();

        $place = Place::findOrFail($this->placeId);

        $place->update([
            'title' => $this->title,
            'province_id' => $this->province_id,
            'address' => $this->address,
            'description' => $this->description,
            'category_id' => $this->category_id,
        ]);

        if (!empty($this->newImages)) {
            foreach ($this->newImages as $image) {
                $path = $image->store('places', 'public');
                PlaceImage::create([
                    'place_id' => $place->id,
                    'image' => $path,
                    'is_primary' => false,
                ]);
            }
        }

        $this->dispatch('notify', message: 'Cập nhật địa điểm thành công! 🎉', type: 'success');

        $this->dispatch('placeUpdated');

        $this->closeModal();
    }
};
?>

<div>
    @if($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-950/70 backdrop-blur-sm animate-fade-in">
            <!-- Mobile Optimized Scrollable Container -->
            <div class="bg-white rounded-[2rem] sm:rounded-[2.5rem] shadow-2xl w-full max-w-5xl max-h-[90vh] flex flex-col overflow-hidden relative border border-slate-100">

                <!-- Modal Header -->
                <div class="px-6 py-4 sm:px-8 sm:py-6 border-b border-slate-100 flex justify-between items-center bg-slate-50/80 shrink-0">
                    <h3 class="text-lg sm:text-2xl font-black text-slate-900 tracking-tight uppercase">Cập nhật thông tin</h3>
                    <button wire:click="closeModal" class="w-9 h-9 flex items-center justify-center rounded-full bg-slate-200/60 hover:bg-slate-200 text-slate-600 hover:text-slate-900 transition-colors text-xl font-bold">&times;</button>
                </div>

                <!-- Scrollable Body Form -->
                <div class="overflow-y-auto p-5 sm:p-8 space-y-6 custom-scrollbar">
                    <form wire:submit.prevent="updatePlace" id="updatePlaceForm" class="grid grid-cols-1 lg:grid-cols-12 gap-6 sm:gap-8">

                        <!-- Left Column: Basic Info & Images -->
                        <div class="lg:col-span-6 space-y-5">
                            <div class="space-y-2">
                                <label class="text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] ml-1">Tên địa điểm<span class="text-rose-500">*</span></label>
                                <input type="text" wire:model="title" class="w-full px-4 py-3 sm:px-6 sm:py-4 bg-slate-50 border border-slate-200/60 rounded-2xl text-slate-900 focus:ring-2 focus:ring-rose-500/20 outline-none transition-all font-bold text-xs sm:text-sm">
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

                                <label class="text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] ml-1">Thành phố<span class="text-rose-500">*</span></label>

                                <div class="relative">
                                    <input type="text"
                                        wire:model.live.debounce.200ms="searchProvince"
                                        x-model="searchLabel"
                                        @focus="open = true"
                                        @input="open = true"
                                        @keydown.escape="open = false"
                                        placeholder="{{ __('af872e6b-f295-4195-b026-fb6969a79b2c') }}"
                                        class="w-full px-4 py-3 sm:px-6 sm:py-4 bg-slate-50 border border-slate-200/60 rounded-2xl text-slate-900 focus:ring-2 focus:ring-rose-500/20 outline-none transition-all font-bold text-xs sm:text-sm">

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
                                                    @mousedown="selectItem('{{ $province->id }}', '{{ $province->name }}')"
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
                                <label class="text-[11px] font-black text-slate-400 uppercase tracking-wider ml-1">Phân loại <span class="text-rose-500">*</span></label>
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
                                <label class="text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] ml-1">
                                    Album hình ảnh (Tối đa 5 ảnh)
                                </label>

                                <div class="grid grid-cols-5 gap-2 sm:gap-3">
                                    @foreach($existingImages as $img)
                                        <div class="relative aspect-square rounded-xl overflow-hidden group border-2 transition-all {{ $img['is_primary'] ? 'border-rose-500 shadow-md' : 'border-transparent' }}">

                                            <img src="{{ asset('storage/' . $img['image']) }}"
                                                wire:click="setPrimary('{{ $img['id'] }}')"
                                                class="w-full h-full object-cover cursor-pointer hover:opacity-80 transition-opacity">

                                            @if($img['is_primary'])
                                                <div class="absolute top-1 left-1 px-1.5 py-0.5 bg-rose-500 text-white text-[7px] font-black uppercase rounded shadow-sm">
                                                    Main
                                                </div>
                                            @endif

                                            <button type="button"
                                                    wire:click="deleteImage('{{ $img['id'] }}')"
                                                    class="absolute top-1 right-1 w-6 h-6 bg-white/90 text-rose-500 rounded-lg flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity shadow-sm hover:bg-rose-500 hover:text-white">
                                                <i class="fa-solid fa-xmark text-[10px]"></i>
                                            </button>
                                        </div>
                                    @endforeach

                                    @if($newImages)
                                        @foreach($newImages as $index => $image)
                                            <div class="relative aspect-square rounded-xl overflow-hidden border-2 border-rose-200">
                                                <img src="{{ $image->temporaryUrl() }}" class="w-full h-full object-cover opacity-60">
                                                <div class="absolute inset-0 flex items-center justify-center">
                                                    <i class="fa-solid fa-cloud-arrow-up text-rose-500 animate-pulse text-xs"></i>
                                                </div>
                                            </div>
                                        @endforeach
                                    @endif

                                    @if(count($existingImages) + count($newImages) < 5)
                                        <label class="aspect-square flex flex-col items-center justify-center border-2 border-dashed border-slate-200 rounded-xl hover:border-rose-400 hover:bg-rose-50 transition-all cursor-pointer">
                                            <i class="fa-solid fa-plus text-slate-300"></i>
                                            <input type="file" wire:model="newImages" class="hidden" multiple accept="image/*">
                                        </label>
                                    @endif
                                </div>
                                @error('newImages.*') <span class="text-rose-500 text-[10px] font-bold">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <!-- Right Column: Location, Map & Description -->
                        <div class="lg:col-span-6 space-y-5">
                            <div class="space-y-1.5"
                                x-data="{
                                    lat: @entangle('lat'),
                                    lng: @entangle('lng'),
                                    useLocation: @entangle('useCurrentLocation'),

                                    getLocation() {
                                        if (!this.useLocation) return;

                                        if (navigator.geolocation) {
                                            navigator.geolocation.getCurrentPosition((position) => {
                                                $wire.call('getAddressFromCoordinates', position.coords.latitude, position.coords.longitude);
                                            }, (error) => {
                                                alert('Không thể lấy vị trí. Vui lòng cấp quyền truy cập vị trí hoặc chuyển sang chế độ tự nhập.');
                                            });
                                        } else {
                                            alert('Trình duyệt của bạn không hỗ trợ Geolocation.');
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
                                    <label class="text-[11px] font-black text-slate-400 uppercase tracking-wider">
                                        Địa chỉ <span class="text-rose-500">*</span>
                                    </label>

                                    <div class="flex items-center gap-2 cursor-pointer" @click="toggleLocationMode()">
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
                                    <input type="text"
                                        wire:model.live.debounce.1000ms="address"
                                        x-on:blur="if(!useLocation) { $wire.searchAddress($el.value) }"
                                        x-on:keydown.enter.prevent="if(!useLocation) { $wire.searchAddress($el.value) }"
                                        :readonly="useLocation"
                                        :class="useLocation ? 'bg-slate-100 text-slate-500 cursor-not-allowed' : 'bg-slate-50/60 text-slate-800'"
                                        placeholder="Nhập địa chỉ chi tiết..."
                                        class="w-full px-4 py-3 border border-slate-200/60 rounded-xl focus:outline-none focus:border-rose-400 transition-all text-xs font-semibold placeholder-slate-400 pr-10">

                                    <button type="button" @click="getLocation()" x-show="useLocation"
                                            class="absolute right-3 top-3 text-rose-500 hover:text-rose-600 transition-colors" title="Lấy lại vị trí hiện tại">
                                        <i class="fa-solid fa-location-crosshairs"></i>
                                    </button>
                                </div>

                                <p class="text-[10px] text-slate-400 italic ml-1">
                                    <span x-show="useLocation">💡 Đang tự động lấy tọa độ GPS. Bật sang "Tự nhập địa chỉ" nếu muốn gõ tay chỉnh sửa.</span>
                                    <span x-show="!useLocation">💡 Bạn đang ở chế độ tự nhập. Nhập địa chỉ xong bấm Enter hoặc click ra ngoài để hệ thống ghim bản đồ.</span>
                                </p>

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
                                <label class="text-[11px] font-black text-slate-400 uppercase tracking-wider ml-1">{{ __('15fe66f1-9b3d-44f7-8acb-ddb0e867fe7c') }}</label>
                                <textarea wire:model="description" rows="4" placeholder="{{ __('875de347-88c1-44ee-88e6-d4131760cfef') }}"
                                    class="w-full px-4 py-3 bg-slate-50/60 border border-slate-200/60 rounded-xl focus:outline-none focus:border-rose-400 focus:bg-white transition-all text-xs font-medium text-slate-800 placeholder-slate-400 resize-none leading-relaxed"></textarea>
                            </div>
                        </div>

                    </form>
                </div>

                <!-- Modal Footer Actions -->
                <div class="px-6 py-4 sm:px-8 sm:py-5 bg-slate-50/80 border-t border-slate-100 flex items-center justify-between gap-3 shrink-0">
                    <p class="text-xs text-slate-400 italic hidden sm:block">{{ __('0e1ca07f-9450-426a-ba93-6d872c1b1a5d') }}</p>
                    <div class="flex items-center gap-2.5 w-full sm:w-auto">
                        <button type="button" wire:click="closeModal" class="flex-1 sm:flex-none px-5 py-3 text-xs font-black uppercase tracking-widest text-slate-400 hover:text-slate-600 bg-white border border-slate-200/80 rounded-xl transition-all">
                            {{ __('aa779e5d-7d99-4197-a55b-83bb449f78f8') }}
                        </button>
                        <button type="submit" form="updatePlaceForm" class="flex-1 sm:flex-none px-6 py-3 text-xs font-black uppercase tracking-widest text-white bg-rose-500 rounded-xl shadow-lg shadow-rose-200 hover:bg-rose-600 transition-all active:scale-95">
                            {{ __('62ad97ca-4ef2-4d08-9148-9b13472b3896') }}
                        </button>
                    </div>
                </div>

            </div>
        </div>
    @endif
</div>
