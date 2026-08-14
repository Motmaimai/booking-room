<?php

use Livewire\Component;
use App\Models\Itinerary;
use Livewire\WithFileUploads;
use Livewire\Attributes\On;

new class extends Component
{
    use WithFileUploads;

    public $showModal = false;
    public $tempThumbnail;
    public $tempActivityUpload;
    public $selectedItinerary;

    #[On('openItineraryEditModal')]
    public function openModal($id)
    {
        $itinerary = Itinerary::with('days')->findOrFail($id);
        $this->selectedItinerary = $itinerary->toArray();
        $this->showModal = true;
    }

    public function closeModal()
    {
        $this->showModal = false;
        $this->reset(['selectedItinerary', 'tempThumbnail', 'tempActivityUpload']);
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

    public function deleteDay($index)
    {
        unset($this->selectedItinerary['days'][$index]);
        $this->selectedItinerary['days'] = array_values($this->selectedItinerary['days']);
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
        $this->selectedItinerary['days'][$dayIndex]['activities'] = array_values($this->selectedItinerary['days'][$dayIndex]['activities']);
    }

    public function handleFileUpload($dayIndex, $actIndex)
    {
        if ($this->tempActivityUpload) {
            $files = is_array($this->tempActivityUpload) ? $this->tempActivityUpload : [$this->tempActivityUpload];

            $paths = [];
            foreach ($files as $file) {
                if ($file instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile) {
                    $paths[] = $file->store('itineraries', 'public');
                } else {
                    $paths[] = $file;
                }
            }
            $this->selectedItinerary['days'][$dayIndex]['activities'][$actIndex]['thumbnail'] = $paths;

            $this->tempActivityUpload = null;
            $this->dispatch('notify', message: 'Đã tải ảnh lên!');
        }
    }

    public function saveChanges()
    {
        $itinerary = Itinerary::find($this->selectedItinerary['id']);

        $updateData = [
            'title' => $this->selectedItinerary['title'],
            'description' => $this->selectedItinerary['description']
        ];

        if ($this->tempThumbnail) {
            $updateData['thumbnail'] = $this->tempThumbnail->store('itineraries', 'public');
        }

        $itinerary->update($updateData);

        $currentDayIds = $itinerary->days()->pluck('id')->toArray();
        $submittedDayIds = collect($this->selectedItinerary['days'])->pluck('id')->filter()->toArray();

        $daysToDelete = array_diff($currentDayIds, $submittedDayIds);
        $itinerary->days()->whereIn('id', $daysToDelete)->delete();

        foreach ($this->selectedItinerary['days'] as $index => $dayData) {
            $itinerary->days()->updateOrCreate(
                ['id' => $dayData['id'] ?? null],
                [
                    'title' => $dayData['title'],
                    'activities' => $dayData['activities'],
                    'day_number' => $index + 1
                ]
            );
        }

        $this->dispatch('notify', ['type' => 'success', 'message' => 'Đã cập nhật lịch trình!']);
        $this->dispatch('itineraryUpdated');
        $this->closeModal();
    }
};
?>

<div>
    @if($showModal)
        <div class="fixed inset-0 z-[100] flex items-center justify-center p-3 sm:p-4 bg-gray-950/70 backdrop-blur-sm animate-fade-in">
            <div class="bg-white w-full max-w-7xl rounded-[2rem] sm:rounded-[2.5rem] shadow-2xl max-h-[90vh] overflow-hidden flex flex-col border border-gray-100 relative" @click.away="closeModal()">

                <!-- Modal Header -->
                <div class="px-6 py-4 sm:px-8 sm:py-6 border-b border-gray-100 flex justify-between items-center bg-gray-50/80 shrink-0">
                    <h3 class="text-lg sm:text-xl font-black text-gray-900 uppercase tracking-tight">Chỉnh sửa lịch trình</h3>
                    <button wire:click="closeModal" class="w-9 h-9 flex items-center justify-center rounded-full bg-gray-200/60 hover:bg-gray-200 text-gray-600 hover:text-gray-900 transition-colors text-xl font-bold">&times;</button>
                </div>

                <!-- Modal Body (Scrollable) -->
                <div class="p-4 sm:p-8 space-y-6 sm:space-y-8 flex-1 overflow-y-auto custom-scrollbar">

                    <!-- General Info Section -->
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 sm:gap-8">
                        <div class="lg:col-span-1">
                            <label class="block text-[11px] font-black text-gray-400 uppercase tracking-[0.2em] mb-2 sm:mb-3 ml-1">Ảnh bìa</label>
                            <label class="w-full aspect-video flex flex-col items-center justify-center border-2 border-dashed border-gray-200 rounded-2xl cursor-pointer hover:border-rose-400 hover:bg-rose-50 transition-all overflow-hidden relative shadow-sm">
                                @if($tempThumbnail)
                                    <img src="{{ $tempThumbnail->temporaryUrl() }}" class="w-full h-full object-cover">
                                @elseif(!empty($selectedItinerary['thumbnail']))
                                    <img src="{{ asset('storage/' . $selectedItinerary['thumbnail']) }}" class="w-full h-full object-cover">
                                @else
                                    <i class="fa-solid fa-image text-gray-300 text-2xl"></i>
                                @endif
                                <input type="file" wire:model="tempThumbnail" class="hidden">
                            </label>
                        </div>
                        <div class="lg:col-span-2 space-y-4">
                            <div>
                                <label class="text-[11px] font-black text-gray-400 uppercase tracking-[0.2em] ml-1">Tiêu đề</label>
                                <input type="text" wire:model="selectedItinerary.title" class="w-full mt-1 px-4 py-3 sm:px-6 sm:py-4 bg-gray-50 border border-gray-200/60 rounded-2xl text-gray-900 font-bold focus:ring-2 focus:ring-rose-500/20 text-xs sm:text-sm">
                            </div>
                            <div>
                                <label class="text-[11px] font-black text-gray-400 uppercase tracking-[0.2em] ml-1">Mô tả</label>
                                <textarea wire:model="selectedItinerary.description" rows="3" class="w-full mt-1 px-4 py-3 sm:px-6 sm:py-4 bg-gray-50 border border-gray-200/60 rounded-2xl text-gray-700 font-medium focus:ring-2 focus:ring-rose-500/20 resize-none text-xs sm:text-sm"></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Days List Section -->
                    <div class="space-y-6">
                        @foreach($selectedItinerary['days'] ?? [] as $index => $day)
                            <div class="bg-gray-50/60 p-4 sm:p-6 rounded-3xl border border-gray-200/60 relative group shadow-sm">
                                <button type="button" wire:click="deleteDay({{ $index }})" class="absolute top-4 right-4 sm:top-6 sm:right-6 w-8 h-8 rounded-full bg-white shadow-sm flex items-center justify-center text-gray-400 hover:text-rose-500 hover:bg-rose-50 transition-all">
                                    <i class="fa-solid fa-trash text-xs"></i>
                                </button>

                                <h4 class="text-xs sm:text-sm font-black text-gray-800 uppercase mb-3 tracking-wider">Ngày {{ $day['day_number'] }}</h4>
                                <input type="text" wire:model="selectedItinerary.days.{{$index}}.title" placeholder="Tiêu đề ngày..." class="w-full px-4 py-3 bg-white border border-gray-200 rounded-xl mb-4 text-xs sm:text-sm font-semibold shadow-sm">

                                <div class="space-y-3">
                                    @foreach($day['activities'] ?? [] as $actIndex => $activity)
                                        <div class="p-3 sm:p-4 bg-white border border-slate-200/80 rounded-2xl space-y-3 shadow-xs">

                                            <!-- Mobile Responsive Activity Controls Row -->
                                            <div class="flex flex-col sm:grid sm:grid-cols-12 gap-2.5 items-stretch sm:items-center">
                                                <div class="flex gap-2 sm:contents">
                                                    <input type="text" wire:model="selectedItinerary.days.{{$index}}.activities.{{$actIndex}}.time" placeholder="08:00" class="w-24 sm:w-auto sm:col-span-3 border-slate-200 rounded-xl text-xs font-bold px-3 py-2 bg-slate-50">

                                                    <div class="flex-1 sm:col-span-5 relative"
                                                        x-data="{
                                                            open: false,
                                                            selected: '{{ $selectedItinerary['days'][$index]['activities'][$actIndex]['activity_type'] ?? 'sightseeing' }}'
                                                        }">

                                                        <button type="button" @click="open = !open"
                                                            class="w-full flex items-center justify-between px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium hover:border-rose-400 transition-all">
                                                            <span class="truncate">
                                                                {{ config('activities.types')[$selectedItinerary['days'][$index]['activities'][$actIndex]['activity_type']]['label'] ?? 'Chọn loại' }}
                                                            </span>
                                                            <i class="fa-solid fa-chevron-down text-[10px] text-slate-400"></i>
                                                        </button>

                                                        <div x-show="open" @click.outside="open = false"
                                                            class="absolute z-50 w-full mt-1 bg-white border border-slate-100 rounded-xl shadow-xl py-1 max-h-48 overflow-y-auto"
                                                            style="display: none;">
                                                            @foreach(config('activities.types') as $value => $info)
                                                                <div @click="selected = '{{ $value }}'; open = false; $wire.set('selectedItinerary.days.{{$index}}.activities.{{$actIndex}}.activity_type', '{{ $value }}')"
                                                                    class="px-3 py-2 text-xs cursor-pointer hover:bg-rose-50 hover:text-rose-600 flex items-center gap-2">
                                                                    <i class="fa-solid {{ $info['icon'] }} w-4 text-center"></i>
                                                                    <span class="font-medium">{{ __($info['label']) }}</span>
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    </div>
                                                </div>

                                                <button type="button" wire:click="deleteActivity({{$index}}, {{$actIndex}})" class="self-end sm:self-center sm:col-span-4 text-[11px] text-rose-500 hover:text-rose-700 font-bold flex items-center gap-1.5 px-2 py-1 bg-rose-50/60 sm:bg-transparent rounded-lg">
                                                    <i class="fa-solid fa-trash"></i> <span>Xóa hoạt động</span>
                                                </button>
                                            </div>

                                            <textarea wire:model="selectedItinerary.days.{{$index}}.activities.{{$actIndex}}.content"
                                                    placeholder="Mô tả chi tiết hoạt động..."
                                                    class="w-full border-slate-200 bg-slate-50/50 rounded-xl text-xs p-3 focus:bg-white transition-all" rows="2"></textarea>

                                            <!-- Image Upload Area -->
                                            <div class="flex flex-col sm:flex-row items-start sm:items-center gap-3 pt-1">
                                                <label class="w-full sm:w-auto cursor-pointer bg-slate-50 border border-dashed border-slate-300 rounded-xl px-4 py-2.5 text-center hover:border-rose-400 hover:bg-rose-50 transition-all">
                                                    <span class="text-[11px] font-bold text-slate-600 flex items-center justify-center gap-1.5">
                                                        <i class="fa-solid fa-camera text-rose-500"></i> Chọn ảnh hoạt động
                                                    </span>
                                                    <input
                                                        type="file"
                                                        multiple
                                                        class="hidden"
                                                        x-on:change="
                                                            $wire.uploadMultiple('tempActivityUpload', $event.target.files, (uploadedFilename) => {
                                                                $wire.handleFileUpload({{ $index }}, {{ $actIndex }})
                                                            })
                                                        "
                                                    >
                                                </label>

                                                <div class="flex gap-2 flex-wrap">
                                                    @php
                                                        $thumbnails = $activity['thumbnail'] ?? [];
                                                    @endphp
                                                    @if(!empty($thumbnails) && is_array($thumbnails))
                                                        @foreach($thumbnails as $item)
                                                            @if($item instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile)
                                                                <img src="{{ $item->temporaryUrl() }}" class="w-12 h-12 object-cover rounded-xl border shadow-xs">
                                                            @elseif(is_string($item))
                                                                <img src="{{ asset('storage/' . $item) }}" class="w-12 h-12 object-cover rounded-xl border shadow-xs">
                                                            @endif
                                                        @endforeach
                                                    @endif
                                                </div>
                                            </div>

                                        </div>
                                    @endforeach
                                    <button type="button" wire:click="addActivity({{ $index }})" class="text-xs font-black text-rose-500 hover:text-rose-600 bg-rose-50/50 hover:bg-rose-50 px-4 py-2.5 rounded-xl transition-all block w-full text-center border border-rose-100/60">+ Thêm hoạt động mới</button>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <button type="button" wire:click="addDay" class="w-full py-4 border-2 border-dashed border-gray-200 rounded-2xl text-gray-500 font-bold hover:border-rose-400 hover:text-rose-500 hover:bg-rose-50/30 transition-all text-xs uppercase tracking-wider">
                        + Thêm ngày mới vào lịch trình
                    </button>
                </div>

                <!-- Modal Footer Actions -->
                <div class="px-6 py-4 sm:px-8 sm:py-5 border-t border-gray-100 flex items-center justify-end gap-3 bg-gray-50/80 shrink-0">
                    <button wire:click="closeModal" class="flex-1 sm:flex-none px-6 py-3 text-xs font-black uppercase tracking-widest text-gray-400 hover:text-gray-900 bg-white border border-gray-200/80 rounded-xl transition-all">Hủy</button>
                    <button wire:click="saveChanges" class="flex-1 sm:flex-none px-8 py-3 bg-rose-500 text-white rounded-xl text-xs font-black uppercase tracking-widest hover:bg-rose-600 shadow-lg shadow-rose-200 transition-all active:scale-95">Lưu Thay Đổi</button>
                </div>
            </div>
        </div>
    @endif
</div>
