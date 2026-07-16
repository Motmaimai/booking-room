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

    public $selectedItinerary;

    public $tempUpload;

    public function editItinerary($id)
    {
        $itinerary = Itinerary::with('days')->findOrFail($id);

        // Chuyển thành mảng để Livewire dễ dàng bind dữ liệu
        $this->selectedItinerary = $itinerary->toArray();

        $this->dispatch('open-edit-modal');
    }

    public function saveChanges()
    {
        $itinerary = Itinerary::find($this->selectedItinerary['id']);

        // Nếu có upload ảnh bìa mới trong modal
        $dataToUpdate = [
            'title' => $this->selectedItinerary['title'],
            'description' => $this->selectedItinerary['description']
        ];

        if ($this->tempUpload) {
            $dataToUpdate['thumbnail'] = $this->tempUpload->store('itineraries', 'public');
            $this->tempUpload = null;
        }

        $itinerary->update($dataToUpdate);

        // 1. Lấy danh sách ID các ngày hiện có trong DB
        $currentDayIds = $itinerary->days()->pluck('id')->toArray();
        $submittedDayIds = collect($this->selectedItinerary['days'])->pluck('id')->filter()->toArray();

        // 2. Xóa các bản ghi không còn tồn tại trong mảng gửi lên
        $daysToDelete = array_diff($currentDayIds, $submittedDayIds);
        $itinerary->days()->whereIn('id', $daysToDelete)->delete();

        // 3. Update hoặc tạo mới
        foreach ($this->selectedItinerary['days'] as $index => $dayData) {
            $itinerary->days()->updateOrCreate(
                ['id' => $dayData['id'] ?? null],
                [
                    'title' => $dayData['title'],
                    'activities' => $dayData['activities'],
                    'day_number' => $index + 1 // Ép buộc lấy theo index của mảng để đảm bảo thứ tự
                ]
            );
        }

        $this->dispatch('notify', message: 'Đã cập nhật lịch trình!');
        $this->dispatch('close-modal');
    }

    public function handleFileUpload($dayIndex, $actIndex)
    {
        // Lấy file từ property $tempUpload
        if ($this->tempUpload) {
            $path = $this->tempUpload->store('itineraries', 'public');

            // Cập nhật đường dẫn vào mảng
            $this->selectedItinerary['days'][$dayIndex]['activities'][$actIndex]['thumbnail'] = $path;

            // Reset biến tạm sau khi đã xử lý xong
            $this->tempUpload = null;

            $this->dispatch('notify', message: 'Đã tải ảnh lên!');
        }
    }

    public function addDay()
    {
        $this->selectedItinerary['days'][] = [
            'day_number' => count($this->selectedItinerary['days']) + 1,
            'title' => '',
            'activities' => [
                ['time' => '', 'activity_type' => 'sightseeing', 'thumbnail' => '']
            ]
        ];
    }

    // Xóa ngày
    public function deleteDay($index)
    {
        unset($this->selectedItinerary['days'][$index]);
        $this->selectedItinerary['days'] = array_values($this->selectedItinerary['days']);
        // Cập nhật lại số thứ tự ngày
        foreach ($this->selectedItinerary['days'] as $i => &$day) {
            $day['day_number'] = $i + 1;
        }
    }

    public function addActivity($dayIndex)
    {
        $this->selectedItinerary['days'][$dayIndex]['activities'][] = [
            'time' => '', 'activity_type' => 'sightseeing', 'thumbnail' => ''
        ];
    }

    public function deleteActivity($dayIndex, $actIndex)
    {
        unset($this->selectedItinerary['days'][$dayIndex]['activities'][$actIndex]);
        // Reset lại index của mảng activities
        $this->selectedItinerary['days'][$dayIndex]['activities'] = array_values($this->selectedItinerary['days'][$dayIndex]['activities']);
    }

    public function with(): array
    {
        // Lấy danh sách lịch trình của người dùng hiện tại, phân trang 9 items để vừa grid 3x3
        $itineraries = Itinerary::where('user_id', Auth::id())
            ->latest()
            ->paginate(9);

        return [
            'itineraries' => $itineraries,
        ];
    }
}

?>

