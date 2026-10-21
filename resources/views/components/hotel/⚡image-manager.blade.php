<?php

use Livewire\Component;
use App\Models\Hotel;
use App\Models\HotelImage;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

new class extends Component
{
    use WithFileUploads;

    public Hotel $hotel;

    public $newImages = [];

    public function mount(Hotel $hotel)
    {
        $this->hotel = $hotel;
    }

    public function uploadImages()
    {
        $this->validate([
            'newImages.*' => 'image|max:5120',
        ], [
            'newImages.*.image' => __('b1f1f339-1541-4801-ba49-95a3c77d8cd7'),
            'newImages.*.max' => __('b03c5d7e-fe31-4b04-a717-3528ebafc80c'),
        ]);

        foreach ($this->newImages as $image) {
            $path = $image->store('hotels', 'public');

            $isPrimary = $this->hotel->images()->count() === 0;

            $this->hotel->images()->create([
                'image' => $path,
                'is_primary' => $isPrimary,
                'sort_order' => $this->hotel->images()->count(),
            ]);
        }

        $this->newImages = [];
        $this->hotel->load('images');
        $this->dispatch('notify', message: __('c08d627f-f592-4b65-af48-c38d10d8fae7'), type: 'success');
    }

    public function setPrimary($imageId)
    {
        DB::transaction(function () use ($imageId) {
            $this->hotel->images()->update(['is_primary' => false]);
            HotelImage::where('id', $imageId)->update(['is_primary' => true]);
        });

        $this->hotel->load('images');
    }

    public function deleteImage($imageId)
    {
        $image = HotelImage::find($imageId);
        if ($image) {
            Storage::disk('public')->delete($image->image);
            $image->delete();

            if ($image->is_primary && $this->hotel->images()->count() > 0) {
                $this->hotel->images()->first()->update(['is_primary' => true]);
            }
        }

        $this->hotel->load('images');
    }

    public function removePreview($index)
    {
        array_splice($this->newImages, $index, 1);
    }

    public function with()
    {
        return [
            'images' => $this->hotel->images()->orderBy('sort_order')->get(),
        ];
    }
};
?>

