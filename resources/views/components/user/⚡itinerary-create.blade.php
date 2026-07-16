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
        // Luôn đảm bảo cấu trúc mảng được khởi tạo đầy đủ
        $this->days = [
            [
                'day_number' => 1,
                'title' => '',
                'activities' => [] // Khởi tạo rỗng để tránh lỗi key
            ]
        ];
    }

    public function addDay()
    {
        // Đảm bảo count chính xác và cấu trúc đầy đủ
        $this->days[] = [
            'day_number' => count($this->days) + 1,
            'title' => '',
            'activities' => [] // Luôn khởi tạo mảng rỗng cho activities
        ];
    }

    public function addActivity($dayIndex) {
        $this->days[$dayIndex]['activities'][] = [
            'time' => '',
            'activity_type' => 'sightseeing',
            'thumbnail' => '',
            'content' => ''
        ];
    }

    public function updated($key, $value)
    {
        // Kiểm tra nếu key liên quan đến upload ảnh (ví dụ: days.0.activities.0.thumbnail_upload)
        if (str_contains($key, 'thumbnail_upload')) {
            // Tách chuỗi key để lấy index của ngày và hoạt động
            // Key dạng: days.0.activities.0.thumbnail_upload
            $parts = explode('.', $key);
            $dayIndex = $parts[1];     // 0
            $actIndex = $parts[3];     // 0

            // Kiểm tra xem file có tồn tại không
            if ($this->days[$dayIndex]['activities'][$actIndex]['thumbnail_upload']) {
                // Upload và lưu đường dẫn
                $path = $this->days[$dayIndex]['activities'][$actIndex]['thumbnail_upload']->store('itineraries', 'public');

                // Cập nhật lại đường dẫn vào mảng activities
                $this->days[$dayIndex]['activities'][$actIndex]['thumbnail'] = $path;
            }
        }
    }

    public function save() {
        $this->validate([
            'title' => 'required|min:5',
            'thumbnail' => 'nullable|image|max:1024',
            'days.*.title' => 'required'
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
    }

};
?>

<div class="max-w-4xl mx-auto py-8">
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

        <a href="{{ route('user.itinerary') }}"
        class="flex items-center gap-2 px-4 py-2 bg-white border border-slate-200 rounded-xl text-slate-600 font-bold text-sm hover:border-rose-200 hover:text-rose-500 transition-all shadow-sm">
            <i class="fa-solid fa-list-ul"></i>
            <span>Danh sách</span>
        </a>
    </div>
    <form wire:submit.prevent="save" class="space-y-6">
        <!-- Thông tin chung -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
            <div class="mb-4">
                <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Ảnh bìa lịch trình</label>
                <div class="flex items-center gap-4">
                    <label class="w-32 h-32 flex flex-col items-center justify-center border-2 border-dashed border-slate-300 rounded-2xl cursor-pointer hover:border-rose-500 transition-all">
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
            </div>

            <!-- Tiêu đề (Nổi bật hơn với màu chữ đậm) -->
            <div class="border-b border-slate-100 pb-4">
                <input type="text" wire:model="title"
                    placeholder="Tên lịch trình (Ví dụ: Tour Hà Giang 3N2Đ)"
                    class="w-full text-lg font-black text-slate-800 placeholder-slate-400 border-none focus:ring-0 p-0">
            </div>

            <!-- Mô tả (Thêm khung bao quanh nhẹ) -->
            <div class="bg-slate-50/50 p-4 rounded-xl border border-slate-100">
                <textarea wire:model="description"
                    rows="3"
                    placeholder="Viết mô tả ngắn gọn cho lịch trình..."
                    class="w-full bg-transparent border-none focus:ring-0 text-sm font-medium text-slate-600 placeholder-slate-400 p-0 resize-none"></textarea>
            </div>
        </div>

        <!-- Danh sách các ngày -->
        @foreach($days as $index => $day)
            <div wire:key="day-{{ $index }}" class="bg-white p-6 rounded-2xl border border-slate-100 space-y-4">
                <h3 class="font-bold text-slate-800">Ngày {{ $day['day_number'] }}</h3>
                <input type="text" wire:model="days.{{$index}}.title" placeholder="Tiêu đề ngày (VD: Khám phá Cao nguyên đá)" class="w-full border-slate-200 rounded-xl">

                <div class="space-y-3">
                    @foreach($day['activities'] as $actIndex => $activity)
                        <div wire:key="act-{{ $index }}-{{ $actIndex }}" class="bg-white border border-slate-100 rounded-xl p-4 space-y-3">
                            <div class="grid grid-cols-12 gap-2 items-center">
                                <!-- Giờ -->
                                <input type="text" wire:model="days.{{$index}}.activities.{{$actIndex}}.time"
                                    placeholder="08:00" class="col-span-2 border-slate-200 rounded-lg text-xs">

                                <div class="relative col-span-3"
                                    x-data="{ open: false, selected: '{{ $days[$index]['activities'][$actIndex]['activity_type'] ?? 'sightseeing' }}' }">

                                    <!-- Nút hiển thị -->
                                    <button type="button" @click="open = !open"
                                        class="w-full flex items-center justify-between px-3 py-2 bg-white border border-slate-200 rounded-lg text-xs font-medium hover:border-rose-400 transition-all">

                                        <!-- Thay đổi ở đây: dùng mảng config để hiển thị nhãn -->
                                        <span>
                                            {{ config('activities.types')[$days[$index]['activities'][$actIndex]['activity_type']]['label'] ?? 'Chọn loại' }}
                                        </span>

                                        <i class="fa-solid fa-chevron-down text-[10px] text-slate-400"></i>
                                    </button>

                                    <!-- Danh sách chọn -->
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

                                <!-- Upload Ảnh -->
                                <div class="col-span-7 flex items-center gap-2">
                                    <label class="flex-1 cursor-pointer bg-slate-50 border border-dashed border-slate-300 rounded-lg p-2 text-center">
                                        <span class="text-[10px] text-slate-500">
                                            {{ isset($days[$index]['activities'][$actIndex]['thumbnail']) ? 'Đã chọn ảnh' : '📷 Chọn ảnh' }}
                                        </span>
                                        <input type="file" wire:model="days.{{$index}}.activities.{{$actIndex}}.thumbnail_upload" class="hidden">
                                    </label>

                                    @if(isset($days[$index]['activities'][$actIndex]['thumbnail_upload']) && is_object($days[$index]['activities'][$actIndex]['thumbnail_upload']))
                                        {{-- Hiển thị ảnh đang upload tạm thời --}}
                                        <img src="{{ $days[$index]['activities'][$actIndex]['thumbnail_upload']->temporaryUrl() }}" class="w-10 h-10 object-cover rounded-lg">
                                    @endif
                                </div>
                            </div>

                            <!-- THÊM: Ô nhập nội dung -->
                            <textarea wire:model="days.{{$index}}.activities.{{$actIndex}}.content"
                                placeholder="Mô tả chi tiết hoạt động này..."
                                class="w-full border-slate-200 rounded-lg text-sm" rows="2"></textarea>
                        </div>
                    @endforeach
                    <button type="button" wire:click="addActivity({{$index}})" class="text-xs text-rose-500 font-bold px-2">+ Thêm hoạt động</button>
                </div>
            </div>
        @endforeach

        <button type="button" wire:click="addDay" class="bg-slate-200 px-4 py-2 rounded-xl text-xs font-bold uppercase tracking-wider">Thêm ngày</button>
        <button type="submit" class="bg-rose-500 text-white px-6 py-3 rounded-xl font-black uppercase tracking-widest">Lưu Lịch Trình</button>
    </form>
</div>
