<?php

use Livewire\Component;
use App\Models\Hotel;
use App\Models\Review;
use App\Models\ReviewImage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\WithFileUploads;

new class extends Component {
    use WithFileUploads;

    public Hotel $hotel;

    // Form data
    public $rating = 5;
    public $comment = '';
    public $photos = [];

    // Chi tiết đánh giá (tùy chọn thêm để tăng độ chuyên nghiệp)
    public $cleanliness = 5;
    public $service = 5;
    public $location = 5;
    public $value = 5;

    public $booking_id = null;


    public function mount(Hotel $hotel)
    {
        $this->hotel = $hotel;

        // Khởi tạo thông tin khách hàng sau khi đã có $hotel và $roomType
        if (Auth::check()) {
            $this->customer_name = Auth::user()->name;
            $this->customer_email = Auth::user()->email;
        }
    }

    public function submitReview()
    {
        // 1. Kiểm tra đăng nhập
        if (!Auth::check()) {
            return session()->flash('error', __('528e79cf-a237-44b3-a3df-ab19a9dfe80b'));
        }

        // 2. Validate dữ liệu
        $this->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'required|string|min:10|max:1000',
            'cleanliness' => 'required|integer|min:1|max:5',
            'service' => 'required|integer|min:1|max:5',
            'location' => 'required|integer|min:1|max:5',
            'value' => 'required|integer|min:1|max:5',
            'photos.*' => 'nullable|image|max:2048', // 2MB mỗi ảnh
        ]);

        try {
            DB::beginTransaction();

            // 3. Lưu Review vào bảng reviews
            $review = Review::create([
                'hotel_id' => $this->hotel->id,
                'user_id' => Auth::id(),
                'booking_id' => $this->booking_id, // Có thể null nếu khách vãng lai (tùy chính sách)
                'rating' => $this->rating,
                'comment' => $this->comment,
                'cleanliness' => $this->cleanliness,
                'service' => $this->service,
                'location' => $this->location,
                'value' => $this->value,
                'is_visible' => true, // Mặc định hiển thị hoặc false để admin duyệt
            ]);

            // 4. Lưu ảnh thực tế nếu có
            if (!empty($this->photos)) {
                foreach ($this->photos as $photo) {
                    $path = $photo->store('reviews', 'public');

                    ReviewImage::create([
                        'review_id' => $review->id,
                        'image' => $path,
                    ]);
                }
            }

            DB::commit();

            // 5. Reset form và thông báo
            $this->reset(['comment', 'photos', 'rating', 'cleanliness', 'service', 'location', 'value']);
            session()->flash('success', __('d24a8a6d-43b6-49db-bfce-4864f4ea80db'));

        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('error', __('336dd40f-d0f4-46e3-942a-27376fb4a7a9') . ' ' . $e->getMessage());
        }
    }
}; ?>

