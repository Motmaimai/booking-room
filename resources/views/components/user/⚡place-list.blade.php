<?php

use Livewire\Component;
use App\Models\Place;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;
use Livewire\WithFileUploads;
use App\Models\PlaceImage;
use Livewire\Attributes\On;

new class extends Component {
    use WithPagination, WithFileUploads;

    protected $paginationTheme = 'tailwind';

    public $confirmingPlaceDeletion = false;
    public $placeIdBeingDeleted = null;

    public function with(): array
    {
        return [
            'places' => Place::where('user_id', Auth::id())
                ->with(['primaryImage', 'province', 'category'])
                ->latest()
                ->paginate(6),
        ];
    }

    #[On('placeUpdated')]
    public function refreshPlaces()
    {
    }

    public function deletePlace()
    {
        Place::where('user_id', Auth::id())->findOrFail($this->placeIdBeingDeleted)->delete();

        $this->confirmingPlaceDeletion = false;
        $this->placeIdBeingDeleted = null;

        $this->dispatch('notify', message: 'Đã xóa địa điểm thành công! 🗑️', type: 'success');
    }

    public function confirmDelete($id)
    {
        $this->placeIdBeingDeleted = $id;
        $this->confirmingPlaceDeletion = true;
    }

    public function closeModal()
    {
        $this->confirmingPlaceDeletion = false;
        $this->placeIdBeingDeleted = null;
    }
}; ?>

<div class="min-h-screen bg-[#f8fafc]">
    <div class="max-w-6xl mx-auto">
        <div class="flex flex-col md:flex-row justify-between items-center mb-10 gap-4">
            <div>
                <h2 class="text-3xl font-black tracking-tight text-gray-900 uppercase">
                    Địa điểm của tôi
                </h2>
                <p class="text-gray-500 text-sm font-bold mt-1">Quản lý danh sách check-in của bạn</p>
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-2 gap-8">
            @forelse($places as $place)
                <div class="group bg-white border border-gray-100 rounded-[2rem] overflow-hidden shadow-sm hover:shadow-xl hover:border-rose-200 transition-all duration-300">
                    <div class="relative h-52 overflow-hidden bg-gray-100">
                        @if($place->primaryImage)
                            <img src="{{ asset('storage/' . $place->primaryImage->image) }}"
                                 class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-105">
                        @else
                            <div class="w-full h-full flex items-center justify-center text-gray-300">
                                <i class="fa-solid fa-image text-4xl"></i>
                            </div>
                        @endif

                        <div class="absolute top-4 right-4 flex gap-2">
                            @if($place->category)
                                <span class="px-3 py-1 text-[10px] font-black uppercase tracking-tighter rounded-full bg-slate-900/80 backdrop-blur-md text-white">
                                    {{ $place->category->name }}
                                </span>
                            @endif
                            <span class="px-3 py-1 text-[10px] font-black uppercase tracking-tighter rounded-full {{ $place->is_published ? 'bg-[#fb7185] text-white' : 'bg-gray-400 text-white' }}">
                                {{ $place->is_published ? 'Public' : 'Draft' }}
                            </span>
                        </div>
                    </div>

                    <div class="p-6">
                        <h3 class="text-xl font-black text-gray-900 truncate mb-1">
                            {{ $place->title }}
                        </h3>
                        <div class="flex items-center text-gray-500 text-xs font-bold mb-6 uppercase tracking-wider">
                            <i class="fa-solid fa-location-dot mr-2 text-[#fb7185]"></i>
                            {{ $place->province->name ?? 'Chưa cập nhật' }}
                        </div>

                        <div class="flex items-center justify-between pt-4 border-t border-gray-50">
                            <button wire:click="$dispatch('openPlaceEditModal', { id: '{{ $place->id }}' })"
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
        @if($places->isNotEmpty())
        <div class="mt-12">
            {{ $places->links('livewire.pagination.custom-pagination') }}
        </div>
        @endif
        @if($confirmingPlaceDeletion)
            <div class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-gray-900/60 backdrop-blur-sm animate-fade-in">
                <div class="bg-white rounded-[2.5rem] shadow-2xl w-full max-w-sm overflow-hidden border border-gray-100 transform transition-all scale-100">
                    <div class="p-8 text-center">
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

       <livewire:common.place-edit-modal />
    </div>
</div>
