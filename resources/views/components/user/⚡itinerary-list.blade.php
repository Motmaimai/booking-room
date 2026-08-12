<?php

namespace App\Livewire\User;

use Livewire\Component;
use App\Models\Itinerary;
use Illuminate\Support\Facades\Auth;
use Livewire\WithPagination;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithPagination, WithFileUploads;

    public $confirmingItineraryDeletion = false;
    public $itineraryIdBeingDeleted = null;

    public function confirmDelete($id)
    {
        $this->itineraryIdBeingDeleted = $id;
        $this->confirmingItineraryDeletion = true;
    }

    public function deleteItinerary()
    {
        Itinerary::where('user_id', Auth::id())->findOrFail($this->itineraryIdBeingDeleted)->delete();

        $this->confirmingItineraryDeletion = false;
        $this->itineraryIdBeingDeleted = null;

        $this->dispatch('notify', message: 'Đã xóa lịch trình thành công! 🗑️', type: 'success');
    }

    public function closeModal()
    {
        $this->confirmingItineraryDeletion = false;
        $this->itineraryIdBeingDeleted = null;
    }

    public function with(): array
    {
        $itineraries = Itinerary::where('user_id', Auth::id())
            ->latest()
            ->paginate(6);

        return [
            'itineraries' => $itineraries,
        ];
    }
}

?>

<div class="max-w-7xl mx-auto">
    <div class="flex justify-between items-center mb-8">
        <div class="flex items-center gap-4">
            <div>
                <h1 class="text-3xl font-black tracking-tight text-gray-900 uppercase">Lịch trình của bạn</h1>
                <p class="text-gray-500 text-sm font-bold mt-1">Khám phá và quản lý các hành trình bạn đã tạo.</p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-2 gap-6" x-data="{ showModal: false }" @open-edit-modal.window="showModal = true">
        @forelse($itineraries as $item)
            <div class="group bg-white p-5 rounded-[2rem] border border-slate-100 shadow-sm hover:border-rose-200 transition-all hover:shadow-xl hover:shadow-rose-500/5">
                <div class="aspect-video w-full overflow-hidden rounded-xl mb-4 bg-slate-100">
                    @if($item->thumbnail)
                        <img src="{{ asset('storage/' . $item->thumbnail) }}"
                            class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                    @else
                        <div class="w-full h-full flex items-center justify-center text-slate-300">
                            <i class="fa-solid fa-image text-2xl"></i>
                        </div>
                    @endif
                </div>

                <div class="flex justify-between items-start mb-4">
                    <span class="bg-rose-50 text-rose-600 text-[10px] font-black px-2 py-1 rounded-md uppercase">
                        {{ $item->total_days }} Ngày
                    </span>
                    <span class="text-[10px] text-slate-400 font-bold">
                        {{ $item->created_at->format('d/m/Y') }}
                    </span>
                </div>

                <h3 class="font-bold text-slate-800 mb-2 group-hover:text-rose-600 transition-colors line-clamp-1 text-lg">
                    {{ $item->title }}
                </h3>
                <p class="text-slate-400 text-xs line-clamp-2 h-8 mb-4">
                    {{ $item->description }}
                </p>

                <!-- Nút Chỉnh sửa và Xóa giống place-list -->
                <div class="pt-4 border-t border-slate-50 flex items-center justify-between">
                    <button wire:click="$dispatch('openItineraryEditModal', { id: '{{ $item->id }}' })"
                            class="text-xs font-black uppercase tracking-[0.2em] text-[#fb7185] hover:text-rose-700 transition-colors">
                        Chỉnh sửa
                    </button>
                    <button wire:click="confirmDelete('{{ $item->id }}')"
                            class="w-10 h-10 flex items-center justify-center rounded-xl bg-rose-50 text-rose-500 hover:bg-[#fb7185] hover:text-white transition-all">
                        <i class="fa-solid fa-trash-can text-sm"></i>
                    </button>
                </div>
            </div>
        @empty
            <div class="col-span-full py-12 text-center bg-white rounded-2xl border border-dashed border-slate-200">
                <i class="fa-solid fa-map text-slate-300 text-3xl mb-3"></i>
                <p class="text-slate-500 font-bold">Bạn chưa có lịch trình nào.</p>
                <a href="{{ route('user.itinerary.create') }}" class="text-rose-500 font-bold text-sm hover:underline">Hãy bắt đầu tạo ngay!</a>
            </div>
        @endforelse

        @if($confirmingItineraryDeletion)
            <div class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-gray-900/60 backdrop-blur-sm animate-fade-in">
                <div class="bg-white rounded-[2.5rem] shadow-2xl w-full max-w-sm overflow-hidden border border-gray-100 transform transition-all scale-100">
                    <div class="p-8 text-center">
                        <div class="w-20 h-20 bg-rose-50 text-[#fb7185] rounded-3xl flex items-center justify-center mx-auto mb-6">
                            <i class="fa-solid fa-circle-exclamation text-3xl"></i>
                        </div>

                        <h3 class="text-2xl font-black text-gray-900 uppercase tracking-tight mb-2">Xác nhận xóa?</h3>
                        <p class="text-gray-500 text-sm font-medium leading-relaxed">
                            Hành động này không thể hoàn tác. Bạn chắc chắn muốn gỡ bỏ lịch trình này chứ?
                        </p>
                    </div>

                    <div class="p-6 bg-gray-50/50 flex gap-3">
                        <button wire:click="closeModal" class="flex-1 py-4 text-xs font-black uppercase tracking-widest text-gray-400 hover:text-gray-600 transition-all">
                            Suy nghĩ lại
                        </button>
                        <button wire:click="deleteItinerary" class="flex-1 py-4 text-xs font-black uppercase tracking-widest text-white bg-[#fb7185] rounded-2xl shadow-lg shadow-rose-200 hover:bg-rose-600 transition-all">
                            Xóa luôn bro
                        </button>
                    </div>
                </div>
            </div>
        @endif

        <livewire:common.itinerary-edit-modal />
    </div>
    @if($itineraries->isNotEmpty())
    <div class="mt-8">
        {{ $itineraries->links('livewire.pagination.custom-pagination') }}
    </div>
    @endif
</div>
