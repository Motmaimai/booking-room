<?php

use Livewire\Component;
use Livewire\WithFileUploads;
use App\Models\Place;
use App\Models\PlaceImage;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
    use WithFileUploads;

    // Form fields
    public $title = '';
    public $description = '';
    public $address = '';
    public $city = '';
    public $category = 'coffee';
    public $images = [];

    public function save()
    {
        $this->validate([
            'title' => 'required|min:5|max:255',
            'description' => 'required|min:20',
            'address' => 'required',
            'city' => 'required',
            'category' => 'required',
            'images.*' => 'image|max:5120',
            'images' => 'required|min:1|max:5',
        ]);

        $place = Place::create([
            'user_id' => Auth::id(),
            'title' => $this->title,
            'description' => $this->description,
            'address' => $this->address,
            'city' => $this->city,
            'category' => $this->category,
            'is_published' => true,
        ]);

        foreach ($this->images as $index => $image) {
            $path = $image->store('places', 'public');
            PlaceImage::create([
                'place_id' => $place->id,
                'image_path' => $path,
                'is_primary' => $index === 0,
            ]);
        }

        session()->flash('message', 'Chia sẻ địa điểm thành công! 🎉');
        return redirect()->to('/places');
    }

    public function removeImage($index)
    {
        array_splice($this->images, $index, 1);
    }
};
?>

