// Lõi bản đồ khám phá (MapLibre GL JS). Được tải động — chỉ khi khu vực bản đồ sắp hiện trên màn hình.
import * as maplibregl from 'maplibre-gl';
import 'maplibre-gl/dist/maplibre-gl.css';
// MapLibre v6 chạy web worker từ file riêng — để Vite xuất file đó thành asset và trỏ tới đúng URL
import workerUrl from 'maplibre-gl/dist/maplibre-gl-worker.mjs?url';
import { addArchipelagoLabels, localizeLabels } from './basemap.js';

maplibregl.setWorkerUrl(workerUrl);

const BRAND = '#f43f5e';
const INK = '#14213d';
const FETCH_DEBOUNCE = 250;
const CACHE_SIZE = 30;

const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

/**
 * Quản lý một bản đồ: nền, nhãn tiếng Việt, marker gom cụm, popup, tải dữ liệu theo khung nhìn.
 * Không phụ thuộc Alpine — giao tiếp với giao diện qua các callback trong `hooks`.
 */
export class DiscoveryMap {
    constructor(container, config, hooks) {
        this.config = config;
        this.hooks = hooks;
        this.filters = { province_id: null, category_id: null, q: '' };
        this.cache = new Map();
        this.lastCovered = null;
        this.requestSeq = 0;
        this.abort = null;
        this.debounceTimer = null;
        this.popup = null;
        this.popupAbort = null;
        this.hoveredId = null;
        this.selectedId = null;
        this.data = { type: 'FeatureCollection', features: [] };

        this.map = new maplibregl.Map({
            container,
            style: config.styleUrl,
            // Khôi phục khung nhìn đã lưu (center/zoom) hoặc mở toàn cảnh Việt Nam
            bounds: config.initialCenter ? undefined : (config.initialBounds ?? config.defaultBounds),
            fitBoundsOptions: { padding: 24 },
            center: config.initialCenter,
            zoom: config.initialZoom,
            minZoom: 3,
            maxZoom: 18,
            attributionControl: { compact: true, customAttribution: config.attribution ? [config.attribution] : undefined },
            cooperativeGestures: config.cooperativeGestures,
            dragRotate: false,
            pitchWithRotate: false,
            touchPitch: false,
        });
        this.map.touchZoomRotate.disableRotation();
        this.map.addControl(new maplibregl.NavigationControl({ showCompass: false }), 'bottom-right');

        // Chỉ dùng cho kiểm thử tự động (cờ do script test đặt trước khi trang tải)
        if (window.__CK_MAP_TEST__) window.__ckMap = this.map;

        this.map.on('load', () => this.onLoad());
        this.map.on('error', (event) => this.onError(event));
        this.map.on('moveend', () => this.scheduleFetch());
    }

    // ------------------------------------------------------------------ Khởi tạo

    onLoad() {
        this.localizeLabels();
        this.addIslandLabels();
        this.addPlaceLayers();
        this.bindInteractions();
        this.hooks.onReady?.();
        this.scheduleFetch(0);
    }

    onError(event) {
        // Lỗi tải tile lẻ tẻ không làm hỏng bản đồ; chỉ báo khi style chưa tải được
        if (!this.map.isStyleLoaded() && !this.loadedOnce) {
            this.hooks.onBaseMapError?.(event?.error?.message ?? 'style');
        }
    }

    localizeLabels() {
        this.loadedOnce = true;
        localizeLabels(this.map, this.config.archipelagoZones ?? []);
    }

    addIslandLabels() {
        addArchipelagoLabels(this.map, this.config.islandsUrl);
    }

