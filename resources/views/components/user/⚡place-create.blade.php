<?php

use Livewire\Component;
use Livewire\WithFileUploads;
use App\Models\Place;
use App\Models\PlaceImage;
use App\Models\Province;
use App\Models\Category;
use Illuminate\Support\Facades\Auth;
use App\Traits\GeocodingTrait;

new class extends Component
{
    use WithFileUploads, GeocodingTrait;

    public $lat;
    public $lng;

    public $title = '';
    public $description = '';
    public $address = '';
    public $province_id = '';
    public $category_id = '';
    public $images = [];

    public $searchProvince = '';

    public $useCurrentLocation = true;

    public function mount()
    {
        $firstCategory = Category::first();
        if ($firstCategory) {
            $this->category_id = $firstCategory->id;
        }
    }

    public function save()
    {
        $this->validate(
            [
                'title'       => 'required|min:5|max:255',
                'address'     => 'required',
                'province_id' => 'required',
                'category_id' => 'required',
                'images.*'    => 'image|max:5120',
                'images'      => 'required|min:1|max:5',
            ],
            [
                'title.required'       => __('4e77c06e-1d2f-4073-86a5-379a59cbd669'),
                'title.min'            => __('140893f5-0352-46da-b2a3-0efa43f6a101'),
                'title.max'            => __('abd38eac-2f11-4be4-8fdf-e3d26fe3b037'),

                'description.min'      => __('b5419ebb-a128-4e53-b0f5-8c1de1b8f4b4'),

                'address.required'     => __('f61c69c7-bdc6-42a4-9967-27dc68bc79de'),
                'province_id.required' => __('0faa7783-ef69-4571-86f2-c1e81041a991'),

                'category_id.required' => __('9c68b2ba-ec48-43fa-91fb-ca4c091b8ce7'),

                'images.*.image'       => __('4b776782-42e2-4e39-bc3a-d73934a27ce5'),
                'images.*.max'         => __('af0b1ad2-cc1a-4633-9dca-ed0c03c2656e'),
                'images.required'      => __('9949ebe4-7dad-4aa4-97c1-637c9d403f0b'),
                'images.min'           => __('12a1cfeb-fa08-4570-89df-4b5a08343ce1'),
                'images.max'           => __('ad75d861-448a-4800-a8df-5e2ff9931919'),
            ]
        );

        $place = Place::create([
            'user_id' => Auth::id(),
            'title' => $this->title,
            'description' => $this->description,
            'address' => $this->address,
            'province_id' => $this->province_id,
            'category_id' => $this->category_id,
            'is_published' => true,
            'lat' => $this->lat,
            'lng' => $this->lng,
        ]);

        foreach ($this->images as $index => $image) {
            $path = $image->store('places', 'public');
            PlaceImage::create([
                'place_id' => $place->id,
                'image' => $path,
                'is_primary' => $index === 0,
            ]);
        }

        $this->dispatch('notify', message: __('0622d0b7-6156-4f17-95cc-1f078d6e6b39').' 🎉', type: 'info');
        return redirect()->to('/places');
    }

    public function removeImage($index)
    {
        array_splice($this->images, $index, 1);
    }

    public function updatedImages()
    {
        $this->resetErrorBag('images');
        $this->resetErrorBag('images.*');

        $this->validate([
            'images.*' => 'image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ], [
            'images.*.mimes' => __('852cfa39-41f6-48c7-b7ad-67f12abb201a'),
            'images.*.image' => __('e4384db8-6570-4482-ae18-409fd4aab304'),
            'images.*.max' => __('a002fd65-5fbc-49ea-aef5-f521497a72cc')
        ]);
    }

    public function setCategory($value)
    {
        $this->category_id = $value;
    }

};
?>

