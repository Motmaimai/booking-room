<?php

use Livewire\Component;
use App\Models\Hotel;
use App\Models\RoomType;
use App\Models\Amenity;
use App\Models\RoomTypeImage;
use App\Models\RoomTypePrice;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public Hotel $hotel;
    public array $roomTypes = [];

    public $newImages = [];

    public $addingToRoom = null;
    public $newAmenityName = '';
    public $newAmenityIcon = 'fa-solid fa-star';

    public function mount(Hotel $hotel)
    {
        $this->hotel = $hotel;
        $this->loadRoomTypes();
    }

    public function loadRoomTypes()
    {
        $this->roomTypes = $this->hotel->roomTypes()
        ->with(['images', 'amenities', 'prices'])
        ->get()
        ->toArray();
        foreach($this->roomTypes as $index => $room) {
            $this->newImages[$index] = [];
            $prices = [];
            $basePrice = $room['base_price'];
            for ($i = 0; $i <= 6; $i++) {
                $existingPrice = collect($room['prices'])->firstWhere('day_of_week', $i);
                $prices[$i] = $existingPrice && (int) $existingPrice['price'] != 0 ? $existingPrice['price'] : $basePrice;
            }
            $this->roomTypes[$index]['prices'] = $prices;

        }
    }

    public function addRoomType()
    {
        $this->roomTypes[] = [
            'id' => null,
            'name' => '',
            'quantity' => 1,
            'base_price' => 0,
            'max_adults' => 2,
            'max_children' => 0,
            'bedrooms' => 1,
            'beds' => 1,
            'room_size' => 20,
            'is_active' => 1,
            'images' => []
        ];
        $this->newImages[count($this->roomTypes) - 1] = [];
    }

    public function removeRoomType($index)
    {
        // Chỉ bỏ hạng phòng mới thêm (chưa lưu). Hạng phòng đã lưu thì tạm ngừng bán bằng công tắc is_active để không ảnh hưởng đơn cũ.
        if (isset($this->roomTypes[$index]) && empty($this->roomTypes[$index]['id'])) {
            unset($this->roomTypes[$index], $this->newImages[$index]);
            $this->roomTypes = array_values($this->roomTypes);
            $this->newImages = array_values($this->newImages);
        }
    }

    public function removeImage($roomIndex, $imageIndex, $imageId = null)
    {
        if ($imageId) {
            $img = RoomTypeImage::find($imageId);
            if ($img) {
                Storage::disk('public')->delete($img->image);
                $img->delete();
            }
        }

        unset($this->roomTypes[$roomIndex]['images'][$imageIndex]);
        $this->roomTypes[$roomIndex]['images'] = array_values($this->roomTypes[$roomIndex]['images']);
    }

    public function save()
    {
        $this->validate(
            [
                'roomTypes.*.name'       => 'required|string|max:255',
                'roomTypes.*.base_price' => 'required|numeric|min:0',
                'newImages.*.*'          => 'nullable|image|max:2048', // Max 2MB/ảnh
            ],
            [
                'roomTypes.*.name.required'       => __('60516ce1-d62c-4768-a98c-5ef660b2b580'),
                'roomTypes.*.name.string'         => __('3b332949-cc32-449f-9c16-d23d17524a3e'),
                'roomTypes.*.name.max'            => __('9116a81a-1c33-4957-bec7-da5fb0b0f878'),

                'roomTypes.*.base_price.required' => __('b03bd6d6-ddf1-4ce8-891c-b2ab6f00f1fe'),
                'roomTypes.*.base_price.numeric'  => __('6f70482c-3e51-4485-abb4-e457a66f89b7'),
                'roomTypes.*.base_price.min'      => __('1c124436-d567-4557-be19-47e94b4ecde6'),

                'newImages.*.*.image'             => __('c687a24b-1e52-4db4-9d7f-931d7b222738'),
                'newImages.*.*.max'               => __('ff1550af-01c2-4480-bca7-e6f3e39b6d43'),
            ]
        );

        foreach ($this->roomTypes as $index => $data) {
            $roomType = isset($data['id'])
                ? RoomType::find($data['id'])
                : $this->hotel->roomTypes()->create($data);

            if (isset($data['id'])) {
                $roomType->update($data);

                if (isset($data['amenities'])) {
                    $amenityIds = collect($data['amenities'])->pluck('id')->toArray();
                    $roomType->amenities()->sync($amenityIds);
                } else {
                    $roomType->amenities()->sync([]);
                }
            }

            if (!empty($this->newImages[$index])) {
                foreach ($this->newImages[$index] as $file) {
                    $path = $file->store('room-types', 'public');
                    $roomType->images()->create([
                        'image' => $path,
                        'sort_order' => $roomType->images()->count()
                    ]);
                }
            }

            if (isset($data['prices'])) {
                foreach ($data['prices'] as $day => $price) {
                    $roomType->prices()->updateOrCreate(
                        ['day_of_week' => $day],
                        ['price' => $price]
                    );
                }
            }
        }

        $this->newImages = [];
        $this->loadRoomTypes();
        $this->dispatch('notify', message: __('adc4477e-73c9-49aa-b193-b1411c68c6c2'), type: 'success');
    }

    public function setPrimaryImage($roomIndex, $imageId)
    {
        $roomTypeId = $this->roomTypes[$roomIndex]['id'];

        if (!$roomTypeId) return;

        DB::transaction(function () use ($roomTypeId, $imageId) {
            DB::table('room_type_images')
                ->where('room_type_id', $roomTypeId)
                ->update(['is_primary' => false]);

            DB::table('room_type_images')
                ->where('id', $imageId)
                ->update(['is_primary' => true]);
        });

        $this->loadRoomTypes();
        $this->dispatch('notify', message: __('f1bfb598-b647-4ae4-b66b-e87d6542ae3e'), type: 'success');
    }

    public function saveNewAmenityToRoom($index)
    {
        $this->validate(['newAmenityName' => 'required']);

        $amenity = Amenity::create([
            'name' => $this->newAmenityName,
            'icon' => $this->newAmenityIcon
        ]);

        $this->roomTypes[$index]['amenities'][] = [
            'id'   => $amenity->id,
            'name' => $amenity->name,
            'icon' => $amenity->icon,
        ];

        $this->addingToRoom = null;
        $this->newAmenityName = '';
    }

    public function removeAmenityFromRoom($roomIndex, $amenityId)
    {
        $this->roomTypes[$roomIndex]['amenities'] = array_filter(
            $this->roomTypes[$roomIndex]['amenities'],
            fn($item) => $item['id'] !== $amenityId
        );

        $this->roomTypes[$roomIndex]['amenities'] = array_values($this->roomTypes[$roomIndex]['amenities']);
    }

};
?>