    addPlaceLayers() {
        this.map.addSource('places', {
            type: 'geojson',
            data: this.data,
            cluster: true,
            clusterRadius: 48,
            clusterMaxZoom: 14,
            promoteId: 'id',
            // Ô lưới gom sẵn từ server (zoom thấp) mang thuộc tính count; điểm thường tính là 1
            clusterProperties: { total: ['+', ['coalesce', ['get', 'count'], 1]] },
        });

        // Cụm phía client (point_count) hoặc ô lưới phía server (cell) đều vẽ như một cụm
        const isGroup = ['any', ['has', 'point_count'], ['has', 'cell']];
        const groupCount = ['coalesce', ['get', 'total'], ['get', 'count']];

        this.map.addLayer({
            id: 'place-clusters',
            type: 'circle',
            source: 'places',
            filter: isGroup,
            paint: {
                'circle-color': BRAND,
                'circle-opacity': 0.92,
                'circle-radius': ['step', groupCount, 16, 10, 20, 50, 26, 200, 32],
                'circle-stroke-width': 3,
                'circle-stroke-color': 'rgba(255,255,255,0.9)',
            },
        });
        this.map.addLayer({
            id: 'place-cluster-count',
            type: 'symbol',
            source: 'places',
            filter: isGroup,
            layout: { 'text-field': ['number-format', groupCount, { locale: 'vi-VN' }], 'text-font': ['Noto Sans Bold'], 'text-size': 13, 'text-allow-overlap': true },
            paint: { 'text-color': '#ffffff' },
        });
        this.map.addLayer({
            id: 'place-points',
            type: 'circle',
            source: 'places',
            filter: ['!', isGroup],
            paint: {
                'circle-color': ['case', ['boolean', ['feature-state', 'selected'], false], INK, BRAND],
                'circle-radius': ['case', ['boolean', ['feature-state', 'selected'], false], 10, ['boolean', ['feature-state', 'hover'], false], 9, 7],
                'circle-stroke-width': 2.5,
                'circle-stroke-color': '#ffffff',
            },
        });
        this.map.addLayer({
            id: 'place-labels',
            type: 'symbol',
            source: 'places',
            filter: ['!', isGroup],
            minzoom: 12,
            layout: {
                'text-field': ['get', 'title'],
                'text-font': ['Noto Sans Bold'],
                'text-size': 12,
                'text-offset': [0, 1.2],
                'text-anchor': 'top',
                'text-max-width': 10,
                'text-optional': true,
            },
            paint: { 'text-color': INK, 'text-halo-color': '#ffffff', 'text-halo-width': 1.5 },
        });

        this.map.addSource('me', { type: 'geojson', data: { type: 'FeatureCollection', features: [] } });
        this.map.addLayer({ id: 'me-halo', type: 'circle', source: 'me', paint: { 'circle-radius': 16, 'circle-color': '#3b82f6', 'circle-opacity': 0.18 } });
        this.map.addLayer({ id: 'me-dot', type: 'circle', source: 'me', paint: { 'circle-radius': 6, 'circle-color': '#3b82f6', 'circle-stroke-width': 2.5, 'circle-stroke-color': '#ffffff' } });
    }

    bindInteractions() {
        const pointer = (on) => () => { this.map.getCanvas().style.cursor = on ? 'pointer' : ''; };
        this.map.on('mouseenter', 'place-clusters', pointer(true));
        this.map.on('mouseleave', 'place-clusters', pointer(false));
        this.map.on('mouseenter', 'place-points', pointer(true));
        this.map.on('mouseleave', 'place-points', () => { pointer(false)(); this.setHover(null); });
        this.map.on('mousemove', 'place-points', (e) => this.setHover(e.features?.[0]?.id ?? null));

        this.map.on('click', 'place-clusters', async (e) => {
            const feature = e.features?.[0];
            if (!feature) return;
            // Ô lưới từ server: phóng to vào khu vực; cụm client: tới mức zoom tách cụm
            const zoom = feature.properties.cluster_id === undefined
                ? this.map.getZoom() + 2
                : await this.map.getSource('places').getClusterExpansionZoom(feature.properties.cluster_id);
            this.map.easeTo({ center: feature.geometry.coordinates, zoom: Math.min(zoom, 17) });
        });

        this.map.on('click', 'place-points', (e) => {
            const feature = e.features?.[0];
            if (feature) this.select(feature.properties.id, feature.geometry.coordinates);
        });

        // Chỉ di chuyển do người dùng (kéo / cuộn / chạm) mới có originalEvent
        this.map.on('moveend', (e) => { if (e.originalEvent) this.hooks.onUserMove?.(); });
    }

    setHover(id) {
        if (this.hoveredId === id) return;
        if (this.hoveredId !== null) this.map.setFeatureState({ source: 'places', id: this.hoveredId }, { hover: false });
        this.hoveredId = id;
        if (id !== null) this.map.setFeatureState({ source: 'places', id }, { hover: true });
    }

    // ------------------------------------------------------------------ Dữ liệu theo khung nhìn

    setFilters(filters) {
        this.filters = { ...this.filters, ...filters };
        this.lastCovered = null;
        this.scheduleFetch(0);
    }

    scheduleFetch(delay = FETCH_DEBOUNCE) {
        clearTimeout(this.debounceTimer);
        this.debounceTimer = setTimeout(() => this.fetchViewport(), delay);
    }

