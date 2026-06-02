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

    public $searchCity = '';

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
                    {{-- Bọc thêm thẻ check để tránh lỗi hiển thị khi đối tượng Temporary Upload chưa sẵn sàng --}}
                    @if(method_exists($image, 'temporaryUrl'))
                        <div class="relative aspect-[3/4] rounded-2xl overflow-hidden shadow-sm group border border-gray-100">
                            <img src="{{ $image->temporaryUrl() }}" class="object-cover w-full h-full">
                            <div class="absolute inset-0 bg-black/20 opacity-0 group-hover:opacity-100 transition-opacity"></div>
                            <button type="button" wire:click="removeImage({{ $index }})"
                                class="absolute top-2 right-2 bg-white/90 backdrop-blur-md w-7 h-7 flex items-center justify-center rounded-full text-rose-500 opacity-0 group-hover:opacity-100 transition-all shadow-sm transform hover:scale-110">
                                <i class="fa-solid fa-trash-can text-[10px]"></i>
                            </button>
                        </div>
                    @endif
                @endforeach

                {{-- Loading Skeleton Area --}}
                {{-- Hiệu ứng nhấp nháy (animate-pulse) chạy chuẩn theo tỉ lệ aspect-[3/4] khi đang upload --}}
                <div wire:loading wire:target="images" class="contents">
                    {{-- Tạo vòng lặp giả lập dựa trên số lượng ảnh còn lại có thể upload để giao diện không bị vỡ --}}
                    <div class="aspect-[3/4] flex flex-col items-center justify-center bg-gray-50 border border-gray-100 rounded-2xl animate-pulse gap-2">
                        <div class="w-8 h-8 rounded-full bg-rose-100 flex items-center justify-center">
                            <i class="fa-solid fa-spinner animate-spin text-rose-500 text-xs"></i>
                        </div>
                        <span class="text-[9px] font-bold uppercase tracking-wider text-rose-400">Đang xử lý...</span>
                    </div>
                </div>

                {{-- Upload Button Box --}}
                @if(count($images) < 5)
                    <div wire:loading.remove wire:target="images" class="w-full h-full">
                        <label class="aspect-[3/4] w-full flex flex-col items-center justify-center border-2 border-dashed border-gray-200 rounded-2xl cursor-pointer hover:bg-gray-50 hover:border-rose-300 hover:text-rose-500 transition-all group">
                            <div class="w-10 h-10 rounded-full bg-gray-50 group-hover:bg-rose-50 flex items-center justify-center mb-2 transition-colors">
                                <i class="fa-solid fa-plus text-lg text-gray-400 group-hover:text-rose-500"></i>
                            </div>
                            <span class="text-[10px] font-black uppercase tracking-wider">Thêm ảnh</span>
                            <input type="file" wire:model="images" multiple class="hidden" accept="image/*">
                        </label>
                    </div>
                @endif
            </div>
            @error('images.*') <span class="text-rose-500 text-[11px] font-bold ml-1 block">{{ $message }}</span> @enderror
            @error('images') <span class="text-rose-500 text-[11px] font-bold ml-1 block">{{ $message }}</span> @enderror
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

            @php
                // 1. Lấy toàn bộ danh sách tỉnh thành từ config [source: 10]
                $allProvinces = config('locations.vne_provinces', []);

                // 2. Xác định tên hiển thị ban đầu dựa trên mã $city hiện tại (Dành cho chế độ Edit nếu có) [source: 10]
                $initialName = $allProvinces[$city] ?? '';
            @endphp

            <div class="space-y-2"
                x-data="{
                    open: false,
                    searchLabel: '{{ $initialName }}', // Quản lý chuỗi text hiển thị trên Input [source: 10]

                    selectItem(key, name) {
                        this.searchLabel = name; // Điền tên tỉnh tiếng Việt vào ô Input [source: 10]
                        this.open = false;       // Đóng dropdown [source: 10]
                        $wire.set('city', key);  // Đẩy mã Key (Ví dụ: 'HN', 'DL') về thuộc tính $city để lưu DB [source: 10]
                        $wire.set('searchCity', name); // Cập nhật từ khóa tìm kiếm trong Livewire bằng chính tên vừa chọn [source: 10]
                    }
                }"
                @click.away="open = false">

                <!-- Label chuẩn style Cyberpunk / High-Contrast -->
                <label class="text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] ml-1">Thành phố / Tỉnh</label>

                <div class="relative">
                    <!-- Input Kính Mờ Đồng Bộ Hệ Thống -->
                    <input type="text"
                        wire:model.live.debounce.200ms="searchCity" {{-- Lắng nghe biến searchCity giống file mẫu --}}
                        x-model="searchLabel" {{-- Đồng bộ text hiển thị thông qua AlpineJS --}}
                        @focus="open = true"
                        @input="open = true"
                        @keydown.escape="open = false"
                        placeholder="Tìm kiếm Đà Lạt, Hà Nội..."
                        class="w-full px-6 py-4 bg-gray-50 backdrop-blur-2xl border border-white/10 rounded-2xl focus:ring-2 focus:ring-rose-500/30 text-sm font-bold placeholder-slate-500 outline-none transition-all">

                    <!-- Dropdown Menu Kính Mờ Sành Điệu -->
                    <div x-show="open"
                        x-transition
                        class="absolute z-50 left-0 right-0 mt-2 max-h-60 overflow-y-auto bg-gray-50 backdrop-blur-2xl border border-white/10 rounded-2xl shadow-2xl p-2 custom-scrollbar"
                        style="display: none;">

                        @php
                            // Thực hiện lọc mảng dựa trên biến tạm $searchCity đồng bộ với Component [source: 10]
                            $keyword = $searchCity ?? '';

                            $filteredProvinces = empty($keyword) ? $allProvinces : array_filter($allProvinces, function($name) use ($keyword) {
                                return str_contains(mb_strtolower($name), mb_strtolower($keyword));
                            });
                        @endphp

                        @forelse($filteredProvinces as $key => $name)
                            {{-- Dùng sự kiện @mousedown thay vì @click để tránh lỗi bị focus-out làm mất dropdown trước khi kịp nhận dữ liệu --}}
                            <button type="button"
                                    @mousedown="selectItem('{{ $key }}', '{{ $name }}')"
                                    class="w-full flex items-center gap-3 px-4 py-3 hover:bg-rose-500/20 hover:text-white rounded-xl transition-all group text-left">
                                <i class="fa-solid fa-location-dot text-slate-500 group-hover:text-rose-400 transition-colors"></i>
                                <span class="font-bold text-sm">{{ $name }}</span>
                            </button>
                        @empty
                            <div class="p-4 text-center text-sm text-slate-500 italic">
                                🚀 Radar chưa tìm thấy tỉnh thành này
                            </div>
                        @endforelse
                    </div>
                </div>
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
            <button type="submit" wire:loading.attr="disabled" wire:target="save"
                class="w-full py-5 bg-rose-500 text-white rounded-2xl font-black text-sm uppercase tracking-[0.2em] hover:bg-rose-600 transition-all shadow-lg shadow-rose-200 hover:shadow-rose-300 active:scale-[0.98] flex items-center justify-center gap-3">

                <span wire:loading.remove wire:target="save">Xuất bản bài viết</span>

                <span wire:loading wire:target="save" class="flex items-center gap-2">
                    <i class="fa-solid fa-spinner animate-spin"></i> Đang xử lý...
                </span>
            </button>
        </div>
    </form>
</div>
