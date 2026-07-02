<?php

use Livewire\Component;
use App\Models\Hotel;
use App\Models\RoomType;
use App\Models\Amenity;
use App\Models\RoomTypeImage;
use App\Models\RoomTypePrice;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public Hotel $hotel;
    public array $roomTypes = [];

    // Mảng tạm để chứa các file ảnh mới upload trước khi lưu
    public $newImages = [];

    // Thêm các property
    public $addingToRoom = null; // Lưu index của phòng đang thêm tiện ích
    public $newAmenityName = '';
    public $newAmenityIcon = 'fa-solid fa-star';

    public function mount(Hotel $hotel)
    {
        $this->hotel = $hotel;
        $this->loadRoomTypes();
    }

    public function loadRoomTypes()
    {
        // Load RoomTypes kèm theo quan hệ images
        $this->roomTypes = $this->hotel->roomTypes()
        ->with(['images', 'amenities', 'prices'])
        ->get()
        ->toArray();
        // Khởi tạo mảng upload trống cho từng room type
        foreach($this->roomTypes as $index => $room) {
            $this->newImages[$index] = [];
            // Tạo cấu trúc giá mặc định nếu chưa có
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
            // 1. Mảng quy tắc (Rules)
            [
                'roomTypes.*.name'       => 'required|string|max:255',
                'roomTypes.*.base_price' => 'required|numeric|min:0',
                'newImages.*.*'          => 'nullable|image|max:2048', // Max 2MB/ảnh
            ],
            // 2. Mảng thông báo lỗi (Custom Messages)
            [
                // Tên loại phòng
                'roomTypes.*.name.required'       => __('60516ce1-d62c-4768-a98c-5ef660b2b580'),
                'roomTypes.*.name.string'         => __('3b332949-cc32-449f-9c16-d23d17524a3e'),
                'roomTypes.*.name.max'            => __('9116a81a-1c33-4957-bec7-da5fb0b0f878'),

                // Giá cơ bản
                'roomTypes.*.base_price.required' => __('b03bd6d6-ddf1-4ce8-891c-b2ab6f00f1fe'),
                'roomTypes.*.base_price.numeric'  => __('6f70482c-3e51-4485-abb4-e457a66f89b7'),
                'roomTypes.*.base_price.min'      => __('1c124436-d567-4557-be19-47e94b4ecde6'),

                // Hình ảnh mới (Mảng lặp hai tầng)
                'newImages.*.*.image'             => __('c687a24b-1e52-4db4-9d7f-931d7b222738'),
                'newImages.*.*.max'               => __('ff1550af-01c2-4480-bca7-e6f3e39b6d43'),
            ]
        );

        foreach ($this->roomTypes as $index => $data) {
            // 1. Lưu/Cập nhật RoomType
            $roomType = isset($data['id'])
                ? RoomType::find($data['id'])
                : $this->hotel->roomTypes()->create($data);

            if (isset($data['id'])) {
                $roomType->update($data);

                if (isset($data['amenities'])) {
                    $amenityIds = collect($data['amenities'])->pluck('id')->toArray();
                    $roomType->amenities()->sync($amenityIds);
                } else {
                    $roomType->amenities()->sync([]); // Nếu bỏ chọn hết
                }
            }

            // 2. Xử lý upload ảnh mới nếu có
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

        $this->newImages = []; // Reset mảng upload
        $this->loadRoomTypes();
        $this->dispatch('notify', message: __('adc4477e-73c9-49aa-b193-b1411c68c6c2'), type: 'success');
    }

    public function setPrimaryImage($roomIndex, $imageId)
    {
        $roomTypeId = $this->roomTypes[$roomIndex]['id'];

        if (!$roomTypeId) return;

        DB::transaction(function () use ($roomTypeId, $imageId) {
            // 1. Bỏ chọn ảnh chính cũ của loại phòng này
            DB::table('room_type_images')
                ->where('room_type_id', $roomTypeId)
                ->update(['is_primary' => false]);

            // 2. Thiết lập ảnh chính mới
            DB::table('room_type_images')
                ->where('id', $imageId)
                ->update(['is_primary' => true]);
        });

        $this->loadRoomTypes();
        $this->dispatch('notify', message: __('f1bfb598-b647-4ae4-b66b-e87d6542ae3e'), type: 'success');
    }

    // Hàm lưu tiện ích mới vào DB và gán cho phòng
    public function saveNewAmenityToRoom($index)
    {
        $this->validate(['newAmenityName' => 'required']);

        // 1. Tạo mới tiện ích
        $amenity = Amenity::create([
            'name' => $this->newAmenityName,
            'icon' => $this->newAmenityIcon
        ]);

        // 2. Gán dưới dạng mảng (đúng cấu trúc mà Blade đang render)
        $this->roomTypes[$index]['amenities'][] = [
            'id'   => $amenity->id,
            'name' => $amenity->name,
            'icon' => $amenity->icon,
        ];

        // 3. Reset form
        $this->addingToRoom = null;
        $this->newAmenityName = '';
    }

    // Hàm xóa tiện ích khỏi phòng
    public function removeAmenityFromRoom($roomIndex, $amenityId)
    {
        // Lọc bỏ phần tử có id khớp với $amenityId
        $this->roomTypes[$roomIndex]['amenities'] = array_filter(
            $this->roomTypes[$roomIndex]['amenities'],
            fn($item) => $item['id'] !== $amenityId
        );

        // Đảm bảo lại index (để tránh lỗi khi render vòng lặp)
        $this->roomTypes[$roomIndex]['amenities'] = array_values($this->roomTypes[$roomIndex]['amenities']);
    }

};
?>

