<?php

use Livewire\Component;
use App\Models\Place;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;

new class extends Component {
    use WithPagination;

    public $editingPlaceId = null;
    public $title = '';
    public $city = '';
    public $address = '';
    public $is_published = false;
    public $showModal = false;

    public $confirmingPlaceDeletion = false;
    public $placeIdBeingDeleted = null;

    public function with(): array
    {
        return [
            'places' => Place::where('user_id', Auth::id())
                ->with('primaryImage')
                ->latest()
                ->paginate(6),
        ];
    }

    public function editPlace($id)
    {
        $place = Place::where('user_id', Auth::id())->findOrFail($id);

        $this->editingPlaceId = $id;
        $this->title = $place->title;
        $this->city = $place->city;
        $this->address = $place->address;
        $this->is_published = (bool)$place->is_published;

        $this->showModal = true;
    }

    public function updatePlace()
    {
        $this->validate([
            'title' => 'required|min:5',
            'city' => 'required',
            'address' => 'required',
        ]);

        $place = Place::where('user_id', Auth::id())->findOrFail($this->editingPlaceId);

        $place->update([
            'title' => $this->title,
            'city' => $this->city,
            'address' => $this->address,
            'is_published' => $this->is_published,
        ]);

        $this->showModal = false;
        $this->reset(['editingPlaceId', 'title', 'city', 'address', 'is_published']);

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
            <a href="{{ route('user.places.create') }}" class="px-6 py-3 bg-[#fb7185] text-white rounded-2xl font-black text-xs uppercase tracking-widest hover:bg-[#f43f5e] transition-all shadow-lg shadow-rose-200">
                + Thêm trải nghiệm
            </a>
        </div>

        @if (session()->has('message'))
            <div class="mb-8 p-4 bg-rose-50 border border-rose-100 text-[#fb7185] rounded-2xl font-bold">
                {{ session('message') }}
            </div>
        @endif

        {{-- Bento Grid List --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            @forelse($places as $place)
                <div class="group bg-white border border-gray-100 rounded-[2rem] overflow-hidden shadow-sm hover:shadow-xl hover:border-rose-200 transition-all duration-300">
                    {{-- Image Preview --}}
                    <div class="relative h-52 overflow-hidden bg-gray-100">
                        @if($place->primaryImage)
                            <img src="{{ asset('storage/' . $place->primaryImage->image_path) }}"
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
                            {{ $place->city }}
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
                <div class="bg-white rounded-[2.5rem] shadow-2xl w-full max-w-xl overflow-hidden relative border border-gray-100">

                    <div class="p-8 border-b border-gray-50 flex justify-between items-center bg-gray-50/50">
                        <h3 class="text-2xl font-black text-gray-900 tracking-tight uppercase">Cập nhật thông tin</h3>
                        <button wire:click="closeModal" class="text-gray-400 hover:text-gray-900 transition-colors text-3xl font-light">&times;</button>
                    </div>

                    <form wire:submit.prevent="updatePlace" class="p-8 space-y-6">
                        <div class="space-y-2">
                            <label class="text-[11px] font-black text-gray-400 uppercase tracking-[0.2em] ml-1">Tên địa điểm</label>
                            <input type="text" wire:model="title" class="w-full px-6 py-4 bg-gray-50 border-none rounded-2xl text-gray-900 focus:ring-2 focus:ring-rose-500/20 outline-none transition-all font-bold">
                            @error('title') <span class="text-rose-500 text-[10px] font-bold">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <label class="text-[11px] font-black text-gray-400 uppercase tracking-[0.2em] ml-1">Thành phố</label>
                                <input type="text" wire:model="city" class="w-full px-6 py-4 bg-gray-50 border-none rounded-2xl text-gray-900 focus:ring-2 focus:ring-rose-500/20 outline-none transition-all font-bold">
                            </div>
                            <div class="flex items-center pt-6">
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" wire:model="is_published" class="sr-only peer">
                                    <div class="w-12 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#fb7185]"></div>
                                    <span class="ml-3 text-[11px] font-black text-gray-400 uppercase tracking-widest">Công khai</span>
                                </label>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <label class="text-[11px] font-black text-gray-400 uppercase tracking-[0.2em] ml-1">Địa chỉ chi tiết</label>
                            <textarea wire:model="address" rows="3" class="w-full px-6 py-4 bg-gray-50 border-none rounded-2xl text-gray-900 focus:ring-2 focus:ring-rose-500/20 outline-none transition-all font-bold resize-none leading-relaxed"></textarea>
                        </div>

                        <div class="flex gap-4 pt-4">
                            <button type="button" wire:click="closeModal" class="flex-1 py-5 text-xs font-black uppercase tracking-widest text-gray-400 hover:text-gray-600 bg-gray-50 rounded-2xl transition-all">
                                Hủy
                            </button>
                            <button type="submit" class="flex-1 py-5 text-xs font-black uppercase tracking-widest text-white bg-[#fb7185] rounded-2xl shadow-lg shadow-rose-200 hover:bg-[#f43f5e] transition-all">
                                Lưu thay đổi
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</div>