    /** Khung nhìn mở rộng thêm 25% mỗi phía để kéo nhẹ không phải tải lại. */
    paddedBbox() {
        const b = this.map.getBounds();
        const w = b.getWest(), s = b.getSouth(), e = b.getEast(), n = b.getNorth();
        // Mở rộng 25% mỗi phía, nhưng không quá 15° (API giới hạn độ rộng khung)
        const dx = Math.min((e - w) * 0.25, 15), dy = Math.min((n - s) * 0.25, 15);
        const clamp = (v, min, max) => Math.min(max, Math.max(min, v));

        return [clamp(w - dx, -180, 180), clamp(s - dy, -85, 85), clamp(e + dx, -180, 180), clamp(n + dy, -85, 85)].map((v) => Math.round(v * 100) / 100);
    }

    covers(outer, bounds) {
        return outer && bounds.getWest() >= outer[0] && bounds.getSouth() >= outer[1] && bounds.getEast() <= outer[2] && bounds.getNorth() <= outer[3];
    }

    async fetchViewport() {
        if (!this.map.getSource('places')) return;

        const zoomBucket = Math.floor(this.map.getZoom());
        const filterKey = JSON.stringify(this.filters);

        // Khung nhìn mới vẫn nằm trong vùng đã tải (cùng bộ lọc, dữ liệu chưa bị cắt) → không gọi API
        if (this.lastCovered && this.lastCovered.filterKey === filterKey && !this.lastCovered.truncated
            && !(this.lastCovered.grid && this.lastCovered.zoom !== zoomBucket)
            && !(this.lastCovered.grid === false && zoomBucket < 9 && this.lastCovered.zoom >= 9)
            && this.covers(this.lastCovered.bbox, this.map.getBounds())) {
            this.emitViewport();
            return;
        }

        const bbox = this.paddedBbox();
        // Khung quá rộng (zoom rất xa) → giới hạn theo vùng phục vụ
        const params = new URLSearchParams({ bbox: bbox.join(','), zoom: String(zoomBucket) });
        for (const [key, value] of Object.entries(this.filters)) if (value) params.set(key, value);
        const key = params.toString();

        this.abort?.abort();
        const seq = ++this.requestSeq;

        let payload = this.cache.get(key);
        if (!payload) {
            this.abort = new AbortController();
            this.hooks.onLoading?.(true);
            try {
                const response = await fetch(`${this.config.placesUrl}?${key}`, { headers: { Accept: 'application/json' }, signal: this.abort.signal });
                if (!response.ok) throw new Error(`HTTP ${response.status}`);
                payload = await response.json();
            } catch (error) {
                if (error.name === 'AbortError') return; // đã có yêu cầu mới hơn
                if (seq === this.requestSeq) {
                    this.hooks.onLoading?.(false);
                    this.hooks.onDataError?.(error.message);
                }
                return;
            }
            this.cache.set(key, payload);
            if (this.cache.size > CACHE_SIZE) this.cache.delete(this.cache.keys().next().value);
        }

        // Bỏ qua kết quả về trễ của yêu cầu cũ
        if (seq !== this.requestSeq) return;

        this.hooks.onLoading?.(false);
        this.data = payload;
        this.lastCovered = { bbox, filterKey, truncated: payload.meta?.truncated, grid: !!payload.meta?.grid, zoom: zoomBucket };
        this.map.getSource('places')?.setData(payload);
        this.hooks.onData?.({ truncated: !!payload.meta?.truncated, grid: !!payload.meta?.grid });
        this.emitViewport();
    }

    /** Danh sách địa điểm đang nằm trong khung nhìn (cho danh sách thẻ bên dưới bản đồ). */
    emitViewport() {
        const b = this.map.getBounds();
        const visible = this.data.features.filter(({ geometry: { coordinates: [lng, lat] } }) => b.contains([lng, lat]));
        const places = visible.filter((f) => !f.properties.cell);
        const total = visible.reduce((sum, f) => sum + (f.properties.cell ? f.properties.count : 1), 0);
        this.hooks.onViewport?.(places.map((f) => ({ ...f.properties, coordinates: f.geometry.coordinates })), total);
    }

    // ------------------------------------------------------------------ Điều hướng

    fitBounds(bounds, options = {}) {
        this.map.fitBounds(bounds, { padding: 32, maxZoom: 14, duration: 900, ...options });
    }

    fitDefault() {
        this.fitBounds(this.config.defaultBounds, { maxZoom: 6 });
    }

    flyTo(coordinates, zoom = 13) {
        this.map.flyTo({ center: coordinates, zoom: Math.max(this.map.getZoom(), zoom), duration: 900 });
    }

