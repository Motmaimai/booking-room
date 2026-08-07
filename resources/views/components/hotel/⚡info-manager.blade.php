<?php

use Livewire\Component;
use App\Models\Hotel;
use App\Models\Province;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;
use App\Traits\GeocodingTrait;

new class extends Component
{
    use GeocodingTrait;

    public Hotel $hotel;

    public string $name = '';
    public int $star_rating = 0;
    public $province_id = null;
    public string $district = '';
    public string $address = '';
    public string $phone = '';
    public string $description = '';
    public string $lat = '';
    public string $lng = '';

    public string $provinceName = '';

    public bool $useCurrentLocation = true;

    public function selectProvince($id, $label)
    {
        $this->province_id = $id;
        $this->provinceName = $label;
    }

    public function mount(Hotel $hotel)
    {
        $this->hotel = $hotel;

        $this->name = $hotel->name ?? '';
        $this->star_rating = $hotel->star_rating ?? 0;
        $this->province_id = $hotel->province_id ?? null;
        $this->district = $hotel->district ?? '';

        if (!empty($this->province_id)) {
            $province = Province::with('translations')->find($this->province_id);
            $this->provinceName = $province ? $province->name : '';
        } else {
            $this->provinceName = '';
        }
        $this->lat = $hotel->lat ?? '';
        $this->lng = $hotel->lng ?? '';

        $this->district = $hotel->district ?? '';

        $this->address = $hotel->address ?? '';
        $this->phone = $hotel->phone ?? '';
        $this->description = $hotel->description ?? '';
    }

    public function save()
    {
        $validated = $this->validate([
            'name' => 'required|string|max:255',
            'star_rating' => 'nullable|integer|min:0|max:5',
            'province_id' => 'required|exists:provinces,id',
            'district' => 'required|string|max:255',
            'address' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'description' => 'nullable|string',
            'lat' => 'nullable|numeric',
            'lng' => 'nullable|numeric',
        ], [
            'name.required' => __('5272f78e-0250-4082-9d87-5032ead509bb'),
            'province_id.required' => __('10a558e7-b58d-4c8a-a34b-c3e4c76a2798'),
            'address.required' => __('71ddc5fc-a49d-4230-aeb5-8d3e62df6118'),
        ]);

        if ($this->name !== $this->hotel->name) {
            $validated['slug'] = Str::slug($this->name) . '-' . Str::random(5);
        }

        $validated['lat'] = !empty($this->lat) ? $this->lat : null;
        $validated['lng'] = !empty($this->lng) ? $this->lng : null;

        $this->hotel->update($validated);

        $this->dispatch('notify', message: __('ba8688e5-f8de-4e01-8ec3-7ec8ce48812b'), type: 'success');
    }

    public function setCoordinates($lat, $lng)
    {
        $this->lat = $lat;
        $this->lng = $lng;
    }
};
?>

