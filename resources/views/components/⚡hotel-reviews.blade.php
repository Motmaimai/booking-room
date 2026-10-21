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

    public $rating = 5;
    public $comment = '';
    public $photos = [];

    public $cleanliness = 5;
    public $service = 5;
    public $location = 5;
    public $value = 5;

    public $booking_id = null;


    public function mount(Hotel $hotel)
    {
        $this->hotel = $hotel;

        if (Auth::check()) {
            $this->customer_name = Auth::user()->name;
            $this->customer_email = Auth::user()->email;
        }
    }

    public function submitReview()
    {
        if (!Auth::check()) {
            $this->dispatch('notify', message: __('528e79cf-a237-44b3-a3df-ab19a9dfe80b'), type: 'error');
            return;
        }

        $this->validate(
            [
                'rating'      => 'required|integer|min:1|max:5',
                'comment'     => 'required|string|min:10|max:1000',
                'cleanliness' => 'required|integer|min:1|max:5',
                'service'     => 'required|integer|min:1|max:5',
                'location'    => 'required|integer|min:1|max:5',
                'value'       => 'required|integer|min:1|max:5',
                'photos.*'    => 'nullable|image|max:2048',
            ],
            [
                'rating.required'      => __('21ac9075-6600-4a55-b767-adb3596c5a55'),
                'rating.integer'       => __('252b4c88-1cac-4f01-8733-0c3fc5a7b2aa'),
                'rating.min'           => __('001fd614-2ae7-41db-b065-3ec2961d12ba'),
                'rating.max'           => __('42cb04c7-6217-422c-a563-22345d5ad809'),

                'comment.required'     => __('6c7e7b51-5057-4223-9876-6cd8c40a53a5'),
                'comment.string'       => __('bc74efa9-4aaa-4535-8ebc-0dd5ae483eef'),
                'comment.min'          => __('65589244-482c-47a5-a2a7-ef6ca1613f15'),
                'comment.max'          => __('83a07702-9b5d-4a1a-886f-7e569de588dc'),

                'cleanliness.required' => __('76a33421-5bb9-4eb0-aedd-8620c47ac05e'),
                'cleanliness.integer'  => __('35c13f0f-01db-4553-8162-3e74ea5f78e3'),
                'cleanliness.min'      => __('6d96051a-737b-408c-9ffb-e1ad1853c214'),
                'cleanliness.max'      => __('5504e536-72ea-4af6-bd7b-dd8a488a5704'),

                'service.required'     => __('2581ad30-9597-459d-875b-9b6763871700'),
                'service.integer'      => __('48d41851-445f-4886-9171-4bc0aa4daad4'),
                'service.min'          => __('39415cbe-d51e-4fe0-9f8b-7dfbaa5551c7'),
                'service.max'          => __('b507fb71-e2d8-4d54-a9d3-6592c9904d1d'),

                'location.required'    => __('a8ec8768-ce92-467b-88e2-dfe8ed1a3827'),
                'location.integer'     => __('7744323c-8efb-431d-aa2d-9500a4ce0f43'),
                'location.min'         => __('b0bf6773-2c72-40f9-ab90-d0f94fee44bb'),
                'location.max'         => __('d0512f9d-8a6d-4a88-bf3b-e55142976793'),

                'value.required'       => __('0ab609a5-91e5-49e7-b374-bf754751f774'),
                'value.integer'        => __('90dda983-f7cb-4698-8190-61555cf802fa'),
                'value.min'            => __('e5aae94d-7844-44c1-9ca0-3b58871544a3'),
                'value.max'            => __('bc6bbfad-fca0-439a-944b-7462da529641'),

                'photos.*.image'       => __('7664f429-9a04-405e-a6f7-2adadec24ca8'),
                'photos.*.max'         => __('3bf714b6-2508-48d6-965a-2ef4c9ad8d81'),
            ]
        );

        try {
            DB::beginTransaction();

            $review = Review::create([
                'hotel_id' => $this->hotel->id,
                'user_id' => Auth::id(),
                'booking_id' => $this->booking_id,
                'rating' => $this->rating,
                'comment' => $this->comment,
                'cleanliness' => $this->cleanliness,
                'service' => $this->service,
                'location' => $this->location,
                'value' => $this->value,
                'is_visible' => true,
            ]);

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

            $this->dispatch('review-added');

            $this->reset(['comment', 'photos', 'rating', 'cleanliness', 'service', 'location', 'value']);
            $this->dispatch('notify', message: __('d24a8a6d-43b6-49db-bfce-4864f4ea80db'), type: 'success');

        } catch (\Exception $e) {
            DB::rollBack();
            $this->dispatch('notify', message: __('336dd40f-d0f4-46e3-942a-27376fb4a7a9') . ' ' . $e->getMessage(), type: 'error');
        }
    }
}; ?>