<section id="hi-rooms" aria-labelledby="hi-rooms-title" class="scroll-mt-24 rounded-[1.75rem] bg-white p-5 shadow-[0_18px_36px_-26px_rgba(20,33,61,0.45)] ring-1 ring-ink/5 md:p-7">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-3 border-b border-dashed border-paper-300 pb-5">
        <div class="space-y-1">
            <span class="ck-eyebrow">03 — {{ __('f8f88c41-afcd-46d8-962f-88bd68e7e702') }}</span>
            <h2 id="hi-rooms-title" class="ck-heading text-2xl">{{ __('25a72e2d-e479-46f1-a891-c7f1a8e4881c') }}</h2>
            <p class="text-xs text-ink/50">{{ __('89bee24f-bd7e-4a46-84ef-374563bd9fcc') }}</p>
        </div>
        <button type="button" wire:click="addRoomType" wire:loading.attr="disabled" wire:target="addRoomType"
            class="ck-focus inline-flex items-center gap-2 rounded-full bg-rose-500 px-4 py-2 text-xs font-bold text-white shadow-lg shadow-rose-500/25 transition hover:bg-rose-600">
            <i class="fa-solid fa-plus" aria-hidden="true"></i> {{ __('67c4b7c6-2bea-421e-b2ea-d81a1b75520c') }}
        </button>
    </div>

    @if(empty($roomTypes))
        <div class="flex flex-col items-center gap-3 rounded-[1.5rem] border-2 border-dashed border-paper-300 bg-paper-50 px-6 py-12 text-center">
            <i class="fa-solid fa-door-closed text-3xl text-ink/25" aria-hidden="true"></i>
            <p class="font-display text-lg font-semibold text-ink">{{ __('0c09e87f-bb13-46f0-ad1b-8d53faaddd73') }}</p>
            <button type="button" wire:click="addRoomType" class="ck-focus inline-flex items-center gap-2 rounded-full bg-ink px-4 py-2 text-xs font-bold text-white hover:bg-rose-500">
                <i class="fa-solid fa-plus" aria-hidden="true"></i> {{ __('67c4b7c6-2bea-421e-b2ea-d81a1b75520c') }}
            </button>
        </div>
    @endif

    <div class="space-y-4">
        @foreach($roomTypes as $index => $room)
            @php
                $isNew = empty($room['id']);
                $roomHasError = $errors->has("roomTypes.$index.*") || $errors->has("newImages.$index.*");
                $isActive = (bool) ($room['is_active'] ?? true);
            @endphp
            <article wire:key="room-type-{{ $index }}" x-data="{ open: {{ ($isNew || $roomHasError) ? 'true' : 'false' }} }"
                class="overflow-hidden rounded-[1.5rem] bg-paper-50 ring-1 {{ $roomHasError ? 'ring-rose-300' : 'ring-paper-300' }}">

                {{-- Đầu thẻ: tóm tắt + mở/đóng --}}
                <div class="flex items-center gap-3 px-4 py-3 md:px-5">
                    <button type="button" x-on:click="open = !open" :aria-expanded="open.toString()" aria-controls="room-body-{{ $index }}"
                        class="ck-focus flex min-w-0 flex-1 items-center gap-3 rounded-xl text-left">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-white ring-1 ring-paper-300">
                            @php $cover = collect($room['images'] ?? [])->firstWhere('is_primary', true) ?? ($room['images'][0] ?? null); @endphp
                            @if($cover)
                                <img src="{{ Storage::url($cover['image']) }}" alt="" class="h-full w-full object-cover">
                            @else
                                <i class="fa-solid fa-bed text-ink/25" aria-hidden="true"></i>
                            @endif
                        </span>
                        <span class="min-w-0">
                            <span class="block truncate font-display text-lg font-semibold text-ink">{{ $room['name'] ?: __('53d3f946-82e5-4d1b-b2a1-482f19f8c224') }}</span>
                            <span class="block truncate text-xs text-ink/50">
                                ₫{{ number_format((float) ($room['base_price'] ?? 0), 0, ',', '.') }} / {{ __('b327edac-8496-4098-93e5-9e17f297b4b4') }} · {{ $room['quantity'] ?? 0 }} {{ __('3a8a31e3-fb50-4c81-8828-4224728cc5a8') }}
                                @if($isNew)<span class="ml-1 rounded-full bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-700">{{ __('84e696d3-1e43-412c-8a4f-a9254d520fba') }}</span>@endif
                            </span>
                        </span>
                        <i class="fa-solid fa-chevron-down ml-auto text-xs text-ink/40 transition-transform" :class="open && 'rotate-180'" aria-hidden="true"></i>
                    </button>
                    <label class="flex shrink-0 cursor-pointer items-center gap-2 text-[11px] font-bold {{ $isActive ? 'text-emerald-700' : 'text-ink/40' }}">
                        <input type="checkbox" wire:model.live="roomTypes.{{ $index }}.is_active" class="peer sr-only">
                        <span class="hidden sm:inline">{{ $isActive ? __('14a6f369-1530-487a-8734-bf90f4752812') : __('714b71d6-23fa-498f-9af6-adcc5c645ca2') }}</span>
                        <span class="relative h-5 w-9 rounded-full transition-colors peer-focus-visible:ring-2 peer-focus-visible:ring-rose-500 {{ $isActive ? 'bg-emerald-500' : 'bg-ink/20' }}" aria-hidden="true">
                            <span class="absolute left-0.5 top-0.5 h-4 w-4 rounded-full bg-white shadow transition-transform {{ $isActive ? 'translate-x-4' : '' }}"></span>
                        </span>
                        <span class="sr-only">{{ __('14a6f369-1530-487a-8734-bf90f4752812') }}: {{ $room['name'] }}</span>
                    </label>
                </div>

                <div id="room-body-{{ $index }}" x-show="open" @if(!$isNew && !$roomHasError) style="display: none;" @endif
                    class="space-y-5 border-t border-dashed border-paper-300 bg-white px-4 py-5 md:px-5">

                    {{-- Cơ bản --}}
                    <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                        <div class="col-span-2">
                            <label for="rt-{{ $index }}-name" class="mb-1.5 block text-sm font-semibold text-ink">{{ __('6f564cd1-bc94-4953-831d-fc996d213f61') }} <span class="text-rose-500" aria-hidden="true">*</span></label>
                            <input id="rt-{{ $index }}-name" type="text" wire:model="roomTypes.{{ $index }}.name" maxlength="255"
                                @error("roomTypes.$index.name") aria-invalid="true" @enderror
                                placeholder="{{ __('46f391ff-77f1-46d0-9d5a-f149cd121969') }}"
                                class="w-full rounded-2xl bg-paper-50 px-4 py-2.5 text-sm text-ink placeholder:text-ink/30 focus:border-rose-400 focus:ring-4 focus:ring-rose-500/10 {{ $errors->has("roomTypes.$index.name") ? 'border-rose-400' : 'border-paper-300' }}">
                            @error("roomTypes.$index.name") <p class="mt-1 px-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="rt-{{ $index }}-qty" class="mb-1.5 block text-sm font-semibold text-ink">{{ __('d34f79e0-4587-4d26-87fa-150d2ebec81e') }}</label>
                            <input id="rt-{{ $index }}-qty" type="number" min="0" inputmode="numeric" wire:model="roomTypes.{{ $index }}.quantity"
                                class="w-full rounded-2xl border-paper-300 bg-paper-50 px-4 py-2.5 text-sm tabular-nums text-ink focus:border-rose-400 focus:ring-4 focus:ring-rose-500/10">
                        </div>
                        <div>
                            <label for="rt-{{ $index }}-price" class="mb-1.5 block text-sm font-semibold text-ink">{{ __('1ee30aa3-3d64-40a8-a216-7721f37e287b') }} <span class="text-rose-500" aria-hidden="true">*</span></label>
                            <div class="relative">
                                <input id="rt-{{ $index }}-price" type="number" min="0" step="1000" inputmode="numeric" wire:model="roomTypes.{{ $index }}.base_price"
                                    @error("roomTypes.$index.base_price") aria-invalid="true" @enderror
                                    class="w-full rounded-2xl bg-paper-50 py-2.5 pl-4 pr-8 text-sm font-bold tabular-nums text-rose-600 focus:border-rose-400 focus:ring-4 focus:ring-rose-500/10 {{ $errors->has("roomTypes.$index.base_price") ? 'border-rose-400' : 'border-paper-300' }}">
                                <span class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-ink/30">₫</span>
                            </div>
                            @error("roomTypes.$index.base_price") <p class="mt-1 px-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    {{-- Sức chứa --}}
                    <fieldset>
                        <legend class="mb-2 text-[10px] font-bold uppercase tracking-[0.18em] text-ink/40">{{ __('fb7d0edd-9677-43c0-8817-106e4901c3e0') }}</legend>
                        <div class="grid grid-cols-3 gap-3 sm:grid-cols-5">
                            @foreach([
                                ['max_adults', 'd2643409-8bb3-455c-8fd1-78bd3bbd8572', 'fa-user'],
                                ['max_children', '00787c54-6960-45fd-b616-a970b7617f53', 'fa-child'],
                                ['bedrooms', 'cdb4bf9c-cb36-494e-a24b-1a048c7299a9', 'fa-door-open'],
                                ['beds', 'e2f5066d-91b5-44c9-86e5-558e807fa2cd', 'fa-bed'],
                                ['room_size', '051ec4c9-0bef-4477-b6f9-d4117eff02a5', 'fa-maximize'],
                            ] as [$field, $labelKey, $icon])
                                <div>
                                    <label for="rt-{{ $index }}-{{ $field }}" class="mb-1 flex items-center gap-1.5 text-xs font-semibold text-ink/60">
                                        <i class="fa-solid {{ $icon }} text-[10px] text-rose-400" aria-hidden="true"></i> {{ __($labelKey) }}
                                    </label>
                                    <input id="rt-{{ $index }}-{{ $field }}" type="number" min="0" inputmode="numeric" wire:model="roomTypes.{{ $index }}.{{ $field }}"
                                        class="w-full rounded-xl border-paper-300 bg-paper-50 px-3 py-2 text-sm tabular-nums text-ink focus:border-rose-400 focus:ring-4 focus:ring-rose-500/10">
                                </div>
                            @endforeach
                        </div>
                    </fieldset>

                    {{-- Ảnh phòng --}}
                    <div>
                        <p class="mb-2 text-[10px] font-bold uppercase tracking-[0.18em] text-ink/40">{{ __('d021d672-8bba-4a03-bc74-a87af5407ea1') }}</p>
                        <ul class="flex flex-wrap gap-2.5">
                            @foreach($room['images'] ?? [] as $imgIndex => $img)
                                <li wire:key="rt-{{ $index }}-img-{{ $img['id'] }}" class="group relative h-20 w-20">
                                    <img src="{{ Storage::url($img['image']) }}" alt="" class="h-full w-full rounded-xl object-cover {{ $img['is_primary'] ? 'ring-[3px] ring-rose-500' : 'ring-1 ring-paper-300' }}">
                                    @if($img['is_primary'])
                                        <span class="absolute -left-1 -top-1 rounded-full bg-rose-500 px-1.5 py-0.5 text-[9px] font-bold text-white shadow">{{ __('b3ba563d-de7b-45aa-a071-4c2877a43be7') }}</span>
                                    @else
                                        <button type="button" wire:click="setPrimaryImage({{ $index }}, '{{ $img['id'] }}')"
                                            class="ck-focus absolute inset-x-1 bottom-1 rounded-lg bg-ink/75 py-0.5 text-[9px] font-bold text-white backdrop-blur transition hover:bg-rose-500 sm:opacity-0 sm:group-hover:opacity-100 sm:focus:opacity-100">
                                            {{ __('764fc635-d49b-4fa3-863f-3f772ebc0925') }}
                                        </button>
                                    @endif
                                    <button type="button" wire:click="removeImage({{ $index }}, {{ $imgIndex }}, '{{ $img['id'] }}')" wire:confirm="{{ __('16f6c074-cab4-411c-894e-2cf285afb45b') }}"
                                        aria-label="{{ __('a22357ea-5e07-4af7-ba6f-65153c03f864') }}"
                                        class="ck-focus absolute -right-1.5 -top-1.5 flex h-6 w-6 items-center justify-center rounded-full bg-white text-rose-500 shadow ring-1 ring-paper-300 transition hover:bg-rose-500 hover:text-white">
                                        <i class="fa-solid fa-xmark text-[10px]" aria-hidden="true"></i>
                                    </button>
                                </li>
                            @endforeach

                            @foreach($newImages[$index] ?? [] as $tempFile)
                                <li class="relative h-20 w-20">
                                    <img src="{{ $tempFile->temporaryUrl() }}" alt="" class="h-full w-full rounded-xl border-2 border-dashed border-amber-300 object-cover opacity-80">
                                    <span class="absolute inset-x-1 bottom-1 rounded-lg bg-amber-500 py-0.5 text-center text-[9px] font-bold text-white">{{ __('3e9e388a-125a-4412-bbf6-73002f9115dd') }}</span>
                                </li>
                            @endforeach

                            <li>
                                <label class="relative flex h-20 w-20 cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border-2 border-dashed border-paper-300 bg-paper-50 text-ink/40 transition focus-within:ring-2 focus-within:ring-rose-500 hover:border-rose-400 hover:text-rose-500">
                                    <i class="fa-solid fa-camera" aria-hidden="true"></i>
                                    <span class="text-[10px] font-bold">{{ __('567592d1-22e9-4e31-9748-5b7d55bf4ea7') }}</span>
                                    <input type="file" wire:model="newImages.{{ $index }}" class="sr-only" multiple accept="image/*">
                                    <span wire:loading.flex wire:target="newImages.{{ $index }}" class="absolute inset-0 items-center justify-center rounded-xl bg-white/85">
                                        <i class="fa-solid fa-circle-notch animate-spin text-rose-500" aria-hidden="true"></i>
                                    </span>
                                </label>
                            </li>
                        </ul>
                        @error("newImages.$index.*") <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    {{-- Mô tả --}}
                    <div>
                        <label for="rt-{{ $index }}-desc" class="mb-1.5 block text-sm font-semibold text-ink">{{ __('92c75a94-d772-4eb8-8e17-7e9f14569082') }}</label>
                        <textarea id="rt-{{ $index }}-desc" wire:model="roomTypes.{{ $index }}.description" rows="3"
                            class="ck-ruled w-full rounded-2xl border-paper-300 px-4 py-2 text-sm leading-7 text-ink placeholder:text-ink/30 focus:border-rose-400 focus:ring-4 focus:ring-rose-500/10"
                            placeholder="{{ __('160c8c7a-3240-430f-bf98-8c9c36f550b8') }}"></textarea>
                    </div>

                    {{-- Tiện ích phòng --}}
                    <div class="rounded-2xl bg-paper-50 p-4 ring-1 ring-paper-300">
                        <p class="mb-2 text-[10px] font-bold uppercase tracking-[0.18em] text-ink/40">{{ __('c0773661-3ee1-4ce2-a10e-c4aba35cfc02') }}</p>
                        <ul class="flex flex-wrap gap-1.5">
                            @forelse($room['amenities'] ?? [] as $amenity)
                                <li class="inline-flex items-center gap-1.5 rounded-full bg-white py-1 pl-2.5 pr-1 text-[11px] font-semibold text-ink/70 ring-1 ring-paper-300">
                                    <i class="{{ $amenity['icon'] }} text-[10px] text-rose-400" aria-hidden="true"></i> {{ $amenity['name'] }}
                                    <button type="button" wire:click="removeAmenityFromRoom({{ $index }}, '{{ $amenity['id'] }}')" aria-label="{{ __('8ccdb328-c743-46c7-bd4d-735ab9d86ce6') }} {{ $amenity['name'] }}"
                                        class="ck-focus flex h-5 w-5 items-center justify-center rounded-full text-ink/30 hover:bg-rose-50 hover:text-rose-600">
                                        <i class="fa-solid fa-xmark text-[9px]" aria-hidden="true"></i>
                                    </button>
                                </li>
                            @empty
                                <li class="text-xs text-ink/40">{{ __('24fb2125-8840-4f99-93b6-56fb6a2c8217') }}</li>
                            @endforelse
                        </ul>

                        @if($addingToRoom === $index)
                            <div class="mt-3 space-y-3 rounded-2xl bg-white p-3 ring-1 ring-rose-200">
                                <div class="flex gap-2">
                                    <label for="rt-{{ $index }}-new-amenity" class="sr-only">{{ __('48e7b671-357f-43dc-b401-efc3f8ce1d47') }}</label>
                                    <input id="rt-{{ $index }}-new-amenity" type="text" wire:model="newAmenityName" placeholder="{{ __('b2e73914-554a-49fe-b4a9-2988aef1ab60') }}"
                                        x-init="$el.focus()" x-on:keydown.enter.prevent="$wire.saveNewAmenityToRoom({{ $index }})" x-on:keydown.escape="$wire.set('addingToRoom', null)"
                                        class="min-w-0 flex-1 rounded-xl border-paper-300 bg-paper-50 px-3 py-2 text-sm focus:border-rose-400 focus:ring-4 focus:ring-rose-500/10">
                                    <button type="button" wire:click="saveNewAmenityToRoom({{ $index }})" class="ck-focus rounded-xl bg-rose-500 px-4 text-xs font-bold text-white hover:bg-rose-600">{{ __('6c8fe6b1-cac6-4786-b0ed-8500d7092238') }}</button>
                                    <button type="button" wire:click="$set('addingToRoom', null)" aria-label="{{ __('a98b59db-8532-4dd1-a488-e6b27a5e03a6') }}" class="ck-focus rounded-xl px-2 text-ink/40 hover:text-ink"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                                </div>
                                @error('newAmenityName') <p class="text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                                <div class="flex flex-wrap gap-1.5" role="radiogroup" aria-label="{{ __('a64f2802-05cb-43df-a930-86493c7c4184') }}">
                                    @foreach(config('amenities.room_amenities') as $class => $label)
                                        <button type="button" role="radio" aria-checked="{{ $newAmenityIcon === $class ? 'true' : 'false' }}" title="{{ __($label) }}" aria-label="{{ __($label) }}"
                                            wire:click="$set('newAmenityIcon', '{{ $class }}')"
                                            class="ck-focus flex h-9 w-9 items-center justify-center rounded-xl transition {{ $newAmenityIcon === $class ? 'bg-rose-500 text-white shadow' : 'bg-paper-50 text-ink/50 ring-1 ring-paper-300 hover:text-rose-500' }}">
                                            <i class="{{ $class }} text-xs" aria-hidden="true"></i>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <button type="button" wire:click="$set('addingToRoom', {{ $index }})" class="ck-focus mt-3 inline-flex items-center gap-1.5 rounded-full text-xs font-bold text-rose-600 hover:text-rose-700">
                                <i class="fa-solid fa-plus text-[10px]" aria-hidden="true"></i> {{ __('48e7b671-357f-43dc-b401-efc3f8ce1d47') }}
                            </button>
                        @endif
                    </div>

                    {{-- Giá theo thứ --}}
                    <fieldset class="rounded-2xl bg-paper-50 p-4 ring-1 ring-paper-300">
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <legend class="text-[10px] font-bold uppercase tracking-[0.18em] text-ink/40">{{ __('07d27112-8b3c-4f0b-93f8-2fb97c87ea0a') }}</legend>
                            <button type="button"
                                x-on:click="[0, 1, 2, 3, 4, 5, 6].forEach((d) => $wire.set('roomTypes.{{ $index }}.prices.' + d, $wire.roomTypes[{{ $index }}].base_price, false))"
                                class="ck-focus inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1 text-[11px] font-bold text-ink/60 ring-1 ring-paper-300 transition hover:text-rose-600">
                                <i class="fa-solid fa-wand-magic-sparkles text-[10px] text-rose-400" aria-hidden="true"></i> {{ __('05f3be44-9565-49a7-afa6-368f705f2832') }}
                            </button>
                        </div>
                        <div class="grid grid-cols-4 gap-2 sm:grid-cols-7">
                            @foreach(['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'] as $dayIndex => $dayName)
                                <div class="text-center">
                                    <label for="rt-{{ $index }}-price-{{ $dayIndex }}" class="text-[10px] font-bold {{ in_array($dayIndex, [0, 6]) ? 'text-rose-600' : 'text-ink/50' }}">{{ $dayName }}</label>
                                    <input id="rt-{{ $index }}-price-{{ $dayIndex }}" type="number" min="0" step="1000" inputmode="numeric"
                                        wire:model="roomTypes.{{ $index }}.prices.{{ $dayIndex }}"
                                        class="mt-1 w-full rounded-xl px-1 py-2 text-center text-xs tabular-nums text-ink focus:border-rose-400 focus:ring-4 focus:ring-rose-500/10 {{ in_array($dayIndex, [0, 6]) ? 'border-rose-200 bg-rose-50/60' : 'border-paper-300 bg-white' }}">
                                </div>
                            @endforeach
                        </div>
                    </fieldset>

                    @if($isNew)
                        <button type="button" wire:click="removeRoomType({{ $index }})"
                            class="ck-focus inline-flex items-center gap-1.5 rounded-full text-xs font-bold text-rose-500 hover:text-rose-700">
                            <i class="fa-regular fa-trash-can" aria-hidden="true"></i> {{ __('2484dde2-b86a-4ac3-975c-ff46ac4a1dc7') }}
                        </button>
                    @else
                        <p class="text-[11px] text-ink/40"><i class="fa-solid fa-circle-info mr-1" aria-hidden="true"></i>{{ __('ea5078e1-1895-4fc8-a83e-a3fa882394d7') }}</p>
                    @endif
                </div>
            </article>
        @endforeach
    </div>

    @if(!empty($roomTypes))
        <div class="mt-6 flex flex-col-reverse gap-3 border-t border-dashed border-paper-300 pt-5 sm:flex-row sm:items-center sm:justify-between">
            @if($errors->has('roomTypes.*') || $errors->has('newImages.*'))
                <p class="text-xs font-semibold text-rose-600" role="alert"><i class="fa-solid fa-circle-exclamation mr-1" aria-hidden="true"></i>{{ __('0fe6731b-8b10-4b1a-b449-7b75777dc720') }}</p>
            @else
                <p class="text-xs text-ink/40">{{ __('1ca09336-cb56-44d6-b644-1eb6627dfbcf') }}</p>
            @endif
            <button type="button" wire:click="save" wire:loading.attr="disabled" wire:target="save"
                class="ck-focus inline-flex items-center justify-center gap-2 rounded-2xl bg-rose-500 px-6 py-3 text-sm font-bold text-white shadow-lg shadow-rose-500/25 transition hover:bg-rose-600 disabled:opacity-60">
                <i wire:loading.remove wire:target="save" class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                <i wire:loading wire:target="save" class="fa-solid fa-circle-notch animate-spin" aria-hidden="true"></i>
                {{ __('d2ad6af9-6b9e-47bf-878b-2b44ea4fbfb7') }}
            </button>
        </div>
    @endif
</section>
