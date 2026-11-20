{{-- Trình chọn vị trí: bấm lên bản đồ hoặc kéo marker để đặt tọa độ; tìm theo địa chỉ; dùng gợi ý geocoding. --}}
@php
    $base = \Illuminate\Support\Str::beforeLast($getStatePath(), '.');
@endphp
<div
    x-data="placeLocationPicker({
        styleUrl: @js($styleUrl),
        defaultBounds: @js($defaultBounds),
        archipelagoZones: @js($archipelagoZones),
        islandsUrl: @js($islandsUrl),
        searchUrl: @js($searchUrl),
        latPath: @js($base.'.lat'),
        lngPath: @js($base.'.lng'),
    })"
    wire:ignore
    style="display:grid; gap:.75rem;"
>
    <div style="display:flex; gap:.5rem; flex-wrap:wrap;">
        <input type="search" x-model="query" x-on:keydown.enter.prevent="search()" value="{{ $address }}" x-init="query = @js($address)"
               placeholder="Nhập địa chỉ để tìm…" aria-label="Tìm địa chỉ"
               style="flex:1; min-width:12rem; border-radius:.5rem; border:1px solid rgba(127,127,127,.35); padding:.5rem .75rem; background:transparent;">
        <x-filament::button type="button" color="gray" icon="heroicon-m-magnifying-glass" x-on:click="search()" x-bind:disabled="searching">Tìm</x-filament::button>
    </div>

    <p x-show="message" x-text="message" style="font-size:.8rem; color:#b45309;"></p>

    <template x-if="results.length">
        <ul style="display:grid; gap:.25rem; font-size:.8rem;">
            <template x-for="(r, i) in results" :key="i">
                <li><button type="button" x-on:click="use(r)" style="text-align:left; text-decoration:underline;" x-text="r.display_name"></button></li>
            </template>
        </ul>
    </template>

    @if (count($candidates))
        <div style="font-size:.8rem;">
            <strong>Gợi ý chờ xác nhận:</strong>
            <ul style="display:grid; gap:.25rem; margin-top:.25rem;">
                @foreach ($candidates as $candidate)
                    <li><button type="button" x-on:click="use(@js($candidate))" style="text-align:left; text-decoration:underline;">{{ $candidate['display_name'] }} ({{ round($candidate['lat'], 5) }}, {{ round($candidate['lng'], 5) }})</button></li>
                @endforeach
            </ul>
        </div>
    @endif

    <div x-ref="map" style="height:360px; border-radius:.75rem; overflow:hidden; background:#f3e9d8;" role="region" aria-label="Bản đồ chọn vị trí"></div>
    <p style="font-size:.75rem; opacity:.7;">Bấm lên bản đồ hoặc kéo ghim để đặt vị trí. Ô vĩ độ / kinh độ bên dưới được cập nhật theo.</p>
</div>