    showMe(coordinates) {
        this.map.getSource('me')?.setData({ type: 'FeatureCollection', features: [{ type: 'Feature', geometry: { type: 'Point', coordinates }, properties: {} }] });
        this.flyTo(coordinates, 12);
    }

    isOutside(bounds) {
        if (!bounds) return false;
        const c = this.map.getCenter();
        return c.lng < bounds[0] || c.lat < bounds[1] || c.lng > bounds[2] || c.lat > bounds[3];
    }

    view() {
        const c = this.map.getCenter();
        return { center: [Math.round(c.lng * 1e5) / 1e5, Math.round(c.lat * 1e5) / 1e5], zoom: Math.round(this.map.getZoom() * 100) / 100 };
    }

    // ------------------------------------------------------------------ Chọn địa điểm & popup

    select(id, coordinates) {
        if (this.selectedId !== null) this.map.setFeatureState({ source: 'places', id: this.selectedId }, { selected: false });
        this.selectedId = id;
        this.map.setFeatureState({ source: 'places', id }, { selected: true });

        if (this.hooks.useSheet?.()) {
            this.closePopup();
            this.map.easeTo({ center: coordinates, offset: [0, -80], duration: 500 });
            this.loadSummary(id, (state, data) => this.hooks.onSheet?.(state, data));
            return;
        }

        this.closePopup();
        this.popup = new maplibregl.Popup({ offset: 14, maxWidth: '300px', className: 'ck-map-popup', focusAfterOpen: true })
            .setLngLat(coordinates)
            .setHTML(this.popupHtml('loading'))
            .addTo(this.map);
        this.popup.on('close', () => this.clearSelection());
        this.loadSummary(id, (state, data) => this.popup?.setHTML(this.popupHtml(state, data)));
    }

    clearSelection() {
        if (this.selectedId !== null) this.map.setFeatureState({ source: 'places', id: this.selectedId }, { selected: false });
        this.selectedId = null;
        this.popupAbort?.abort();
    }

    closePopup() {
        const popup = this.popup;
        this.popup = null;
        popup?.remove();
    }

    async loadSummary(id, render) {
        this.popupAbort?.abort();
        this.popupAbort = new AbortController();
        render('loading');
        try {
            const response = await fetch(this.config.placeUrl.replace('__ID__', encodeURIComponent(id)), { headers: { Accept: 'application/json' }, signal: this.popupAbort.signal });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            render('ready', await response.json());
        } catch (error) {
            if (error.name !== 'AbortError') render('error');
        }
    }

    popupHtml(state, place = null) {
        if (state === 'loading') {
            return '<div class="ck-map-card" aria-busy="true"><div class="ck-map-card__img ck-shimmer"></div><div class="ck-map-card__body"><div class="ck-shimmer" style="height:14px;width:80%;border-radius:6px"></div><div class="ck-shimmer" style="height:10px;width:55%;border-radius:6px;margin-top:8px"></div></div></div>';
        }
        if (state === 'error' || !place) {
            return `<div class="ck-map-card"><div class="ck-map-card__body"><p class="ck-map-card__meta">${escapeHtml(this.config.texts.popupError)}</p></div></div>`;
        }
        const meta = [place.category, place.province].filter(Boolean).map(escapeHtml).join(' · ');
        return `<article class="ck-map-card">
            ${place.image ? `<img class="ck-map-card__img" src="${escapeHtml(place.image)}" alt="" loading="lazy">` : ''}
            <div class="ck-map-card__body">
                <h3 class="ck-map-card__title">${escapeHtml(place.title)}</h3>
                ${meta ? `<p class="ck-map-card__meta">${meta}</p>` : ''}
                ${place.address ? `<p class="ck-map-card__address">${escapeHtml(place.address)}</p>` : ''}
                ${place.excerpt ? `<p class="ck-map-card__excerpt">${escapeHtml(place.excerpt)}</p>` : ''}
                <div class="ck-map-card__foot">
                    <span>❤ ${Number(place.likes) || 0} · 💬 ${Number(place.comments) || 0}</span>
                    <a href="${escapeHtml(place.url)}" class="ck-map-card__link">${escapeHtml(this.config.texts.viewDetail)} →</a>
                </div>
            </div>
        </article>`;
    }

    resize() {
        this.map.resize();
    }

    destroy() {
        clearTimeout(this.debounceTimer);
        this.abort?.abort();
        this.popupAbort?.abort();
        this.closePopup();
        this.map.remove();
    }
}
