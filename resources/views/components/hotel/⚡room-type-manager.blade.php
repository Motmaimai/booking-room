<?php

use Livewire\Component;
use App\Models\Hotel;
use App\Models\RoomType;
use App\Models\RoomTypeImage;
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

    public function mount(Hotel $hotel)
    {
        $this->hotel = $hotel;
        $this->loadRoomTypes();
    }

    public function loadRoomTypes()
    {
        // Load RoomTypes kèm theo quan hệ images
        $this->roomTypes = $this->hotel->roomTypes()->with('images')->get()->toArray();
        // Khởi tạo mảng upload trống cho từng room type
        foreach($this->roomTypes as $index => $room) {
            $this->newImages[$index] = [];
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
        $this->validate([
            'roomTypes.*.name' => 'required|string|max:255',
            'roomTypes.*.base_price' => 'required|numeric|min:0',
            'newImages.*.*' => 'nullable|image|max:2048', // Max 2MB/ảnh
        ]);

        foreach ($this->roomTypes as $index => $data) {
            // 1. Lưu/Cập nhật RoomType
            $roomType = isset($data['id'])
                ? RoomType::find($data['id'])
                : $this->hotel->roomTypes()->create($data);

            if (isset($data['id'])) {
                $roomType->update($data);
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
        }

        $this->newImages = []; // Reset mảng upload
        $this->loadRoomTypes();
        session()->flash('success', 'Đã cập nhật thông tin và hình ảnh thành công!');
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
        session()->flash('success', 'Đã cập nhật ảnh chính cho loại phòng!');
    }
};
?>

<div class="bg-white p-8 rounded-2xl shadow-sm border border-gray-200">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-xl font-semibold text-gray-800">2. Cấu hình các loại phòng & Ảnh</h2>
        <button type="button" wire:click="addRoomType" class="text-rose-600 font-semibold text-sm hover:text-rose-700 transition flex items-center gap-1">
            <i class="fa-solid fa-plus"></i> Thêm loại phòng mới
        </button>
    </div>

    @if (session()->has('success'))
        <div class="mb-4 p-3 bg-green-100 text-green-700 rounded-lg text-sm">
            {{ session('success') }}
        </div>
    @endif

    <div class="space-y-8">
        @foreach($roomTypes as $index => $room)
            <div class="border border-gray-200 rounded-xl p-6 bg-gray-50 relative transition-all" wire:key="room-type-{{ $index }}">

                <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                    <div class="md:col-span-2 space-y-4">
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-gray-500">Tên loại phòng</label>
                            <input type="text" wire:model="roomTypes.{{ $index }}.name" class="w-full border-gray-300 rounded-lg mt-1 text-sm">
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-gray-500">Số lượng</label>
                                <input type="number" wire:model="roomTypes.{{ $index }}.quantity" class="w-full border-gray-300 rounded-lg mt-1 text-sm">
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-gray-500">Giá (đêm)</label>
                                <input type="number" wire:model="roomTypes.{{ $index }}.base_price" class="w-full border-gray-300 rounded-lg mt-1 text-sm font-bold text-rose-600">
                            </div>
                        </div>
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-[10px] font-bold uppercase text-gray-500 mb-2">Hình ảnh loại phòng</label>

                        <div class="flex flex-wrap gap-2 mb-3">
                            @foreach($room['images'] as $imgIndex => $img)
                                <div class="relative w-20 h-20 group">
                                    <img src="{{ Storage::url($img['image']) }}"
                                        class="w-full h-full object-cover rounded-lg border shadow-sm {{ $img['is_primary'] ? 'border-2 border-rose-500' : '' }}">

                                    {{-- Badge hiển thị nếu là ảnh chính --}}
                                    @if($img['is_primary'])
                                        <div class="absolute -top-1 -left-1 bg-rose-500 text-white text-[8px] px-1 rounded shadow-sm font-bold z-10">
                                            CHÍNH
                                        </div>
                                    @else
                                        {{-- Nút để thiết lập làm ảnh chính khi hover --}}
                                        <button type="button"
                                                wire:click="setPrimaryImage({{ $index }}, '{{ $img['id'] }}')"
                                                class="absolute inset-0 bg-black/40 text-white text-[9px] font-bold flex items-center justify-center opacity-0 group-hover:opacity-100 transition rounded-lg">
                                            LÀM ẢNH CHÍNH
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
                                <span class="text-[8px] mt-1 uppercase font-bold text-gray-400">Thêm ảnh</span>
                                <input type="file" wire:model="newImages.{{ $index }}" class="hidden" multiple accept="image/*">
                            </label>
                        </div>
                        @error("newImages.$index.*") <span class="text-red-500 text-[10px]">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-5 gap-4 mt-6 pt-4 border-t border-gray-200">
                    <div>
                        <label class="block text-[9px] font-bold text-gray-400 uppercase">Người lớn</label>
                        <input type="number" wire:model="roomTypes.{{ $index }}.max_adults" class="w-full border-gray-300 rounded-lg mt-1 text-xs">
                    </div>
                    <div>
                        <label class="block text-[9px] font-bold text-gray-400 uppercase">Trẻ em</label>
                        <input type="number" wire:model="roomTypes.{{ $index }}.max_children" class="w-full border-gray-300 rounded-lg mt-1 text-xs">
                    </div>
                    <div>
                        <label class="block text-[9px] font-bold text-gray-400 uppercase">P. Ngủ</label>
                        <input type="number" wire:model="roomTypes.{{ $index }}.bedrooms" class="w-full border-gray-300 rounded-lg mt-1 text-xs">
                    </div>
                    <div>
                        <label class="block text-[9px] font-bold text-gray-400 uppercase">Giường</label>
                        <input type="number" wire:model="roomTypes.{{ $index }}.beds" class="w-full border-gray-300 rounded-lg mt-1 text-xs">
                    </div>
                    <div>
                        <label class="block text-[9px] font-bold text-gray-400 uppercase">M²</label>
                        <input type="number" wire:model="roomTypes.{{ $index }}.room_size" class="w-full border-gray-300 rounded-lg mt-1 text-xs">
                    </div>
                </div>

                <button type="button" wire:click="removeRoomType({{ $index }})"
                        class="mt-4 text-[10px] font-bold text-red-400 hover:text-red-600 uppercase flex items-center gap-1">
                    <i class="fa-regular fa-trash-can"></i> Xóa loại phòng này
                </button>
            </div>
        @endforeach
    </div>

    <div class="mt-8 flex justify-end gap-4 border-t pt-6">
        <button type="button" wire:click="save" wire:loading.attr="disabled"
                class="bg-rose-500 text-white px-10 py-3 rounded-xl font-bold hover:bg-rose-600 transition shadow-lg flex items-center gap-2">
            <span wire:loading wire:target="save"><i class="fa-solid fa-spinner fa-spin"></i></span>
            Lưu tất cả thay đổi
        </button>
    </div>
</div>
