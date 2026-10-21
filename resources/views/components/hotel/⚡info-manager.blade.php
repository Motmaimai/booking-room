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

        // Đã có toạ độ lưu sẵn thì mặc định nhập tay, tránh GPS ghi đè địa chỉ mỗi lần mở trang
        $this->useCurrentLocation = empty($this->lat) || empty($this->lng);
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

<section id="hi-profile" aria-labelledby="hi-profile-title" class="scroll-mt-24 rounded-[1.75rem] bg-white p-5 shadow-[0_18px_36px_-26px_rgba(20,33,61,0.45)] ring-1 ring-ink/5 md:p-7">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-3 border-b border-dashed border-paper-300 pb-5">
        <div class="space-y-1">
            <span class="ck-eyebrow">01 — {{ __('14c2351b-3e82-405b-8c22-d924f3d4102d') }}</span>
            <h2 id="hi-profile-title" class="ck-heading text-2xl">{{ __('460c1099-d521-4688-8a17-8fe0516831e2') }}</h2>
            <p class="text-xs text-ink/50">{{ __('0756de70-9093-4770-8d15-c421186dc253') }}</p>
        </div>
        <span wire:loading wire:target="save" class="inline-flex items-center gap-1.5 rounded-full bg-paper-100 px-3 py-1 text-xs font-semibold text-ink/60" role="status">
            <i class="fa-solid fa-circle-notch animate-spin text-rose-500" aria-hidden="true"></i> {{ __('c5e6f8e3-50ca-4276-a44e-715f269e9dee') }}
        </span>
    </div>

    <form wire:submit="save" novalidate class="grid grid-cols-1 gap-5 md:grid-cols-3">
        {{-- Tên --}}
        <div class="md:col-span-2">
            <label for="hi-name" class="mb-1.5 block text-sm font-semibold text-ink">{{ __('444d7508-e43e-48ac-954b-dc2d4381ef98') }} <span class="text-rose-500" aria-hidden="true">*</span></label>
            <input id="hi-name" type="text" wire:model="name" required autocomplete="organization" maxlength="255"
                @error('name') aria-invalid="true" aria-describedby="hi-name-error" @enderror
                placeholder="{{ __('149decbd-88b1-4aa3-b959-1a5aea1dd45c') }}"
                class="w-full rounded-2xl bg-paper-50 px-4 py-3 text-sm text-ink placeholder:text-ink/30 focus:border-rose-400 focus:ring-4 focus:ring-rose-500/10 {{ $errors->has('name') ? 'border-rose-400' : 'border-paper-300' }}">
            @error('name') <p id="hi-name-error" class="mt-1 px-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
        </div>

        {{-- Hạng sao --}}
        <fieldset x-data="{ rating: @entangle('star_rating'), hover: 0 }">
            <legend class="mb-1.5 block text-sm font-semibold text-ink">{{ __('52a8c2da-a0ea-4c32-bc13-b334748db245') }}</legend>
            <div class="flex h-[46px] items-center justify-between gap-2 rounded-2xl bg-paper-50 px-3 ring-1 ring-paper-300">
                <div class="flex items-center gap-0.5" role="radiogroup" aria-label="{{ __('52a8c2da-a0ea-4c32-bc13-b334748db245') }}" x-on:mouseleave="hover = 0">
                    @for ($i = 1; $i <= 5; $i++)
                        <button type="button" role="radio" :aria-checked="(rating == {{ $i }}).toString()" aria-label="{{ $i }} {{ __('be64ffd3-adfd-41df-8abc-dc2b0e2955d9') }}"
                            x-on:click="rating = (rating == {{ $i }} ? 0 : {{ $i }})" x-on:mouseenter="hover = {{ $i }}"
                            class="ck-focus rounded p-1 text-lg transition-transform active:scale-90">
                            <i class="fa-star" :class="(hover || rating) >= {{ $i }} ? 'fa-solid text-amber-400' : 'fa-regular text-ink/20'" aria-hidden="true"></i>
                        </button>
                    @endfor
                </div>
                <span class="text-xs font-bold text-ink/50" x-text="rating > 0 ? rating + ' ★' : @js(__('fbc09b36-df2c-488c-8c7d-cd77f5264859'))"></span>
            </div>
            @error('star_rating') <p class="mt-1 px-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
        </fieldset>

        {{-- Tỉnh / thành --}}
        <div class="relative" x-data="{ open: false }" x-on:keydown.escape="open = false" x-on:click.outside="open = false">
            <label for="hi-province" class="mb-1.5 block text-sm font-semibold text-ink">{{ __('dbeb59dd-cc29-44c9-86b5-0eaa8a11a13c') }} <span class="text-rose-500" aria-hidden="true">*</span></label>
            <div class="relative">
                <i class="fa-solid fa-location-dot pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-xs text-rose-400" aria-hidden="true"></i>
                <input id="hi-province" type="text" autocomplete="off" role="combobox" aria-controls="hi-province-list" :aria-expanded="open.toString()"
                    wire:model.live.debounce.200ms="provinceName"
                    x-on:focus="open = true" x-on:input="open = true"
                    @error('province_id') aria-invalid="true" @enderror
                    placeholder="{{ __('7ade8832-4842-41f3-ba81-618a9f5563cf') }}"
                    class="w-full rounded-2xl bg-paper-50 py-3 pl-10 pr-4 text-sm text-ink placeholder:text-ink/30 focus:border-rose-400 focus:ring-4 focus:ring-rose-500/10 {{ $errors->has('province_id') ? 'border-rose-400' : 'border-paper-300' }}">
            </div>
            <div x-show="open" x-transition.origin.top style="display: none;" id="hi-province-list" role="listbox"
                class="custom-scrollbar absolute inset-x-0 z-40 mt-2 max-h-60 overflow-y-auto rounded-2xl bg-white p-1.5 shadow-2xl ring-1 ring-ink/10">
                @php
                    $provinces = Province::with('translations')->get();
                    $filtered = empty($provinceName) ? $provinces : $provinces->filter(fn ($province) => mb_stripos($province->name, $provinceName) !== false);
                @endphp
                @forelse($filtered as $province)
                    <button type="button" role="option" aria-selected="{{ $province_id == $province->id ? 'true' : 'false' }}"
                        x-on:click="open = false"
                        wire:click="selectProvince(@js($province->id), @js($province->name))"
                        class="flex w-full items-center justify-between rounded-xl px-3.5 py-2.5 text-left text-sm transition {{ $province_id == $province->id ? 'bg-ink font-semibold text-white' : 'text-ink/80 hover:bg-paper-100' }}">
                        {{ $province->name }}
                        @if($province_id == $province->id)<i class="fa-solid fa-check text-xs" aria-hidden="true"></i>@endif
                    </button>
                @empty
                    <p class="px-4 py-4 text-center text-sm text-ink/40">{{ __('7dacebbd-8411-4be5-adcf-95f82ab1b5d2') }}</p>
                @endforelse
            </div>
            @error('province_id') <p class="mt-1 px-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
        </div>

        {{-- Quận / huyện --}}
        <div>
            <label for="hi-district" class="mb-1.5 block text-sm font-semibold text-ink">{{ __('50065d61-2fcf-4864-97ae-6a2fe3150d40') }} <span class="text-rose-500" aria-hidden="true">*</span></label>
            <input id="hi-district" type="text" wire:model="district" maxlength="255"
                @error('district') aria-invalid="true" @enderror
                placeholder="{{ __('26e56288-4a77-4741-a4ed-7ee6b74863a2') }}"
                class="w-full rounded-2xl bg-paper-50 px-4 py-3 text-sm text-ink placeholder:text-ink/30 focus:border-rose-400 focus:ring-4 focus:ring-rose-500/10 {{ $errors->has('district') ? 'border-rose-400' : 'border-paper-300' }}">
            @error('district') <p class="mt-1 px-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
        </div>

        {{-- Điện thoại --}}
        <div>
            <label for="hi-phone" class="mb-1.5 block text-sm font-semibold text-ink">{{ __('09e1aa7c-3ccc-4b8b-a28a-b4fa2ad4f5d9') }}</label>
            <div class="relative">
                <i class="fa-solid fa-phone pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-xs text-ink/30" aria-hidden="true"></i>
                <input id="hi-phone" type="tel" inputmode="tel" autocomplete="tel" maxlength="20" wire:model="phone" placeholder="0123 456 789"
                    @error('phone') aria-invalid="true" @enderror
                    class="w-full rounded-2xl bg-paper-50 py-3 pl-10 pr-4 text-sm text-ink placeholder:text-ink/30 focus:border-rose-400 focus:ring-4 focus:ring-rose-500/10 {{ $errors->has('phone') ? 'border-rose-400' : 'border-paper-300' }}">
            </div>
            @error('phone') <p class="mt-1 px-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
        </div>

        {{-- Địa chỉ + GPS + bản đồ --}}
        <div class="md:col-span-3"
            x-data="{
                lat: @entangle('lat'),
                lng: @entangle('lng'),
                useLocation: @entangle('useCurrentLocation'),
                locating: false,
                geoError: '',
                init() {
                    if (this.useLocation) this.getLocation();
                },
                getLocation() {
                    this.geoError = '';
                    if (!navigator.geolocation) { this.geoError = @js(__('cea5858b-671d-40ee-8518-c6b91e4a171a')); return; }
                    this.locating = true;
                    navigator.geolocation.getCurrentPosition((position) => {
                        $wire.call('getAddressFromCoordinates', position.coords.latitude, position.coords.longitude)
                            .finally(() => this.locating = false);
                    }, () => {
                        this.locating = false;
                        this.geoError = @js(__('6dab537b-acde-4a04-af0e-2289d385dcc9'));
                    }, { timeout: 10000 });
                },
                toggleLocationMode() {
                    this.useLocation = !this.useLocation;
                    if (this.useLocation) {
                        this.getLocation();
                    } else {
                        this.lat = null;
                        this.lng = null;
                        this.geoError = '';
                    }
                }
            }">
            <div class="mb-1.5 flex flex-wrap items-center justify-between gap-2">
                <label for="hi-address" class="text-sm font-semibold text-ink">{{ __('1e2977fb-e1ad-46ff-b799-d9653f12b737') }} <span class="text-rose-500" aria-hidden="true">*</span></label>
                <button type="button" role="switch" :aria-checked="useLocation.toString()" x-on:click="toggleLocationMode()"
                    class="ck-focus inline-flex items-center gap-2 rounded-full bg-paper-50 py-1 pl-3 pr-1 text-xs font-bold ring-1 ring-paper-300">
                    <span :class="useLocation ? 'text-rose-600' : 'text-ink/50'" x-text="useLocation ? @js(__('df21a4e4-539c-4610-8113-6589d0777da0')) : @js(__('62f2f40a-6705-48fa-972e-e14b0b5f25a6'))"></span>
                    <span class="relative h-5 w-9 rounded-full transition-colors" :class="useLocation ? 'bg-rose-500' : 'bg-ink/20'" aria-hidden="true">
                        <span class="absolute left-0.5 top-0.5 h-4 w-4 rounded-full bg-white shadow transition-transform" :class="useLocation ? 'translate-x-4' : ''"></span>
                    </span>
                </button>
            </div>

            <div class="relative">
                <i class="fa-solid fa-map-pin pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-xs text-rose-400" aria-hidden="true"></i>
                <input id="hi-address" type="text" autocomplete="street-address" maxlength="255"
                    wire:model.live.debounce.1000ms="address"
                    :readonly="useLocation"
                    :class="useLocation ? 'cursor-not-allowed bg-paper-100 text-ink/60' : 'bg-paper-50 text-ink'"
                    @error('address') aria-invalid="true" @enderror
                    placeholder="{{ __('89ce52d4-9a78-4a1c-95a2-b1eb9fc3269b') }}"
                    class="w-full rounded-2xl py-3 pl-10 pr-12 text-sm placeholder:text-ink/30 focus:border-rose-400 focus:ring-4 focus:ring-rose-500/10 {{ $errors->has('address') ? 'border-rose-400' : 'border-paper-300' }}">
                <button type="button" x-show="useLocation" x-on:click="getLocation()" aria-label="{{ __('c3144dde-8a9f-4247-ac96-62b1a200bb6d') }}"
                    class="ck-focus absolute right-2 top-1/2 flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-full text-ink/40 transition hover:bg-white hover:text-rose-600">
                    <i class="fa-solid fa-location-crosshairs" :class="locating && 'animate-spin text-rose-500'" aria-hidden="true"></i>
                </button>
            </div>
            <p x-show="locating" class="mt-1 px-1 text-xs text-ink/50" role="status"><i class="fa-solid fa-satellite-dish mr-1" aria-hidden="true"></i>{{ __('5bfef2d0-40ae-4205-a0f9-6492a529302e') }}</p>
            <p x-show="geoError" x-text="geoError" class="mt-1 px-1 text-xs font-semibold text-amber-700" role="alert"></p>
            @error('address') <p class="mt-1 px-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror

            <div x-show="lat && lng" x-cloak class="relative mt-4 bg-white p-2 pb-9 shadow-[0_14px_28px_-18px_rgba(20,33,61,0.45)] ring-1 ring-ink/5">
                <div class="h-56 w-full overflow-hidden bg-paper-100 md:h-64">
                    <iframe title="{{ __('08c7ff22-4762-4853-b3f3-735039ecc5f7') }}" loading="lazy" width="100%" height="100%" frameborder="0" style="border:0"
                        :src="'https://www.openstreetmap.org/export/embed.html?bbox=' + (parseFloat(lng)-0.01) + ',' + (parseFloat(lat)-0.01) + ',' + (parseFloat(lng)+0.01) + ',' + (parseFloat(lat)+0.01) + '&layer=mapnik&marker=' + lat + ',' + lng"
                        allowfullscreen></iframe>
                </div>
                <p class="absolute inset-x-3 bottom-2 truncate font-mono text-[11px] text-ink/50">📍 <span x-text="parseFloat(lat).toFixed(5) + ', ' + parseFloat(lng).toFixed(5)"></span></p>
            </div>
        </div>

        {{-- Mô tả --}}
        <div class="md:col-span-3" x-data="{ len: ($wire.description || '').length }">
            <div class="mb-1.5 flex items-center justify-between">
                <label for="hi-description" class="text-sm font-semibold text-ink">{{ __('f2b2fbd8-1511-429e-ba63-7ce5b1f1a6f8') }}</label>
                <span class="text-[11px] tabular-nums text-ink/40" x-text="len + ' ' + @js(__('998cfc8b-ea1f-431c-a6d8-7847ed6a4897'))"></span>
            </div>
            <textarea id="hi-description" wire:model="description" rows="4" x-on:input="len = $el.value.length"
                class="ck-ruled w-full rounded-2xl border-paper-300 px-4 py-2 text-sm leading-7 text-ink placeholder:text-ink/30 focus:border-rose-400 focus:ring-4 focus:ring-rose-500/10"
                placeholder="{{ __('f9aefc2b-7cb8-4527-9b8c-6c7750aac434') }}"></textarea>
            @error('description') <p class="mt-1 px-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
        </div>

        <div class="flex flex-col-reverse items-stretch gap-3 border-t border-dashed border-paper-300 pt-5 sm:flex-row sm:items-center sm:justify-between md:col-span-3">
            @if($errors->any())
                <p class="text-xs font-semibold text-rose-600" role="alert"><i class="fa-solid fa-circle-exclamation mr-1" aria-hidden="true"></i>{{ __('0fe6731b-8b10-4b1a-b449-7b75777dc720') }}</p>
            @else
                <span></span>
            @endif
            <button type="submit" wire:loading.attr="disabled" wire:target="save"
                class="ck-focus inline-flex items-center justify-center gap-2 rounded-2xl bg-ink px-6 py-3 text-sm font-bold text-white shadow-lg transition hover:bg-rose-500 disabled:opacity-60">
                <i wire:loading.remove wire:target="save" class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                <i wire:loading wire:target="save" class="fa-solid fa-circle-notch animate-spin" aria-hidden="true"></i>
                {{ __('59cc3c2a-21f6-4921-84da-2a96360ee74d') }}
            </button>
        </div>
    </form>
</section>