<div class="bg-white p-8 rounded-2xl shadow-sm border border-gray-200">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-xl font-semibold text-gray-800">{{ __('a68e2715-e856-473a-bb3d-ba7006c80442') }}</h2>
        <button type="button" wire:click="addRoomType" class="text-rose-600 font-semibold text-sm hover:text-rose-700 transition flex items-center gap-1">
            <i class="fa-solid fa-plus"></i> {{ __('67c4b7c6-2bea-421e-b2ea-d81a1b75520c') }}
        </button>
    </div>
    <div class="space-y-8">
        @foreach($roomTypes as $index => $room)
            <div class="border border-gray-200 rounded-xl p-6 bg-gray-50 relative transition-all" wire:key="room-type-{{ $index }}">

                <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                    <div class="md:col-span-2 space-y-4">
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-gray-500">{{ __('6f564cd1-bc94-4953-831d-fc996d213f61') }}</label>
                            <input type="text" wire:model="roomTypes.{{ $index }}.name" class="w-full border-gray-300 rounded-lg mt-1 text-sm">
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-gray-500">{{ __('d34f79e0-4587-4d26-87fa-150d2ebec81e') }}</label>
                                <input type="number" wire:model="roomTypes.{{ $index }}.quantity" class="w-full border-gray-300 rounded-lg mt-1 text-sm">
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-gray-500">{{ __('1ee30aa3-3d64-40a8-a216-7721f37e287b') }}</label>
                                <input type="number" wire:model="roomTypes.{{ $index }}.base_price" class="w-full border-gray-300 rounded-lg mt-1 text-sm font-bold text-rose-600">
                            </div>
                        </div>
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-[10px] font-bold uppercase text-gray-500 mb-2">{{ __('d021d672-8bba-4a03-bc74-a87af5407ea1') }}</label>

                        <div class="flex flex-wrap gap-2 mb-3">
                            @foreach($room['images'] as $imgIndex => $img)
                                <div class="relative w-20 h-20 group">
                                    <img src="{{ Storage::url($img['image']) }}"
                                        class="w-full h-full object-cover rounded-lg border shadow-sm {{ $img['is_primary'] ? 'border-2 border-rose-500' : '' }}">

                                    {{-- Badge hiển thị nếu là ảnh chính --}}
                                    @if($img['is_primary'])
                                        <div class="absolute -top-1 -left-1 bg-rose-500 text-white text-[8px] px-1 rounded shadow-sm font-bold z-10">
                                            {{ __('3f4c6144-8b5c-4d27-abce-b784dab80d01') }}
                                        </div>
                                    @else
                                        {{-- Nút để thiết lập làm ảnh chính khi hover --}}
                                        <button type="button"
                                                wire:click="setPrimaryImage({{ $index }}, '{{ $img['id'] }}')"
                                                class="absolute inset-0 bg-black/40 text-white text-[9px] font-bold flex items-center justify-center opacity-0 group-hover:opacity-100 transition rounded-lg">
                                            {{ __('07d8828e-6975-4db0-9737-1cf7d4df8bff') }}
                                        </button>
                                    @endif

                                    {{-- Nút xóa ảnh --}}
                                    <button type="button" wire:click="removeImage({{ $index }}, {{ $imgIndex }}, '{{ $img['id'] }}')"
                                            class="absolute -top-2 -right-2 bg-red-500 text-white rounded-full w-5 h-5 text-[10px] flex items-center justify-center opacity-0 group-hover:opacity-100 transition z-20">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </div>
                            @endforeach

                            @if(isset($newImages[$index]))
                                @foreach($newImages[$index] as $tempFile)
                                    <div class="relative w-20 h-20">
                                        <img src="{{ $tempFile->temporaryUrl() }}" class="w-full h-full object-cover rounded-lg border border-dashed border-rose-400 opacity-70">
                                        <div class="absolute inset-0 flex items-center justify-center">
                                            <i class="fa-solid fa-cloud-arrow-up text-rose-500"></i>
                                        </div>
                                    </div>
                                @endforeach
                            @endif

                            <label class="w-20 h-20 border-2 border-dashed border-gray-300 rounded-lg flex flex-col items-center justify-center cursor-pointer hover:border-rose-500 hover:bg-rose-50 transition">
                                <i class="fa-solid fa-camera text-gray-400"></i>
                                <span class="text-[8px] mt-1 uppercase font-bold text-gray-400">{{ __('567592d1-22e9-4e31-9748-5b7d55bf4ea7') }}</span>
                                <input type="file" wire:model="newImages.{{ $index }}" class="hidden" multiple accept="image/*">
                            </label>
                        </div>
                        @error("newImages.$index.*") <span class="text-red-500 text-[10px]">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-5 gap-4 mt-6 pt-4 border-t border-gray-200">
                    <div>
                        <label class="block text-[9px] font-bold text-gray-400 uppercase">{{ __('d2643409-8bb3-455c-8fd1-78bd3bbd8572') }}</label>
                        <input type="number" wire:model="roomTypes.{{ $index }}.max_adults" class="w-full border-gray-300 rounded-lg mt-1 text-xs">
                    </div>
                    <div>
                        <label class="block text-[9px] font-bold text-gray-400 uppercase">{{ __('00787c54-6960-45fd-b616-a970b7617f53') }}</label>
                        <input type="number" wire:model="roomTypes.{{ $index }}.max_children" class="w-full border-gray-300 rounded-lg mt-1 text-xs">
                    </div>
                    <div>
                        <label class="block text-[9px] font-bold text-gray-400 uppercase">{{ __('cdb4bf9c-cb36-494e-a24b-1a048c7299a9') }}</label>
                        <input type="number" wire:model="roomTypes.{{ $index }}.bedrooms" class="w-full border-gray-300 rounded-lg mt-1 text-xs">
                    </div>
                    <div>
                        <label class="block text-[9px] font-bold text-gray-400 uppercase">{{ __('e2f5066d-91b5-44c9-86e5-558e807fa2cd') }}</label>
                        <input type="number" wire:model="roomTypes.{{ $index }}.beds" class="w-full border-gray-300 rounded-lg mt-1 text-xs">
                    </div>
                    <div>
                        <label class="block text-[9px] font-bold text-gray-400 uppercase">{{ __('051ec4c9-0bef-4477-b6f9-d4117eff02a5') }}</label>
                        <input type="number" wire:model="roomTypes.{{ $index }}.room_size" class="w-full border-gray-300 rounded-lg mt-1 text-xs">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 mt-6 pt-4 border-t border-gray-200">
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-gray-500">
                            {{ __('92c75a94-d772-4eb8-8e17-7e9f14569082') }}
                        </label>
                        <textarea wire:model="roomTypes.{{ $index }}.description"
                                rows="3"
                                class="w-full border-gray-300 rounded-lg mt-1 text-sm"
                                placeholder="{{ __('160c8c7a-3240-430f-bf98-8c9c36f550b8') }}"></textarea>
                    </div>
                </div>

                <div class="mt-4 p-4 bg-gray-50 rounded-xl border border-gray-300">
                    <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-3 block">
                        {{ __('c0773661-3ee1-4ce2-a10e-c4aba35cfc02') }}
                    </label>

                    <div class="flex flex-wrap gap-2 mb-3">
                        @foreach($room['amenities'] ?? [] as $amenity)
                            <span class="px-2 py-1 bg-white border border-rose-200 text-rose-600 rounded-lg text-[10px] font-bold flex items-center gap-1">
                                <i class="{{ $amenity['icon'] }}"></i> {{ $amenity['name'] }}

                                <button type="button"
                                        wire:click="removeAmenityFromRoom({{ $index }}, '{{ $amenity['id'] }}')">
                                    <i class="fa-solid fa-times ml-1 hover:text-red-500"></i>
                                </button>
                            </span>
                        @endforeach
                    </div>

                    <button type="button"
                            wire:click="$set('addingToRoom', {{ $index }})"
                            class="text-[10px] font-bold text-rose-500 hover:text-rose-600 uppercase">
                        <i class="fa-solid fa-plus"></i> {{ __('48e7b671-357f-43dc-b401-efc3f8ce1d47') }}
                    </button>

                    @if($addingToRoom === $index)
                        <div class="mt-3 p-3 bg-white border border-rose-200 rounded-xl shadow-sm">
                            <div class="flex gap-2 mb-3">
                                <input type="text" wire:model="newAmenityName" placeholder="Tên tiện ích..."
                                    class="flex-1 text-xs border-gray-200 rounded-lg">
                                <button type="button" wire:click="saveNewAmenityToRoom({{ $index }})"
                                        class="bg-rose-500 text-white px-3 rounded-lg text-xs">{{ __('6c8fe6b1-cac6-4786-b0ed-8500d7092238') }}</button>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                @foreach(config('amenities.room_amenities') as $class => $label)
                                    <button type="button" wire:click="$set('newAmenityIcon', '{{ $class }}')"
                                            class="w-8 h-8 rounded-lg border {{ $newAmenityIcon === $class ? 'bg-rose-500 text-white' : 'bg-white' }}">
                                        <i class="{{ $class }}"></i>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <div class="mt-4 p-4 bg-gray-50 rounded-xl border border-gray-300">
                    <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-3 block">
                        {{ __('07d27112-8b3c-4f0b-93f8-2fb97c87ea0a') }}
                    </label>

                    <div class="grid grid-cols-7 gap-2">
                        @foreach(['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'] as $dayIndex => $dayName)
                            <div class="text-center">
                                <span class="text-[9px] font-bold text-gray-500">{{ $dayName }}</span>
                                <input type="number"
                                    wire:model="roomTypes.{{ $index }}.prices.{{ $dayIndex }}"
                                    class="w-full mt-1 text-center text-xs border-gray-300 rounded-lg p-2">
                            </div>
                        @endforeach
                    </div>
                </div>

                <button type="button" wire:click="removeRoomType({{ $index }})"
                        class="mt-4 text-[10px] font-bold text-red-400 hover:text-red-600 uppercase flex items-center gap-1">
                    <i class="fa-regular fa-trash-can"></i> {{ __('c35d6b76-41f2-4b98-bacb-3d2837db9ea9') }}
                </button>
            </div>
        @endforeach
    </div>

    <div class="mt-8 flex justify-end gap-4 border-t pt-6">
        <button type="button" wire:click="save" wire:loading.attr="disabled"
                class="bg-rose-500 text-white px-10 py-3 rounded-xl font-bold hover:bg-rose-600 transition shadow-lg flex items-center gap-2">
            <span wire:loading wire:target="save"><i class="fa-solid fa-spinner fa-spin"></i></span>
            {{ __('d2ad6af9-6b9e-47bf-878b-2b44ea4fbfb7') }}
        </button>
    </div>
</div>
