{{--
    Bản đồ khám phá địa điểm check-in (trang chủ).
    Dữ liệu marker tải theo khung nhìn qua API; thư viện bản đồ chỉ tải khi khu vực này sắp hiện ra.
--}}
@php
    $config['texts'] = [
        'viewDetail' => __('Xem chi tiết'),
        'popupError' => __('Không tải được thông tin địa điểm. Hãy thử lại.'),
        'provinceNoArea' => __('Chưa có dữ liệu vị trí cho tỉnh này — bạn có thể kéo bản đồ để khám phá.'),
        'modeArea' => __('Khu vực đang xem'),
        'modeNear' => __('Gần bạn'),
        'nationwide' => __('Toàn quốc'),
        'geoUnsupported' => __('Trình duyệt không hỗ trợ định vị.'),
        'geoDenied' => __('Bạn chưa cho phép truy cập vị trí.'),
        'geoFailed' => __('Không xác định được vị trí của bạn.'),
    ];
@endphp

<section aria-labelledby="discovery-map-title" @class(['mx-auto max-w-7xl' => ! $explorer, 'h-full' => $explorer]) x-data="discoveryMap(@js($config))">
    @if ($explorer)
        <h1 id="discovery-map-title" class="sr-only">{{ __('Bản đồ địa điểm check-in') }}</h1>
    @else
    <div class="mb-5 md:mb-7 flex flex-wrap items-end justify-between gap-4">
        <div class="space-y-1.5">
            <span class="ck-eyebrow">{{ __('Bản đồ check-in') }}</span>
            <h2 id="discovery-map-title" class="ck-heading text-3xl md:text-4xl">{{ __('Khám phá địa điểm trên bản đồ') }}</h2>
            <p class="max-w-xl text-sm text-ink/60">{{ __('Kéo, phóng to hoặc chọn tỉnh / thành để xem các điểm check-in do cộng đồng chia sẻ.') }}</p>
        </div>
        <a href="{{ route('place.map') }}" class="ck-focus inline-flex items-center gap-2 rounded-full bg-white px-4 py-2 text-sm font-bold text-ink shadow-sm ring-1 ring-ink/10 transition hover:text-rose-600">
            <i class="fa-solid fa-expand" aria-hidden="true"></i> {{ __('Mở trang bản đồ') }}
        </a>
    </div>
    @endif

    {{-- ============ Bộ lọc ============ --}}
    <div @class(['grid h-full min-h-0 grid-cols-1 grid-rows-[auto_minmax(0,1fr)_auto] lg:grid-cols-[21rem_minmax(0,1fr)] lg:grid-rows-[auto_minmax(0,1fr)]' => $explorer])>
    <div @class(['relative z-20 gap-3', 'mb-3 flex flex-col md:flex-row md:items-center' => ! $explorer, 'grid grid-cols-2 border-b border-paper-300 bg-paper px-3 py-2 lg:grid-cols-1 lg:p-4' => $explorer])>
        @if ($explorer)
            <nav aria-label="{{ __('Điều hướng bản đồ') }}" class="col-span-full flex items-center justify-between gap-2">
                <a href="{{ route('place.index') }}" class="ck-focus inline-flex items-center gap-2 rounded-full px-3 py-2 text-sm font-bold text-ink hover:bg-white">
                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> {{ __('Quay lại') }}
                </a>
                <a href="{{ route('home') }}" class="ck-focus inline-flex items-center gap-2 rounded-full bg-white px-3 py-2 text-sm font-bold text-ink shadow-sm hover:text-rose-600">
                    <i class="fa-solid fa-house" aria-hidden="true"></i> {{ __('Trang chủ') }}
                </a>
            </nav>
        @endif
        <label @class(['relative min-w-0', 'flex-1 md:max-w-sm' => ! $explorer])>
            <span class="sr-only">{{ __('Tìm địa điểm trên bản đồ') }}</span>
            <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-sm text-ink/40" aria-hidden="true"></i>
            <input type="search" x-model="q" x-on:input="onSearchInput()" maxlength="100"
                   placeholder="{{ __('Tìm tên địa điểm…') }}"
                   class="w-full rounded-full border-0 bg-white py-3 pl-11 pr-4 text-sm text-ink shadow-sm ring-1 ring-ink/10 placeholder:text-ink/40 focus:ring-2 focus:ring-rose-400">
        </label>

        <div @class(['relative min-w-0', 'shrink-0 md:w-64' => ! $explorer]) x-id="['province-options']"
             x-on:click.outside="provincePickerOpen = false"
             x-on:focusout="if (!$el.contains($event.relatedTarget)) provincePickerOpen = false">
            <i class="fa-solid fa-location-dot pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-sm text-rose-500" aria-hidden="true"></i>
            <input type="text" role="combobox" aria-autocomplete="list" autocomplete="off"
                   aria-label="{{ __('Tỉnh / thành phố') }}" :aria-expanded="provincePickerOpen"
                   :aria-controls="$id('province-options')"
                   :aria-activedescendant="provincePickerOpen && provinceActive >= 0 ? $id('province-options') + '-' + provinceActive : null"
                   :value="provincePickerOpen ? provinceQuery : provinceLabel"
                   placeholder="{{ __('Gõ tên tỉnh / thành phố…') }}"
                   x-ref="provinceInput"
                   x-on:focus="openProvincePicker()"
                   x-on:click="if (!provincePickerOpen) openProvincePicker()"
                   x-on:input="provinceQuery = $event.target.value; provinceActive = provinceOptions.length ? 0 : -1"
                   x-on:keydown.arrow-down.prevent="moveProvinceOption(1)"
                   x-on:keydown.arrow-up.prevent="moveProvinceOption(-1)"
                   x-on:keydown.enter.prevent="if (provincePickerOpen) chooseProvince(provinceOptions[Math.max(0, provinceActive)]); else openProvincePicker()"
                   x-on:keydown.escape="if (provincePickerOpen) { $event.stopPropagation(); provincePickerOpen = false; }"
                   class="w-full rounded-full border-0 bg-white py-3 pl-10 pr-10 text-sm font-semibold text-ink shadow-sm ring-1 ring-ink/10 placeholder:text-ink/50 focus:ring-2 focus:ring-rose-400">
            <button type="button" tabindex="-1" aria-label="{{ __('Chọn tỉnh / thành phố') }}"
                    x-on:mousedown.prevent
                    x-on:click="if (provincePickerOpen) provincePickerOpen = false; else { $refs.provinceInput.focus(); if (!provincePickerOpen) openProvincePicker(); }"
                    class="absolute inset-y-0 right-0 flex w-10 items-center justify-center rounded-r-full text-ink/50">
                <i class="fa-solid fa-chevron-down text-[10px] transition-transform" :class="{ 'rotate-180': provincePickerOpen }" aria-hidden="true"></i>
            </button>
            <div x-show="provincePickerOpen" x-cloak class="absolute inset-x-0 top-full mt-2 rounded-2xl border border-paper-300 bg-white p-1.5 shadow-xl">
                <ul x-ref="provinceList" :id="$id('province-options')" role="listbox" aria-label="{{ __('Danh sách tỉnh / thành phố') }}" class="max-h-64 overflow-y-auto overscroll-contain">
                    <template x-for="(province, index) in provinceOptions" :key="province.id">
                        <li role="option" :id="$id('province-options') + '-' + index" :aria-selected="province.id === provinceId"
                            x-on:mousedown.prevent x-on:click="chooseProvince(province)"
                            :class="provinceActive === index ? 'bg-rose-50 text-rose-700' : 'text-ink hover:bg-paper-100'"
                            class="flex cursor-pointer items-center justify-between gap-2 rounded-xl px-3 py-2.5 text-sm">
                            <span x-text="province.name"></span>
                            <i x-show="province.id === provinceId" class="fa-solid fa-check text-xs text-rose-600" aria-hidden="true"></i>
                        </li>
                    </template>
                </ul>
                <p x-show="!provinceOptions.length" role="status" class="px-3 py-3 text-sm text-ink/60">{{ __('Không tìm thấy tỉnh / thành phố') }}</p>
            </div>
        </div>

        @if (count($config['categories']))
            <div x-ref="categoryCarousel" @class(['flex min-w-0 items-center gap-1.5', 'md:flex-1' => ! $explorer, 'col-span-full' => $explorer]) role="group" aria-label="{{ __('Danh mục') }}">
                <button type="button" x-show="categoriesOverflow" x-cloak :disabled="!canScrollCategoriesBack"
                        x-on:click="scrollCategories(-1)" aria-label="{{ __('Danh mục trước') }}" title="{{ __('Danh mục trước') }}"
                        class="ck-focus grid size-9 shrink-0 place-items-center rounded-full bg-white text-xs text-ink shadow-sm ring-1 ring-ink/10 hover:text-rose-600 disabled:opacity-35">
                    <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
                </button>
                <div x-ref="categoryScroller" x-on:scroll.passive="updateCategoryScroll()" class="no-scrollbar min-w-0 flex-1 overflow-x-auto overscroll-x-contain">
                    <div x-ref="categoryStrip" class="flex w-max gap-2 px-1 py-1">
                @foreach ($config['categories'] as $category)
                    <button type="button" x-on:click="selectCategory('{{ $category['id'] }}')"
                            :aria-pressed="categoryId === '{{ $category['id'] }}' ? 'true' : 'false'"
                            :class="categoryId === '{{ $category['id'] }}' ? 'bg-ink text-white ring-ink' : 'bg-white text-ink/70 ring-ink/10 hover:text-rose-600'"
                            class="ck-focus inline-flex shrink-0 items-center gap-1.5 rounded-full px-3.5 py-2 text-xs font-bold shadow-sm ring-1 transition">
                        @if ($category['icon'])<span aria-hidden="true">{{ $category['icon'] }}</span>@endif {{ $category['name'] }}
                    </button>
                @endforeach
                    </div>
                </div>
                <button type="button" x-show="categoriesOverflow" x-cloak :disabled="!canScrollCategoriesForward"
                        x-on:click="scrollCategories(1)" aria-label="{{ __('Danh mục tiếp theo') }}" title="{{ __('Danh mục tiếp theo') }}"
                        class="ck-focus grid size-9 shrink-0 place-items-center rounded-full bg-white text-xs text-ink shadow-sm ring-1 ring-ink/10 hover:text-rose-600 disabled:opacity-35">
                    <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                </button>
            </div>
        @endif
    </div>

    {{-- ============ Bản đồ ============ --}}
    <div @class(['relative min-h-0 min-w-0 overflow-hidden bg-paper-200', 'rounded-[1.75rem] shadow-[0_24px_50px_-28px_rgba(20,33,61,0.45)] ring-1 ring-ink/10' => ! $explorer, 'lg:col-start-2 lg:row-start-1 lg:row-span-2' => $explorer])>
        <div x-ref="map" wire:ignore @class(['w-full', 'h-[68vh] min-h-[420px] md:h-[560px]' => ! $explorer, 'h-full' => $explorer]) role="region" aria-label="{{ __('Bản đồ địa điểm check-in') }}"></div>

        {{-- Khung chờ (trước khi bản đồ sẵn sàng) — cùng kích thước, không gây nhảy bố cục --}}
        <div x-show="status === 'idle' || status === 'loading'" class="ck-shimmer absolute inset-0 flex items-center justify-center" aria-hidden="true">
            <div class="flex flex-col items-center gap-3 text-ink/40">
                <i class="fa-solid fa-map-location-dot text-4xl"></i>
                <span class="text-sm font-semibold">{{ __('Đang tải bản đồ…') }}</span>
            </div>
        </div>

        {{-- Chế độ đang xem + nút điều khiển --}}
        <div x-show="status === 'ready'" x-cloak class="pointer-events-none absolute inset-x-3 top-3 flex flex-wrap items-start justify-between gap-2">
            <div class="pointer-events-auto flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/95 px-3 py-1.5 text-xs font-bold text-ink shadow-sm ring-1 ring-ink/10 backdrop-blur">
                    <i class="fa-solid" :class="mode === 'province' ? 'fa-location-dot text-rose-500' : (mode === 'near' ? 'fa-location-crosshairs text-blue-500' : 'fa-map text-ink/50')" aria-hidden="true"></i>
                    <span x-text="modeLabel"></span>
                </span>
                <span x-show="loading" class="inline-flex items-center gap-1.5 rounded-full bg-white/95 px-3 py-1.5 text-xs font-semibold text-ink/60 shadow-sm ring-1 ring-ink/10" role="status">
                    <i class="fa-solid fa-circle-notch animate-spin" aria-hidden="true"></i> {{ __('Đang tải địa điểm…') }}
                </span>
            </div>
            <div class="pointer-events-auto flex gap-2">
                <button type="button" x-on:click="nearMe()" :disabled="locating" :aria-busy="locating.toString()"
                        class="ck-focus inline-flex h-10 items-center gap-2 rounded-full bg-white/95 px-3.5 text-xs font-bold text-ink shadow-sm ring-1 ring-ink/10 transition hover:text-blue-600 disabled:opacity-60">
                    <i class="fa-solid" :class="locating ? 'fa-circle-notch animate-spin' : 'fa-location-crosshairs'" aria-hidden="true"></i>
                    <span class="hidden sm:inline">{{ __('Gần tôi') }}</span><span class="sr-only sm:hidden">{{ __('Gần tôi') }}</span>
                </button>
                <button type="button" x-on:click="resetView()" class="ck-focus inline-flex h-10 items-center gap-2 rounded-full bg-white/95 px-3.5 text-xs font-bold text-ink shadow-sm ring-1 ring-ink/10 transition hover:text-rose-600">
                    <i class="fa-solid fa-earth-asia" aria-hidden="true"></i>
                    <span class="hidden sm:inline">{{ __('Toàn quốc') }}</span><span class="sr-only sm:hidden">{{ __('Xem toàn quốc') }}</span>
                </button>
            </div>
        </div>

        {{-- Gợi ý chuyển sang khám phá theo vùng khi người dùng kéo ra khỏi tỉnh đang chọn --}}
        <div x-show="showSearchArea" x-cloak x-transition class="absolute left-1/2 top-16 -translate-x-1/2">
            <button type="button" x-on:click="searchThisArea()" class="ck-focus inline-flex items-center gap-2 rounded-full bg-ink px-4 py-2.5 text-xs font-bold text-white shadow-lg transition hover:bg-ink/90">
                <i class="fa-solid fa-rotate" aria-hidden="true"></i> {{ __('Tìm kiếm khu vực này') }}
            </button>
        </div>

        {{-- Thông báo nhỏ (định vị, tỉnh chưa có dữ liệu, dữ liệu bị giới hạn) --}}
        <div class="pointer-events-none absolute inset-x-3 bottom-3 flex flex-col items-start gap-2 sm:max-w-md" aria-live="polite">
            <p x-show="locateError" x-cloak x-text="locateError" class="pointer-events-auto rounded-xl bg-white/95 px-3 py-2 text-xs font-semibold text-rose-700 shadow ring-1 ring-rose-200"></p>
            <p x-show="provinceNotice" x-cloak x-text="provinceNotice" class="pointer-events-auto rounded-xl bg-white/95 px-3 py-2 text-xs font-semibold text-amber-800 shadow ring-1 ring-amber-200"></p>
            <p x-show="truncated || (grid && !items.length && visibleCount)" x-cloak class="pointer-events-auto rounded-xl bg-white/95 px-3 py-2 text-xs font-semibold text-ink/70 shadow ring-1 ring-ink/10">{{ __('Khu vực có rất nhiều địa điểm — phóng to để xem đầy đủ.') }}</p>
        </div>

        {{-- Trạng thái trống --}}
        <div x-show="isEmpty" x-cloak class="pointer-events-none absolute inset-0 flex items-center justify-center p-6">
            <div class="pointer-events-auto max-w-xs rounded-2xl bg-white/95 p-5 text-center shadow-lg ring-1 ring-ink/10 backdrop-blur">
                <i class="fa-solid fa-map-pin text-2xl text-rose-400" aria-hidden="true"></i>
                <p class="mt-2 font-display text-lg font-semibold text-ink">{{ __('Chưa có địa điểm trong khu vực này') }}</p>
                <p class="mt-1 text-sm text-ink/60">{{ __('Thử thu nhỏ bản đồ, đổi tỉnh hoặc bỏ bớt bộ lọc.') }}</p>
                <div class="mt-4 flex justify-center gap-2">
                    <button type="button" x-on:click="resetView()" class="ck-focus rounded-full bg-rose-500 px-4 py-2 text-xs font-bold text-white hover:bg-rose-600">{{ __('Xem toàn quốc') }}</button>
                    <button type="button" x-show="categoryId || q" x-on:click="clearFilters()" class="ck-focus rounded-full bg-white px-4 py-2 text-xs font-bold text-ink ring-1 ring-ink/15">{{ __('Bỏ lọc') }}</button>
                </div>
            </div>
        </div>

        {{-- Trạng thái lỗi --}}
        <div x-show="dataError || baseError" x-cloak class="absolute inset-0 flex items-center justify-center bg-paper-50/80 p-6 backdrop-blur-sm" role="alert">
            <div class="max-w-xs rounded-2xl bg-white p-5 text-center shadow-lg ring-1 ring-ink/10">
                <i class="fa-solid fa-triangle-exclamation text-2xl text-amber-500" aria-hidden="true"></i>
                <p class="mt-2 font-display text-lg font-semibold text-ink" x-text="baseError ? @js(__('Không tải được bản đồ')) : @js(__('Không tải được địa điểm'))"></p>
                <p class="mt-1 text-sm text-ink/60">{{ __('Kiểm tra kết nối mạng rồi thử lại, hoặc xem danh sách địa điểm.') }}</p>
                <div class="mt-4 flex justify-center gap-2">
                    <button type="button" x-on:click="retry()" class="ck-focus rounded-full bg-rose-500 px-4 py-2 text-xs font-bold text-white hover:bg-rose-600">{{ __('Thử lại') }}</button>
                    @unless ($explorer)
                        <a href="{{ route('place.index') }}" class="ck-focus rounded-full bg-white px-4 py-2 text-xs font-bold text-ink ring-1 ring-ink/15">{{ __('Xem danh sách') }}</a>
                    @endunless
                </div>
            </div>
        </div>

        {{-- Thẻ địa điểm dạng bottom sheet trên điện thoại --}}
        <div x-show="sheet.open" x-cloak x-transition.opacity class="absolute inset-x-2 bottom-2 sm:hidden" role="dialog" aria-label="{{ __('Thông tin địa điểm') }}">
            <div class="relative overflow-hidden rounded-2xl bg-white shadow-xl ring-1 ring-ink/10">
                <button type="button" x-on:click="closeSheet()" class="ck-focus absolute right-2 top-2 z-10 flex h-9 w-9 items-center justify-center rounded-full bg-white/90 text-ink shadow" aria-label="{{ __('Đóng') }}">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
                <template x-if="sheet.state === 'loading'">
                    <div class="flex gap-3 p-3" aria-busy="true"><div class="ck-shimmer h-20 w-20 shrink-0 rounded-xl"></div><div class="flex-1 space-y-2 pt-1"><div class="ck-shimmer h-4 w-3/4 rounded"></div><div class="ck-shimmer h-3 w-1/2 rounded"></div></div></div>
                </template>
                <template x-if="sheet.state === 'error'">
                    <p class="p-4 text-sm text-ink/70">{{ __('Không tải được thông tin địa điểm. Hãy thử lại.') }}</p>
                </template>
                <template x-if="sheet.state === 'ready' && sheet.place">
                    <a :href="sheet.place.url" class="flex gap-3 p-3">
                        <img x-show="sheet.place.image" :src="sheet.place.image" alt="" class="h-20 w-20 shrink-0 rounded-xl object-cover" loading="lazy">
                        <div class="min-w-0 flex-1 pr-8">
                            <p class="font-display text-base font-semibold leading-tight text-ink" x-text="sheet.place.title"></p>
                            <p class="mt-0.5 truncate text-xs text-ink/55" x-text="[sheet.place.category, sheet.place.province].filter(Boolean).join(' · ')"></p>
                            <p class="mt-1 line-clamp-2 text-xs text-ink/70" x-text="sheet.place.excerpt || sheet.place.address"></p>
                            <span class="mt-1.5 inline-flex items-center gap-1 text-xs font-bold text-rose-600">{{ __('Xem chi tiết') }} <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i></span>
                        </div>
                    </a>
                </template>
            </div>
        </div>
    </div>

    {{-- ============ Danh sách trong khung nhìn (thay thế có thể truy cập bằng bàn phím) ============ --}}
    <div @class(['min-w-0', 'max-h-[24dvh] min-h-0 overflow-y-auto overscroll-contain border-paper-300 bg-white p-3 lg:col-start-1 lg:row-start-2 lg:max-h-none lg:border-r lg:p-4' => $explorer])>
    <div @class(['flex flex-wrap items-center justify-between gap-2 text-sm', 'mt-4' => ! $explorer])>
        <p class="font-semibold text-ink/70" aria-live="polite">
            <span x-show="status === 'ready'" x-text="@js(__(':count địa điểm trong khung nhìn')).replace(':count', visibleCount)"></span>
        </p>
        @if ($counts['missing'] > 0)
            <p class="text-xs text-ink/50">
                <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                {{ __(':count địa điểm chưa có vị trí trên bản đồ —', ['count' => number_format($counts['missing'], 0, ',', '.')]) }}
                @if ($explorer)
                    {{ __('quay lại danh sách để xem') }}
                @else
                    <a href="{{ route('place.index') }}" class="font-bold text-rose-600 underline decoration-rose-200 underline-offset-2">{{ __('xem trong danh sách') }}</a>
                @endif
            </p>
        @endif
    </div>

    <ul x-show="items.length" x-cloak @class(['mt-3', 'grid gap-2' => $explorer, 'no-scrollbar -mx-4 flex snap-x gap-3 overflow-x-auto px-4 pb-2 md:mx-0 md:px-0' => ! $explorer]) aria-label="{{ __('Địa điểm trong khung nhìn') }}">
        <template x-for="item in items" :key="item.id">
            <li @class(['min-w-0', 'w-60 shrink-0 snap-start' => ! $explorer])>
                <div class="group flex h-full items-center gap-3 rounded-2xl bg-white p-2.5 shadow-sm ring-1 ring-ink/10 transition hover:ring-rose-300">
                    <button type="button" x-on:click="focusItem(item)" class="ck-focus h-14 w-14 shrink-0 overflow-hidden rounded-xl bg-paper-200" :aria-label="@js(__('Xem trên bản đồ: ')) + item.title">
                        <img x-show="item.thumb" :src="item.thumb" alt="" class="h-full w-full object-cover" loading="lazy">
                        <i x-show="!item.thumb" class="fa-solid fa-image text-ink/30" aria-hidden="true"></i>
                    </button>
                    <div class="min-w-0">
                        <a :href="@js(url('/place')) + '/' + item.slug" class="ck-focus line-clamp-2 text-sm font-bold leading-snug text-ink hover:text-rose-600" x-text="item.title"></a>
                        <button type="button" x-on:click="focusItem(item)" class="mt-0.5 text-xs font-semibold text-ink/50 hover:text-rose-600">
                            <i class="fa-solid fa-location-dot" aria-hidden="true"></i> {{ __('Xem trên bản đồ') }}
                        </button>
                    </div>
                </div>
            </li>
        </template>
    </ul>
    </div>
    </div>
</section>
