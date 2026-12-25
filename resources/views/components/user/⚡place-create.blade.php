<?php

use Livewire\Component;
use Livewire\WithFileUploads;
use App\Models\Place;
use App\Models\PlaceImage;
use App\Models\Province;
use App\Models\Category;
use Illuminate\Support\Facades\Auth;
use App\Traits\GeocodingTrait;
use App\Services\Place\PlaceService;
use App\Services\Media\ImageUploadService;

new class extends Component
{
    use WithFileUploads;
    use GeocodingTrait {
        getAddressFromCoordinates as protected geocodeFromCoordinates;
        searchAddress as protected geocodeAddress;
    }

    // GeocodingTrait ghi tỉnh nhận diện được vào $city (slug) / $searchCity
    protected $city = null;
    protected $searchCity = null;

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

    public function save(PlaceService $placeService)
    {
        $this->validate(
            [
                'title'       => 'required|min:5|max:255',
                'address'     => 'required',
                'province_id' => 'required',
                'category_id' => 'required',
                'images.*'    => [...ImageUploadService::rules('checkin'), 'mimes:jpeg,png,gif,webp'],
                'images'      => 'required|array|min:1|max:'.PlaceService::MAX_IMAGES,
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

        $placeService->create(Auth::user(), [
            'title' => $this->title,
            'description' => $this->description,
            'address' => $this->address,
            'province_id' => $this->province_id,
            'category_id' => $this->category_id,
            'lat' => $this->lat,
            'lng' => $this->lng,
        ], $this->images);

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
            'images.*' => [...ImageUploadService::rules('checkin'), 'mimes:jpeg,png,gif,webp'],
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

    public function getAddressFromCoordinates($lat, $lng)
    {
        $this->runGeocoding(fn () => $this->geocodeFromCoordinates($lat, $lng));
    }

    public function searchAddress($query)
    {
        $this->runGeocoding(fn () => $this->geocodeAddress($query));
    }

    private function runGeocoding(callable $lookup)
    {
        try {
            $lookup();
        } catch (\Throwable $e) {
            report($e);
            $this->dispatch('geocode-failed');
            return;
        }

        $this->resetErrorBag('address');

        // Điền sẵn tỉnh/thành từ kết quả định vị để người dùng không phải tự chọn
        if ($this->city && $province = Province::with('translations')->where('slug', $this->city)->first()) {
            $this->province_id = $province->id;
            $this->searchProvince = $province->name;
            $this->resetErrorBag('province_id');
        }
    }

};
?>

@php
    $categories = Category::with('translations')->get();
    $user = auth()->user();
    $today = now()->locale(app()->getLocale())->isoFormat('dddd, DD/MM/YYYY');
@endphp

<div class="ck-paper -mx-4 md:mx-0 -mt-4 min-h-screen px-4 md:px-6 lg:px-8 pt-5 md:pt-8 pb-32 lg:pb-14"
     x-data="{
        useLocation: @entangle('useCurrentLocation'),
        lat: @entangle('lat'),
        lng: @entangle('lng'),
        geoState: 'idle',
        uploading: false,
        progress: 0,
        uploadFailed: false,
        tooManyPhotos: false,
        dragging: false,
        preparing: false,
        uploadController: null,
        lastFiles: [],
        originalBytes: 0,
        sentBytes: 0,

        init() {
            if (this.useLocation) this.locate();
        },
        destroy() {
            this.uploadController?.abort();
        },
        locate() {
            if (!this.useLocation) return;
            if (!navigator.geolocation) return this.geoFailed();
            this.geoState = 'locating';
            navigator.geolocation.getCurrentPosition(
                (position) => {
                    $wire.call('getAddressFromCoordinates', position.coords.latitude, position.coords.longitude)
                        .then(() => {
                            if (this.geoState !== 'locating') return;
                            ($wire.address || '').trim() ? this.geoState = 'done' : this.geoFailed();
                        });
                },
                () => this.geoFailed(),
                { timeout: 15000 }
            );
        },
        geoFailed() {
            this.geoState = 'error';
            this.useLocation = false;
        },
        toggleLocationMode() {
            this.useLocation = !this.useLocation;
            if (this.useLocation) {
                this.locate();
            } else {
                this.geoState = 'idle';
                this.lat = null;
                this.lng = null;
                this.$nextTick(() => this.$refs.address.focus());
            }
        },
        async dropFiles(files) {
            this.dragging = false;
            if (!files || !files.length || this.uploading) return;
            const selected = Array.from(files);
            this.tooManyPhotos = selected.length + ($wire.images || []).length > @js(PlaceService::MAX_IMAGES);
            if (this.tooManyPhotos) return;
            const controller = new AbortController();
            this.uploadController = controller;
            this.lastFiles = selected;
            this.originalBytes = selected.reduce((sum, file) => sum + file.size, 0);
            this.sentBytes = 0;
            this.uploading = true; this.uploadFailed = false; this.progress = 0;
            this.preparing = true;
            let prepared = selected;
            if (@js(config('image.browser_checkin_optimization')) && window.prepareImages) {
                try {
                    prepared = await window.prepareImages(selected, { edge: @js(config('image.profiles.checkin.edge')), maxBytes: @js(config('image.profiles.checkin.kib') * 1024) }, controller.signal);
                } catch {}
            }
            if (controller.signal.aborted) return;
            this.preparing = false;
            this.sentBytes = prepared.reduce((sum, file) => sum + file.size, 0);
            $wire.uploadMultiple('images', prepared,
                () => { this.uploading = false; this.lastFiles = []; },
                () => { this.uploading = false; this.uploadFailed = true; },
                (e) => { this.progress = e.detail.progress; },
                () => { this.uploading = false; }
            );
        },
        cancelPhotoUpload() {
            this.uploadController?.abort();
            if (!this.preparing) $wire.cancelUpload('images');
            this.preparing = false;
            this.uploading = false;
        },
        get checklist() {
            return [
                { label: @js(__('95fadda6-d70a-4d48-be4a-b312d1fddeaa')), ok: ($wire.images || []).length > 0 },
                { label: @js(__('c7f6bf71-122e-4271-bf7d-41c8d790f3f2')), ok: (($wire.title || '').trim().length >= 5) },
                { label: @js(__('bddf2dab-69b3-49f5-bda7-1686cc474c9f')), ok: !!($wire.address || '').trim() },
                { label: @js(__('4d3a846b-5528-446c-9577-8cc184e5add2')), ok: !!$wire.province_id },
            ];
        },
        get ready() { return this.checklist.every(i => i.ok); }
     }"
     @geocode-failed.window="geoFailed()">

    <div class="max-w-3xl mx-auto">

        {{-- ============ LỜI CHÀO ============ --}}
        <header class="mb-6 md:mb-8 flex items-start gap-3">
            <a href="{{ route('user.dashboard') }}" aria-label="{{ __('133ef020-0fd0-4b16-be6f-c2bc677d1d4e') }}"
               class="ck-focus mt-1 flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white text-ink/60 shadow-sm ring-1 ring-ink/5 transition hover:text-rose-600">
                <i class="fa-solid fa-arrow-left text-sm" aria-hidden="true"></i>
            </a>
            <div class="space-y-1.5">
                <span class="ck-eyebrow">{{ __('71fbae7f-57f0-45ed-9bf7-04a594470597') }}</span>
                <h1 class="ck-heading text-2xl sm:text-3xl md:text-4xl">{{ __('72bfc176-8f5c-4fa5-a0e2-2ae2b16e9e76', ['name' => $user?->name]) }}</h1>
                <p class="text-sm text-ink/60">{{ __('a22d501c-1655-4419-ba8c-eaadf0eae6af') }}</p>
            </div>
        </header>

        <form wire:submit.prevent="save" novalidate>

            {{-- Tổng hợp lỗi sau khi bấm ghim --}}
            @if($errors->any())
                <div role="alert" class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    <p class="font-bold"><i class="fa-solid fa-circle-exclamation mr-1" aria-hidden="true"></i>{{ __('172f14f6-4aa0-4a66-b3ed-4a1af47def58') }}</p>
                    <ul class="mt-1 list-disc space-y-0.5 pl-6 text-xs">
                        @foreach(array_unique($errors->all()) as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- ============ TRANG NHẬT KÝ ============ --}}
            <article class="relative bg-white px-5 pb-8 pt-10 shadow-[0_24px_50px_-26px_rgba(20,33,61,0.45)] ring-1 ring-ink/5 sm:px-10 md:px-14 rounded-sm">
                <span class="absolute -top-3 left-10 h-6 w-24 -rotate-3 bg-paper-200/90 shadow-sm" aria-hidden="true"></span>
                <span class="absolute -top-3 right-10 h-6 w-20 rotate-2 bg-paper-200/90 shadow-sm" aria-hidden="true"></span>
                <span class="absolute inset-y-0 left-3 border-l-2 border-rose-300/50 sm:left-6 md:left-9" aria-hidden="true"></span>

                <p class="mb-4 text-right font-hand text-xl text-ink/50 first-letter:uppercase">{{ $today }}</p>

                {{-- 1. Ảnh --}}
                <section aria-labelledby="diary-photos-label" class="mb-8">
                    <div class="mb-3 flex items-baseline justify-between gap-3">
                        <h2 id="diary-photos-label" class="font-hand text-2xl text-ink">
                            {{ __('ec49b720-fabb-47f0-9a3e-b056559f28a7') }} <span class="text-rose-500" aria-hidden="true">*</span>
                        </h2>
                        <span class="text-xs font-bold tabular-nums {{ count($images) > 5 ? 'text-rose-600' : 'text-ink/40' }}">{{ count($images) }}/5</span>
                    </div>

                    <div class="flex flex-wrap gap-4 sm:gap-5"
                         x-on:livewire-upload-start="uploading = true; uploadFailed = false; progress = 0"
                         x-on:livewire-upload-finish="uploading = false"
                         x-on:livewire-upload-error="uploading = false; uploadFailed = true"
                         x-on:livewire-upload-progress="progress = $event.detail.progress">

                        @foreach($images as $index => $image)
                            @if(method_exists($image, 'temporaryUrl') && in_array(strtolower($image->getClientOriginalExtension()), ['jpg', 'jpeg', 'png', 'gif', 'webp']))
                                <figure wire:key="preview-{{ $index }}-{{ $image->getFilename() }}"
                                        class="relative w-[calc(50%-0.5rem)] sm:w-36 bg-white p-1.5 pb-7 shadow-[3px_8px_16px_-8px_rgba(20,33,61,0.5)] ring-1 ring-ink/5 {{ $loop->odd ? '-rotate-2' : 'rotate-2' }}">
                                    <span class="absolute -top-2.5 left-1/2 z-10 h-5 w-12 -translate-x-1/2 -rotate-3 bg-paper-200/90 shadow-sm" aria-hidden="true"></span>
                                    <div class="relative aspect-square overflow-hidden bg-paper-200">
                                        <img src="{{ $image->temporaryUrl() }}" alt=""
                                             wire:loading.class="opacity-40" wire:target="removeImage({{ $index }})"
                                             class="h-full w-full object-cover transition">
                                        <div wire:loading.flex wire:target="removeImage({{ $index }})" class="absolute inset-0 items-center justify-center">
                                            <i class="fa-solid fa-spinner fa-spin text-rose-500" aria-hidden="true"></i>
                                        </div>
                                    </div>
                                    <figcaption class="absolute inset-x-1.5 bottom-0.5 truncate font-hand text-lg text-ink/60">
                                        {{ $index === 0 ? __('a80c9070-02dc-4f92-877a-78c4d77a9de8') : '#'.($index + 1) }}
                                    </figcaption>
                                    <button type="button" wire:click="removeImage({{ $index }})"
                                        wire:loading.attr="disabled" wire:target="removeImage({{ $index }})"
                                        aria-label="{{ __('dd0594f8-5ed5-4cea-b141-3ddf27ba163a', ['n' => $index + 1]) }}"
                                        class="absolute -right-2.5 -top-2.5 z-20 flex h-8 w-8 items-center justify-center rounded-full bg-white text-rose-500 shadow-md ring-1 ring-rose-100 transition hover:scale-110 hover:bg-rose-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500">
                                        <i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i>
                                    </button>
                                </figure>
                            @endif
                        @endforeach

                        @if(count($images) < 5)
                            <label for="diary-photo-input"
                                @dragover.prevent="dragging = true"
                                @dragleave.prevent="dragging = false"
                                @drop.prevent="dropFiles($event.dataTransfer.files)"
                                :class="dragging ? 'border-rose-400 bg-rose-50 text-rose-600' : 'border-paper-300 bg-paper-50 text-ink/50 hover:border-rose-300 hover:text-rose-600'"
                                class="group relative flex cursor-pointer flex-col items-center justify-center gap-1.5 rounded-sm border-2 border-dashed p-4 text-center transition focus-within:ring-2 focus-within:ring-rose-500 focus-within:ring-offset-2
                                {{ count($images) ? 'w-[calc(50%-0.5rem)] sm:w-36 aspect-[4/5]' : 'w-full py-10' }}">
                                    <span x-show="!uploading" class="flex flex-col items-center gap-1.5">
                                        <i class="fa-solid fa-camera-retro text-2xl" aria-hidden="true"></i>
                                        <span class="text-sm font-bold">{{ count($images) ? __('d0af4d80-6619-4276-8485-67a8e39c895a') : __('9ab17c58-f0e0-4e84-b349-c0f516338478') }}</span>
                                        @if(!count($images))
                                            <span class="text-[11px] text-ink/40">{{ __('a277bde2-75ac-4584-8b58-cb51722cd9b9') }}</span>
                                        @endif
                                    </span>
                                    <span x-show="uploading" style="display: none;" class="flex w-full max-w-[200px] flex-col items-center gap-2" role="status">
                                        <i class="fa-solid fa-spinner fa-spin text-xl text-rose-500" aria-hidden="true"></i>
                                        <span class="text-xs font-bold text-rose-600">{{ __('0dce8d38-81ca-43c7-9da9-38606cf5c58e') }} <span x-text="progress + '%'"></span></span>
                                        <span class="h-1.5 w-full overflow-hidden rounded-full bg-rose-100">
                                            <span class="block h-full rounded-full bg-rose-500 transition-all" :style="`width: ${progress}%`"></span>
                                        </span>
                                    </span>
                                <input id="diary-photo-input" type="file" @change="dropFiles($event.target.files); $event.target.value = ''" multiple class="sr-only"
                                       accept=".jpg,.jpeg,.png,.gif,.webp"
                                       @error('images') aria-invalid="true" @enderror>
                            </label>
                        @endif
                    </div>

                    @if(count($images) > 5)
                        <p class="mt-2 text-xs font-semibold text-rose-600" role="alert">
                            <i class="fa-solid fa-triangle-exclamation mr-1" aria-hidden="true"></i>{{ __('7a9119e4-6a63-4d80-96e3-03a77e1f81bf', ['n' => count($images) - 5]) }}
                        </p>
                    @endif
                    <p x-show="uploadFailed" x-cloak class="mt-2 text-xs font-semibold text-rose-600" role="alert" style="display: none;">
                        <i class="fa-solid fa-triangle-exclamation mr-1" aria-hidden="true"></i>{{ __('fdbf85ec-d9d1-47c9-8888-6824e6fb5410') }}
                    </p>
                    <p x-show="tooManyPhotos" x-cloak class="mt-2 text-xs font-semibold text-rose-600" role="alert">
                        {{ __('ad75d861-448a-4800-a8df-5e2ff9931919') }}
                    </p>
                    <div class="mt-2 flex items-center gap-3 text-xs" x-show="preparing || uploading || sentBytes || (uploadFailed && lastFiles.length)" x-cloak>
                        <span x-show="preparing" role="status">{{ __('Preparing photos…') }}</span>
                        <span x-show="sentBytes" x-text="(originalBytes / 1048576).toFixed(1) + ' → ' + (sentBytes / 1048576).toFixed(1) + ' MiB'"></span>
                        <button type="button" x-show="uploading" @click="cancelPhotoUpload()" class="font-semibold text-rose-700">{{ __('Cancel') }}</button>
                        <button type="button" x-show="uploadFailed && lastFiles.length" @click="dropFiles(lastFiles)" class="font-semibold text-rose-700">{{ __('Retry') }}</button>
                    </div>
                    @if ($errors->has('images.*') || $errors->has('images'))
                        <div class="mt-2 space-y-0.5 text-xs font-semibold text-rose-600" role="alert">
                            @error('images') <p><i class="fa-solid fa-triangle-exclamation mr-1" aria-hidden="true"></i>{{ $message }}</p> @enderror
                            @foreach ($errors->get('images.*') as $messages)
                                @foreach ($messages as $message)
                                    <p><i class="fa-solid fa-triangle-exclamation mr-1" aria-hidden="true"></i>{{ $message }}</p>
                                @endforeach
                            @endforeach
                        </div>
                    @endif
                </section>

                {{-- 2. Tên kỷ niệm --}}
                <section class="mb-6">
                    <label for="diary-title" class="mb-1 block font-hand text-2xl text-ink">
                        {{ __('d4b64935-be51-46f7-8389-4fa5622428ba') }} <span class="text-rose-500" aria-hidden="true">*</span>
                    </label>
                    <input id="diary-title" type="text" wire:model="title" maxlength="255" autocomplete="off"
                        placeholder="{{ __('e011ce35-1ca2-4de0-b12f-785a1e24645e') }}"
                        @error('title') aria-invalid="true" aria-describedby="diary-title-error" @enderror
                        class="w-full border-0 border-b-2 border-dashed border-paper-300 bg-transparent px-0 py-2 font-display text-2xl md:text-3xl font-semibold text-ink placeholder:font-sans placeholder:text-base placeholder:font-medium placeholder:text-ink/30 focus:border-rose-400 focus:ring-0">
                    @error('title') <p id="diary-title-error" class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                </section>

                {{-- 3. Hồi ức --}}
                <section class="mb-8">
                    <label for="diary-memory" class="mb-1 block font-hand text-2xl text-ink">{{ __('44751c4c-71f2-48d8-a60b-1a82c16319ef') }}</label>
                    <textarea id="diary-memory" wire:model="description" rows="6"
                        placeholder="{{ __('73fd34d1-ae00-4fd5-b51b-cf83da6a3a0e') }}"
                        x-init="$el.style.height = Math.max($el.scrollHeight, 168) + 'px'"
                        @input="$el.style.height = 'auto'; $el.style.height = Math.max($el.scrollHeight, 168) + 'px'"
                        @error('description') aria-invalid="true" @enderror
                        class="block w-full resize-none overflow-hidden border-0 bg-transparent px-0 pt-1 font-hand text-[1.4rem] leading-[28px] text-ink/85 placeholder:font-sans placeholder:text-sm placeholder:leading-[28px] placeholder:text-ink/30 focus:ring-0"
                        style="background-image: repeating-linear-gradient(to bottom, transparent 0 27px, rgba(20,33,61,0.1) 27px 28px); background-attachment: local;"></textarea>
                    @error('description') <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                </section>

                <div class="ck-perforation mb-7" aria-hidden="true"></div>

                {{-- 4. Loại địa điểm --}}
                <section class="mb-7">
                    <h2 id="diary-kind-label" class="mb-2 font-hand text-2xl text-ink">{{ __('3a156e14-602d-49c9-9437-48dcfdf8826d') }}</h2>
                    <div class="flex flex-wrap gap-2" role="radiogroup" aria-labelledby="diary-kind-label">
                        @foreach($categories as $category)
                            @php $active = $category_id == $category->id; @endphp
                            <button type="button" role="radio" aria-checked="{{ $active ? 'true' : 'false' }}"
                                wire:click="setCategory('{{ $category->id }}')"
                                wire:loading.attr="disabled" wire:target="setCategory"
                                class="ck-focus inline-flex items-center gap-1.5 rounded-full border px-3.5 py-2 text-xs font-bold transition active:scale-95 disabled:opacity-70
                                {{ $active ? 'border-rose-500 bg-rose-500 text-white shadow-md shadow-rose-500/25' : 'border-paper-300 bg-paper-50 text-ink/70 hover:border-rose-200 hover:text-rose-600' }}">
                                @if($category->icon)<span aria-hidden="true">{{ $category->icon }}</span>@endif
                                {{ $category->name }}
                            </button>
                        @endforeach
                    </div>
                    @error('category_id') <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                </section>

                {{-- 5. Vị trí --}}
                <section aria-labelledby="diary-where-label">
                    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                        <h2 id="diary-where-label" class="font-hand text-2xl text-ink">{{ __('e97648bc-8c84-4860-93f0-7d5349b889bb') }} <span class="text-rose-500" aria-hidden="true">*</span></h2>
                        <button type="button" @click="toggleLocationMode()" role="switch" :aria-checked="useLocation.toString()"
                            class="ck-focus inline-flex items-center gap-2 rounded-full px-1 text-xs font-bold"
                            :class="useLocation ? 'text-rose-600' : 'text-ink/50'">
                            <span x-text="useLocation ? @js(__('6c272812-1694-4f72-a00c-cac239e41d87')) : @js(__('29285b18-7574-4a8f-a435-8f9e14998d72'))"></span>
                            <span class="flex h-5 w-9 items-center rounded-full p-0.5 transition-colors" :class="useLocation ? 'bg-rose-500' : 'bg-ink/20'">
                                <span class="h-4 w-4 rounded-full bg-white shadow transition-transform" :class="useLocation ? 'translate-x-4' : 'translate-x-0'"></span>
                            </span>
                        </button>
                    </div>

                    {{-- trạng thái định vị --}}
                    <p class="mb-2 text-xs font-semibold" aria-live="polite">
                        <span x-show="geoState === 'locating'" class="text-sky-700" style="display: none;"><i class="fa-solid fa-satellite-dish fa-fade mr-1" aria-hidden="true"></i>{{ __('3410cbba-516a-4e89-bf59-2156d7a04325') }}</span>
                        <span x-show="geoState === 'done'" class="text-emerald-700" style="display: none;"><i class="fa-solid fa-location-crosshairs mr-1" aria-hidden="true"></i>{{ __('320ff0c3-56be-49fc-8586-d6d9082f54fb') }}</span>
                        <span x-show="geoState === 'error'" class="text-amber-700" style="display: none;"><i class="fa-solid fa-triangle-exclamation mr-1" aria-hidden="true"></i>{{ __('0d507124-7b63-4ed6-a2c3-a45824ad1f07') }}</span>
                    </p>

                    <div class="relative">
                        <label for="diary-address" class="sr-only">{{ __('66fd375d-e4a3-4d88-8d50-ea8aea0e7dca') }}</label>
                        <i class="fa-solid fa-location-dot pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-rose-500" aria-hidden="true"></i>
                        <input id="diary-address" x-ref="address" type="text"
                            wire:model.live.debounce.1000ms="address"
                            x-on:blur="if(!useLocation) { $wire.searchAddress($el.value) }"
                            x-on:keydown.enter.prevent="if(!useLocation) { $wire.searchAddress($el.value) }"
                            :readonly="useLocation"
                            :class="useLocation ? 'bg-paper-100 text-ink/60 cursor-default' : 'bg-white text-ink'"
                            placeholder="{{ __('7b10f84f-23c4-47bd-b32b-c46fbe29a7a0') }}"
                            @error('address') aria-invalid="true" aria-describedby="diary-address-error" @enderror
                            class="w-full rounded-2xl border-paper-300 py-3.5 pl-11 pr-12 text-sm font-medium transition placeholder:text-ink/40 focus:border-rose-400 focus:ring-4 focus:ring-rose-500/10">
                        <button type="button" @click="locate()" x-show="useLocation" aria-label="{{ __('9cd825fe-a34e-4203-9472-93c2efc2284d') }}" title="{{ __('9cd825fe-a34e-4203-9472-93c2efc2284d') }}"
                            class="absolute right-2 top-1/2 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-xl text-rose-500 transition hover:bg-rose-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500">
                            <i class="fa-solid fa-location-crosshairs" :class="geoState === 'locating' && 'fa-spin'" aria-hidden="true"></i>
                        </button>
                        <span wire:loading wire:target="searchAddress, getAddressFromCoordinates" class="absolute right-12 top-1/2 -translate-y-1/2 text-ink/40" aria-hidden="true">
                            <i class="fa-solid fa-spinner fa-spin text-sm"></i>
                        </span>
                    </div>
                    <p class="mt-1.5 text-[11px] text-ink/45">
                        <span x-show="useLocation">💡 {{ __('b8a15d70-7946-42d8-a728-927746bebfce') }}</span>
                        <span x-show="!useLocation" style="display: none;">💡 {{ __('550c5735-e89f-482e-b24c-228bcb98f1a3') }}</span>
                    </p>
                    @error('address') <p id="diary-address-error" class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror

                    {{-- tỉnh thành: tự điền, chỉ sửa khi cần --}}
                    <div class="mt-4" x-data="{
                            open: false,
                            searchLabel: @entangle('searchProvince'),
                            selectItem(id, name) {
                                this.searchLabel = name;
                                this.open = false;
                                $wire.set('province_id', id);
                                $wire.set('searchProvince', name);
                            }
                        }" @click.away="open = false">
                        <div class="mb-1 flex items-center gap-2">
                            <label for="diary-province" class="text-xs font-bold text-ink/60">{{ __('965a12c6-03c7-4ae0-9f4c-f1ac5211f359') }} <span class="text-rose-500" aria-hidden="true">*</span></label>
                            @if($province_id)
                                <span x-show="geoState === 'done'" class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700" style="display: none;">
                                    <i class="fa-solid fa-wand-magic-sparkles mr-0.5" aria-hidden="true"></i>{{ __('040667d6-73e0-476d-94fb-c3e646a65b72') }}
                                </span>
                            @endif
                        </div>
                        <div class="relative">
                            <i class="fa-solid fa-map pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-sm text-ink/30" aria-hidden="true"></i>
                            <input id="diary-province" type="text" autocomplete="off"
                                role="combobox" aria-controls="diary-province-options" :aria-expanded="open.toString()"
                                wire:model.live.debounce.200ms="searchProvince"
                                x-model="searchLabel"
                                @focus="open = true"
                                @input="open = true"
                                @keydown.escape="open = false"
                                placeholder="{{ __('18c52649-1840-48cc-87d7-86dab0177bb9') }}"
                                @error('province_id') aria-invalid="true" @enderror
                                class="w-full rounded-2xl border-paper-300 bg-white py-3 pl-11 pr-4 text-sm font-semibold text-ink transition placeholder:font-medium placeholder:text-ink/40 focus:border-rose-400 focus:ring-4 focus:ring-rose-500/10">

                            <div x-show="open" x-transition id="diary-province-options" role="listbox"
                                class="custom-scrollbar absolute left-0 right-0 z-50 mt-1 max-h-56 overflow-y-auto rounded-2xl bg-white p-1.5 shadow-xl ring-1 ring-ink/10"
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
                                    <button type="button" role="option" aria-selected="{{ $province_id == $province->id ? 'true' : 'false' }}"
                                            @mousedown="selectItem('{{ $province->id }}', @js($province->name))"
                                            class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-left text-sm transition hover:bg-rose-50 hover:text-rose-600 {{ $province_id == $province->id ? 'bg-rose-50 font-bold text-rose-600' : 'font-medium text-ink/80' }}">
                                        <i class="fa-solid fa-location-dot text-[11px] text-ink/30" aria-hidden="true"></i>
                                        {{ $province->name }}
                                    </button>
                                @empty
                                    <div class="p-3 text-center text-xs italic text-ink/40">🚀 {{ __('46cc109d-9422-4e4f-b93d-65ba715c94f4') }}</div>
                                @endforelse
                            </div>
                        </div>
                        @error('province_id') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    {{-- bản đồ chỉ tải khi đã có toạ độ --}}
                    <template x-if="lat && lng">
                        <div class="relative mt-4 overflow-hidden rounded-2xl bg-paper-100 ring-1 ring-paper-200">
                            <span class="absolute inset-0 flex items-center justify-center text-ink/25" aria-hidden="true"><i class="fa-solid fa-map-location-dot text-3xl"></i></span>
                            <iframe title="{{ __('c0c62471-bd9a-4eeb-90d8-f1f650a218f7') }}" loading="lazy" class="relative block h-56 w-full border-0"
                                :src="'https://www.openstreetmap.org/export/embed.html?bbox=' + (parseFloat(lng)-0.01) + ',' + (parseFloat(lat)-0.01) + ',' + (parseFloat(lng)+0.01) + ',' + (parseFloat(lat)+0.01) + '&layer=mapnik&marker=' + lat + ',' + lng"></iframe>
                        </div>
                    </template>
                </section>
            </article>

            {{-- ============ GHIM LÊN TƯỜNG ============ --}}
            <div class="fixed inset-x-0 bottom-0 z-40 border-t border-paper-300 bg-paper/95 px-4 py-3 backdrop-blur-md lg:static lg:mt-6 lg:border-0 lg:bg-transparent lg:p-0 lg:backdrop-blur-none">
                <div class="mx-auto flex max-w-3xl flex-col gap-2.5 lg:flex-row lg:items-center lg:justify-between">
                    <ul class="flex flex-wrap gap-1.5" aria-label="{{ __('db75dfef-226b-4f31-94fb-eb4423853aa1') }}">
                        <template x-for="item in checklist" :key="item.label">
                            <li class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[11px] font-bold transition"
                                :class="item.ok ? 'bg-emerald-50 text-emerald-700' : 'bg-white text-ink/40 ring-1 ring-paper-300'">
                                <i class="fa-solid text-[10px]" :class="item.ok ? 'fa-circle-check' : 'fa-circle'" aria-hidden="true"></i>
                                <span x-text="item.label"></span>
                                <span class="sr-only" x-text="item.ok ? '✓' : @js(__('db75dfef-226b-4f31-94fb-eb4423853aa1'))"></span>
                            </li>
                        </template>
                    </ul>
                    <button type="submit" wire:loading.attr="disabled" wire:target="save, images"
                        :class="ready ? 'shadow-lg shadow-rose-500/30' : 'opacity-90'"
                        class="ck-focus flex w-full items-center justify-center gap-2 rounded-2xl bg-rose-500 px-8 py-3.5 text-sm font-bold text-white transition hover:bg-rose-600 active:scale-[0.98] disabled:cursor-wait disabled:opacity-70 lg:w-auto">
                        <span wire:loading.remove wire:target="save"><i class="fa-solid fa-thumbtack mr-1.5" aria-hidden="true"></i>{{ __('5e53c789-07d5-4e81-8709-930691099ce0') }}</span>
                        <span wire:loading wire:target="save"><i class="fa-solid fa-circle-notch fa-spin mr-1.5" aria-hidden="true"></i>{{ __('bd00262e-f135-4bda-81df-d25dac79a17e') }}</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
