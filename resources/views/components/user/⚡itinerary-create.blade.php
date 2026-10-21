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
        // Ô nào vừa được sửa thì bỏ thông báo lỗi cũ của ô đó
        $this->resetErrorBag($key);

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

@php
    $activityTypes = config('activities.types');
    $totalActivities = collect($days)->sum(fn ($d) => count($d['activities'] ?? []));
    $totalPhotos = collect($days)->flatMap(fn ($d) => $d['activities'] ?? [])
        ->sum(fn ($a) => is_array($a['thumbnail'] ?? null) ? count($a['thumbnail']) : 0);
    $coverUrl = null;
    try { $coverUrl = $thumbnail ? $thumbnail->temporaryUrl() : null; } catch (\Throwable $e) { $coverUrl = null; }
@endphp

<div class="ck-paper -mx-4 md:mx-0 -mt-4 min-h-screen px-4 md:px-6 lg:px-8 pt-5 md:pt-8 pb-36 lg:pb-14">
    <div class="max-w-4xl mx-auto">

        {{-- ============ LỜI MỞ ĐẦU ============ --}}
        <header class="mb-6 md:mb-8 flex items-start gap-3">
            <a href="{{ route('user.dashboard') }}" aria-label="{{ __('378ec7d2-e38c-47a2-b827-30732d22b8c7') }}"
               class="ck-focus mt-1 flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white text-ink/60 shadow-sm ring-1 ring-ink/5 transition hover:text-rose-600">
                <i class="fa-solid fa-arrow-left text-sm" aria-hidden="true"></i>
            </a>
            <div class="space-y-1.5">
                <span class="ck-eyebrow">{{ __('b6a357a2-f452-4706-a0ed-bdbb86ffe93a') }}</span>
                <h1 class="ck-heading text-2xl sm:text-3xl md:text-4xl">{{ __('67956f7a-52ee-46a9-bf29-9ad401791b9c') }}</h1>
                <p class="text-sm text-ink/60">{{ __('7ed3f39b-4d01-48f2-b706-90e2dfe637b5') }}</p>
            </div>
        </header>

        <form wire:submit.prevent="save" novalidate class="space-y-8 md:space-y-10">

            @if($errors->any())
                <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    <p class="font-bold"><i class="fa-solid fa-circle-exclamation mr-1" aria-hidden="true"></i>{{ __('938d8ce3-d10f-4d4b-a467-fde37e1f803b') }}</p>
                    <ul class="mt-1 list-disc space-y-0.5 pl-6 text-xs">
                        @foreach(array_unique($errors->all()) as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- ============ BÌA SỔ ============ --}}
            <section aria-label="{{ __('e80b7fd1-5820-426f-8508-4c9641f477a9') }}" class="relative overflow-hidden rounded-r-[1.75rem] rounded-l-lg bg-white pl-6 shadow-[0_24px_50px_-26px_rgba(20,33,61,0.45)] ring-1 ring-ink/5">
                <span class="ck-spiral absolute inset-y-0 left-0 w-6" aria-hidden="true"></span>
                <div class="grid grid-cols-1 gap-6 p-5 sm:p-8 md:grid-cols-[13rem_1fr] md:gap-8">

                    {{-- ảnh bìa polaroid --}}
                    <div>
                        <label for="itin-cover"
                            class="group relative mx-auto block w-48 md:w-full -rotate-2 cursor-pointer bg-white p-2 pb-9 shadow-[3px_10px_20px_-8px_rgba(20,33,61,0.5)] ring-1 ring-ink/5 transition hover:rotate-0 focus-within:ring-2 focus-within:ring-rose-500">
                            <span class="absolute -top-2.5 left-1/2 z-10 h-5 w-14 -translate-x-1/2 -rotate-3 bg-paper-200/90 shadow-sm" aria-hidden="true"></span>
                            <span class="relative flex aspect-[4/5] items-center justify-center overflow-hidden bg-paper-100">
                                @if($coverUrl)
                                    <img src="{{ $coverUrl }}" alt="" class="h-full w-full object-cover">
                                @else
                                    <span class="flex flex-col items-center gap-2 px-3 text-center text-ink/40 group-hover:text-rose-500">
                                        <i class="fa-regular fa-image text-3xl" aria-hidden="true"></i>
                                        <span class="text-xs font-bold">{{ __('ea1ab834-c59b-4c80-aff0-49344440e907') }}</span>
                                    </span>
                                @endif
                                <span wire:loading.flex wire:target="thumbnail" class="absolute inset-0 flex-col items-center justify-center gap-1 bg-white/85" role="status">
                                    <i class="fa-solid fa-spinner fa-spin text-xl text-rose-500" aria-hidden="true"></i>
                                    <span class="text-[11px] font-bold text-rose-600">{{ __('4d8ba879-a542-445b-a4bb-79f2b549b05f') }}</span>
                                </span>
                            </span>
                            <span class="absolute inset-x-2 bottom-1.5 truncate text-center font-hand text-lg text-ink/60">
                                {{ $coverUrl ? __('01273208-3d99-47e8-8453-e70d52e6c18b') : __('e80b7fd1-5820-426f-8508-4c9641f477a9') }}
                            </span>
                            <input id="itin-cover" type="file" wire:model="thumbnail" accept=".jpg,.jpeg,.png,.webp,.gif" class="sr-only"
                                @error('thumbnail') aria-invalid="true" aria-describedby="itin-cover-error" @enderror>
                        </label>
                        <p class="mt-3 text-center text-[11px] text-ink/40">{{ __('b1e6a95c-8c2b-4035-bb23-5f22a88ea176') }}</p>
                        @error('thumbnail') <p id="itin-cover-error" class="mt-1 text-center text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="min-w-0 space-y-5">
                        <div>
                            <label for="itin-title" class="mb-1 block font-hand text-2xl text-ink">{{ __('690b7149-b82f-4cf2-a013-daa802479a8f') }} <span class="text-rose-500" aria-hidden="true">*</span></label>
                            <input id="itin-title" type="text" wire:model="title" autocomplete="off"
                                @input="$el.removeAttribute('aria-invalid'); document.getElementById('itin-title-error')?.remove()"
                                placeholder="{{ __('f76febbc-f2ff-4671-9ec9-d677d1c0470a') }}"
                                @error('title') aria-invalid="true" aria-describedby="itin-title-error" @enderror
                                class="w-full border-0 border-b-2 border-dashed border-paper-300 bg-transparent px-0 py-2 font-display text-2xl md:text-3xl font-semibold text-ink placeholder:font-sans placeholder:text-base placeholder:font-medium placeholder:text-ink/30 focus:border-rose-400 focus:ring-0">
                            @error('title') <p id="itin-title-error" class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="itin-intro" class="mb-1 block font-hand text-2xl text-ink">{{ __('8a87e557-5036-4bcc-9594-bbaf88204f5a') }}</label>
                            <textarea id="itin-intro" wire:model="description" rows="4"
                                placeholder="{{ __('80368dd2-5a3f-47c0-954f-f187094a6e4d') }}"
                                x-data x-init="$el.style.height = Math.max($el.scrollHeight, 112) + 'px'"
                                @input="$el.style.height = 'auto'; $el.style.height = Math.max($el.scrollHeight, 112) + 'px'"
                                class="block w-full resize-none overflow-hidden border-0 bg-transparent px-0 font-hand text-[1.35rem] leading-[28px] text-ink/85 placeholder:font-sans placeholder:text-sm placeholder:leading-[28px] placeholder:text-ink/30 focus:ring-0"
                                style="background-image: repeating-linear-gradient(to bottom, transparent 0 27px, rgba(20,33,61,0.1) 27px 28px); background-attachment: local;"></textarea>
                        </div>
                        <p class="flex flex-wrap gap-2 text-xs font-bold text-ink/60" aria-live="polite">
                            <span class="rounded-full bg-paper-100 px-3 py-1"><i class="fa-regular fa-calendar mr-1" aria-hidden="true"></i>{{ count($days) }} {{ __('e1c36648-aa47-4eab-b289-1d045df24876') }}</span>
                            <span class="rounded-full bg-paper-100 px-3 py-1"><i class="fa-solid fa-location-dot mr-1 text-rose-400" aria-hidden="true"></i>{{ $totalActivities }} {{ __('b4455e85-def3-49a9-8313-e52b7f7adb08') }}</span>
                            <span class="rounded-full bg-paper-100 px-3 py-1"><i class="fa-regular fa-images mr-1" aria-hidden="true"></i>{{ $totalPhotos }} {{ __('0528d7b7-000f-4aea-b14e-37e6a3a4804b') }}</span>
                        </p>
                    </div>
                </div>
            </section>

            {{-- ============ CÁC TRANG NGÀY ============ --}}
            @foreach($days as $index => $day)
                @php $dayNo = $day['day_number']; @endphp
                <section wire:key="day-{{ $index }}" aria-labelledby="day-heading-{{ $index }}"
                         class="relative bg-white shadow-[0_24px_50px_-28px_rgba(20,33,61,0.45)] ring-1 ring-ink/5 {{ $loop->odd ? 'md:-rotate-[0.4deg]' : 'md:rotate-[0.4deg]' }}">
                    <span class="ck-pin text-rose-500" aria-hidden="true"></span>

                    <div class="flex items-start gap-4 border-b-2 border-dashed border-paper-300 px-5 pb-4 pt-6 md:px-8">
                        <span id="day-heading-{{ $index }}" class="flex shrink-0 flex-col items-center leading-none">
                            <span class="text-[9px] font-bold uppercase tracking-[0.25em] text-ink/40">{{ __('781f5227-b911-40aa-9e21-5e64f5ff1683') }}</span>
                            <span class="font-display text-4xl md:text-5xl font-semibold text-rose-500 tabular-nums">{{ str_pad($dayNo, 2, '0', STR_PAD_LEFT) }}</span>
                        </span>
                        <div class="min-w-0 flex-1 pt-1">
                            <label for="day-title-{{ $index }}" class="sr-only">{{ __('853fe1df-fbde-47ca-9044-a84a2743a15c', ['n' => $dayNo]) }}</label>
                            <input id="day-title-{{ $index }}" type="text" wire:model="days.{{ $index }}.title" autocomplete="off"
                                @input="$el.removeAttribute('aria-invalid'); document.getElementById('day-title-error-{{ $index }}')?.remove()"
                                placeholder="{{ __('0cead5ec-6917-4594-9d4c-a17f2c41b153') }}"
                                @error("days.$index.title") aria-invalid="true" aria-describedby="day-title-error-{{ $index }}" @enderror
                                class="w-full border-0 border-b-2 border-dashed border-transparent bg-transparent px-0 py-1 font-display text-xl md:text-2xl font-semibold text-ink placeholder:font-sans placeholder:text-base placeholder:font-medium placeholder:text-ink/30 focus:border-rose-300 focus:ring-0">
                            @error("days.$index.title") <p id="day-title-error-{{ $index }}" class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        @if(count($days) > 1)
                            <button type="button" wire:click="deleteDay({{ $index }})"
                                @if(count($day['activities'])) wire:confirm="{{ __('4731be16-30e3-4fd2-b622-bb1196ba2525') }}" @endif
                                wire:loading.attr="disabled" wire:target="deleteDay({{ $index }})"
                                aria-label="{{ __('a96f27e0-18ed-4a42-9915-55d594dfa086', ['n' => $dayNo]) }}" title="{{ __('a96f27e0-18ed-4a42-9915-55d594dfa086', ['n' => $dayNo]) }}"
                                class="ck-focus flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-ink/30 transition hover:bg-rose-50 hover:text-rose-500">
                                <i class="fa-regular fa-trash-can" aria-hidden="true"></i>
                            </button>
                        @endif
                    </div>

                    <div class="px-4 py-6 md:px-8">
                        @if(count($day['activities']))
                            <ol class="relative">
                                @foreach($day['activities'] as $actIndex => $activity)
                                    @php
                                        $typeKey = $activity['activity_type'] ?? 'sightseeing';
                                        $typeInfo = $activityTypes[$typeKey] ?? null;
                                        $uploads = $activity['thumbnail_upload'] ?? [];
                                        $previews = collect(is_array($uploads) ? $uploads : [])
                                            ->map(function ($f) { try { return $f->temporaryUrl(); } catch (\Throwable $e) { return null; } })
                                            ->filter()->values();
                                        $field = "days.$index.activities.$actIndex";
                                    @endphp
                                    <li wire:key="act-{{ $index }}-{{ $actIndex }}" class="relative grid grid-cols-[2.25rem_1fr] gap-x-3 pb-6 last:pb-2 sm:grid-cols-[2.5rem_1fr] sm:gap-x-4">
                                        <span class="absolute bottom-0 left-[1.125rem] top-10 border-l-2 border-dashed border-paper-300 sm:left-5" aria-hidden="true"></span>
                                        <span class="relative z-10 mt-1 flex h-9 w-9 items-center justify-center rounded-full bg-rose-500 text-white ring-4 ring-white sm:h-10 sm:w-10" aria-hidden="true">
                                            <i class="fa-solid {{ $typeInfo['icon'] ?? 'fa-circle' }} text-xs"></i>
                                        </span>

                                        <div class="min-w-0 rounded-2xl bg-paper-50 p-3 ring-1 ring-paper-200 sm:p-4">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <label class="sr-only" for="act-time-{{ $index }}-{{ $actIndex }}">{{ __('71442b08-32fd-4de5-a8bd-af01863fc47e') }}</label>
                                                <input id="act-time-{{ $index }}-{{ $actIndex }}" type="time" wire:model="{{ $field }}.time"
                                                    class="w-[8.75rem] rounded-xl border-paper-300 bg-white py-2 font-mono text-sm font-bold text-ink focus:border-rose-400 focus:ring-4 focus:ring-rose-500/10">

                                                <label class="sr-only" for="act-type-{{ $index }}-{{ $actIndex }}">{{ __('2db0e107-af3a-4cf1-bb22-93e6b4ecb9bf') }}</label>
                                                <select id="act-type-{{ $index }}-{{ $actIndex }}" wire:model.live="{{ $field }}.activity_type"
                                                    class="min-w-0 flex-1 rounded-xl border-paper-300 bg-white py-2 text-sm font-semibold text-ink focus:border-rose-400 focus:ring-4 focus:ring-rose-500/10 sm:flex-none sm:w-48">
                                                    @foreach($activityTypes as $value => $info)
                                                        <option value="{{ $value }}">{{ __($info['label']) }}</option>
                                                    @endforeach
                                                </select>

                                                <button type="button" wire:click="deleteActivity({{ $index }}, {{ $actIndex }})"
                                                    wire:loading.attr="disabled" wire:target="deleteActivity({{ $index }}, {{ $actIndex }})"
                                                    aria-label="{{ __('b9fde1d2-1484-4204-95dd-85854df6d535', ['n' => $actIndex + 1]) }}" title="{{ __('b9fde1d2-1484-4204-95dd-85854df6d535', ['n' => $actIndex + 1]) }}"
                                                    class="ck-focus ml-auto flex h-9 w-9 items-center justify-center rounded-xl text-ink/30 transition hover:bg-rose-50 hover:text-rose-500">
                                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                                </button>
                                            </div>

                                            <label class="sr-only" for="act-content-{{ $index }}-{{ $actIndex }}">{{ __('3a10e9a4-2cb8-4082-907b-a91cc62a66b0') }}</label>
                                            <textarea id="act-content-{{ $index }}-{{ $actIndex }}" wire:model="{{ $field }}.content" rows="2"
                                                placeholder="{{ __('f47b257e-9421-46be-b5cd-e95c99a5f10a') }}"
                                                x-data x-init="$el.style.height = Math.max($el.scrollHeight, 56) + 'px'"
                                                @input="$el.style.height = 'auto'; $el.style.height = Math.max($el.scrollHeight, 56) + 'px'"
                                                class="mt-3 block w-full resize-none overflow-hidden border-0 bg-transparent px-0 font-hand text-xl leading-[28px] text-ink/85 placeholder:font-sans placeholder:text-sm placeholder:leading-[28px] placeholder:text-ink/30 focus:ring-0"
                                                style="background-image: repeating-linear-gradient(to bottom, transparent 0 27px, rgba(20,33,61,0.1) 27px 28px); background-attachment: local;"></textarea>

                                            {{-- ảnh đính kèm --}}
                                            <div class="mt-3 flex flex-wrap items-center gap-3"
                                                 x-data="{ uploading: false, progress: 0, failed: false }"
                                                 x-on:livewire-upload-start="uploading = true; failed = false; progress = 0"
                                                 x-on:livewire-upload-finish="uploading = false"
                                                 x-on:livewire-upload-error="uploading = false; failed = true"
                                                 x-on:livewire-upload-progress="progress = $event.detail.progress">
                                                @foreach($previews as $pi => $url)
                                                    <span class="relative block h-16 w-16 bg-white p-1 pb-3 shadow-[2px_6px_10px_-6px_rgba(20,33,61,0.6)] ring-1 ring-ink/5 {{ $pi % 2 ? 'rotate-3' : '-rotate-3' }}">
                                                        <img src="{{ $url }}" alt="" class="h-full w-full object-cover">
                                                    </span>
                                                @endforeach

                                                <label for="act-photos-{{ $index }}-{{ $actIndex }}"
                                                    class="inline-flex cursor-pointer items-center gap-2 rounded-xl border-2 border-dashed border-paper-300 bg-white px-3 py-2 text-xs font-bold text-ink/60 transition hover:border-rose-300 hover:text-rose-600 focus-within:ring-2 focus-within:ring-rose-500">
                                                    <span x-show="!uploading"><i class="fa-solid fa-paperclip mr-1" aria-hidden="true"></i>{{ __('f5ca84cd-3ea9-48fc-b05b-1209539f327d') }}</span>
                                                    <span x-show="uploading" style="display: none;" role="status"><i class="fa-solid fa-spinner fa-spin mr-1 text-rose-500" aria-hidden="true"></i>{{ __('4d8ba879-a542-445b-a4bb-79f2b549b05f') }} <span x-text="progress + '%'"></span></span>
                                                    <input id="act-photos-{{ $index }}-{{ $actIndex }}" type="file" multiple accept=".jpg,.jpeg,.png,.webp,.gif" class="sr-only"
                                                        wire:model="{{ $field }}.thumbnail_upload" aria-label="{{ __('4b42f969-4496-420a-8ca3-81b7d3cc3293') }}">
                                                </label>
                                                <p x-show="failed" style="display: none;" class="w-full text-xs font-semibold text-rose-600" role="alert">
                                                    <i class="fa-solid fa-triangle-exclamation mr-1" aria-hidden="true"></i>{{ __('fdbf85ec-d9d1-47c9-8888-6824e6fb5410') }}
                                                </p>
                                            </div>
                                        </div>
                                    </li>
                                @endforeach
                            </ol>
                        @else
                            <p class="mb-4 rounded-2xl border-2 border-dashed border-paper-300 bg-paper-50 px-4 py-5 text-center font-hand text-xl text-ink/45">
                                {{ __('6f9ecfe2-8a7e-4932-90fb-307cd92e8ef9') }}
                            </p>
                        @endif

                        <button type="button" wire:click="addActivity({{ $index }})"
                            wire:loading.attr="disabled" wire:target="addActivity({{ $index }})"
                            class="ck-focus mt-2 inline-flex items-center gap-2 rounded-full bg-rose-50 px-4 py-2 text-xs font-bold text-rose-600 transition hover:bg-rose-100 disabled:opacity-60">
                            <i wire:loading.remove wire:target="addActivity({{ $index }})" class="fa-solid fa-plus" aria-hidden="true"></i>
                            <i wire:loading wire:target="addActivity({{ $index }})" class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                            {{ __('8a4db295-da20-4edb-87de-a11b0cea0913') }}
                        </button>
                    </div>
                </section>
            @endforeach

            <button type="button" wire:click="addDay" wire:loading.attr="disabled" wire:target="addDay"
                class="ck-focus flex w-full flex-col items-center justify-center gap-1 border-2 border-dashed border-paper-300 bg-white/50 py-8 text-ink/50 transition hover:border-rose-300 hover:bg-white hover:text-rose-600 disabled:opacity-60">
                <i wire:loading.remove wire:target="addDay" class="fa-solid fa-file-circle-plus text-2xl" aria-hidden="true"></i>
                <i wire:loading wire:target="addDay" class="fa-solid fa-spinner fa-spin text-2xl" aria-hidden="true"></i>
                <span class="font-hand text-2xl">{{ __('66001cca-22c1-4f28-9746-df41b45a9727') }} — {{ __('781f5227-b911-40aa-9e21-5e64f5ff1683') }} {{ count($days) + 1 }}</span>
            </button>

            {{-- ============ GHIM LÊN TƯỜNG ============ --}}
            <div class="fixed inset-x-0 bottom-0 z-40 border-t border-paper-300 bg-paper/95 px-4 py-3 backdrop-blur-md lg:static lg:border-0 lg:bg-transparent lg:p-0 lg:backdrop-blur-none">
                <div class="mx-auto flex max-w-4xl items-center justify-between gap-3">
                    <p class="hidden text-xs font-bold text-ink/50 sm:block">
                        {{ count($days) }} {{ __('e1c36648-aa47-4eab-b289-1d045df24876') }} · {{ $totalActivities }} {{ __('b4455e85-def3-49a9-8313-e52b7f7adb08') }} · {{ $totalPhotos }} {{ __('0528d7b7-000f-4aea-b14e-37e6a3a4804b') }}
                    </p>
                    <div class="flex flex-1 items-center justify-end gap-2 sm:flex-none">
                        <a href="{{ route('user.dashboard') }}" class="ck-focus rounded-2xl px-5 py-3.5 text-sm font-bold text-ink/60 transition hover:bg-white">{{ __('378ec7d2-e38c-47a2-b827-30732d22b8c7') }}</a>
                        <button type="submit" wire:loading.attr="disabled" wire:target="save, thumbnail"
                            class="ck-focus flex flex-1 items-center justify-center gap-2 rounded-2xl bg-rose-500 px-6 py-3.5 text-sm font-bold text-white shadow-lg shadow-rose-500/30 transition hover:bg-rose-600 active:scale-[0.98] disabled:cursor-wait disabled:opacity-70 sm:flex-none">
                            <span wire:loading.remove wire:target="save"><i class="fa-solid fa-thumbtack mr-1.5" aria-hidden="true"></i>{{ __('29332aa5-313e-421a-94de-293ba36c61f4') }}</span>
                            <span wire:loading wire:target="save"><i class="fa-solid fa-circle-notch fa-spin mr-1.5" aria-hidden="true"></i>{{ __('1506a1c1-0d11-4eac-8c4b-7d4a0ea6f493') }}</span>
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