<div class="max-w-7xl mx-auto py-8 px-4">
    <!-- Header -->
    <div class="flex justify-between items-center mb-8">
        <div class="flex items-center gap-4">
            <a href="{{ route('user.dashboard') }}"
            class="w-10 h-10 bg-white border border-slate-200 rounded-xl flex items-center justify-center text-slate-500 hover:text-rose-500 hover:border-rose-200 transition-all shadow-sm">
                <i class="fa-solid fa-arrow-left text-sm"></i>
            </a>
            <div>
                <h1 class="text-2xl font-black text-slate-800 uppercase tracking-tight">Lịch trình của bạn</h1>
                <p class="text-slate-400 text-sm font-medium">Khám phá và quản lý các hành trình bạn đã tạo.</p>
            </div>
        </div>

        <a href="{{ route('user.itinerary.create') }}"
        class="bg-slate-900 text-white px-5 py-2.5 rounded-xl font-bold text-sm hover:bg-rose-500 transition-all shadow-md">
        + Tạo lịch trình mới
        </a>
    </div>

    <!-- Grid List -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6" x-data="{ showModal: false }" @open-edit-modal.window="showModal = true">
        @forelse($itineraries as $item)
            <a href="javascript:void(0)" wire:click="editItinerary('{{ $item->id }}')"
                class="group bg-white p-5 rounded-2xl border border-slate-100 shadow-sm hover:border-rose-200 transition-all hover:shadow-lg hover:shadow-rose-500/5">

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
                        <i class="fa-solid fa-arrow-right text-slate-300 group-hover:text-rose-500 transition-colors"></i>
                    </div>

                    <h3 class="font-bold text-slate-800 mb-2 group-hover:text-rose-600 transition-colors line-clamp-1">
                        {{ $item->title }}
                    </h3>
                    <p class="text-slate-400 text-xs line-clamp-2 h-8">
                        {{ $item->description }}
                    </p>

                    <div class="mt-4 pt-4 border-t border-slate-50 flex items-center justify-between">
                        <span class="text-[10px] text-slate-400 font-bold">
                            {{ $item->created_at->format('d/m/Y') }}
                        </span>
                    </div>
                </a>
        @empty
            <div class="col-span-full py-12 text-center bg-white rounded-2xl border border-dashed border-slate-200">
                <i class="fa-solid fa-map text-slate-300 text-3xl mb-3"></i>
                <p class="text-slate-500 font-bold">Bạn chưa có lịch trình nào.</p>
                <a href="{{ route('user.itinerary.create') }}" class="text-rose-500 font-bold text-sm hover:underline">Hãy bắt đầu tạo ngay!</a>
            </div>
        @endforelse

        <!-- Modal Edit -->
        <div x-show="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4" x-cloak>
            <div @click.away="showModal = false" class="bg-slate-50 w-full max-w-4xl rounded-3xl shadow-2xl max-h-[90vh] overflow-y-auto">

                @if($selectedItinerary)
                    <!-- Header Modal -->
                    <div class="sticky top-0 bg-white p-6 border-b border-slate-100 flex justify-between items-center z-10">
                        <h2 class="text-xl font-black text-slate-800">Chỉnh sửa lịch trình</h2>
                        <button @click="showModal = false" class="text-slate-400 hover:text-slate-600">✕</button>
                    </div>

                    <div class="p-6 space-y-6 flex-1 overflow-y-auto">
                        <!-- Trong Modal, đặt ở đầu khối 6 -->
                        <div class="mb-6">
                            <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Ảnh bìa lịch trình</label>
                            <div class="flex items-center gap-4">
                                <label class="w-24 h-24 flex items-center justify-center border-2 border-dashed border-slate-300 rounded-2xl cursor-pointer hover:border-rose-500 overflow-hidden relative">
                                    @if($tempUpload)
                                        <img src="{{ $tempUpload->temporaryUrl() }}" class="w-full h-full object-cover">
                                    @elseif(!empty($selectedItinerary['thumbnail']))
                                        <img src="{{ asset('storage/' . $selectedItinerary['thumbnail']) }}" class="w-full h-full object-cover">
                                    @else
                                        <i class="fa-solid fa-image text-slate-300 text-xl"></i>
                                    @endif
                                    <input type="file" wire:model="tempUpload" class="hidden">
                                </label>
                                <p class="text-[10px] text-slate-400">Thay đổi ảnh bìa lịch trình để thu hút người xem hơn.</p>
                            </div>
                        </div>
                        <!-- Thông tin chung (Copy từ create) -->
                        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
                            <div class="border-b border-slate-100 pb-4">
                                <input type="text" wire:model="selectedItinerary.title" class="w-full text-lg font-black text-slate-800 border-none focus:ring-0 p-0">
                            </div>
                            <div class="bg-slate-50/50 p-4 rounded-xl border border-slate-100">
                                <textarea wire:model="selectedItinerary.description" rows="3" class="w-full bg-transparent border-none focus:ring-0 text-sm font-medium text-slate-600 p-0 resize-none"></textarea>
                            </div>
                        </div>

                        <!-- Danh sách các ngày -->
                        @foreach($selectedItinerary['days'] as $index => $day)
                            <div class="bg-white p-6 rounded-2xl border border-slate-100 space-y-4 relative">

                                <button type="button" wire:click="deleteDay({{ $index }})" class="absolute top-4 right-4 text-slate-300 hover:text-rose-500">
                                    <i class="fa-solid fa-trash"></i>
                                </button>

                                <h3 class="font-bold text-slate-800">Ngày {{ $day['day_number'] }}</h3>
                                <input type="text" wire:model="selectedItinerary.days.{{$index}}.title" class="w-full border-slate-200 rounded-xl">

                                <!-- Activities List -->
                                <div class="space-y-3">
                                    @foreach($day['activities'] as $actIndex => $activity)
                                        <div class="p-4 bg-slate-50 border border-slate-100 rounded-2xl space-y-3">
                                            <div class="grid grid-cols-12 gap-2 items-center">
                                                <!-- Giờ -->
                                                <input type="text" wire:model="selectedItinerary.days.{{$index}}.activities.{{$actIndex}}.time" placeholder="08:00" class="col-span-3 border-slate-200 rounded-lg text-xs">

                                                <!-- Loại -->
                                                <div class="col-span-5 relative"
                                                    x-data="{
                                                        open: false,
                                                        selected: '{{ $selectedItinerary['days'][$index]['activities'][$actIndex]['activity_type'] ?? 'sightseeing' }}'
                                                    }">

                                                    <!-- Nút hiển thị -->
                                                    <button type="button" @click="open = !open"
                                                        class="w-full flex items-center justify-between px-3 py-2 bg-white border border-slate-200 rounded-lg text-xs font-medium hover:border-rose-400 transition-all">

                                                        <span>
                                                            {{ config('activities.types')[$selectedItinerary['days'][$index]['activities'][$actIndex]['activity_type']]['label'] ?? 'Chọn loại' }}
                                                        </span>

                                                        <i class="fa-solid fa-chevron-down text-[10px] text-slate-400"></i>
                                                    </button>

                                                    <!-- Danh sách chọn -->
                                                    <div x-show="open" @click.outside="open = false"
                                                        class="absolute z-50 w-full mt-1 bg-white border border-slate-100 rounded-lg shadow-xl py-1"
                                                        style="display: none;">
                                                        @foreach(config('activities.types') as $value => $info)
                                                            <div @click="selected = '{{ $value }}'; open = false; $wire.set('selectedItinerary.days.{{$index}}.activities.{{$actIndex}}.activity_type', '{{ $value }}')"
                                                                class="px-3 py-2 text-xs cursor-pointer hover:bg-rose-50 hover:text-rose-600 flex items-center gap-2">
                                                                <i class="fa-solid {{ $info['icon'] }} w-4"></i>
                                                                {{ __($info['label']) }}
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </div>

                                                <!-- Nút xóa activity -->
                                                <button type="button" wire:click="deleteActivity({{$index}}, {{$actIndex}})" class="col-span-4 text-[10px] text-red-500 hover:text-red-700 font-bold">
                                                    <i class="fa-solid fa-trash mr-1"></i> Xóa
                                                </button>
                                            </div>

                                            <!-- Bổ sung: Nội dung (Content) -->
                                            <textarea wire:model="selectedItinerary.days.{{$index}}.activities.{{$actIndex}}.content"
                                                    placeholder="Mô tả hoạt động..."
                                                    class="w-full border-slate-200 rounded-lg text-xs" rows="2"></textarea>

                                            <div class="flex items-center gap-2">
                                                <label class="flex-1 cursor-pointer bg-slate-50 border border-dashed border-slate-300 rounded-lg p-2 text-center">
                                                    <span class="text-[10px] text-slate-500">
                                                        {{ !empty($activity['thumbnail']) ? 'Thay đổi ảnh' : '📷 Chọn ảnh' }}
                                                    </span>

                                                    <input
                                                        type="file"
                                                        class="hidden"
                                                        x-on:change="
                                                            $wire.upload('tempUpload', $event.target.files[0], (uploadedFilename) => {
                                                                // Chỉ truyền index, không truyền $event.target.files[0]
                                                                $wire.handleFileUpload({{ $index }}, {{ $actIndex }})
                                                            })
                                                        "
                                                    >

                                                </label>

                                                @php
                                                    $upload = $selectedItinerary['days'][$index]['activities'][$actIndex]['thumbnail_upload'] ?? null;
                                                    $path = $activity['thumbnail'] ?? null;
                                                @endphp

                                                @if($upload instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile)
                                                    <img src="{{ $upload->temporaryUrl() }}" class="w-10 h-10 object-cover rounded-lg">
                                                @elseif(!empty($path))
                                                    <img src="{{ asset('storage/' . $path) }}" class="w-10 h-10 object-cover rounded-lg">
                                                @endif
                                            </div>

                                        </div>
                                    @endforeach
                                    <button type="button"
                                            wire:click="addActivity({{ $index }})"
                                            class="text-xs text-rose-500 font-bold px-2 hover:underline">
                                        + Thêm hoạt động
                                    </button>
                                </div>
                            </div>
                        @endforeach

                        <button type="button" wire:click="addDay" class="w-full py-4 border-2 border-dashed border-slate-300 rounded-2xl text-slate-500 font-bold hover:border-rose-500 hover:text-rose-500 transition-all">
                            + Thêm ngày mới
                        </button>
                    </div>

                    <!-- Footer Modal -->
                    <div class="sticky bottom-0 bg-white p-6 border-t border-slate-100 flex justify-end gap-3">
                        <button @click="showModal = false" class="px-6 py-3 text-sm font-bold text-slate-500 hover:text-slate-700">Hủy</button>
                        <button wire:click="saveChanges" class="px-8 py-3 bg-rose-500 text-white rounded-2xl font-black uppercase tracking-widest hover:bg-rose-600 transition-all">Lưu Thay Đổi</button>
                    </div>
                @endif
            </div>
        </div>

    </div>

    <!-- Phân trang -->
    <div class="mt-8">
        {{ $itineraries->links() }}
    </div>
</div>
