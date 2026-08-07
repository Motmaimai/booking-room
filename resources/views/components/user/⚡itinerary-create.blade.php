<?php

use Livewire\Component;
use App\Models\Itinerary;
use App\Models\ItineraryDay;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public $title = '';
    public $thumbnail = '';
    public $description = '';
    public $days = [
        ['day_number' => 1, 'title' => '', 'activities' => []]
    ];

    public function mount() {
        $this->days = [
            [
                'day_number' => 1,
                'title' => '',
                'activities' => []
            ]
        ];
    }

    public function addDay()
    {
        $this->days[] = [
            'day_number' => count($this->days) + 1,
            'title' => '',
            'activities' => []
        ];
    }

    public function deleteDay($index)
    {
        unset($this->days[$index]);

        $this->days = array_values($this->days);

        foreach ($this->days as $i => &$day) {
            $day['day_number'] = $i + 1;
        }
    }

    public function addActivity($dayIndex) {
        $this->days[$dayIndex]['activities'][] = [
            'time' => '',
            'activity_type' => 'sightseeing',
            'thumbnail' => '',
            'content' => ''
        ];
    }

    public function deleteActivity($dayIndex, $actIndex)
    {
        unset($this->days[$dayIndex]['activities'][$actIndex]);

        $this->days[$dayIndex]['activities'] = array_values($this->days[$dayIndex]['activities']);
    }

    public function updated($key, $value)
    {
        if (str_contains($key, 'thumbnail_upload')) {
            $parts = explode('.', $key);
            $dayIndex = $parts[1];
            $actIndex = $parts[3];

            $files = $this->days[$dayIndex]['activities'][$actIndex]['thumbnail_upload'];

            if ($files) {
                $paths = [];
                foreach ($files as $file) {
                    $paths[] = $file->store('itineraries', 'public');
                }
                $this->days[$dayIndex]['activities'][$actIndex]['thumbnail'] = $paths;
            }
        }
    }

    public function save() {

        $this->validate([
            'title' => 'required|min:5',
            'thumbnail' => 'nullable|image|max:1024',
            'days.*.title' => 'required'
        ], [
            'title.required' => 'Bạn chưa nhập tiêu đề lịch trình.',
            'title.min' => 'Tiêu đề lịch trình phải có ít nhất 5 ký tự.',

            'thumbnail.image' => 'Ảnh bìa phải là một tệp hình ảnh hợp lệ.',
            'thumbnail.max' => 'Ảnh bìa không được vượt quá 1MB.',

            'days.*.title.required' => 'Tiêu đề của mỗi ngày không được để trống.',
        ]);

        $path = null;
        if ($this->thumbnail) {
            $path = $this->thumbnail->store('itineraries', 'public');
        }

        $itinerary = Itinerary::create([
            'user_id' => Auth::id(),
            'title' => $this->title,
            'slug' => Str::slug($this->title) . '-' . Str::random(5),
            'total_days' => count($this->days),
            'description' => $this->description,
            'thumbnail' => $path
        ]);

        foreach ($this->days as $day) {
            ItineraryDay::create([
                'itinerary_id' => $itinerary->id,
                'day_number' => $day['day_number'],
                'title' => $day['title'],
                'activities' => $day['activities']
            ]);
        }

        $this->dispatch('notify', message: __('Thêm lịch trình du lịch thành công !').' 🎉', type: 'info');
        return redirect()->to('/user/dashboard');
    }

};
?>