<div class="ck-tape relative">
    <div class="rounded-[1.75rem] bg-white shadow-[0_18px_36px_-22px_rgba(20,33,61,0.45)] ring-1 ring-ink/5">
        <div class="px-5 pb-6 pt-8 md:px-7">
            <p class="font-hand text-2xl leading-none text-rose-500 -rotate-1">{{ __('97b82fcc-2733-40ed-ae21-9316d28aad73') }}</p>
            <h3 class="mt-1 font-display text-xl font-semibold text-ink md:text-2xl">{{ __('6ecd3b73-322c-4d3d-b6fc-06b482973a29') }}</h3>
            <p class="mt-1 text-sm text-ink/60">{{ __('138a5328-ba25-4a7a-86f1-474f5287dd2b') }}</p>

            @guest
                <div class="mt-6 flex flex-col items-center gap-3 rounded-2xl border-2 border-dashed border-paper-300 bg-paper-50 px-5 py-8 text-center">
                    <i class="fa-solid fa-pen-nib text-2xl text-rose-400" aria-hidden="true"></i>
                    <p class="text-sm font-semibold text-ink/70">{{ __('528e79cf-a237-44b3-a3df-ab19a9dfe80b') }}</p>
                    <a href="{{ route('login') }}" class="ck-focus inline-flex items-center gap-2 rounded-full bg-ink px-5 py-2.5 text-xs font-bold text-white transition hover:bg-rose-500">
                        <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i> {{ __('83d264cb-8334-4955-8834-37c785755267') }}
                    </a>
                </div>
            @else
                <form wire:submit="submitReview" class="mt-6 space-y-6" novalidate>
                    {{-- Xếp hạng tổng thể --}}
                    <fieldset class="rounded-2xl bg-rose-50/70 px-4 py-4 text-center ring-1 ring-rose-100">
                        <legend class="sr-only">{{ __('1ac5bb24-7eab-43bd-aeaa-cb6b3aa9734c') }}</legend>
                        <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-rose-600" aria-hidden="true">{{ __('1ac5bb24-7eab-43bd-aeaa-cb6b3aa9734c') }}</p>
                        <div class="mt-2 flex justify-center gap-1.5">
                            @for ($i = 1; $i <= 5; $i++)
                                <button type="button" wire:click="$set('rating', {{ $i }})"
                                    aria-label="{{ $i }} {{ __('be64ffd3-adfd-41df-8abc-dc2b0e2955d9') }}" aria-pressed="{{ $rating == $i ? 'true' : 'false' }}"
                                    class="ck-focus rounded-lg p-1 transition-transform hover:scale-110 ck-motion-safe">
                                    <i class="fa-solid fa-star text-3xl {{ $rating >= $i ? 'text-amber-400' : 'text-ink/15' }}" aria-hidden="true"></i>
                                </button>
                            @endfor
                        </div>
                        @error('rating') <p class="mt-2 text-xs font-semibold text-rose-600" role="alert">{{ $message }}</p> @enderror
                    </fieldset>

                    {{-- Tiêu chí chi tiết --}}
                    <div class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
                        @foreach(config('review_criteria.criteria') as $model => $label)
                            <div>
                                <div class="mb-1.5 flex items-center justify-between text-xs font-semibold text-ink/70">
                                    <label for="rv-{{ $model }}">{{ __($label) }}</label>
                                    <span class="font-bold tabular-nums text-rose-600">{{ ${$model} }}/5</span>
                                </div>
                                <input id="rv-{{ $model }}" type="range" min="1" max="5" wire:model.live="{{ $model }}"
                                    class="h-1.5 w-full cursor-pointer appearance-none rounded-full bg-paper-200 accent-rose-500">
                                @error($model) <p class="mt-1 text-xs font-semibold text-rose-600" role="alert">{{ $message }}</p> @enderror
                            </div>
                        @endforeach
                    </div>

                    {{-- Lời nhắn --}}
                    <div>
                        <label for="rv-comment" class="mb-2 block text-sm font-semibold text-ink">{{ rtrim(__('ab267e55-cc4a-4191-93db-2ec7e38a9fe5'), ':') }}</label>
                        <textarea id="rv-comment" wire:model="comment" rows="4" maxlength="1000"
                            @error('comment') aria-invalid="true" aria-describedby="rv-comment-error" @enderror
                            class="ck-ruled w-full rounded-2xl border-paper-300 px-4 py-2 text-sm leading-7 text-ink placeholder:text-ink/30 focus:border-rose-400 focus:ring-4 focus:ring-rose-500/10"
                            placeholder="{{ __('dbf0d5f9-ccde-4754-9914-ebc29cd67514') }}"></textarea>
                        @error('comment') <p id="rv-comment-error" class="mt-1 text-xs font-semibold text-rose-600" role="alert">{{ $message }}</p> @enderror
                    </div>

                    {{-- Ảnh thực tế --}}
                    <div>
                        <p class="mb-2 text-sm font-semibold text-ink">{{ rtrim(__('db450e0f-fd21-4fc5-9b80-b9a0116186dd'), ':') }}</p>
                        <div class="flex flex-wrap gap-3">
                            @foreach($photos as $photo)
                                <div class="relative h-20 w-20 rotate-[-2deg] bg-white p-1 pb-3 shadow-md ring-1 ring-ink/5 odd:rotate-[2deg]">
                                    <img src="{{ $photo->temporaryUrl() }}" alt="" class="h-full w-full object-cover">
                                </div>
                            @endforeach

                            <label class="ck-focus flex h-20 w-20 cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-paper-300 bg-paper-50 text-ink/40 transition focus-within:ring-2 focus-within:ring-rose-500 hover:border-rose-400 hover:text-rose-500">
                                <span wire:loading.remove wire:target="photos" class="flex flex-col items-center">
                                    <i class="fa-solid fa-camera text-lg" aria-hidden="true"></i>
                                    <span class="mt-1 text-[10px] font-bold">{{ __('683d4792-db9b-429c-be01-e9139b4b9db1') }}</span>
                                </span>
                                <span wire:loading wire:target="photos"><i class="fa-solid fa-circle-notch animate-spin text-lg" aria-hidden="true"></i></span>
                                <input type="file" wire:model="photos" class="sr-only" multiple accept="image/*">
                            </label>
                        </div>
                        @error('photos.*') <p class="mt-1 text-xs font-semibold text-rose-600" role="alert">{{ $message }}</p> @enderror
                        <p class="mt-2 text-[11px] text-ink/40">{{ __('6f9b256f-2e7f-4399-ad42-ca001b19b680') }}</p>
                    </div>

                    <button type="submit" wire:loading.attr="disabled" wire:target="submitReview, photos"
                        class="ck-focus flex w-full items-center justify-center gap-2 rounded-2xl bg-ink py-4 text-sm font-bold text-white shadow-lg transition hover:bg-rose-500 disabled:opacity-60">
                        <i wire:loading.remove wire:target="submitReview" class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                        <i wire:loading wire:target="submitReview" class="fa-solid fa-circle-notch animate-spin" aria-hidden="true"></i>
                        {{ __('8e82138a-dbe0-41a2-9614-2b4ba55c85f8') }}
                    </button>
                </form>
            @endguest
        </div>
    </div>
</div>