<div class="min-h-screen bg-[#f6f8fa] py-8 pb-8 antialiased">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        <div class="flex items-center gap-3 mb-8">
            <a href="{{ route('user.dashboard') }}" class="w-9 h-9 bg-white border border-slate-200 rounded-xl flex items-center justify-center text-slate-500 hover:text-rose-500 hover:border-rose-200 transition-all shadow-sm">
                <i class="fa-solid fa-arrow-left text-sm"></i>
            </a>
            <div>
                <h1 class="text-xl font-black text-slate-800 uppercase tracking-tight">{{ __('b7201c74-ba1f-4725-a17b-440bc9df9850') }}</h1>
                <p class="text-xs font-semibold text-slate-400">{{ __('38cf5933-4d75-49ac-bf44-d86e7d7e1a98') }}</p>
            </div>
        </div>

        <form wire:submit.prevent="save" class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

            <div class="lg:col-span-8 space-y-6">

                <div class="bg-white border border-slate-100 p-6 rounded-2xl shadow-sm space-y-4">
                    <div>
                        <h3 class="text-xs font-black text-slate-800 uppercase tracking-wider">{{ __('eb5934e2-9aa6-412d-bc1e-2d846262d04b') }} <span class="text-rose-500">*</span></h3>
                        <p class="text-[11px] text-slate-400 font-medium">{{ __('5cea2068-790f-4c66-8a19-e02608f6b78b') }}</p>
                    </div>

                    <div class="bg-slate-50/40 border border-slate-100 p-5 rounded-2xl space-y-3">
                        <div class="flex justify-between items-end">
                            <label class="text-[11px] font-black text-slate-400 uppercase tracking-wider ml-1">{{ __('5cd49dac-54e1-45c8-a868-70bf694580d0') }} ({{ count($images) }}/5)</label>
                            <span class="text-[10px] text-slate-400 font-medium italic">{{ __('96a33863-6514-4f44-abd6-39f4ff9f3e72') }}</span>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                            @foreach($images as $index => $image)
                                @if(method_exists($image, 'temporaryUrl') && in_array(strtolower($image->getClientOriginalExtension()), ['jpg', 'jpeg', 'png', 'gif', 'webp']))
                                    <div class="relative aspect-[3/4] rounded-xl overflow-hidden shadow-sm group border border-slate-100">

                                        <img src="{{ $image->temporaryUrl() }}"
                                            wire:loading.class="opacity-40 scale-95 duration-300"
                                            wire:target="removeImage({{ $index }})"
                                            class="object-cover w-full h-full transition-all">

                                        <div wire:loading wire:target="removeImage({{ $index }})" class="absolute inset-0 bg-slate-900/10 backdrop-blur-[1px] flex items-center justify-center">
                                            <div class="w-8 h-8 rounded-full bg-white/90 shadow-sm flex items-center justify-center animate-spin">
                                                <i class="fa-solid fa-spinner text-rose-500 text-xs"></i>
                                            </div>
                                        </div>

                                        <div wire:loading.remove wire:target="removeImage({{ $index }})" class="absolute inset-0 bg-black/20 opacity-0 group-hover:opacity-100 transition-opacity"></div>

                                        <button type="button"
                                            wire:click="removeImage({{ $index }})"
                                            wire:loading.remove wire:target="removeImage({{ $index }})"
                                            class="absolute top-2 right-2 bg-white/90 backdrop-blur-md w-7 h-7 flex items-center justify-center rounded-full text-rose-500 opacity-0 group-hover:opacity-100 transition-all shadow-sm transform hover:scale-110">
                                            <i class="fa-solid fa-trash-can text-[10px]"></i>
                                        </button>

                                    </div>
                                @endif
                            @endforeach

                            <div wire:loading wire:target="images" class="contents">
                                <div class="aspect-[3/4] flex flex-col items-center justify-center bg-white border border-slate-100 rounded-xl animate-pulse gap-2">
                                    <div class="w-7 h-7 rounded-full bg-rose-50 flex items-center justify-center">
                                        <i class="fa-solid fa-spinner animate-spin text-rose-500 text-[10px]"></i>
                                    </div>
                                    <span class="text-[9px] font-bold uppercase tracking-wider text-rose-400">{{ __('a218a69d-aa55-4a12-ade7-bf4ee2d6bc17') }}</span>
                                </div>
                            </div>

                            @if(count($images) < 5)
                                <div wire:loading.remove wire:target="images" class="w-full h-full">
                                    <label class="aspect-[3/4] w-full flex flex-col items-center justify-center border-2 border-dashed border-slate-200 rounded-xl cursor-pointer bg-white hover:bg-rose-50/10 hover:border-rose-300 hover:text-rose-500 transition-all group">
                                        <div class="w-8 h-8 rounded-full bg-slate-50 group-hover:bg-rose-50 flex items-center justify-center mb-1.5 transition-colors">
                                            <i class="fa-solid fa-plus text-sm text-slate-400 group-hover:text-rose-500"></i>
                                        </div>
                                        <span class="text-[10px] font-black text-slate-500 uppercase tracking-wider group-hover:text-rose-600">{{ __('d0af4d80-6619-4276-8485-67a8e39c895a') }}</span>
                                        <input type="file" wire:model="images" multiple class="hidden" accept=".jpg,.jpeg,.png,.gif,.webp">
                                    </label>
                                </div>
                            @endif
                        </div>
                        @if ($errors->has('images.*') || $errors->has('images'))
                            <div class="space-y-1 mt-2">
                                @error('images')
                                    <span class="text-rose-500 text-[11px] font-bold ml-1 block">⚠️ {{ $message }}</span>
                                @enderror

                                @foreach ($errors->get('images.*') as $messages)
                                    @foreach ($messages as $message)
                                        <span class="text-rose-500 text-[11px] font-bold ml-1 block">⚠️ {{ $message }}</span>
                                    @endforeach
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <div class="bg-white border border-slate-100 p-6 rounded-2xl shadow-sm space-y-5">
                    <div class="space-y-1.5">
                        <label class="text-[11px] font-black text-slate-400 uppercase tracking-wider ml-1">{{ __('3682c943-d267-46b0-a6fc-2a98b3f86cd8') }} <span class="text-rose-500">*</span></label>
                        <input type="text" wire:model="title" placeholder="{{ __('e011ce35-1ca2-4de0-b12f-785a1e24645e') }}"
                            class="w-full px-4 py-3.5 bg-slate-50/60 border border-slate-200/60 rounded-xl focus:outline-none focus:border-rose-400 focus:bg-white transition-all text-xs font-bold text-slate-800 placeholder-slate-400">
                        @error('title') <span class="text-rose-500 text-[11px] font-bold block mt-1">⚠️ {{ $message }}</span> @enderror
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-[11px] font-black text-slate-400 uppercase tracking-wider ml-1">{{ __('15fe66f1-9b3d-44f7-8acb-ddb0e867fe7c') }}</label>
                        <textarea wire:model="description" rows="6" placeholder="{{ __('73fd34d1-ae00-4fd5-b51b-cf83da6a3a0e') }}"
                            class="w-full px-4 py-3.5 bg-slate-50/60 border border-slate-200/60 rounded-xl focus:outline-none focus:border-rose-400 focus:bg-white transition-all text-xs font-medium text-slate-800 placeholder-slate-400 resize-none leading-relaxed"></textarea>
                        @error('description') <span class="text-rose-500 text-[11px] font-bold block mt-1">⚠️ {{ $message }}</span> @enderror
                    </div>
                </div>

            </div>

            <div class="lg:col-span-4 space-y-6">

                <!-- Nút Submit trên Desktop (Ẩn đi trên Mobile) -->
                <div class="hidden lg:block bg-white border border-slate-100 p-4 rounded-2xl shadow-sm">
                    <button type="submit" wire:loading.attr="disabled" wire:target="save"
                        class="w-full py-4 bg-gradient-to-r from-rose-500 to-pink-600 text-white rounded-xl font-black text-xs uppercase tracking-widest hover:from-rose-600 hover:to-pink-700 transition-all shadow-md shadow-rose-500/10 active:scale-[0.98] flex items-center justify-center gap-2">
                        <span wire:loading.remove wire:target="save"><i class="fa-solid fa-paper-plane mr-1"></i> {{ __('33bfbca7-0918-435e-86b7-81ab307a3a40') }}</span>
                        <span wire:loading wire:target="save"><i class="fa-solid fa-circle-notch animate-spin mr-1"></i> {{ __('bd00262e-f135-4bda-81df-d25dac79a17e') }}</span>
                    </button>
                </div>

                <div class="bg-white border border-slate-100 p-5 rounded-2xl shadow-sm space-y-3">
                    <label class="text-[11px] font-black text-slate-400 uppercase tracking-wider ml-1">{{ __('faa44736-54b3-4301-96de-77bd595388aa') }} <span class="text-rose-500">*</span></label>
                    <div class="flex flex-wrap gap-1.5 pt-0.5">
                        @php
                            $categories = Category::with('translations')->get();
                        @endphp
                        @foreach($categories as $category)
                            <button type="button"
                                wire:click="setCategory('{{ $category->id }}')"
                                wire:loading.attr="disabled"
                                wire:target="setCategory"
                                class="px-3 py-2 rounded-xl text-[11px] font-bold border transition-all transform active:scale-95 flex items-center gap-1
                                {{ $category_id === $category->id
                                    ? 'bg-rose-500 text-white border-rose-500 shadow-sm shadow-rose-500/20'
                                    : 'bg-slate-50/60 text-slate-600 border-slate-200/60 hover:bg-slate-100 hover:text-slate-900'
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

                <div class="bg-white border border-slate-100 p-5 rounded-2xl shadow-sm space-y-4">
                    <div class="space-y-1.5 md:col-span-7">
                        <div class="bg-white border border-slate-100 p-5 rounded-2xl shadow-sm space-y-4"
                                x-data="{
                                    open: false,
                                    searchLabel: @entangle('searchProvince'),

                                    getLocation() {
                                        if (navigator.geolocation) {
                                            navigator.geolocation.getCurrentPosition((position) => {
                                                $wire.call('getAddressFromCoordinates', position.coords.latitude, position.coords.longitude);
                                            });
                                        }
                                    },

                                    selectItem(id, name) {
                                        this.searchLabel = name;
                                        this.open = false;
                                        $wire.set('province_id', id);
                                        $wire.set('searchProvince', name);
                                    }
                                }"
                                x-init="getLocation()"
                            >

                            <label class="text-[11px] font-black text-slate-400 uppercase tracking-wider ml-1">{{ __('965a12c6-03c7-4ae0-9f4c-f1ac5211f359') }} <span class="text-rose-500">*</span></label>

                            <div class="relative">
                                <input type="text"
                                    wire:model.live.debounce.200ms="searchProvince"
                                    x-model="searchLabel"
                                    @focus="open = true"
                                    @input="open = true"
                                    @keydown.escape="open = false"
                                    placeholder="{{ __('18c52649-1840-48cc-87d7-86dab0177bb9') }}"
                                    class="w-full px-4 py-3 bg-slate-50/60 border border-slate-200/60 rounded-xl focus:outline-none focus:border-rose-400 focus:bg-white text-xs font-semibold text-slate-800 placeholder-slate-400 transition-all">

                                <div x-show="open" x-transition
                                    class="absolute z-50 left-0 right-0 mt-1 max-h-48 overflow-y-auto bg-white border border-slate-100 rounded-xl shadow-xl p-1 custom-scrollbar"
                                    style="display: none;">

                                    @php
                                        $keyword = $searchProvince ?? '';
                                        $currentLocale = app()->getLocale();

                                        $filteredProvinces = Province::with(['translations' => function($query) use ($currentLocale) {
                                                $query->where('locale', $currentLocale)
                                                    ->orWhere('locale', 'vi');
                                            }])
                                            ->when($keyword, function($query) use ($keyword, $currentLocale) {
                                                $query->whereHas('translations', function($q) use ($keyword, $currentLocale) {
                                                    $q->where('name', 'like', '%' . $keyword . '%')
                                                    ->where(function($subQ) use ($currentLocale) {
                                                        $subQ->where('locale', $currentLocale)
                                                            ->orWhere('locale', 'vi');
                                                    });
                                                });
                                            })
                                            ->limit(50)
                                            ->get();
                                    @endphp

                                    @forelse($filteredProvinces as $province)
                                        <button type="button"
                                                @mousedown="selectItem('{{ $province->id }}', '{{ $province->name }}')"
                                                class="w-full flex items-center gap-2 px-3 py-2 hover:bg-rose-50 hover:text-rose-600 rounded-lg transition-all text-left">
                                            <i class="fa-solid fa-location-dot text-slate-400 text-[10px]"></i>
                                            <span class="font-bold text-xs">{{ $province->name }}</span>
                                        </button>
                                    @empty
                                        <div class="p-3 text-center text-xs text-slate-400 italic">
                                            🚀 {{ __('46cc109d-9422-4e4f-b93d-65ba715c94f4') }}
                                        </div>
                                    @endforelse
                                </div>
                            </div>
                            @error('province_id') <span class="text-rose-500 text-[11px] font-bold block mt-1">⚠️ {{ $message }}</span> @enderror
                        </div>

                        <div class="space-y-1.5 md:col-span-7 mt-4"
                            x-data="{
                                lat: @entangle('lat'),
                                lng: @entangle('lng'),
                                useLocation: @entangle('useCurrentLocation'),

                                init() {
                                    // Chỉ tự động lấy GPS khi người dùng bật công tắc từ đầu
                                    if (this.useLocation) {
                                        this.getLocation();
                                    }
                                },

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

                            <!-- Header kèm Switch UI -->
                            <div class="flex items-center justify-between ml-1 mb-1">
                                <label class="text-[11px] font-black text-slate-400 uppercase tracking-wider">
                                    {{ __('66fd375d-e4a3-4d88-8d50-ea8aea0e7dca') }}
                                    <span class="text-rose-500">*</span>
                                </label>

                                <!-- Switch Button -->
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

                            <!-- Ô Input nhập địa chỉ -->
                            <div class="relative">
                                <input type="text"
                                    wire:model.live.debounce.1000ms="address"
                                    x-on:blur="if(!useLocation) { $wire.searchAddress($el.value) }"
                                    x-on:keydown.enter.prevent="if(!useLocation) { $wire.searchAddress($el.value) }"
                                    :readonly="useLocation"
                                    :class="useLocation ? 'bg-slate-100 text-slate-500 cursor-not-allowed' : 'bg-slate-50/60 text-slate-800'"
                                    placeholder="{{ __('7b10f84f-23c4-47bd-b32b-c46fbe29a7a0') }}"
                                    class="w-full px-4 py-3 border border-slate-200/60 rounded-xl focus:outline-none focus:border-rose-400 transition-all text-xs font-semibold placeholder-slate-400 pr-10">

                                <button type="button" @click="getLocation()" x-show="useLocation"
                                        class="absolute right-3 top-3 text-rose-500 hover:text-rose-600 transition-colors" title="Lấy lại vị trí hiện tại">
                                    <i class="fa-solid fa-location-crosshairs"></i>
                                </button>
                            </div>

                            <p class="text-[10px] text-slate-400 italic ml-1">
                                <span x-show="useLocation">💡 Đang tự động lấy tọa độ GPS. Bật sang "Tự nhập địa chỉ" nếu vị trí chưa chính xác để tự gõ tay.</span>
                                <span x-show="!useLocation">💡 Bạn đang ở chế độ tự nhập. Nhập địa chỉ xong bấm Enter hoặc click ra ngoài để hệ thống ghim bản đồ.</span>
                            </p>

                            @error('address') <span class="text-rose-500 text-[11px] font-bold block mt-1">⚠️ {{ $message }}</span> @enderror

                            <div class="mt-4 overflow-hidden rounded-2xl border border-slate-200"
                                x-show="lat && lng"
                                x-cloak>
                                <div class="h-64 w-full">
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

                    </div>

                </div>

            </div>

            <div class="lg:hidden fixed bottom-0 left-0 right-0 p-4 bg-white/90 backdrop-blur-md border-t border-slate-100 z-40 shadow-lg">
                <button type="submit" wire:loading.attr="disabled" wire:target="save"
                    class="w-full py-3.5 bg-gradient-to-r from-rose-500 to-pink-600 text-white rounded-xl font-black text-xs uppercase tracking-widest hover:from-rose-600 hover:to-pink-700 transition-all shadow-md shadow-rose-500/20 active:scale-[0.98] flex items-center justify-center gap-2">
                    <span wire:loading.remove wire:target="save"><i class="fa-solid fa-paper-plane mr-1"></i> {{ __('33bfbca7-0918-435e-86b7-81ab307a3a40') }}</span>
                    <span wire:loading wire:target="save"><i class="fa-solid fa-circle-notch animate-spin mr-1"></i> {{ __('bd00262e-f135-4bda-81df-d25dac79a17e') }}</span>
                </button>
            </div>

        </form>
    </div>
</div>
