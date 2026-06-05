<?php

use Livewire\Component;
use Livewire\WithFileUploads;
use App\Models\Place;
use App\Models\PlaceImage;
use Illuminate\Support\Facades\Auth;
use Stevebauman\Location\Facades\Location;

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
                'image' => $path,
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

    public function with(): array
    {
        $userLocation = Location::get(request()->ip());
        $userProvinceKey = null;

        if ($userLocation && $userLocation->regionName) {
            $slugWithDash = \Str::slug($userLocation->regionName);
            $userProvinceKey = str_replace('-', '', $slugWithDash);
        }
        // 1. Lấy toàn bộ danh sách tỉnh thành từ config
        $allProvinces = config('locations.vne_provinces', []);

        // 2. Xác định tên hiển thị ban đầu dựa vào mã $city đang có (Phục vụ trang Edit bài viết)
        $initialName = $allProvinces[$userProvinceKey] ?? '';

        return [
            'allProvinces' => $allProvinces,
            'initialName' => $initialName
        ];
    }

};
?>

<div class="max-w-7xl mx-auto my-10 p-6 sm:p-10 bg-white border border-slate-100 shadow-xl rounded-[2rem]">
    {{-- Header --}}
    <div class="mb-8 text-center md:text-left md:flex md:items-center md:gap-4 border-b border-slate-100 pb-6">
        <div class="inline-flex items-center justify-center w-12 h-12 bg-rose-50 text-rose-500 rounded-xl mb-3 md:mb-0">
            <i class="fa-solid fa-map-location-dot text-xl"></i>
        </div>
        <div>
            <h2 class="text-2xl font-black text-slate-800 tracking-tight">Chia sẻ trải nghiệm ✨</h2>
            <p class="text-slate-400 mt-0.5 text-xs font-medium">Giới thiệu những địa điểm check-in "cực phẩm" của bạn</p>
        </div>
    </div>

    <form wire:submit="save" class="space-y-6">

        {{-- KHỐI 1 (UX MỚI): ĐẨY HÌNH ẢNH LÊN ĐẦU ĐỂ TẠO CẢM HỨNG --}}
        <div class="bg-slate-50/40 border border-slate-100 p-5 rounded-2xl space-y-3">
            <div class="flex justify-between items-end">
                <label class="text-[11px] font-black text-slate-400 uppercase tracking-wider ml-1">Hình ảnh thực tế ({{ count($images) }}/5)</label>
                <span class="text-[10px] text-slate-400 font-medium italic">* Ảnh đầu tiên sẽ là ảnh bìa</span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                {{-- Preview Area --}}
                @foreach($images as $index => $image)
                    @if(method_exists($image, 'temporaryUrl'))
                        <div class="relative aspect-[3/4] rounded-xl overflow-hidden shadow-sm group border border-slate-100">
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
                <div wire:loading wire:target="images" class="contents">
                    <div class="aspect-[3/4] flex flex-col items-center justify-center bg-white border border-slate-100 rounded-xl animate-pulse gap-2">
                        <div class="w-7 h-7 rounded-full bg-rose-50 flex items-center justify-center">
                            <i class="fa-solid fa-spinner animate-spin text-rose-500 text-[10px]"></i>
                        </div>
                        <span class="text-[9px] font-bold uppercase tracking-wider text-rose-400">Đang xử lý...</span>
                    </div>
                </div>

                {{-- Upload Button Box --}}
                @if(count($images) < 5)
                    <div wire:loading.remove wire:target="images" class="w-full h-full">
                        <label class="aspect-[3/4] w-full flex flex-col items-center justify-center border-2 border-dashed border-slate-200 rounded-xl cursor-pointer bg-white hover:bg-rose-50/10 hover:border-rose-300 hover:text-rose-500 transition-all group">
                            <div class="w-8 h-8 rounded-full bg-slate-50 group-hover:bg-rose-50 flex items-center justify-center mb-1.5 transition-colors">
                                <i class="fa-solid fa-plus text-sm text-slate-400 group-hover:text-rose-500"></i>
                            </div>
                            <span class="text-[10px] font-black text-slate-500 uppercase tracking-wider group-hover:text-rose-600">Thêm ảnh</span>
                            <input type="file" wire:model="images" multiple class="hidden" accept="image/*">
                        </label>
                    </div>
                @endif
            </div>
            @error('images.*') <span class="text-rose-500 text-[11px] font-bold ml-1 block">⚠️ {{ $message }}</span> @enderror
            @error('images') <span class="text-rose-500 text-[11px] font-bold ml-1 block">⚠️ {{ $message }}</span> @enderror
        </div>


        {{-- KHỐI 2: THÔNG TIN CHI TIẾT (ĐÃ RE-ARRANGE LẠI THEO HÀNG GRID) --}}
        <div class="space-y-5">

            {{-- HÀNG 1: TÊN ĐỊA ĐIỂM & DANH MỤC TAGS --}}
            <div class="grid grid-cols-1 md:grid-cols-12 gap-5">
                <!-- Tên địa điểm (Chiếm 7 cột) -->
                <div class="space-y-1.5 md:col-span-5">
                    <label class="text-[11px] font-black text-slate-400 uppercase tracking-wider ml-1">Tên địa điểm</label>
                    <input type="text" wire:model="title" placeholder="Nhập tên quán cafe, địa danh..."
                        class="w-full px-4 py-3 bg-slate-50/60 border border-slate-200/60 rounded-xl focus:outline-none focus:border-rose-400 focus:bg-white transition-all text-xs font-semibold text-slate-800 placeholder-slate-400">
                    @error('title') <span class="text-rose-500 text-[11px] font-bold block mt-1">⚠️ {{ $message }}</span> @enderror
                </div>

                <!-- Phân loại hạt Tag (Chiếm 5 cột) -->
                <div class="space-y-1.5 md:col-span-7">
                    <label class="text-[11px] font-black text-slate-400 uppercase tracking-wider ml-1">Phân loại</label>
                    <div class="flex flex-wrap gap-1.5 pt-0.5">
                        @foreach(config('categories.checkin_types') as $key => $item)
                            <button type="button"
                                wire:click="$set('category', '{{ $key }}')"
                                class="px-3 py-2 rounded-xl text-[11px] font-bold border transition-all transform active:scale-95 flex items-center gap-1
                                {{ $category === $key
                                    ? 'bg-rose-500 text-white border-rose-500 shadow-sm shadow-rose-500/20'
                                    : 'bg-slate-50/60 text-slate-600 border-slate-200/60 hover:bg-slate-100 hover:text-slate-900'
                                }}">
                                <span>{{ $item['icon'] }}</span>
                                <span>{{ $item['label'] }}</span>
                            </button>
                        @endforeach
                    </div>
                    @error('category') <span class="text-rose-500 text-[11px] font-bold block mt-1">⚠️ {{ $message }}</span> @enderror
                </div>
            </div>
            {{-- HÀNG 2: THÀNH PHỐ & ĐỊA CHỈ CHI TIẾT --}}
            <div class="grid grid-cols-1 md:grid-cols-12 gap-5">
                <!-- Thành phố / Tỉnh (Chiếm 5 cột) -->
                <div class="space-y-1.5 md:col-span-5"
                    x-data="{
                        open: false,
                        searchLabel: '{{ $initialName }}',

                        selectItem(key, name) {
                            this.searchLabel = name;
                            this.open = false;
                            $wire.set('city', key);
                            $wire.set('searchCity', name);
                        }
                    }"
                    @click.away="open = false">

                    <label class="text-[11px] font-black text-slate-400 uppercase tracking-wider ml-1">Thành phố / Tỉnh</label>

                    <div class="relative">
                        <input type="text"
                            wire:model.live.debounce.200ms="searchCity"
                            x-model="searchLabel"
                            @focus="open = true"
                            @input="open = true"
                            @keydown.escape="open = false"
                            placeholder="Tìm kiếm Đà Lạt, Hà Nội..."
                            class="w-full px-4 py-3 bg-slate-50/60 border border-slate-200/60 rounded-xl focus:outline-none focus:border-rose-400 focus:bg-white text-xs font-semibold text-slate-800 placeholder-slate-400 transition-all">

                        <div x-show="open" x-transition
                            class="absolute z-50 left-0 right-0 mt-1 max-h-48 overflow-y-auto bg-white border border-slate-100 rounded-xl shadow-xl p-1 custom-scrollbar"
                            style="display: none;">

                            @php
                                $keyword = $searchCity ?? '';
                                $filteredProvinces = empty($keyword) ? $allProvinces : array_filter($allProvinces, function($name) use ($keyword) {
                                    return str_contains(mb_strtolower($name), mb_strtolower($keyword));
                                });
                            @endphp

                            @forelse($filteredProvinces as $key => $name)
                                <button type="button"
                                        @mousedown="selectItem('{{ $key }}', '{{ $name }}')"
                                        class="w-full flex items-center gap-2 px-3 py-2 hover:bg-rose-50 hover:text-rose-600 rounded-lg transition-all text-left">
                                    <i class="fa-solid fa-location-dot text-slate-400 text-[10px]"></i>
                                    <span class="font-bold text-xs">{{ $name }}</span>
                                </button>
                            @empty
                                <div class="p-3 text-center text-xs text-slate-400 italic">
                                    🚀 Radar chưa tìm thấy tỉnh thành này
                                </div>
                            @endforelse
                        </div>
                    </div>
                    @error('city') <span class="text-rose-500 text-[11px] font-bold block mt-1">⚠️ {{ $message }}</span> @enderror
                </div>

                <!-- Địa chỉ chi tiết (Chiếm 7 cột) -->
                <div class="space-y-1.5 md:col-span-7">
                    <label class="text-[11px] font-black text-slate-400 uppercase tracking-wider ml-1">Địa chỉ chi tiết</label>
                    <input type="text" wire:model="address" placeholder="Số nhà, tên đường, phường/xã..."
                        class="w-full px-4 py-3 bg-slate-50/60 border border-slate-200/60 rounded-xl focus:outline-none focus:border-rose-400 focus:bg-white transition-all text-xs font-semibold text-slate-800 placeholder-slate-400">
                    @error('address') <span class="text-rose-500 text-[11px] font-bold block mt-1">⚠️ {{ $message }}</span> @enderror
                </div>
            </div>

            {{-- HÀNG 3: CẢM NHẬN & REVIEW --}}
            <div class="space-y-1.5">
                <label class="text-[11px] font-black text-slate-400 uppercase tracking-wider ml-1">Cảm nhận & Lưu ý</label>
                <textarea wire:model="description" rows="3" placeholder="Không gian ở đây thế nào? Giá cả và đồ uống có gì đặc biệt không?..."
                    class="w-full px-4 py-3 bg-slate-50/60 border border-slate-200/60 rounded-xl focus:outline-none focus:border-rose-400 focus:bg-white transition-all text-xs font-medium text-slate-800 placeholder-slate-400 resize-none leading-relaxed"></textarea>
                @error('description') <span class="text-rose-500 text-[11px] font-bold block mt-1">⚠️ {{ $message }}</span> @enderror
            </div>
        </div>

        {{-- Footer Action --}}
        <div class="pt-2 flex justify-end">
            <button type="submit" wire:loading.attr="disabled" wire:target="save"
                class="w-full sm:w-auto px-8 py-3.5 bg-rose-500 text-white rounded-xl font-bold text-xs uppercase tracking-wider hover:bg-rose-600 transition-all shadow-md shadow-rose-100 hover:shadow-rose-200 active:scale-[0.98] flex items-center justify-center gap-2">

                <span wire:loading.remove wire:target="save">Xuất bản bài viết 🚀</span>

                <span wire:loading wire:target="save" class="flex items-center gap-1.5">
                    <i class="fa-solid fa-spinner animate-spin"></i> Đang xử lý...
                </span>
            </button>
        </div>
    </form>
</div>
