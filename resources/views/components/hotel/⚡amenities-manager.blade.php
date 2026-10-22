<?php

use Livewire\Component;
use App\Models\Hotel;
use App\Models\Amenity;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

new class extends Component
{
    public Hotel $hotel;

    public $checkin_time;
    public $checkout_time;

    public $isAdding = false;
    public $newName = '';
    public $newIcon = 'fa-solid fa-star';

    public $deleteId = null;

    public function mount(Hotel $hotel)
    {
        $this->hotel = $hotel;
        $this->checkin_time = $this->hotel->checkin_time ?? '14:00';
        $this->checkout_time = $this->hotel->checkout_time ?? '12:00';
    }

    public function createAmenity()
    {
        $this->validate(
            [
                'newName' => 'required|string|max:255',
                'newIcon' => 'required|string',
            ],
            [
                'newName.required' => __('84690f9a-b7d1-4164-b561-df549aa073ff'),
                'newName.string'   => __('7b13a68e-15eb-4eb8-a1d7-f0ea2b52887e'),
                'newName.max'      => __('f22d5d3c-f097-41c4-a5b0-6eac5bfa8d71'),

                'newIcon.required' => __('37a5be8d-c254-4f9b-bc2c-9c9757777152'),
                'newIcon.string'   => __('e0e3d888-cc17-4f60-afd0-d788d34d375f'),
            ]
        );

        $exists = $this->hotel->amenities()->where('name', $this->newName)->exists();

        if ($exists) {
            $this->addError('newName', __('17cb1099-e77a-4a36-a4d9-64987dbce7fa'));
            return;
        }

        $amenity = Amenity::create([
            'name' => $this->newName,
            'icon' => $this->newIcon,
        ]);

        $this->hotel->amenities()->attach($amenity->id);
        $this->newName = '';
        $this->isAdding = false;

        $this->dispatch('notify', message: 'Đã thêm tiện ích mới!', type: 'success');
    }

    public function save()
    {
        try {
            DB::transaction(function () {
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
                $amenity->hotels()->detach();
                $amenity->delete();

                $this->dispatch('notify', message: 'Đã xóa tiện ích!', type: 'success');
            }
            $this->deleteId = null;
        }
    }

    public function with()
    {
        return [
            'allAmenities' => $this->hotel->amenities()->orderBy('created_at', 'desc')->get(),
        ];
    }
};
?>

<section id="hi-amenities" aria-labelledby="hi-amenities-title" class="scroll-mt-24 rounded-[1.75rem] bg-white p-5 shadow-[0_18px_36px_-26px_rgba(20,33,61,0.45)] ring-1 ring-ink/5 md:p-7"
    x-data="{ confirmOpen: false, amenityId: null, amenityName: '' }"
    x-on:keydown.escape.window="confirmOpen = false">
    <div class="mb-6 space-y-1 border-b border-dashed border-paper-300 pb-5">
        <span class="ck-eyebrow">04 — {{ __('bccc9077-193f-401c-a664-d7e215644283') }}</span>
        <h2 id="hi-amenities-title" class="ck-heading text-2xl">{{ __('1eb576e7-f946-4d0b-9918-fe24f8162e68') }}</h2>
        <p class="text-xs text-ink/50">{{ __('9ddebe41-7810-4b23-9a8f-7f10265151bc') }}</p>
    </div>

    <div class="grid grid-cols-1 gap-8 md:grid-cols-2 md:gap-10">
        {{-- Tiện ích khách sạn --}}
        <div>
            <div class="mb-3 flex items-center justify-between gap-2">
                <h3 class="text-sm font-semibold text-ink">{{ rtrim(__('15ca5c2e-f41a-4191-a405-2df71c80878f'), ':') }} <span class="text-ink/40">({{ $allAmenities->count() }})</span></h3>
                @if(!$isAdding)
                    <button type="button" wire:click="$set('isAdding', true)" class="ck-focus inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-3 py-1.5 text-xs font-bold text-rose-600 ring-1 ring-rose-200 transition hover:bg-rose-500 hover:text-white">
                        <i class="fa-solid fa-plus text-[10px]" aria-hidden="true"></i> {{ __('e70c8a6f-36f2-44f3-a324-11a982ecdeee') }}
                    </button>
                @endif
            </div>

            @if($isAdding)
                <div class="mb-4 space-y-3 rounded-2xl border-2 border-dashed border-rose-200 bg-rose-50/40 p-4">
                    <div class="flex gap-2">
                        <label for="am-new-name" class="sr-only">{{ __('b2e73914-554a-49fe-b4a9-2988aef1ab60') }}</label>
                        <input id="am-new-name" type="text" wire:model="newName" maxlength="255" x-init="$el.focus()"
                            x-on:keydown.enter.prevent="$wire.createAmenity()" x-on:keydown.escape.stop="$wire.set('isAdding', false)"
                            @error('newName') aria-invalid="true" @enderror
                            placeholder="{{ __('b2e73914-554a-49fe-b4a9-2988aef1ab60') }}"
                            class="min-w-0 flex-1 rounded-xl bg-white px-3 py-2 text-sm focus:border-rose-400 focus:ring-4 focus:ring-rose-500/10 {{ $errors->has('newName') ? 'border-rose-400' : 'border-paper-300' }}">
                        <button type="button" wire:click="createAmenity" wire:loading.attr="disabled" wire:target="createAmenity" aria-label="{{ __('6c8fe6b1-cac6-4786-b0ed-8500d7092238') }}"
                            class="ck-focus flex w-11 items-center justify-center rounded-xl bg-rose-500 text-white transition hover:bg-rose-600">
                            <i wire:loading.remove wire:target="createAmenity" class="fa-solid fa-check text-xs" aria-hidden="true"></i>
                            <i wire:loading wire:target="createAmenity" class="fa-solid fa-circle-notch animate-spin text-xs" aria-hidden="true"></i>
                        </button>
                        <button type="button" wire:click="$set('isAdding', false)" aria-label="{{ __('a98b59db-8532-4dd1-a488-e6b27a5e03a6') }}" class="ck-focus px-2 text-ink/40 hover:text-ink">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </div>
                    @error('newName') <p class="text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                    <div>
                        <p class="mb-2 text-[10px] font-bold uppercase tracking-[0.18em] text-ink/40">{{ __('a64f2802-05cb-43df-a930-86493c7c4184') }}</p>
                        <div class="grid grid-cols-3 gap-2 sm:grid-cols-5" role="radiogroup" aria-label="{{ __('a64f2802-05cb-43df-a930-86493c7c4184') }}">
                            @foreach(config('amenities.hotel_amenities') as $class => $label)
                                <button type="button" role="radio" aria-checked="{{ $newIcon === $class ? 'true' : 'false' }}" wire:click="$set('newIcon', '{{ $class }}')"
                                    class="ck-focus flex flex-col items-center gap-1 rounded-xl px-1 py-2 text-center transition {{ $newIcon === $class ? 'bg-rose-500 text-white shadow' : 'bg-white text-ink/50 ring-1 ring-paper-300 hover:text-rose-500' }}">
                                    <i class="{{ $class }} text-sm" aria-hidden="true"></i>
                                    <span class="text-[9px] font-bold leading-tight">{{ __($label) }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            @if($allAmenities->isEmpty() && !$isAdding)
                <div class="rounded-2xl border-2 border-dashed border-paper-300 px-5 py-8 text-center">
                    <p class="font-hand text-xl text-ink/50">{{ __('d9d2d46c-e411-4444-bfbc-2793d2641391') }}</p>
                </div>
            @else
                <ul class="custom-scrollbar grid max-h-[420px] grid-cols-1 gap-2 overflow-y-auto pr-1 sm:grid-cols-2 md:grid-cols-1 xl:grid-cols-2">
                    @foreach($allAmenities as $amenity)
                        <li wire:key="am-{{ $amenity->id }}" class="group flex items-center justify-between gap-2 rounded-2xl bg-paper-50 py-2 pl-3 pr-1.5 ring-1 ring-paper-300">
                            <span class="flex min-w-0 items-center gap-2.5 text-sm font-semibold text-ink">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-500" aria-hidden="true"><i class="{{ $amenity->icon }} text-xs"></i></span>
                                <span class="truncate">{{ $amenity->name }}</span>
                            </span>
                            <button type="button" x-on:click="amenityId = @js($amenity->id); amenityName = @js($amenity->name); confirmOpen = true"
                                aria-label="{{ __('8ccdb328-c743-46c7-bd4d-735ab9d86ce6') }} {{ $amenity->name }}"
                                class="ck-focus flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-ink/30 transition hover:bg-rose-50 hover:text-rose-600 sm:opacity-0 sm:group-hover:opacity-100 sm:focus:opacity-100">
                                <i class="fa-solid fa-trash-can text-[11px]" aria-hidden="true"></i>
                            </button>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        {{-- Giờ nhận / trả phòng --}}
        <form wire:submit="save" class="flex flex-col justify-between gap-6">
            <div class="space-y-4">
                <h3 class="text-sm font-semibold text-ink">{{ rtrim(__('7bde3146-58f2-4621-bff3-2cc0864929f6'), ':') }}</h3>
                <div class="ck-ticket flex items-center gap-3 rounded-[1.5rem] bg-ink px-5 py-5 text-white" style="--ck-notch: 50%">
                    <div class="min-w-0 flex-1">
                        <label for="am-checkin" class="text-[10px] font-bold uppercase tracking-[0.2em] text-white/50">{{ __('f6de0804-c42e-42fa-be6f-f29177d8a8ee') }}</label>
                        <input id="am-checkin" type="time" wire:model="checkin_time"
                            class="mt-1 w-full rounded-xl border-white/10 bg-white/10 px-3 py-2 font-display text-xl font-semibold text-white [color-scheme:dark] focus:border-rose-400 focus:ring-rose-400/30">
                    </div>
                    <i class="fa-solid fa-moon mt-5 shrink-0 text-rose-300" aria-hidden="true"></i>
                    <div class="min-w-0 flex-1">
                        <label for="am-checkout" class="text-[10px] font-bold uppercase tracking-[0.2em] text-white/50">{{ __('6cf9e856-4039-4f61-bae1-85ea8686ec5b') }}</label>
                        <input id="am-checkout" type="time" wire:model="checkout_time"
                            class="mt-1 w-full rounded-xl border-white/10 bg-white/10 px-3 py-2 font-display text-xl font-semibold text-white [color-scheme:dark] focus:border-rose-400 focus:ring-rose-400/30">
                    </div>
                </div>
                <p class="flex gap-2 rounded-2xl bg-sky-50 px-4 py-3 text-xs leading-relaxed text-sky-800 ring-1 ring-sky-100">
                    <i class="fa-solid fa-circle-info mt-0.5 text-sky-500" aria-hidden="true"></i>
                    {{ __('1b8decbf-dd8e-4458-a637-93f3b62dd10d') }}
                </p>
            </div>

            <div class="flex justify-end border-t border-dashed border-paper-300 pt-5">
                <button type="submit" wire:loading.attr="disabled" wire:target="save"
                    class="ck-focus inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-ink px-6 py-3 text-sm font-bold text-white shadow-lg transition hover:bg-rose-500 disabled:opacity-60 sm:w-auto">
                    <i wire:loading.remove wire:target="save" class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                    <i wire:loading wire:target="save" class="fa-solid fa-circle-notch animate-spin" aria-hidden="true"></i>
                    {{ __('918f4b10-1127-4aa7-b915-8d6a72202eb3') }}
                </button>
            </div>
        </form>
    </div>

    {{-- Hộp xác nhận xoá tiện ích --}}
    <div x-show="confirmOpen" style="display: none;" x-transition.opacity
        class="fixed inset-0 z-50 flex items-end justify-center bg-ink/60 p-0 backdrop-blur-sm sm:items-center sm:p-4"
        role="alertdialog" aria-modal="true" aria-labelledby="am-confirm-title" aria-describedby="am-confirm-desc">
        <div x-on:click.outside="confirmOpen = false" x-show="confirmOpen" x-transition
            x-effect="if (confirmOpen) $nextTick(() => $refs.cancelDelete.focus())"
            class="w-full max-w-sm rounded-t-[2rem] bg-white p-6 shadow-2xl sm:rounded-[2rem]">
            <span class="mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-rose-50 text-rose-500" aria-hidden="true"><i class="fa-solid fa-trash-can"></i></span>
            <h3 id="am-confirm-title" class="ck-heading text-xl">{{ __('02f7ba26-cd38-4015-9e06-caae9481eb0d') }}</h3>
            <p id="am-confirm-desc" class="mt-1 text-sm text-ink/60">
                <span class="font-semibold text-ink" x-text="amenityName"></span> — {{ __('6bfe754c-413b-45d3-8920-d5c10456d159') }}
            </p>
            <div class="mt-6 grid grid-cols-2 gap-3">
                <button type="button" x-ref="cancelDelete" x-on:click="confirmOpen = false" class="ck-focus rounded-2xl bg-paper-100 py-3 text-sm font-bold text-ink hover:bg-paper-200">{{ __('a98b59db-8532-4dd1-a488-e6b27a5e03a6') }}</button>
                <button type="button" x-on:click="$wire.set('deleteId', amenityId); $wire.deleteAmenity(); confirmOpen = false"
                    class="ck-focus rounded-2xl bg-rose-500 py-3 text-sm font-bold text-white hover:bg-rose-600">{{ __('705e9293-3628-48b0-b9ac-07a7a658e2a8') }}</button>
            </div>
        </div>
    </div>
</section>
