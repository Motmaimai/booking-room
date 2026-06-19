<?php

use Livewire\Component;
use App\Models\Hotel;
use App\Models\Amenity;
use Illuminate\Support\Facades\DB;

new class extends Component
{
    public Hotel $hotel;

    // Dữ liệu form chính
    public $selectedAmenities = [];
    public $checkin_time;
    public $checkout_time;

    // Dữ liệu cho ô thêm nhanh tiện ích
    public $isAdding = false;
    public $newName = '';
    public $newIcon = 'fa-solid fa-star';

    public $deleteId = null;

    public function mount(Hotel $hotel)
    {
        $this->hotel = $hotel;
        // Lấy danh sách ID các tiện ích hiện tại của khách sạn
        $this->selectedAmenities = $this->hotel->amenities()->pluck('amenities.id')->toArray();

        $this->checkin_time = $this->hotel->checkin_time ?? '14:00';
        $this->checkout_time = $this->hotel->checkout_time ?? '12:00';
    }

    public function createAmenity()
    {
        $this->validate(
            // 1. Mảng quy tắc (Rules)
            [
                'newName' => 'required|string|max:255|unique:amenities,name',
                'newIcon' => 'required|string',
            ],
            // 2. Mảng thông báo lỗi (Custom Messages)
            [
                'newName.required' => __('84690f9a-b7d1-4164-b561-df549aa073ff'),
                'newName.string'   => __('7b13a68e-15eb-4eb8-a1d7-f0ea2b52887e'),
                'newName.max'      => __('f22d5d3c-f097-41c4-a5b0-6eac5bfa8d71'),
                'newName.unique'   => __('17cb1099-e77a-4a36-a4d9-64987dbce7fa'),

                'newIcon.required' => __('37a5be8d-c254-4f9b-bc2c-9c9757777152'),
                'newIcon.string'   => __('e0e3d888-cc17-4f60-afd0-d788d34d375f'),
            ]
        );

        $amenity = Amenity::create([
            'name' => $this->newName,
            'icon' => $this->newIcon,
        ]);

        // Thêm vào danh sách đã chọn ngay lập tức
        $this->selectedAmenities[] = $amenity->id;

        // Reset trạng thái nhập
        $this->newName = '';
        $this->isAdding = false;

        $this->dispatch('notify', message: 'Đã thêm tiện ích mới!', type: 'success');
    }

    public function save()
    {
        try {
            DB::transaction(function () {
                $this->hotel->amenities()->sync($this->selectedAmenities);
                $this->hotel->update([
                    'checkin_time' => $this->checkin_time,
                    'checkout_time' => $this->checkout_time,
                ]);
            });
            $this->dispatch('notify', message: __('7f084678-bda6-42df-ae09-b702a856b335'), type: 'success');
        } catch (\Exception $e) {
            $this->dispatch('notify', message: 'Lỗi: ' . $e->getMessage(), type: 'error');
        }
    }

    public function deleteAmenity()
    {
        if ($this->deleteId) {
            $amenity = Amenity::find($this->deleteId);
            if ($amenity) {
                // Xóa sạch quan hệ trong bảng trung gian hotel_amenities trước khi xóa tiện ích
                $amenity->hotels()->detach();
                $amenity->delete();

                $this->selectedAmenities = array_diff($this->selectedAmenities, [$this->deleteId]);
                $this->dispatch('notify', message: 'Đã xóa tiện ích!', type: 'success');
            }
            $this->deleteId = null;
        }
    }

    public function with()
    {
        return [
            'allAmenities' => Amenity::orderBy('created_at', 'desc')->get(),
        ];
    }
};
?>