<section id="hi-photos" aria-labelledby="hi-photos-title" class="scroll-mt-24 rounded-[1.75rem] bg-white p-5 shadow-[0_18px_36px_-26px_rgba(20,33,61,0.45)] ring-1 ring-ink/5 md:p-7">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-3 border-b border-dashed border-paper-300 pb-5">
        <div class="space-y-1">
            <span class="ck-eyebrow">02 — {{ __('320a65c5-b1b4-4fb8-a9b0-c5159dd994c6') }}</span>
            <h2 id="hi-photos-title" class="ck-heading text-2xl">{{ __('1bcc1378-0659-4f69-bf0c-a85d7a0928ab') }}</h2>
            <p class="text-xs text-ink/50">{{ __('d7f8253c-cc68-4c77-b901-7ec3b1211900') }} · {{ __('88fd06a9-9af3-4610-ad9c-2cffcd596935') }}</p>
        </div>
        <span class="rounded-full bg-paper-100 px-3 py-1 text-xs font-bold text-ink/60">{{ $images->count() }} {{ __('e4d68d17-3c7e-477e-bbbc-2a190638c19b') }}</span>
    </div>

    <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 md:gap-4">
        {{-- Ô tải ảnh: bấm hoặc kéo-thả --}}
        <li x-data="{ over: false }">
            <label x-on:dragover.prevent="over = true" x-on:dragleave.prevent="over = false"
                x-on:drop.prevent="over = false; $refs.files.files = $event.dataTransfer.files; $refs.files.dispatchEvent(new Event('change', { bubbles: true }))"
                class="relative flex aspect-square cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed px-2 text-center transition focus-within:ring-2 focus-within:ring-rose-500"
                :class="over ? 'border-rose-500 bg-rose-50' : 'border-paper-300 bg-paper-50 hover:border-rose-400 hover:bg-rose-50/60'">
                <input x-ref="files" type="file" wire:model="newImages" multiple class="sr-only" accept="image/*">
                <span class="flex h-11 w-11 items-center justify-center rounded-full bg-white text-rose-500 shadow-sm ring-1 ring-paper-300" aria-hidden="true">
                    <i class="fa-solid fa-camera-retro"></i>
                </span>
                <span class="text-xs font-bold text-ink/70">{{ __('07305a32-c7ef-4cef-8859-39a9e11116b0') }}</span>
                <span class="hidden text-[10px] text-ink/40 sm:block">{{ __('e36761f3-1958-4473-ad79-ac4d4630ed64') }}</span>
                <span wire:loading.flex wire:target="newImages" class="absolute inset-0 items-center justify-center rounded-2xl bg-white/85" role="status">
                    <i class="fa-solid fa-circle-notch animate-spin text-rose-500" aria-hidden="true"></i>
                    <span class="sr-only">{{ __('801c49d7-e95b-48e5-bbbc-38ce25dc5e3e') }}</span>
                </span>
            </label>
        </li>

        {{-- Ảnh chờ lưu --}}
        @foreach($newImages ?? [] as $index => $image)
            <li wire:key="hi-new-{{ $index }}" class="relative aspect-square overflow-hidden rounded-2xl bg-paper-100 border-2 border-dashed border-amber-300">
                <img src="{{ $image->temporaryUrl() }}" alt="" class="h-full w-full object-cover opacity-80">
                <span class="absolute left-2 top-2 rounded-full bg-amber-500 px-2 py-0.5 text-[10px] font-bold text-white shadow">{{ __('3e9e388a-125a-4412-bbf6-73002f9115dd') }}</span>
                <button type="button" wire:click="removePreview({{ $index }})" aria-label="{{ __('17f45fb6-7dd6-4915-901f-670bf30e11c2') }}"
                    class="ck-focus absolute right-2 top-2 flex h-8 w-8 items-center justify-center rounded-full bg-white text-rose-500 shadow transition hover:bg-rose-500 hover:text-white">
                    <i class="fa-solid fa-xmark text-xs" aria-hidden="true"></i>
                </button>
            </li>
        @endforeach

        {{-- Ảnh đã lưu --}}
        @foreach($images as $img)
            <li wire:key="hi-img-{{ $img->id }}" class="group relative aspect-square overflow-hidden rounded-2xl bg-paper-100 {{ $img->is_primary ? 'ring-[3px] ring-rose-500' : 'ring-1 ring-paper-300' }}">
                <img src="{{ Storage::url($img->image) }}" alt="" class="h-full w-full object-cover" loading="lazy">
                @if($img->is_primary)
                    <span class="absolute left-2 top-2 inline-flex items-center gap-1 rounded-full bg-rose-500 px-2 py-0.5 text-[10px] font-bold text-white shadow">
                        <i class="fa-solid fa-star text-[8px]" aria-hidden="true"></i> {{ __('b3ba563d-de7b-45aa-a071-4c2877a43be7') }}
                    </span>
                @endif
                <div class="absolute inset-x-0 bottom-0 flex items-center justify-between gap-1 bg-gradient-to-t from-ink/80 to-transparent p-2 pt-6 transition sm:opacity-0 sm:group-hover:opacity-100 sm:group-focus-within:opacity-100">
                    @if(!$img->is_primary)
                        <button type="button" wire:click="setPrimary('{{ $img->id }}')"
                            class="ck-focus rounded-full bg-white px-2.5 py-1 text-[10px] font-bold text-ink transition hover:bg-rose-500 hover:text-white">
                            {{ __('764fc635-d49b-4fa3-863f-3f772ebc0925') }}
                        </button>
                    @else
                        <span></span>
                    @endif
                    <button type="button" wire:click="deleteImage('{{ $img->id }}')" wire:confirm="{{ __('16f6c074-cab4-411c-894e-2cf285afb45b') }}"
                        aria-label="{{ __('a22357ea-5e07-4af7-ba6f-65153c03f864') }}"
                        class="ck-focus flex h-8 w-8 items-center justify-center rounded-full bg-white/20 text-white backdrop-blur transition hover:bg-rose-500">
                        <i class="fa-solid fa-trash-can text-xs" aria-hidden="true"></i>
                    </button>
                </div>
            </li>
        @endforeach
    </ul>

    @if($images->isEmpty() && empty($newImages))
        <p class="mt-4 rounded-2xl bg-amber-50 px-4 py-3 text-xs text-amber-800 ring-1 ring-amber-100">
            <i class="fa-solid fa-lightbulb mr-1" aria-hidden="true"></i> {{ __('56c9039c-c665-4745-a42f-3407dc6ef885') }}
        </p>
    @endif

    @error('newImages.*') <p class="mt-3 text-xs font-semibold text-rose-600" role="alert">{{ $message }}</p> @enderror

    @if($newImages)
        <div class="mt-5 flex flex-col-reverse gap-3 border-t border-dashed border-paper-300 pt-5 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-xs text-ink/50">{{ __('35f184cd-a45b-495c-9e77-903bfde1c8c6') }}</p>
            <button type="button" wire:click="uploadImages" wire:loading.attr="disabled" wire:target="uploadImages, newImages"
                class="ck-focus inline-flex items-center justify-center gap-2 rounded-2xl bg-rose-500 px-6 py-3 text-sm font-bold text-white shadow-lg shadow-rose-500/25 transition hover:bg-rose-600 disabled:opacity-60">
                <i wire:loading.remove wire:target="uploadImages" class="fa-solid fa-check" aria-hidden="true"></i>
                <i wire:loading wire:target="uploadImages" class="fa-solid fa-circle-notch animate-spin" aria-hidden="true"></i>
                {{ __('23025ade-c4a8-4dbd-99ae-d628f378dbf1') }} {{ count($newImages) }} {{ __('13f8ada4-632a-47c1-9854-cc81d34e8c36') }}
            </button>
        </div>
    @endif
</section>