<div class="max-w-3xl mx-auto my-10 p-8 bg-white border border-gray-100 shadow-2xl rounded-[2.5rem]">
    {{-- Header --}}
    <div class="mb-10 text-center">
        <div class="inline-flex items-center justify-center w-16 h-16 bg-rose-50 text-rose-500 rounded-2xl mb-4">
            <i class="fa-solid fa-map-location-dot text-2xl"></i>
        </div>
        <h2 class="text-3xl font-black text-gray-900 tracking-tight">Chia sẻ trải nghiệm ✨</h2>
        <p class="text-gray-500 mt-2 text-sm font-medium">Giới thiệu những địa điểm check-in "cực phẩm" của bạn</p>
    </div>

    <form wire:submit="save" class="space-y-8">

        {{-- Section: Media Upload --}}
        <div class="space-y-4">
            <div class="flex justify-between items-end">
                <label class="text-xs font-black text-gray-400 uppercase tracking-[0.2em] ml-1">Hình ảnh thực tế ({{ count($images) }}/5)</label>
                <span class="text-[10px] text-gray-400 font-medium italic">* Ảnh đầu tiên sẽ là ảnh bìa</span>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
                {{-- Preview Area --}}
                @foreach($images as $index => $image)
                    <div class="relative aspect-[3/4] rounded-2xl overflow-hidden shadow-sm group border border-gray-100">
                        <img src="{{ $image->temporaryUrl() }}" class="object-cover w-full h-full">
                        <div class="absolute inset-0 bg-black/20 opacity-0 group-hover:opacity-100 transition-opacity"></div>
                        <button type="button" wire:click="removeImage({{ $index }})"
                            class="absolute top-2 right-2 bg-white/90 backdrop-blur-md w-7 h-7 flex items-center justify-center rounded-full text-rose-500 opacity-0 group-hover:opacity-100 transition-all shadow-sm transform hover:scale-110">
                            <i class="fa-solid fa-trash-can text-[10px]"></i>
                        </button>
                    </div>
                @endforeach

                {{-- Upload Button Box --}}
                @if(count($images) < 5)
                    <label class="aspect-[3/4] flex flex-col items-center justify-center border-2 border-dashed border-gray-200 rounded-2xl cursor-pointer hover:bg-gray-50 hover:border-rose-300 hover:text-rose-500 transition-all group">
                        <div class="w-10 h-10 rounded-full bg-gray-50 group-hover:bg-rose-50 flex items-center justify-center mb-2 transition-colors">
                            <i class="fa-solid fa-plus text-lg text-gray-400 group-hover:text-rose-500"></i>
                        </div>
                        <span class="text-[10px] font-black uppercase tracking-wider">Thêm ảnh</span>
                        <input type="file" wire:model="images" multiple class="hidden">
                    </label>
                @endif
            </div>
            @error('images') <span class="text-rose-500 text-[11px] font-bold ml-1">{{ $message }}</span> @enderror
        </div>

        {{-- Section: Content Info --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-6">
            <div class="space-y-2 md:col-span-2">
                <label class="text-xs font-black text-gray-400 uppercase tracking-[0.2em] ml-1">Tên địa điểm</label>
                <input type="text" wire:model="title" placeholder="Nhập tên quán cafe, địa danh..."
                    class="w-full px-6 py-4 bg-gray-50 border-none rounded-2xl focus:ring-2 focus:ring-rose-500/20 focus:bg-white transition-all text-sm font-medium">
                @error('title') <span class="text-rose-500 text-[11px] font-bold">{{ $message }}</span> @enderror
            </div>

            <div class="space-y-2">
                <label class="text-xs font-black text-gray-400 uppercase tracking-[0.2em] ml-1">Phân loại</label>
                <div class="relative">
                    <select wire:model="category"
                            class="w-full px-6 py-4 bg-gray-50 border-none rounded-2xl focus:ring-2 focus:ring-rose-500/20 appearance-none text-sm font-medium transition-all">
                        <option value="">-- Chọn loại hình check-in --</option>

                        @foreach(config('categories.checkin_types') as $key => $item)
                            <option value="{{ $key }}">
                                {{ $item['icon'] }} {{ $item['label'] }}
                            </option>
                        @endforeach

                    </select>
                </div>
            </div>

            <div class="space-y-2">
                <label class="text-xs font-black text-gray-400 uppercase tracking-[0.2em] ml-1">Thành phố</label>

                <input type="text"
                    wire:model="city"
                    list="provinces-list"
                    placeholder="Đà Lạt, Hà Nội..."
                    class="w-full px-6 py-4 bg-gray-50 border-none rounded-2xl focus:ring-2 focus:ring-rose-500/20 text-sm font-medium">

                <datalist id="provinces-list">
                    @foreach(config('locations.vne_provinces') as $key => $name)
                        <option value="{{ $name }}">
                    @endforeach
                </datalist>
            </div>

            <div class="space-y-2 md:col-span-2">
                <label class="text-xs font-black text-gray-400 uppercase tracking-[0.2em] ml-1">Địa chỉ chi tiết</label>
                <input type="text" wire:model="address" placeholder="Số nhà, tên đường, phường/xã..."
                    class="w-full px-6 py-4 bg-gray-50 border-none rounded-2xl focus:ring-2 focus:ring-rose-500/20 text-sm font-medium">
                @error('address') <span class="text-rose-500 text-[11px] font-bold">{{ $message }}</span> @enderror
            </div>

            <div class="space-y-2 md:col-span-2">
                <label class="text-xs font-black text-gray-400 uppercase tracking-[0.2em] ml-1">Cảm nhận & Lưu ý</label>
                <textarea wire:model="description" rows="4" placeholder="Không gian ở đây thế nào? Giá cả và đồ uống có gì đặc biệt không?..."
                    class="w-full px-6 py-5 bg-gray-50 border-none rounded-2xl focus:ring-2 focus:ring-rose-500/20 focus:bg-white transition-all text-sm font-medium resize-none leading-relaxed"></textarea>
                @error('description') <span class="text-rose-500 text-[11px] font-bold">{{ $message }}</span> @enderror
            </div>
        </div>

        {{-- Footer Action --}}
        <div class="pt-4">
            <button type="submit" wire:loading.attr="disabled"
                class="w-full py-5 bg-rose-500 text-white rounded-2xl font-black text-sm uppercase tracking-[0.2em] hover:bg-rose-600 transition-all shadow-lg shadow-rose-200 hover:shadow-rose-300 active:scale-[0.98] flex items-center justify-center gap-3">
                <span wire:loading.remove>Xuất bản bài viết</span>
                <span wire:loading class="flex items-center gap-2">
                    <i class="fa-solid fa-spinner animate-spin"></i> Đang tải ảnh...
                </span>
            </button>
        </div>
    </form>
</div>
