<?php

use Livewire\Component;
use App\Models\Hotel;
use Illuminate\Support\Str;

new class extends Component
{
    public Hotel $hotel;

    // Các thuộc tính binding trực tiếp cho form
    public string $name = '';
    public int $star_rating = 0;
    public string $address = '';
    public string $phone = '';
    public string $description = '';

    public function mount(Hotel $hotel)
    {
        $this->hotel = $hotel;

        // Gán giá trị mặc định từ model
        $this->name = $hotel->name ?? '';
        $this->star_rating = $hotel->star_rating ?? 0;
        $this->address = $hotel->address ?? '';
        $this->phone = $hotel->phone ?? '';
        $this->description = $hotel->description ?? '';
    }

    public function save()
    {
        $validated = $this->validate([
            'name' => 'required|string|max:255',
            'star_rating' => 'nullable|integer|min:0|max:5',
            'address' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'description' => 'nullable|string',
        ], [
            'name.required' => 'Tên khách sạn không được để trống.',
            'address.required' => 'Địa chỉ không được để trống.',
        ]);

        // Tự động tạo slug mới nếu tên thay đổi
        if ($this->name !== $this->hotel->name) {
            $validated['slug'] = Str::slug($this->name) . '-' . Str::random(5);
        }

        $this->hotel->update($validated);

        session()->flash('success', 'Thông tin cơ sở lưu trú đã được cập nhật!');
    }
};
?>

<div class="bg-white p-8 rounded-2xl shadow-sm border border-gray-200">
    <div class="flex justify-between items-center mb-6 border-b pb-4">
        <h2 class="text-xl font-semibold text-gray-800">1. Thông tin cơ sở lưu trú</h2>
        <div wire:loading wire:target="save" class="text-rose-500 text-sm italic">
            <i class="fa-solid fa-spinner fa-spin"></i> Đang lưu...
        </div>
    </div>

    @if (session()->has('success'))
        <div class="mb-6 p-4 bg-green-50 border-l-4 border-green-500 text-green-700 text-sm">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-circle-check"></i>
                {{ session('success') }}
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="md:col-span-2">
            <label class="block text-xs font-bold text-gray-500 uppercase mb-2 tracking-wider">Tên Khách sạn / Nhà nghỉ</label>
            <input type="text" wire:model="name"
                   placeholder="Ví dụ: Luxury Diamond Hotel & Spa"
                   class="w-full border-gray-300 rounded-xl p-3 focus:ring-rose-500 focus:border-rose-500 transition-all">
            @error('name') <span class="text-red-500 text-[10px] mt-1">{{ $message }}</span> @enderror
        </div>

        <div>
            <label class="block text-xs font-bold text-gray-500 uppercase mb-2 tracking-wider">Xếp hạng sao</label>
            <select wire:model="star_rating" class="w-full border-gray-300 rounded-xl p-3 focus:ring-rose-500 focus:border-rose-500 transition-all">
                <option value="0">Chưa xếp hạng</option>
                @for ($i = 1; $i <= 5; $i++)
                    <option value="{{ $i }}">{{ $i }} Sao</option>
                @endfor
            </select>
            @error('star_rating') <span class="text-red-500 text-[10px] mt-1">{{ $message }}</span> @enderror
        </div>

        <div class="md:col-span-3">
            <label class="block text-xs font-bold text-gray-500 uppercase mb-2 tracking-wider">Địa chỉ chi tiết</label>
            <input type="text" wire:model="address"
                   placeholder="Số đường, phường/xã, quận/huyện..."
                   class="w-full border-gray-300 rounded-xl p-3 focus:ring-rose-500 focus:border-rose-500 transition-all">
            @error('address') <span class="text-red-500 text-[10px] mt-1">{{ $message }}</span> @enderror
        </div>

        <div class="md:col-span-1">
            <label class="block text-xs font-bold text-gray-500 uppercase mb-2 tracking-wider">Số điện thoại liên hệ</label>
            <input type="text" wire:model="phone"
                   placeholder="0123 456 789"
                   class="w-full border-gray-300 rounded-xl p-3 focus:ring-rose-500 focus:border-rose-500 transition-all">
        </div>

        <div class="md:col-span-2">
            <label class="block text-xs font-bold text-gray-500 uppercase mb-2 tracking-wider">Mô tả ngắn</label>
            <textarea wire:model="description" rows="1"
                      class="w-full border-gray-300 rounded-xl p-3 focus:ring-rose-500 focus:border-rose-500 transition-all"
                      placeholder="Giới thiệu nhanh về cơ sở của bạn..."></textarea>
        </div>
    </div>

    <div class="mt-8 pt-6 border-t border-gray-100 flex justify-end">
        <button type="button" wire:click="save" wire:loading.attr="disabled"
                class="px-10 py-3 bg-[#222222] text-white text-sm font-bold rounded-xl hover:bg-black transition-all shadow-lg flex items-center gap-2">
            <span wire:loading wire:target="save"><i class="fa-solid fa-spinner fa-spin"></i></span>
            <i wire:loading.remove wire:target="save" class="fa-solid fa-floppy-disk"></i>
            Lưu thông tin chính
        </button>
    </div>
</div>
