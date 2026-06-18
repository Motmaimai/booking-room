<?php

use Livewire\Component;
use App\Models\Hotel;
use App\Models\HotelImage;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

new class extends Component
{
    use WithFileUploads;

    public Hotel $hotel;

    /** @var \Illuminate\Http\UploadedFile[] */
    public $newImages = []; // Chứa các file tạm thời khi chọn từ máy tính

    public function mount(Hotel $hotel)
    {
        $this->hotel = $hotel;
    }

    public function uploadImages()
    {
        $this->validate([
            'newImages.*' => 'image|max:5120', // Tối đa 5MB mỗi ảnh
        ], [
            'newImages.*.image' => __('b1f1f339-1541-4801-ba49-95a3c77d8cd7'),
            'newImages.*.max' => __('b03c5d7e-fe31-4b04-a717-3528ebafc80c'),
        ]);

        foreach ($this->newImages as $image) {
            $path = $image->store('hotels', 'public');

            // Tự động đặt làm ảnh chính nếu đây là ảnh đầu tiên
            $isPrimary = $this->hotel->images()->count() === 0;

            $this->hotel->images()->create([
                'image' => $path,
                'is_primary' => $isPrimary,
                'sort_order' => $this->hotel->images()->count(),
            ]);
        }

        $this->newImages = []; // Xóa hàng đợi sau khi upload thành công
        $this->hotel->load('images'); // Làm mới danh sách ảnh
        $this->dispatch('notify', message: __('c08d627f-f592-4b65-af48-c38d10d8fae7'), type: 'success');
    }

    public function setPrimary($imageId)
    {
        DB::transaction(function () use ($imageId) {
            // Bỏ đánh dấu ảnh chính cũ
            $this->hotel->images()->update(['is_primary' => false]);
            // Thiết lập ảnh chính mới
            HotelImage::where('id', $imageId)->update(['is_primary' => true]);
        });

        $this->hotel->load('images');
    }

    public function deleteImage($imageId)
    {
        $image = HotelImage::find($imageId);
        if ($image) {
            Storage::disk('public')->delete($image->image);
            $image->delete();

            // Nếu xóa đúng ảnh chính, hãy chọn ảnh còn lại làm ảnh chính (nếu có)
            if ($image->is_primary && $this->hotel->images()->count() > 0) {
                $this->hotel->images()->first()->update(['is_primary' => true]);
            }
        }

        $this->hotel->load('images');
    }

    // Thêm hàm xóa ảnh khỏi hàng đợi preview nếu người dùng đổi ý
    public function removePreview($index)
    {
        array_splice($this->newImages, $index, 1);
    }

    public function with()
    {
        return [
            'images' => $this->hotel->images()->orderBy('sort_order')->get(),
        ];
    }
};
?>

<div class="bg-white p-8 rounded-2xl shadow-sm border border-gray-200">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-xl font-semibold text-gray-800">{{ __('1bcc1378-0659-4f69-bf0c-a85d7a0928ab') }}</h2>
        <p class="text-xs text-gray-400 font-medium uppercase tracking-widest">{{ __('88fd06a9-9af3-4610-ad9c-2cffcd596935') }}</p>
    </div>

    @if (session()->has('success'))
        <div class="mb-4 p-3 bg-green-100 text-green-700 rounded-lg text-sm flex items-center gap-2">
            <i class="fa-solid fa-circle-check"></i>
            {{ session('success') }}
        </div>
    @endif

    <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-4">
        <!-- Ô chọn file ảnh -->
        <label class="relative aspect-square border-2 border-dashed border-gray-300 rounded-2xl flex flex-col items-center justify-center cursor-pointer hover:border-rose-500 hover:bg-rose-50 transition-all group">
            <input type="file" wire:model="newImages" multiple class="hidden" accept="image/*">
            <div class="flex flex-col items-center group-hover:scale-110 transition-transform">
                <i class="fa-solid fa-cloud-arrow-up text-2xl text-gray-400 group-hover:text-rose-500 mb-2"></i>
                <span class="text-[10px] font-bold text-gray-500 uppercase tracking-tighter">{{ __('07305a32-c7ef-4cef-8859-39a9e11116b0') }}</span>
            </div>

            <div wire:loading wire:target="newImages" class="absolute inset-0 bg-white/80 rounded-2xl flex items-center justify-center">
                <i class="fa-solid fa-spinner fa-spin text-rose-500"></i>
            </div>
        </label>

        <!-- HIỂN THỊ ẢNH PREVIEW (ẢNH TẠM THỜI) -->
        @if ($newImages)
            @foreach($newImages as $index => $image)
                <div class="relative aspect-square rounded-2xl overflow-hidden border-2 border-dashed border-rose-300 group shadow-sm bg-gray-50">
                    <img src="{{ $image->temporaryUrl() }}" class="w-full h-full object-cover opacity-70 group-hover:opacity-100 transition-opacity">

                    <!-- Badge trạng thái Chờ Lưu -->
                    <div class="absolute top-2 left-2 bg-amber-500 text-white text-[9px] font-bold px-2 py-1 rounded-lg shadow-sm">
                        Chờ lưu...
                    </div>

                    <!-- Nút hủy chọn ảnh này -->
                    <div class="absolute inset-0 bg-black/20 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                        <button type="button" wire:click="removePreview({{ $index }})" class="bg-white text-rose-500 hover:bg-rose-500 hover:text-white p-2 rounded-full shadow-md transition-colors">
                            <i class="fa-solid fa-xmark text-sm px-0.5"></i>
                        </button>
                    </div>
                </div>
            @endforeach
        @endif

        <!-- DANH SÁCH ẢNH ĐÃ CÓ TRONG DATABASE -->
        @foreach($images as $img)
            <div class="relative aspect-square rounded-2xl overflow-hidden border border-gray-100 group shadow-sm bg-gray-50">
                <img src="{{ Storage::url($img->image) }}" class="w-full h-full object-cover">

                @if($img->is_primary)
                    <div class="absolute top-2 left-2 bg-rose-500 text-white text-[9px] font-bold px-2 py-1 rounded-lg shadow-sm">
                        {{ __('0fef6b7e-784c-4802-9d52-ebc25c1e88bd') }}
                    </div>
                @endif

                <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex flex-col items-center justify-center gap-2">
                    @if(!$img->is_primary)
                        <button wire:click="setPrimary('{{ $img->id }}')" class="bg-white text-gray-800 text-[10px] font-bold py-1 px-3 rounded-lg hover:bg-rose-500 hover:text-white transition-colors">
                            {{ __('764fc635-d49b-4fa3-863f-3f772ebc0925') }}
                        </button>
                    @endif
                    <button wire:click="deleteImage('{{ $img->id }}')"
                            wire:confirm="Bạn có chắc chắn muốn xóa ảnh này?"
                            class="bg-white/20 backdrop-blur-md text-white hover:bg-red-500 p-2 rounded-full transition-colors">
                        <i class="fa-solid fa-trash-can text-xs"></i>
                    </button>
                </div>
            </div>
        @endforeach
    </div>

    @if($newImages)
        <div class="mt-6 flex justify-end">
            <button wire:click="uploadImages" class="px-6 py-2 bg-rose-500 text-white text-sm font-bold rounded-xl hover:bg-rose-600 shadow-lg flex items-center gap-2">
                <i class="fa-solid fa-check"></i> {{ __('23025ade-c4a8-4dbd-99ae-d628f378dbf1') }} {{ count($newImages) }} {{ __('13f8ada4-632a-47c1-9854-cc81d34e8c36') }}
            </button>
        </div>
    @endif
</div>