<div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6">
    <div class="flex justify-between items-center mb-6 border-b pb-4">
        <h2 class="text-xl font-semibold text-gray-800">{{ __('640cf8b2-8968-41a0-86d5-705c4e44cf19') }}</h2>
        <div wire:loading wire:target="save" class="text-rose-500 text-sm italic">
            <i class="fa-solid fa-spinner fa-spin"></i> {{ __('c5e6f8e3-50ca-4276-a44e-715f269e9dee') }}
        </div>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="md:col-span-2">
            <label class="block text-xs font-bold text-gray-500 uppercase mb-2 tracking-wider">{{ __('444d7508-e43e-48ac-954b-dc2d4381ef98') }}</label>
            <input type="text" wire:model="name"
                   placeholder="{{ __('149decbd-88b1-4aa3-b959-1a5aea1dd45c') }}"
                   class="w-full border-gray-300 rounded-xl p-3 focus:ring-rose-500 focus:border-rose-500 transition-all">
            @error('name') <span class="text-red-500 text-[10px] mt-1">{{ $message }}</span> @enderror
        </div>

        <div class="space-y-1.5" x-data="{
            rating: @entangle('star_rating'),
            hoverRating: 0
        }">
            <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 ml-1">
                {{ __('52a8c2da-a0ea-4c32-bc13-b334748db245') }}
            </label>

            <div class="flex items-center gap-2 px-4 py-2.5 border border-gray-200 rounded-xl h-[44px]">
                <button type="button"
                        @click="rating = 0"
                        class="text-xs font-medium text-rose-500 hover:text-rose-400 mr-2 transition-colors duration-200"
                        title="Xóa xếp hạng">
                    <i class="fa-solid fa-circle-xmark text-sm"></i>
                </button>

                <div class="flex items-center gap-1">
                    @for ($i = 1; $i <= 5; $i++)
                        <button type="button"
                                @click="rating = {{ $i }}"
                                @mouseenter="hoverRating = {{ $i }}"
                                @mouseleave="hoverRating = 0"
                                class="text-xl transition-all duration-150 transform active:scale-95 focus:outline-none">

                            <i class="fa-star"
                            :class="{
                                'fa-solid text-rose-400 drop-shadow-[0_0_8px_rgba(251,191,36,0.5)]': hoverRating ? (hoverRating >= {{ $i }}) : (rating >= {{ $i }}),
                                'fa-regular text-rose-600': hoverRating ? (hoverRating < {{ $i }}) : (rating < {{ $i }})
                            }">
                            </i>
                        </button>
                    @endfor
                </div>

                <span class="text-xs font-bold text-rose-400 ml-3 select-none transition-all duration-200">
                    <template x-if="rating == 0"><span>{{ __('fbc09b36-df2c-488c-8c7d-cd77f5264859') }}</span></template>
                    <template x-if="rating > 0"><span class="text-rose-400" x-text="rating + ' Sao'"></span></template>
                </span>
            </div>

            @error('star_rating')
                <p class="text-rose-400 text-xs font-medium mt-1 ml-1">⚠️ {{ $message }}</p>
            @enderror
        </div>

        <div class="md:col-span-3"
            x-data="{
                getLocation() {
                    if (navigator.geolocation) {
                        navigator.geolocation.getCurrentPosition((position) => {
                            const lat = position.coords.latitude;
                            const lng = position.coords.longitude;

                            $wire.set('lat', lat);
                            $wire.set('lng', lng);

                            $wire.call('getAddressFromCoordinates', lat, lng);
                        });
                    } else {
                        alert('Trình duyệt không hỗ trợ truy cập vị trí.');
                    }
                }
            }"
            x-init="() => {
                if (@js($lat) && @js($lng)) {
                    getLocation();
                }
            }"
            >
            <label class="text-xs font-black text-gray-400 uppercase tracking-[0.2em] ml-1">{{ __('dbeb59dd-cc29-44c9-86b5-0eaa8a11a13c') }}</label>

            <div class="relative mt-1" x-data="{ open: false }">
                <input type="text"
                    wire:model.live.debounce.200ms="provinceName"
                    @focus="open = true"
                    @click.away="open = false"
                    placeholder="{{ __('7ade8832-4842-41f3-ba81-618a9f5563cf') }}"
                    class="w-full border-gray-300 rounded-xl p-3 focus:ring-rose-500 focus:border-rose-500 transition-all">

                <div x-show="open"
                    class="absolute z-50 left-0 right-0 mt-2 max-h-60 overflow-y-auto bg-white border border-gray-100 rounded-2xl shadow-xl p-2"
                    style="display: none;">

                    @php
                        $provinces = Province::with('translations')->get();
                        $filtered = empty($provinceName) ? $provinces : $provinces->filter(function($province) use ($provinceName) {
                            return mb_stripos($province->name, $provinceName) !== false;
                        });
                    @endphp

                    @forelse($filtered as $province)
                        <button type="button"
                            @click="open = false"
                            wire:click="selectProvince('{{ $province->id }}', '{{ $province->name }}')"
                            class="w-full flex items-center gap-3 px-4 py-3 hover:bg-rose-50 text-gray-700 rounded-xl text-left">
                            <span class="font-medium text-sm">{{ $province->name }}</span>
                        </button>
                    @empty
                        <div class="p-4 text-center text-sm text-gray-400 italic">
                            {{ __('7dacebbd-8411-4be5-adcf-95f82ab1b5d2') }}
                        </div>
                    @endforelse
                </div>
            </div>
            @error('province_id') <span class="text-red-500 text-[10px] mt-1">{{ $message }}</span> @enderror

            <div class="mt-4">
                <label class="text-xs font-black text-gray-400 uppercase tracking-[0.2em] ml-1">Quận / Huyện</label>
                <input type="text" wire:model="district"
                    placeholder="Nhập quận/huyện..."
                    class="w-full border-gray-300 rounded-xl p-3 focus:ring-rose-500 focus:border-rose-500 transition-all mt-2">
                @error('district') <span class="text-red-500 text-[10px] mt-1">{{ $message }}</span> @enderror
            </div>

            <div class="mt-4"
                x-data="{
                    lat: @entangle('lat'),
                    lng: @entangle('lng'),
                    useLocation: @entangle('useCurrentLocation'),

                    init() {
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

                <div class="flex items-center justify-between mb-2">
                    <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider">
                        {{ __('1e2977fb-e1ad-46ff-b799-d9653f12b737') }}
                    </label>

                    <div class="flex items-center gap-2 cursor-pointer" @click="toggleLocationMode()">
                        <span class="text-[10px] font-bold" :class="useLocation ? 'text-rose-500' : 'text-gray-400'"
                            x-text="useLocation ? 'Đang dùng GPS' : 'Tự nhập thủ công'"></span>
                        <div class="w-8 h-4 rounded-full transition-colors duration-300"
                            :class="useLocation ? 'bg-rose-500' : 'bg-gray-300'">
                            <div class="bg-white w-3 h-3 rounded-full mt-0.5 ml-0.5 transition-transform duration-300"
                                :class="useLocation ? 'translate-x-4' : 'translate-x-0'"></div>
                        </div>
                    </div>
                </div>

                <div class="relative">
                    <input type="text"
                        wire:model.live.debounce.1000ms="address"
                        :readonly="useLocation"
                        :class="useLocation ? 'bg-gray-100 cursor-not-allowed' : 'bg-white'"
                        placeholder="{{ __('89ce52d4-9a78-4a1c-95a2-b1eb9fc3269b') }}"
                        class="w-full border-gray-300 rounded-xl p-3 focus:ring-rose-500 focus:border-rose-500 transition-all">

                    <button type="button" @click="getLocation()"
                            x-show="useLocation"
                            class="absolute right-3 top-3 text-gray-400 hover:text-rose-500">
                        <i class="fa-solid fa-location-crosshairs"></i>
                    </button>
                </div>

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
                @error('address') <span class="text-red-500 text-[10px] mt-1">{{ $message }}</span> @enderror
            </div>

        </div>

        <div class="md:col-span-1">
            <label class="block text-xs font-bold text-gray-500 uppercase mb-2 tracking-wider">{{ __('09e1aa7c-3ccc-4b8b-a28a-b4fa2ad4f5d9') }}</label>
            <input type="text" wire:model="phone"
                   placeholder="0123 456 789"
                   class="w-full border-gray-300 rounded-xl p-3 focus:ring-rose-500 focus:border-rose-500 transition-all">
        </div>

        <div class="md:col-span-2">
            <label class="block text-xs font-bold text-gray-500 uppercase mb-2 tracking-wider">{{ __('f2b2fbd8-1511-429e-ba63-7ce5b1f1a6f8') }}</label>
            <textarea wire:model="description" rows="1"
                      class="w-full border-gray-300 rounded-xl p-3 focus:ring-rose-500 focus:border-rose-500 transition-all"
                      placeholder="{{ __('f9aefc2b-7cb8-4527-9b8c-6c7750aac434') }}"></textarea>
        </div>
    </div>

    <div class="mt-8 pt-6 border-t border-gray-100 flex justify-end">
        <button type="button" wire:click="save" wire:loading.attr="disabled"
                class="px-10 py-3 bg-[#222222] text-white text-sm font-bold rounded-xl hover:bg-black transition-all shadow-lg flex items-center gap-2">
            <span wire:loading wire:target="save"><i class="fa-solid fa-spinner fa-spin"></i></span>
            <i wire:loading.remove wire:target="save" class="fa-solid fa-floppy-disk"></i>
            {{ __('59cc3c2a-21f6-4921-84da-2a96360ee74d') }}
        </button>
    </div>

</div>