<div class="max-w-4xl mx-auto py-12 px-4">
    @if (session()->has('success'))
        <div x-data="{ show: true }"
             x-show="show"
             x-init="setTimeout(() => show = false, 5000)"
             class="mb-6 flex items-center p-4 text-green-800 bg-green-50 rounded-2xl border border-green-100 shadow-sm transition-all animate-bounce-in">
            <i class="fa-solid fa-circle-check text-xl mr-3"></i>
            <div class="text-sm font-bold">
                {{ session('success') }}
            </div>
            <button @click="show = false" class="ml-auto text-green-500 hover:text-green-700">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
    @endif

    @if (session()->has('error'))
        <div class="mb-6 flex items-center p-4 text-red-800 bg-red-50 rounded-2xl border border-red-100 shadow-sm">
            <i class="fa-solid fa-circle-exclamation text-xl mr-3"></i>
            <div class="text-sm font-bold">
                {{ session('error') }}
            </div>
        </div>
    @endif
    <div class="bg-white rounded-3xl border border-gray-100 shadow-xl overflow-hidden">
        <div class="p-8">
            <h2 class="text-2xl font-black text-gray-900 mb-2">{{ __('6ecd3b73-322c-4d3d-b6fc-06b482973a29') }}</h2>
            <p class="text-gray-500 text-sm mb-8">{{ __('138a5328-ba25-4a7a-86f1-474f5287dd2b') }}</p>

            <form wire:submit.prevent="submitReview" class="space-y-8">
                <div class="flex flex-col items-center justify-center p-6 bg-rose-50 rounded-2xl border border-rose-100">
                    <span class="text-sm font-bold text-rose-600 uppercase tracking-widest mb-3">{{ __('1ac5bb24-7eab-43bd-aeaa-cb6b3aa9734c') }}</span>
                    <div class="flex gap-2">
                        @for ($i = 1; $i <= 5; $i++)
                            <button type="button" wire:click="$set('rating', {{ $i }})" class="transition-transform hover:scale-110">
                                <i class="fa-solid fa-star text-4xl {{ $rating >= $i ? 'text-rose-500' : 'text-gray-300' }}"></i>
                            </button>
                        @endfor
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    @foreach(['Sạch sẽ' => 'cleanliness', 'Dịch vụ' => 'service', 'Vị trí' => 'location', 'Giá cả' => 'value'] as $label => $model)
                    <div class="space-y-2">
                        <div class="flex justify-between text-xs font-bold uppercase text-gray-500">
                            <span>{{ $label }}</span>
                            <span class="text-rose-500">{{ ${$model} }}/5</span>
                        </div>
                        <input type="range" min="1" max="5" wire:model.live="{{ $model }}" class="w-full h-1.5 bg-gray-200 rounded-lg appearance-none cursor-pointer accent-rose-500">
                    </div>
                    @endforeach
                </div>

                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2 font-bold italic">{{ __('ab267e55-cc4a-4191-93db-2ec7e38a9fe5') }}</label>
                    <textarea wire:model="comment" rows="4"
                        class="w-full border-gray-200 rounded-2xl focus:ring-rose-500 focus:border-rose-500 placeholder:text-gray-300 transition-all"
                        placeholder="Phòng ốc như thế nào? Nhân viên có nhiệt tình không?..."></textarea>
                    @error('comment') <span class="text-rose-500 text-xs mt-1">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-3">{{ __('db450e0f-fd21-4fc5-9b80-b9a0116186dd') }}</label>
                    <div class="flex flex-wrap gap-4">
                        @foreach($photos as $photo)
                            <div class="relative w-24 h-24 rounded-xl overflow-hidden border-2 border-rose-500">
                                <img src="{{ $photo->temporaryUrl() }}" class="w-full h-full object-cover">
                            </div>
                        @endforeach

                        <label class="w-24 h-24 border-2 border-dashed border-gray-300 rounded-xl flex flex-col items-center justify-center cursor-pointer hover:border-rose-500 hover:bg-rose-50 transition group">
                            <i class="fa-solid fa-camera text-gray-400 group-hover:text-rose-500 text-xl"></i>
                            <span class="text-[10px] mt-1 font-bold text-gray-400 uppercase">{{ __('683d4792-db9b-429c-be01-e9139b4b9db1') }}</span>
                            <input type="file" wire:model="photos" class="hidden" multiple accept="image/*">
                        </label>
                    </div>
                    <p class="text-[10px] text-gray-400 mt-2 italic">{{ __('6f9b256f-2e7f-4399-ad42-ca001b19b680') }}</p>
                </div>

                <div class="pt-6 border-t border-gray-50">
                    <button type="submit" wire:loading.attr="disabled"
                        class="w-full py-4 bg-gray-900 text-white font-black rounded-2xl hover:bg-black transition-all shadow-xl flex justify-center items-center gap-2">
                        <span wire:loading wire:target="submitReview"><i class="fa-solid fa-spinner fa-spin"></i></span>
                        {{ __('8e82138a-dbe0-41a2-9614-2b4ba55c85f8') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
