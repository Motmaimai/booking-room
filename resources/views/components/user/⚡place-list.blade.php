<?php

use Livewire\Component;
use App\Models\Place;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;
use Livewire\WithFileUploads;
use App\Models\PlaceImage;

new class extends Component {
    use WithPagination, WithFileUploads;

    public $editingPlaceId = null;
    public $title = '';
    public $city = '';
    public $address = '';
    public $description = '';
    public $is_published = false;
    public $showModal = false;
    public $category = 'coffee';

    public $searchCity = '';

    public $confirmingPlaceDeletion = false;
    public $placeIdBeingDeleted = null;

    public $newImages = [];
    public $existingImages = [];

    public function with(): array
    {
        return [
            'places' => Place::where('user_id', Auth::id())
                ->with('primaryImage')
                ->latest()
                ->paginate(6),
        ];
    }

    public function setPrimary($imageId)
    {
        // Reset toàn bộ ảnh của Place này về false
        PlaceImage::where('place_id', $this->editingPlaceId)->update(['is_primary' => false]);

        // Set ảnh được chọn làm primary
        PlaceImage::where('id', $imageId)->update(['is_primary' => true]);

        // Refresh lại danh sách để UI cập nhật
        $this->existingImages = PlaceImage::where('place_id', $this->editingPlaceId)->get()->toArray();
    }

    public function editPlace($id)
    {
        $place = Place::with('images')->where('user_id', Auth::id())->findOrFail($id);

        $this->editingPlaceId = $id;
        $this->title = $place->title;
        $this->city = $place->city;
        $this->address = $place->address;
        $this->category = $place->category;
        $this->description = $place->description;
        $this->is_published = (bool)$place->is_published;
        $this->existingImages = $place->images->toArray();

        $this->showModal = true;
    }

    public function deleteImage($imageId)
    {
        $image = PlaceImage::find($imageId);
        if ($image) {
            // Nhớ xóa file vật lý trong storage nữa nhé Nhất
            Storage::disk('public')->delete($image->image);
            $image->delete();
            // Refresh lại danh sách ảnh hiện tại
            $this->existingImages = PlaceImage::where('place_id', $this->editingPlaceId)->get()->toArray();
        }
    }

    public function updatePlace()
    {
        $this->validate(
            // 1. Mảng quy tắc (Rules)
            [
                'title'       => 'required|min:5',
                'city'        => 'required',
                'address'     => 'required',
                'newImages.*' => 'image|max:2048',
            ],
            // 2. Mảng thông báo lỗi (Custom Messages)
            [
                // Tiêu đề
                'title.required'    => 'Vui lòng nhập tiêu đề.',
                'title.min'         => 'Tiêu đề phải có ít nhất 5 ký tự.',

                // Thành phố và Địa chỉ
                'city.required'     => 'Vui lòng chọn hoặc nhập thành phố.',
                'address.required'  => 'Vui lòng nhập địa chỉ chi tiết.',

                // Hình ảnh mới (Kiểm tra từng file trong mảng)
                'newImages.*.image' => 'Tệp tải lên phải là định dạng hình ảnh.',
                'newImages.*.max'   => 'Mỗi ảnh tải lên không được vượt quá dung lượng 2MB.',
            ]
        );

        $place = Place::where('user_id', Auth::id())->findOrFail($this->editingPlaceId);

        $place->update([
            'title' => $this->title,
            'city' => $this->city,
            'address' => $this->address,
            'category' => $this->category,
            'is_published' => $this->is_published,
            'description' => $this->description,
        ]);

        $currentCount = count($this->existingImages);
        $availableSlots = 5 - $currentCount;

        if ($this->newImages) {
            $currentCount = count($this->existingImages);
            $availableSlots = 5 - $currentCount;

            foreach (array_slice($this->newImages, 0, $availableSlots) as $image) {
                $path = $image->store('places', 'public');

                // Nếu chưa có ảnh nào thì cái đầu tiên up lên làm primary luôn
                $isFirst = ($place->images()->count() === 0);

                $place->images()->create([
                    'image' => $path,
                    'is_primary' => $isFirst
                ]);
            }
        }

        $this->showModal = false;
        $this->reset(['editingPlaceId', 'title', 'city', 'address', 'is_published', 'newImages', 'existingImages']);

        session()->flash('message', 'Cập nhật thành công! 🎉');
    }

    public function deletePlace()
    {
        Place::where('user_id', Auth::id())->findOrFail($this->placeIdBeingDeleted)->delete();

        $this->confirmingPlaceDeletion = false;
        $this->placeIdBeingDeleted = null;

        session()->flash('message', 'Đã xóa địa điểm thành công! 🗑️');
    }

    public function closeModal()
    {
        $this->showModal = false;
        $this->confirmingPlaceDeletion = false;
        $this->reset(['newImages', 'existingImages']);
        $this->resetValidation();
    }

    public function confirmDelete($id)
    {
        $this->placeIdBeingDeleted = $id;
        $this->confirmingPlaceDeletion = true;
    }
}; ?>

