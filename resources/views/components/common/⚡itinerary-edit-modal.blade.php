<?php

use Livewire\Component;
use App\Models\Itinerary;
use App\Services\Itinerary\ItineraryService;
use App\Services\Media\ImageUploadService;
use Livewire\WithFileUploads;
use Livewire\Attributes\On;

new class extends Component
{
    use WithFileUploads;

    public $showModal = false;
    public $tempThumbnail;
    public $tempActivityUpload;
    public $selectedItinerary;

    protected ItineraryService $itineraries;

    public function boot(ItineraryService $itineraries)
    {
        $this->itineraries = $itineraries;
    }

    #[On('openItineraryEditModal')]
    public function openModal($id)
    {
        $itinerary = Itinerary::with('days')->findOrFail($id);
        $this->authorize('update', $itinerary);

        $this->selectedItinerary = $itinerary->toArray();
        foreach ($this->selectedItinerary['days'] as &$day) {
            foreach (array_keys($day['activities'] ?? []) as $index) {
                unset($day['activities'][$index]['thumbnail_upload']);
            }
        }
        unset($day);
        $this->showModal = true;
        $this->resetValidation();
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

            $itinerary = Itinerary::findOrFail($this->selectedItinerary['id']);
            $this->authorize('update', $itinerary);
            $this->selectedItinerary['days'][$dayIndex]['activities'][$actIndex]['thumbnail_upload'] = $files;

            $this->tempActivityUpload = null;
        }
    }

    public function saveChanges()
    {
        $itinerary = Itinerary::findOrFail($this->selectedItinerary['id']);
        $this->authorize('update', $itinerary);
        $this->validate([
            'tempThumbnail' => ImageUploadService::rules('itinerary_cover', required: false),
            'selectedItinerary.days.*.activities.*.thumbnail_upload.*' => ImageUploadService::rules('itinerary_activity'),
        ]);

        $this->itineraries->update(
            $itinerary,
            ['title' => $this->selectedItinerary['title'], 'description' => $this->selectedItinerary['description']],
            $this->selectedItinerary['days'],
            $this->tempThumbnail ?: null,
        );

        $this->dispatch('notify', ['type' => 'success', 'message' => 'Đã cập nhật lịch trình!']);
        $this->dispatch('itineraryUpdated');
        $this->closeModal();
    }
};
?>