<div class="max-w-4xl mx-auto">
    <div class="flex justify-between items-center mb-8">
        <div class="flex items-center gap-4">
            <a href="{{ route('user.dashboard') }}"
            class="w-10 h-10 bg-white border border-slate-200 rounded-xl flex items-center justify-center text-slate-500 hover:text-rose-500 hover:border-rose-200 transition-all shadow-sm">
                <i class="fa-solid fa-arrow-left text-sm"></i>
            </a>
            <div>
                <h1 class="text-2xl font-black text-slate-800 uppercase tracking-tight">Tạo lịch trình mới</h1>
                <p class="text-slate-400 text-sm font-medium">Chia sẻ hành trình của bạn với mọi người.</p>
            </div>
        </div>
    </div>
    <form wire:submit.prevent="save" class="space-y-6">
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">

            <div class="mb-4">
                <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Ảnh bìa lịch trình</label>
                <div class="flex items-center gap-4">
                    <label class="w-32 h-32 flex flex-col items-center justify-center border-2 border-dashed border-slate-300 rounded-2xl cursor-pointer hover:border-rose-500 transition-all relative overflow-hidden bg-slate-50">

                        <div wire:loading wire:target="thumbnail" class="absolute inset-0 bg-white/80 flex flex-col items-center justify-center z-10">
                            <i class="fa-solid fa-spinner fa-spin text-rose-500 text-2xl mb-1"></i>
                            <span class="text-[10px] font-bold text-rose-500">Đang tải...</span>
                        </div>

                        @if($thumbnail)
                            <img src="{{ $thumbnail->temporaryUrl() }}" class="w-full h-full object-cover rounded-2xl">
                        @else
                            <i class="fa-solid fa-image text-slate-300 text-2xl mb-1"></i>
                            <span class="text-[10px] text-slate-400">Chọn ảnh</span>
                        @endif

                        <input type="file" wire:model="thumbnail" class="hidden">
                    </label>
                    <p class="text-[10px] text-slate-400">Định dạng: JPG, PNG. <br> Kích thước tối đa: 1MB.</p>
                </div>
                @error('thumbnail') <span class="text-xs text-red-500 font-bold mt-2 block">{{ $message }}</span> @enderror
            </div>

            <div>
                <input type="text" wire:model="title"
                    placeholder="Tên lịch trình (Ví dụ: Tour Hà Giang 3N2Đ)"
                    class="w-full text-lg font-black text-slate-800 placeholder-slate-400 px-4 py-3 rounded-xl border border-slate-200 focus:border-rose-500 focus:ring-2 focus:ring-rose-100 transition-all">
                @error('title') <span class="text-xs text-red-500 font-bold mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div class="bg-slate-50/50 p-4 rounded-xl border border-slate-100">
                <textarea wire:model="description"
                    rows="3"
                    placeholder="Viết mô tả ngắn gọn cho lịch trình..."
                    class="w-full bg-transparent border-none focus:ring-0 text-sm font-medium text-slate-600 placeholder-slate-400 p-0 resize-none"></textarea>
            </div>
        </div>

        @foreach($days as $index => $day)
            <div wire:key="day-{{ $index }}" class="bg-white p-6 rounded-2xl border border-slate-100 space-y-4 relative">
                @if(count($days) > 1)
                    <button type="button" wire:click="deleteDay({{ $index }})"
                            class="absolute top-6 right-6 text-slate-300 hover:text-red-500 transition-colors">
                        <i class="fa-solid fa-trash-can"></i>
                    </button>
                @endif

                <h3 class="font-bold text-slate-800">Ngày {{ $day['day_number'] }}</h3>
                <input type="text" wire:model="days.{{$index}}.title" placeholder="Tiêu đề ngày (VD: Khám phá Cao nguyên đá)" class="w-full border-slate-200 rounded-xl">
                @error("days.$index.title") <span class="text-xs text-red-500 font-bold mt-1 block">{{ $message }}</span> @enderror
                <div class="space-y-3">
                    @foreach($day['activities'] as $actIndex => $activity)
                        <div wire:key="act-{{ $index }}-{{ $actIndex }}" class="bg-white border border-slate-100 rounded-xl p-4 space-y-3">
                            <div class="grid grid-cols-12 gap-2 items-center">
                                <input type="text" wire:model="days.{{$index}}.activities.{{$actIndex}}.time"
                                    placeholder="08:00" class="col-span-2 border-slate-200 rounded-lg text-xs">

                                <div class="relative col-span-3"
                                    x-data="{ open: false, selected: '{{ $days[$index]['activities'][$actIndex]['activity_type'] ?? 'sightseeing' }}' }">

                                    <button type="button" @click="open = !open"
                                        class="w-full flex items-center justify-between px-3 py-2 bg-white border border-slate-200 rounded-lg text-xs font-medium hover:border-rose-400 transition-all">

                                        <span>
                                            {{ config('activities.types')[$days[$index]['activities'][$actIndex]['activity_type']]['label'] ?? 'Chọn loại' }}
                                        </span>

                                        <i class="fa-solid fa-chevron-down text-[10px] text-slate-400"></i>
                                    </button>

                                    <div x-show="open" @click.outside="open = false"
                                        class="absolute z-50 w-full mt-1 bg-white border border-slate-100 rounded-lg shadow-xl py-1"
                                        style="display: none;">
                                        @foreach(config('activities.types') as $value => $info)
                                            <div @click="selected = '{{ $value }}'; open = false; $wire.set('days.{{$index}}.activities.{{$actIndex}}.activity_type', '{{ $value }}')"
                                                class="px-3 py-2 text-xs cursor-pointer hover:bg-rose-50 hover:text-rose-600 flex items-center gap-2">
                                                <i class="fa-solid {{ $info['icon'] }} w-4"></i>
                                                {{ __($info['label']) }}
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="col-span-5 flex items-center gap-2">
                                    <label class="flex-1 cursor-pointer bg-slate-50 border border-dashed border-slate-300 rounded-lg p-2 text-center relative overflow-hidden block">

                                        <div wire:loading wire:target="days.{{$index}}.activities.{{$actIndex}}.thumbnail_upload" class="absolute inset-0 bg-white/90 flex items-center justify-center gap-1.5 z-10">
                                            <i class="fa-solid fa-spinner fa-spin text-rose-500 text-xs"></i>
                                            <span class="text-[10px] font-bold text-rose-500">Đang tải...</span>
                                        </div>

                                        <span class="text-[10px] text-slate-500">📷 Chọn nhiều ảnh</span>
                                        <input type="file" wire:model="days.{{$index}}.activities.{{$actIndex}}.thumbnail_upload" multiple class="hidden">
                                    </label>

                                    @if(isset($days[$index]['activities'][$actIndex]['thumbnail_upload']) && is_array($days[$index]['activities'][$actIndex]['thumbnail_upload']))
                                        <div class="flex gap-1">
                                            @foreach($days[$index]['activities'][$actIndex]['thumbnail_upload'] as $tempImage)
                                                <img src="{{ $tempImage->temporaryUrl() }}" class="w-10 h-10 object-cover rounded-lg border">
                                            @endforeach
                                        </div>
                                    @endif
                                </div>


                                <button type="button" wire:click="deleteActivity({{$index}}, {{$actIndex}})"
                                        class="col-span-2 text-slate-400 hover:text-red-500 transition-colors">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </div>

                            <textarea wire:model="days.{{$index}}.activities.{{$actIndex}}.content"
                                placeholder="Mô tả chi tiết hoạt động này..."
                                class="w-full border-slate-200 rounded-lg text-sm" rows="2"></textarea>
                        </div>
                    @endforeach
                    <button type="button" wire:click="addActivity({{$index}})" class="text-xs text-rose-500 font-bold px-2">+ Thêm hoạt động</button>
                </div>
            </div>
        @endforeach
        <button type="button" wire:click="addDay"
            class="w-full py-4 border-2 border-dashed border-slate-300 rounded-2xl text-slate-600 hover:border-rose-500 hover:text-rose-500 font-bold text-xs uppercase tracking-wider transition-all flex items-center justify-center gap-2 bg-white shadow-sm">
            <i class="fa-solid fa-plus-circle text-base"></i> Thêm ngày mới
        </button>

        <div class="flex items-center justify-end gap-4 pt-4 border-t border-slate-100">
            <a href="{{ route('user.dashboard') }}" class="px-6 py-3 rounded-xl font-bold text-sm text-slate-500 hover:bg-slate-100 transition-all">
                Hủy
            </a>
            <button type="submit" class="bg-rose-500 hover:bg-rose-600 text-white px-8 py-3 rounded-xl font-black uppercase tracking-widest shadow-lg shadow-rose-500/20 transition-all">
                Lưu lịch trình
            </button>
        </div>

    </form>
</div>
