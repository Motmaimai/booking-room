// Trình chọn vị trí địa điểm trong admin (Filament). Đồng bộ hai chiều với ô lat / lng của form.
import * as maplibregl from 'maplibre-gl';
import 'maplibre-gl/dist/maplibre-gl.css';
// MapLibre v6 chạy web worker từ file riêng — để Vite xuất file đó thành asset và trỏ tới đúng URL
import workerUrl from 'maplibre-gl/dist/maplibre-gl-worker.mjs?url';
import { addArchipelagoLabels, localizeLabels } from './basemap.js';

maplibregl.setWorkerUrl(workerUrl);

document.addEventListener('alpine:init', () => {
    window.Alpine.data('placeLocationPicker', (config) => {
        let map = null;
        let marker = null;

        return {
            query: '',
            results: [],
            searching: false,
            message: '',

            init() {
                map = new maplibregl.Map({ container: this.$refs.map, style: config.styleUrl, bounds: config.defaultBounds, fitBoundsOptions: { padding: 20 } });
                map.addControl(new maplibregl.NavigationControl({ showCompass: false }));
                map.on('click', (e) => this.place(e.lngLat.lat, e.lngLat.lng, false));
                map.once('load', () => {
                    localizeLabels(map, config.archipelagoZones ?? []);
                    addArchipelagoLabels(map, config.islandsUrl);
                });

                const lat = parseFloat(this.$wire.get(config.latPath));
                const lng = parseFloat(this.$wire.get(config.lngPath));
                if (Number.isFinite(lat) && Number.isFinite(lng)) {
                    map.once('load', () => this.place(lat, lng, true, false));
                }

                // Nhập tay vào ô lat / lng → di chuyển ghim
                this.$wire.$watch(config.latPath, () => this.syncFromInputs());
                this.$wire.$watch(config.lngPath, () => this.syncFromInputs());
            },

            syncFromInputs() {
                const lat = parseFloat(this.$wire.get(config.latPath));
                const lng = parseFloat(this.$wire.get(config.lngPath));
                if (!Number.isFinite(lat) || !Number.isFinite(lng) || Math.abs(lat) > 90 || Math.abs(lng) > 180) return;
                const current = marker?.getLngLat();
                if (current && Math.abs(current.lat - lat) < 1e-7 && Math.abs(current.lng - lng) < 1e-7) return;
                this.place(lat, lng, true, false);
            },

            place(lat, lng, fly = false, write = true) {
                if (!marker) {
                    marker = new maplibregl.Marker({ color: '#f43f5e', draggable: true }).setLngLat([lng, lat]).addTo(map);
                    marker.on('dragend', () => { const p = marker.getLngLat(); this.write(p.lat, p.lng); });
                } else {
                    marker.setLngLat([lng, lat]);
                }
                if (fly) map.flyTo({ center: [lng, lat], zoom: Math.max(map.getZoom(), 14), duration: 600 });
                if (write) this.write(lat, lng);
            },

            write(lat, lng) {
                this.$wire.set(config.latPath, Math.round(lat * 1e7) / 1e7, false);
                this.$wire.set(config.lngPath, Math.round(lng * 1e7) / 1e7, false);
            },

            use(result) {
                this.place(Number(result.lat), Number(result.lng), true);
                this.results = [];
            },

            async search() {
                if (this.query.trim().length < 3) return;
                this.searching = true;
                this.message = '';
                try {
                    const response = await fetch(`${config.searchUrl}?q=${encodeURIComponent(this.query.trim())}`, { headers: { Accept: 'application/json' } });
                    const data = await response.json();
                    if (!response.ok) throw new Error(data.message || 'Không tra cứu được địa chỉ.');
                    this.results = data.results ?? [];
                    if (!this.results.length) this.message = 'Không tìm thấy địa chỉ trong vùng Việt Nam.';
                } catch (error) {
                    this.message = error.message;
                } finally {
                    this.searching = false;
                }
            },

            destroy() {
                map?.remove();
                map = null;
            },
        };
    });
});