<div>
    @if($showModal)
        <div class="fixed inset-0 z-[100] flex items-center justify-center p-3 sm:p-4 bg-ink/70 backdrop-blur-sm"
             role="dialog" aria-modal="true" aria-labelledby="itin-edit-title"
             x-data x-init="$nextTick(() => document.getElementById('itin-edit-name')?.focus())"
             @keydown.escape.window="$wire.closeModal()">
            <div class="relative flex max-h-[92vh] w-full max-w-5xl flex-col overflow-hidden rounded-[1.75rem] bg-white shadow-2xl ring-1 ring-ink/5" @click.away="$wire.closeModal()">

                <!-- Modal Header -->
                <div class="ck-paper flex shrink-0 items-center justify-between border-b-2 border-dashed border-paper-300 px-5 py-4 sm:px-8">
                    <h3 id="itin-edit-title" class="ck-heading text-xl sm:text-2xl"><i class="fa-solid fa-book-open mr-2 text-rose-500" aria-hidden="true"></i>{{ __('16c0a4b0-8b4f-4d80-8582-145d1a95ffd1') }}</h3>
                    <button type="button" wire:click="closeModal" aria-label="{{ __('b4640c3f-6f8a-4043-b9df-eda1749f1ae1') }}" class="ck-focus flex h-10 w-10 items-center justify-center rounded-full bg-white text-ink/60 shadow-sm ring-1 ring-ink/10 transition hover:text-rose-600"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                </div>

                <!-- Modal Body (Scrollable) -->
                <div class="p-4 sm:p-8 space-y-6 sm:space-y-8 flex-1 overflow-y-auto custom-scrollbar">

                    <!-- General Info Section -->
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 sm:gap-8">
                        <div class="lg:col-span-1">
                            <p class="mb-2 ml-1 text-xs font-bold text-ink/60">Ảnh bìa</p>
                            @php try { $tempCoverUrl = $tempThumbnail ? $tempThumbnail->temporaryUrl() : null; } catch (\Throwable $e) { $tempCoverUrl = null; } @endphp
                            <label class="relative flex aspect-video w-full cursor-pointer flex-col items-center justify-center overflow-hidden rounded-2xl border-2 border-dashed border-paper-300 bg-paper-50 shadow-sm transition hover:border-rose-400 focus-within:ring-2 focus-within:ring-rose-500">
                                <span wire:loading.flex wire:target="tempThumbnail" class="absolute inset-0 z-10 items-center justify-center bg-white/80" role="status"><i class="fa-solid fa-spinner fa-spin text-xl text-rose-500" aria-hidden="true"></i></span>
                                <span class="sr-only">{{ __('01273208-3d99-47e8-8453-e70d52e6c18b') }}</span>
                                @if($tempCoverUrl)
                                    <img src="{{ $tempCoverUrl }}" alt="" class="w-full h-full object-cover">
                                @elseif(!empty($selectedItinerary['thumbnail']))
                                    <x-common.responsive-image :path="$selectedItinerary['thumbnail']" sizes="(min-width: 1024px) 320px, 100vw" class="w-full h-full object-cover" />
                                @else
                                    <i class="fa-solid fa-image text-gray-300 text-2xl"></i>
                                @endif
                                <input type="file" {!! image_upload_attributes('itinerary_cover') !!} wire:model="tempThumbnail" class="sr-only" accept=".jpg,.jpeg,.png,.webp,.gif">
                            </label>
                        </div>
                        <div class="lg:col-span-2 space-y-4">
                            <div>
                                <label for="itin-edit-name" class="ml-1 text-xs font-bold text-ink/60">Tiêu đề</label>
                                <input id="itin-edit-name" type="text" wire:model="selectedItinerary.title" class="mt-1 w-full rounded-2xl border-paper-300 bg-paper-50 px-4 py-3 font-display text-lg font-semibold text-ink transition focus:border-rose-400 focus:bg-white focus:ring-4 focus:ring-rose-500/10">
                            </div>
                            <div>
                                <label for="itin-edit-desc" class="ml-1 text-xs font-bold text-ink/60">Mô tả</label>
                                <textarea id="itin-edit-desc" wire:model="selectedItinerary.description" rows="3" class="w-full mt-1 px-4 py-3 sm:px-6 sm:py-4 bg-gray-50 border border-gray-200/60 rounded-2xl text-gray-700 font-medium focus:ring-2 focus:ring-rose-500/20 resize-none text-xs sm:text-sm"></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Days List Section -->
                    <div class="space-y-6">
                        @foreach($selectedItinerary['days'] ?? [] as $index => $day)
                            <div wire:key="edit-day-{{ $index }}" class="relative rounded-3xl bg-paper-50 p-4 shadow-sm ring-1 ring-paper-200 sm:p-6">
                                <button type="button" wire:click="deleteDay({{ $index }})"
                                    @if(!empty($day['activities'])) wire:confirm="{{ __('4731be16-30e3-4fd2-b622-bb1196ba2525') }}" @endif
                                    aria-label="{{ __('a96f27e0-18ed-4a42-9915-55d594dfa086', ['n' => $day['day_number']]) }}"
                                    class="absolute top-4 right-4 sm:top-6 sm:right-6 w-9 h-9 rounded-full bg-white shadow-sm flex items-center justify-center text-ink/40 hover:text-rose-500 hover:bg-rose-50 transition-all focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500">
                                    <i class="fa-regular fa-trash-can text-xs" aria-hidden="true"></i>
                                </button>

                                <h4 class="mb-3 flex items-baseline gap-2 text-ink"><span class="text-[10px] font-bold uppercase tracking-[0.25em] text-ink/40">Ngày</span><span class="font-display text-3xl font-semibold text-rose-500 tabular-nums">{{ str_pad($day['day_number'], 2, '0', STR_PAD_LEFT) }}</span></h4>
                                <label for="itin-edit-day-{{ $index }}" class="sr-only">{{ __('853fe1df-fbde-47ca-9044-a84a2743a15c', ['n' => $day['day_number']]) }}</label>
                                <input id="itin-edit-day-{{ $index }}" type="text" wire:model="selectedItinerary.days.{{$index}}.title" placeholder="Tiêu đề ngày..." class="w-full px-4 py-3 bg-white border border-gray-200 rounded-xl mb-4 text-xs sm:text-sm font-semibold shadow-sm">

                                <div class="space-y-3">
                                    @foreach($day['activities'] ?? [] as $actIndex => $activity)
                                        <div class="p-3 sm:p-4 bg-white border border-slate-200/80 rounded-2xl space-y-3 shadow-xs">

                                            <!-- Mobile Responsive Activity Controls Row -->
                                            <div class="flex flex-col sm:grid sm:grid-cols-12 gap-2.5 items-stretch sm:items-center">
                                                <div class="flex gap-2 sm:contents">
                                                    <input type="time" aria-label="{{ __('71442b08-32fd-4de5-a8bd-af01863fc47e') }}" wire:model="selectedItinerary.days.{{$index}}.activities.{{$actIndex}}.time" class="w-[8.75rem] sm:w-auto sm:col-span-3 border-paper-300 rounded-xl font-mono text-sm font-bold px-3 py-2 bg-white">

                                                    <select aria-label="{{ __('2db0e107-af3a-4cf1-bb22-93e6b4ecb9bf') }}" wire:model.live="selectedItinerary.days.{{$index}}.activities.{{$actIndex}}.activity_type"
                                                        class="flex-1 sm:col-span-5 rounded-xl border-paper-300 bg-white px-3 py-2 text-sm font-semibold text-ink focus:border-rose-400 focus:ring-4 focus:ring-rose-500/10">
                                                        @foreach(config('activities.types') as $value => $info)
                                                            <option value="{{ $value }}">{{ __($info['label']) }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>

                                                <button type="button" wire:click="deleteActivity({{$index}}, {{$actIndex}})" aria-label="{{ __('b9fde1d2-1484-4204-95dd-85854df6d535', ['n' => $actIndex + 1]) }}" class="self-end sm:self-center sm:col-span-4 text-[11px] text-rose-500 hover:text-rose-700 font-bold flex items-center gap-1.5 px-2 py-1 bg-rose-50/60 sm:bg-transparent rounded-lg">
                                                    <i class="fa-solid fa-trash" aria-hidden="true"></i> <span aria-hidden="true">Xóa hoạt động</span>
                                                </button>
                                            </div>

                                            <textarea aria-label="{{ __('3a10e9a4-2cb8-4082-907b-a91cc62a66b0') }}" wire:model="selectedItinerary.days.{{$index}}.activities.{{$actIndex}}.content"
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
                                                        {!! image_upload_attributes('itinerary_activity') !!}
                                                        multiple
                                                        accept=".jpg,.jpeg,.png,.webp,.gif"
                                                        class="sr-only"
                                                        x-on:change="
                                                            $wire.uploadMultiple('tempActivityUpload', $event.target.files, (uploadedFilename) => {
                                                                $wire.handleFileUpload({{ $index }}, {{ $actIndex }})
                                                            })
                                                        "
                                                    >
                                                </label>

                                                <div class="flex gap-2 flex-wrap">
                                                    @php
                                                        $thumbnails = $activity['thumbnail_upload'] ?? $activity['thumbnail'] ?? [];
                                                    @endphp
                                                    @if(!empty($thumbnails) && is_array($thumbnails))
                                                        @foreach($thumbnails as $item)
                                                            @if($item instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile)
                                                                @php try { $actPreview = $item->temporaryUrl(); } catch (\Throwable $e) { $actPreview = null; } @endphp
                                                                @if($actPreview)<img src="{{ $actPreview }}" alt="" class="w-12 h-12 object-cover rounded-xl border shadow-xs">@endif
                                                            @elseif(is_string($item))
                                                                <x-common.responsive-image :path="$item" sizes="48px" onerror="this.remove()" class="w-12 h-12 object-cover rounded-xl border shadow-xs" />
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
                <div class="flex shrink-0 items-center justify-end gap-3 border-t border-paper-300 bg-paper-50 px-5 py-4 sm:px-8">
                    <button type="button" wire:click="closeModal" class="ck-focus flex-1 rounded-xl bg-white px-6 py-3 text-sm font-bold text-ink/60 ring-1 ring-ink/10 transition hover:text-ink sm:flex-none">Hủy</button>
                    <button type="button" wire:click="saveChanges" wire:loading.attr="disabled" wire:target="saveChanges, tempThumbnail"
                        class="ck-focus inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-rose-500 px-8 py-3 text-sm font-bold text-white shadow-lg shadow-rose-500/25 transition hover:bg-rose-600 active:scale-95 disabled:opacity-70 sm:flex-none">
                        <i wire:loading wire:target="saveChanges" class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                        <span wire:loading.remove wire:target="saveChanges">Lưu thay đổi</span>
                        <span wire:loading wire:target="saveChanges">{{ __('4ff51369-a35c-487f-a477-928135363866') }}</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