<div class="min-h-screen bg-[#f8fafc] p-4 md:p-8">
    <div class="max-w-6xl mx-auto">
        {{-- Header Section --}}
        <div class="flex flex-col md:flex-row justify-between items-center mb-10 gap-4">
            <div>
                <h2 class="text-3xl font-black tracking-tight text-gray-900 uppercase">
                    Địa điểm của tôi
                </h2>
                <p class="text-gray-500 text-sm font-bold mt-1">Quản lý danh sách check-in của bạn</p>
            </div>
        </div>

        @if (session()->has('message'))
            <div class="mb-8 p-4 bg-rose-50 border border-rose-100 text-[#fb7185] rounded-2xl font-bold">
                {{ session('message') }}
            </div>
        @endif

        {{-- Bento Grid List --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-2 gap-8">
            @forelse($places as $place)
                <div class="group bg-white border border-gray-100 rounded-[2rem] overflow-hidden shadow-sm hover:shadow-xl hover:border-rose-200 transition-all duration-300">
                    {{-- Image Preview --}}
                    <div class="relative h-52 overflow-hidden bg-gray-100">
                        @if($place->primaryImage)
                            <img src="{{ asset('storage/' . $place->primaryImage->image) }}"
                                 class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-105">
                        @else
                            <div class="w-full h-full flex items-center justify-center text-gray-300">
                                <i class="fa-solid fa-image text-4xl"></i>
                            </div>
                        @endif

                        <div class="absolute top-4 right-4">
                            <span class="px-3 py-1 text-[10px] font-black uppercase tracking-tighter rounded-full {{ $place->is_published ? 'bg-[#fb7185] text-white' : 'bg-gray-400 text-white' }}">
                                {{ $place->is_published ? 'Public' : 'Draft' }}
                            </span>
                        </div>
                    </div>

                    {{-- Content --}}
                    <div class="p-6">
                        <h3 class="text-xl font-black text-gray-900 truncate mb-1">
                            {{ $place->title }}
                        </h3>
                        <div class="flex items-center text-gray-500 text-xs font-bold mb-6 uppercase tracking-wider">
                            <i class="fa-solid fa-location-dot mr-2 text-[#fb7185]"></i>
                            {{ config('locations.vne_provinces.' . $place->city, $place->city) }}
                        </div>

                        <div class="flex items-center justify-between pt-4 border-t border-gray-50">
                            <button wire:click="editPlace('{{ $place->id }}')"
                                    class="text-xs font-black uppercase tracking-[0.2em] text-[#fb7185] hover:text-rose-700 transition-colors">
                                Chỉnh sửa
                            </button>
                            <button wire:click="confirmDelete('{{ $place->id }}')"
                                    class="w-10 h-10 flex items-center justify-center rounded-xl bg-rose-50 text-rose-500 hover:bg-[#fb7185] hover:text-white transition-all">
                                <i class="fa-solid fa-trash-can text-sm"></i>
                            </button>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full py-20 text-center bg-white border-2 border-dashed border-gray-100 rounded-[2.5rem]">
                    <i class="fa-solid fa-map-pin text-4xl text-gray-200 mb-4"></i>
                    <p class="text-gray-400 font-bold text-lg text-uppercase tracking-widest">Chưa có bài viết nào</p>
                </div>
            @endforelse
        </div>

        <div class="mt-12">
            {{ $places->links() }}
        </div>

        {{-- ========================================== --}}
        {{-- MODAL XÁC NHẬN XÓA (DESIGN MỚI) --}}
        {{-- ========================================== --}}
        @if($confirmingPlaceDeletion)
            <div class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-gray-900/60 backdrop-blur-sm animate-fade-in">
                <div class="bg-white rounded-[2.5rem] shadow-2xl w-full max-w-sm overflow-hidden border border-gray-100 transform transition-all scale-100">
                    <div class="p-8 text-center">
                        {{-- Icon Warning --}}
                        <div class="w-20 h-20 bg-rose-50 text-[#fb7185] rounded-3xl flex items-center justify-center mx-auto mb-6">
                            <i class="fa-solid fa-circle-exclamation text-3xl"></i>
                        </div>

                        <h3 class="text-2xl font-black text-gray-900 uppercase tracking-tight mb-2">Xác nhận xóa?</h3>
                        <p class="text-gray-500 text-sm font-medium leading-relaxed">
                            Hành động này không thể hoàn tác. Nhất chắc chắn muốn gỡ bỏ địa điểm này chứ?
                        </p>
                    </div>

                    <div class="p-6 bg-gray-50/50 flex gap-3">
                        <button wire:click="closeModal" class="flex-1 py-4 text-xs font-black uppercase tracking-widest text-gray-400 hover:text-gray-600 transition-all">
                            Suy nghĩ lại
                        </button>
                        <button wire:click="deletePlace" class="flex-1 py-4 text-xs font-black uppercase tracking-widest text-white bg-[#fb7185] rounded-2xl shadow-lg shadow-rose-200 hover:bg-rose-600 transition-all">
                            Xóa luôn bro
                        </button>
                    </div>
                </div>
            </div>
        @endif

        {{-- MODAL CHỈNH SỬA (STYLE WHITE) --}}
        @if($showModal)
            <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/60 backdrop-blur-sm">
                <div class="bg-white rounded-[2.5rem] shadow-2xl w-full max-w-7xl overflow-hidden relative border border-gray-100">

                    <div class="p-8 border-b border-gray-50 flex justify-between items-center bg-gray-50/50">
                        <h3 class="text-2xl font-black text-gray-900 tracking-tight uppercase">Cập nhật thông tin</h3>
                        <button wire:click="closeModal" class="text-gray-400 hover:text-gray-900 transition-colors text-3xl font-light">&times;</button>
                    </div>

                    <form wire:submit.prevent="updatePlace" class="p-8 space-y-6 grid grid-cols-1 lg:grid-cols-12 gap-8">
                        <div class="lg:col-span-8 space-y-6">
                            <div class="space-y-4">
                                <label class="text-[11px] font-black text-gray-400 uppercase tracking-[0.2em] ml-1">
                                    Album hình ảnh (Tối đa 5 ảnh)
                                </label>

                                <div class="grid grid-cols-5 gap-3">
                                    {{-- Danh sách ảnh đã có --}}
                                    @foreach($existingImages as $img)
                                        <div class="relative aspect-square rounded-xl overflow-hidden group border-2 transition-all {{ $img['is_primary'] ? 'border-[#fb7185] shadow-md' : 'border-transparent' }}">

                                            <img src="{{ asset('storage/' . $img['image']) }}"
                                                wire:click="setPrimary('{{ $img['id'] }}')"
                                                class="w-full h-full object-cover cursor-pointer hover:opacity-80 transition-opacity">

                                            {{-- Label Ảnh chính --}}
                                            @if($img['is_primary'])
                                                <div class="absolute top-1 left-1 px-2 py-0.5 bg-[#fb7185] text-white text-[8px] font-black uppercase rounded-md shadow-sm">
                                                    Main
                                                </div>
                                            @endif

                                            {{-- Nút Xóa (Chỉ hiện khi hover) --}}
                                            <button type="button"
                                                    wire:click="deleteImage('{{ $img['id'] }}')"
                                                    class="absolute top-1 right-1 w-6 h-6 bg-white/90 text-rose-500 rounded-lg flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity shadow-sm hover:bg-rose-500 hover:text-white">
                                                <i class="fa-solid fa-xmark text-[10px]"></i>
                                            </button>
                                        </div>
                                    @endforeach

                                    {{-- Preview ảnh mới sắp up --}}
                                    @if($newImages)
                                        @foreach($newImages as $index => $image)
                                            <div class="relative aspect-square rounded-xl overflow-hidden border-2 border-rose-200">
                                                <img src="{{ $image->temporaryUrl() }}" class="w-full h-full object-cover opacity-60">
                                                <div class="absolute inset-0 flex items-center justify-center">
                                                    <i class="fa-solid fa-cloud-arrow-up text-rose-500 animate-pulse"></i>
                                                </div>
                                            </div>
                                        @endforeach
                                    @endif

                                    {{-- Nút bấm thêm ảnh (Chỉ hiện nếu chưa đủ 5) --}}
                                    @if(count($existingImages) + count($newImages) < 5)
                                        <label class="aspect-square flex flex-col items-center justify-center border-2 border-dashed border-gray-200 rounded-xl hover:border-rose-400 hover:bg-rose-50 transition-all cursor-pointer">
                                            <i class="fa-solid fa-plus text-gray-300"></i>
                                            <input type="file" wire:model="newImages" class="hidden" multiple accept="image/*">
                                        </label>
                                    @endif
                                </div>

                                @error('newImages.*') <span class="text-rose-500 text-[10px] font-bold">{{ $message }}</span> @enderror
                            </div>

                            <div class="space-y-2">
                                <label class="text-[11px] font-black text-gray-400 uppercase tracking-[0.2em] ml-1">Địa chỉ chi tiết<span class="text-rose-500">*</span></label>
                                <textarea wire:model="address" rows="3" class="w-full px-6 py-4 bg-gray-50 border-none rounded-2xl text-gray-900 focus:ring-2 focus:ring-rose-500/20 outline-none transition-all font-bold resize-none leading-relaxed"></textarea>
                            </div>

                            <div class="space-y-2">
                                <label class="text-[11px] font-black text-slate-400 uppercase tracking-wider ml-1">{{ __('15fe66f1-9b3d-44f7-8acb-ddb0e867fe7c') }}</label>
                                <textarea wire:model="description" rows="6" placeholder="Không gian ở đây có gì đặc sắc? Menu đồ uống, giá cả hoặc góc chụp hình nào thần thánh không bro? Chia sẻ chi tiết cho cộng đồng nhé..."
                                    class="w-full px-4 py-3.5 bg-slate-50/60 border border-slate-200/60 rounded-xl focus:outline-none focus:border-rose-400 focus:bg-white transition-all text-xs font-medium text-slate-800 placeholder-slate-400 resize-none leading-relaxed"></textarea>
                            </div>

                        </div>

                        <div class="lg:col-span-4 space-y-6">
                            <div class="space-y-2">
                                <label class="text-[11px] font-black text-gray-400 uppercase tracking-[0.2em] ml-1">Tên địa điểm<span class="text-rose-500">*</span></label>
                                <input type="text" wire:model="title" class="w-full px-6 py-4 bg-gray-50 border-none rounded-2xl text-gray-900 focus:ring-2 focus:ring-rose-500/20 outline-none transition-all font-bold">
                                @error('title') <span class="text-rose-500 text-[10px] font-bold">{{ $message }}</span> @enderror
                            </div>

                            <div class="space-y-2">
                                <label class="text-[11px] font-black text-slate-400 uppercase tracking-wider ml-1">Phân loại <span class="text-rose-500">*</span></label>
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

                            @php
                                // 1. Lấy toàn bộ danh sách tỉnh thành từ config
                                $allProvinces = config('locations.vne_provinces', []);

                                // 2. Xác định tên hiển thị ban đầu dựa vào mã $city đang có (Phục vụ trang Edit bài viết)
                                $initialName = $allProvinces[$city] ?? '';
                            @endphp

                            <div class="space-y-2"
                                x-data="{
                                    open: false,
                                    searchLabel: '{{ $initialName }}', // Quản lý chữ hiển thị trên Input

                                    selectItem(key, name) {
                                        this.searchLabel = name; // Điền tên tiếng Việt vào input
                                        this.open = false;       // Đóng dropdown
                                        $wire.set('city', key);  // Đẩy mã $key chuẩn về Livewire để lưu DB
                                        $wire.set('searchCity', name); // Cập nhật lại từ khóa tìm kiếm bằng chính tên vừa chọn
                                    }
                                }"
                                @click.away="open = false">

                                <label class="text-[11px] font-black text-gray-400 uppercase tracking-[0.2em] ml-1">Thành phố<span class="text-rose-500">*</span></label>

                                <div class="relative">
                                    <input type="text"
                                        wire:model.live.debounce.200ms="searchCity"
                                        x-model="searchLabel"
                                        @focus="open = true"
                                        @input="open = true"
                                        @keydown.escape="open = false"
                                        placeholder="Đà Lạt, Hà Nội..."
                                        class="w-full px-6 py-4 bg-gray-50 border-none rounded-2xl text-gray-900 focus:ring-2 focus:ring-rose-500/20 outline-none transition-all font-bold">

                                    <div x-show="open"
                                        x-transition
                                        class="absolute z-50 left-0 right-0 mt-2 max-h-60 overflow-y-auto bg-white border border-gray-100 rounded-2xl shadow-xl p-2 custom-scrollbar"
                                        style="display: none;">

                                        @php
                                            // Thực hiện lọc mảng dựa trên biến tạm $searchCity
                                            // Khuyên dùng: Anh nên khai báo thêm public $searchCity = ''; ở trong file Component PHP để Livewire quản lý đồng bộ
                                            $keyword = $searchCity ?? '';

                                            $filteredProvinces = empty($keyword) ? $allProvinces : array_filter($allProvinces, function($name) use ($keyword) {
                                                return str_contains(mb_strtolower($name), mb_strtolower($keyword));
                                            });
                                        @endphp

                                        @forelse($filteredProvinces as $key => $name)
                                            <button type="button"
                                                    @mousedown="selectItem('{{ $key }}', '{{ $name }}')"
                                                    class="w-full flex items-center gap-3 px-4 py-3 hover:bg-rose-50 text-gray-700 rounded-xl transition-all group text-left">
                                                <i class="fa-solid fa-location-dot text-gray-400 group-hover:text-rose-500 transition-colors"></i>
                                                <span class="font-medium text-sm">{{ $name }}</span>
                                            </button>
                                        @empty
                                            <div class="p-4 text-center text-sm text-gray-400 italic">
                                                Không tìm thấy thành phố nào
                                            </div>
                                        @endforelse
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-col">
                                <div class="flex-grow">
                                    <p class="text-sm text-gray-500 italic">{{ __('0e1ca07f-9450-426a-ba93-6d872c1b1a5d') }}</p>
                                </div>

                                <div class="flex gap-4 pt-4 mt-auto">
                                    <button type="button" wire:click="closeModal" class="flex-1 py-5 text-xs font-black uppercase tracking-widest text-gray-400 hover:text-gray-600 bg-gray-50 rounded-2xl transition-all">
                                        {{ __('aa779e5d-7d99-4197-a55b-83bb449f78f8') }}
                                    </button>
                                    <button type="submit" class="flex-1 py-5 text-xs font-black uppercase tracking-widest text-white bg-[#fb7185] rounded-2xl shadow-lg shadow-rose-200 hover:bg-[#f43f5e] transition-all">
                                        {{ __('62ad97ca-4ef2-4d08-9148-9b13472b3896') }}
                                    </button>
                                </div>
                            </div>
                        </div>

                    </form>
                </div>
            </div>
        @endif
    </div>
</div>