<div class="bg-white p-8 rounded-2xl shadow-sm border border-gray-200">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-xl font-semibold text-gray-800">{{ __('7fa3029e-8917-48f3-add0-5663803ab5ce') }}</h2>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-10">
        <div>
            <div class="flex justify-between items-center mb-4">
                <h3 class="font-medium text-gray-900 text-sm italic underline">{{ __('15ca5c2e-f41a-4191-a405-2df71c80878f') }}</h3>
                @if(!$isAdding)
                    <button type="button" wire:click="$set('isAdding', true)" class="text-[11px] font-bold text-rose-500 uppercase hover:text-rose-600">
                        {{ __('a632583c-3710-4dd4-920e-04fc472c46f5') }}
                    </button>
                @endif
            </div>

            <div class="grid grid-cols-2 gap-3 mb-4 max-h-[400px] overflow-y-auto pr-2 custom-scrollbar">
                @if($isAdding)
                    <div class="col-span-2 p-4 border-2 border-dashed border-rose-200 rounded-2xl bg-rose-50/30 mb-2">
                        <div class="flex flex-col gap-3">
                            <div class="flex gap-2">
                                <input type="text" wire:model="newName"
                                    placeholder="{{ __('b2e73914-554a-49fe-b4a9-2988aef1ab60') }}"
                                    class="flex-1 text-xs border-gray-300 rounded-lg focus:ring-rose-500 focus:border-rose-500">

                                <button type="button" wire:click="createAmenity"
                                        class="bg-rose-500 text-white px-4 rounded-lg hover:bg-rose-600 transition-colors">
                                    <i class="fa-solid fa-check text-xs"></i>
                                </button>
                                <button type="button" wire:click="$set('isAdding', false)"
                                        class="text-gray-400 hover:text-gray-600 px-2 transition-colors">
                                    <i class="fa-solid fa-times"></i>
                                </button>
                            </div>

                            <div>
                                <label class="text-[9px] font-bold text-gray-400 uppercase tracking-widest mb-1.5 block">{{ __('a64f2802-05cb-43df-a930-86493c7c4184') }}:</label>
                                <div class="flex flex-wrap gap-4">
                                    @foreach(config('amenities.hotel_amenities') as $class => $label)
                                        <button type="button"
                                                wire:click="$set('newIcon', '{{ $class }}')"
                                                class="flex flex-col items-center gap-1.5 group">

                                            <div class="w-10 h-10 flex items-center justify-center rounded-xl border-2 transition-all duration-200
                                                {{ $newIcon === $class ? 'bg-rose-500 text-white border-rose-500 shadow-lg shadow-rose-200' : 'bg-white text-gray-400 border-gray-200 hover:border-rose-300 hover:text-rose-400' }}">
                                                <i class="{{ $class }} text-sm"></i>
                                            </div>

                                            <span class="text-[10px] font-bold uppercase tracking-wider {{ $newIcon === $class ? 'text-rose-600' : 'text-gray-400' }}">
                                                {{ __($label) }}
                                            </span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        @error('newName') <p class="text-[10px] text-red-500 mt-2">{{ $message }}</p> @enderror
                    </div>
                @endif

                @foreach($allAmenities as $amenity)
                    <label class="flex items-center justify-between p-3 border rounded-xl hover:bg-rose-50 transition-all group {{ in_array($amenity->id, $selectedAmenities) ? 'bg-rose-50 border-rose-100' : 'bg-white' }}">
                        <input type="checkbox"
                               wire:model="selectedAmenities"
                               value="{{ $amenity->id }}"
                               class="rounded text-rose-500 focus:ring-rose-500 border-gray-300 w-4 h-4">
                        <span class="flex items-center gap-2 text-sm {{ in_array($amenity->id, $selectedAmenities) ? 'text-rose-700 font-medium' : 'text-gray-600' }}">
                            <i class="{{ $amenity->icon }} {{ in_array($amenity->id, $selectedAmenities) ? 'text-rose-500' : 'text-gray-400' }} w-4 text-center"></i>
                            {{ $amenity->name }}
                        </span>

                        <button type="button"
                                @click="$dispatch('open-delete-modal', { id: '{{ $amenity->id }}' })"
                                class="opacity-0 group-hover:opacity-100 p-1.5 text-gray-400 hover:text-red-500 transition-all">
                            <i class="fa-solid fa-trash-can text-[10px]"></i>
                        </button>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="flex flex-col justify-between">
            <div class="space-y-6">
                <h3 class="font-medium text-gray-900 text-sm italic underline">{{ __('7bde3146-58f2-4621-bff3-2cc0864929f6') }}</h3>
                <div class="grid grid-cols-2 gap-6 p-6 bg-gray-50 rounded-2xl border border-gray-100">
                    <div>
                        <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">{{ __('f6de0804-c42e-42fa-be6f-f29177d8a8ee') }}</label>
                        <div class="relative mt-1">
                            <input type="time" wire:model="checkin_time"
                                   class="w-full border-gray-200 rounded-xl focus:ring-rose-500 focus:border-rose-500 text-sm font-semibold">
                        </div>
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">{{ __('6cf9e856-4039-4f61-bae1-85ea8686ec5b') }}</label>
                        <div class="relative mt-1">
                            <input type="time" wire:model="checkout_time"
                                   class="w-full border-gray-200 rounded-xl focus:ring-rose-500 focus:border-rose-500 text-sm font-semibold">
                        </div>
                    </div>
                </div>

                <div class="bg-blue-50 p-4 rounded-xl border border-blue-100 flex gap-3">
                    <i class="fa-solid fa-circle-info text-blue-400 mt-1"></i>
                    <p class="text-[11px] text-blue-700 leading-relaxed">
                        {{ __('1b8decbf-dd8e-4458-a637-93f3b62dd10d') }}
                    </p>
                </div>
            </div>

            <div class="mt-8 pt-6 border-t border-gray-100 flex justify-end">
                <button type="button" wire:click="save" wire:loading.attr="disabled"
                        class="px-8 py-3 bg-[#222222] text-white text-sm font-bold rounded-xl hover:bg-black transition-all shadow-lg flex items-center gap-2">
                    <span wire:loading wire:target="save"><i class="fa-solid fa-spinner fa-spin"></i></span>
                    <i wire:loading.remove wire:target="save" class="fa-solid fa-cloud-arrow-up"></i>
                    {{ __('f7c1db72-a4d0-4129-b662-47410fb635ef') }}
                </button>
            </div>
        </div>

        <div x-data="{ show: false, amenityId: null }"
            @open-delete-modal.window="show = true; amenityId = $event.detail.id"
            x-show="show"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50"
            style="display: none;">

            <div @click.away="show = false" class="bg-white rounded-2xl p-6 w-full max-w-sm shadow-2xl">
                <h3 class="text-lg font-bold text-gray-900 mb-2">Xác nhận xóa?</h3>
                <p class="text-sm text-gray-500 mb-6">Bạn có chắc chắn muốn xóa tiện ích này? Hành động này không thể hoàn tác.</p>

                <div class="flex gap-3">
                    <button @click="show = false" class="flex-1 py-2 rounded-lg bg-gray-100 hover:bg-gray-200 text-sm font-bold">Hủy</button>
                    <button @click="$wire.set('deleteId', amenityId); $wire.deleteAmenity(); show = false"
                            class="flex-1 py-2 rounded-lg bg-rose-500 hover:bg-rose-600 text-white text-sm font-bold">
                        Xóa ngay
                    </button>
                </div>
            </div>
        </div>

    </div>
</div>
