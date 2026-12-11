// Component Alpine "discoveryMap" cho bản đồ khám phá trên trang chủ.
// Giữ phần giao diện / trạng thái; lõi MapLibre (map-engine.js) chỉ được tải khi bản đồ sắp hiện ra.
//
// Ba chế độ khám phá tách bạch:
//   province — theo tỉnh đã chọn (lọc province_id + khung tỉnh)
//   area     — theo vùng bản đồ đang xem (không lọc tỉnh)
//   near     — quanh vị trí GPS của người dùng (chỉ khi người dùng bấm "Gần tôi")

const STORAGE_KEY = 'ck:discovery-map:v1';
const LIST_LIMIT = 12;
const normalizeProvince = (value) => value.toLocaleLowerCase('vi')
    .normalize('NFD').replace(/\p{M}/gu, '').replace(/đ/g, 'd').replace(/[^a-z0-9]+/g, ' ').trim();

const readState = () => {
    try { return JSON.parse(sessionStorage.getItem(STORAGE_KEY) || 'null'); } catch { return null; }
};
const writeState = (state) => {
    try { sessionStorage.setItem(STORAGE_KEY, JSON.stringify(state)); } catch { /* chế độ riêng tư */ }
};

document.addEventListener('alpine:init', () => {
    window.Alpine.data('discoveryMap', (config) => {
        // Không đặt đối tượng MapLibre vào state reactive của Alpine (tránh proxy hoá đối tượng nặng)
        let engine = null;
        let observer = null;
        let categoryObserver = null;
        let searchTimer = null;
        let saveTimer = null;
        let boundsRequest = 0;

        return {
            status: 'idle',            // idle → loading → ready | error
            loading: false,
            dataError: false,
            baseError: false,
            mode: 'area',
            provinceId: '',
            provincePickerOpen: false,
            provinceQuery: '',
            provinceActive: -1,
            categoryId: '',
            categoriesOverflow: false,
            canScrollCategoriesBack: false,
            canScrollCategoriesForward: false,
            q: '',
            provinceBounds: null,
            provinceNotice: '',
            showSearchArea: false,
            items: [],
            visibleCount: 0,
            truncated: false,
            grid: false,
            locating: false,
            locateError: '',
            sheet: { open: false, state: 'loading', place: null },

            init() {
                const { categoryCarousel, categoryScroller, categoryStrip } = this.$refs;
                if (categoryCarousel && categoryStrip) {
                    categoryObserver = new ResizeObserver(() => this.updateCategoryScroll());
                    categoryObserver.observe(categoryCarousel);
                    categoryObserver.observe(categoryScroller);
                    categoryObserver.observe(categoryStrip);
                    this.updateCategoryScroll();
                }

                const saved = readState();
                if (saved) {
                    this.mode = saved.mode ?? 'area';
                    this.provinceId = saved.provinceId ?? '';
                    this.categoryId = saved.categoryId ?? '';
                    this.q = saved.q ?? '';
                } else if (config.initialProvinceId) {
                    this.mode = 'province';
                    this.provinceId = config.initialProvinceId;
                }

                // Chỉ tải thư viện bản đồ khi khu vực bản đồ sắp vào màn hình
                observer = new IntersectionObserver((entries) => {
                    if (entries.some((entry) => entry.isIntersecting)) {
                        observer.disconnect();
                        this.start(saved);
                    }
                }, { rootMargin: '300px 0px' });
                observer.observe(this.$refs.map);
            },

            async start(saved) {
                this.status = 'loading';
                let DiscoveryMap;
                try {
                    ({ DiscoveryMap } = await import('./map-engine.js'));
                } catch {
                    this.status = 'error';
                    this.baseError = true;
                    return;
                }

                const view = saved?.center ? { initialCenter: saved.center, initialZoom: saved.zoom } : {};
                engine = new DiscoveryMap(this.$refs.map, {
                    ...config,
                    ...view,
                    cooperativeGestures: !config.explorer && window.matchMedia('(pointer: coarse)').matches,
                }, {
                    onReady: () => this.onReady(Boolean(saved?.center)),
                    onBaseMapError: () => { this.baseError = true; this.status = 'error'; },
                    onLoading: (value) => { this.loading = value; if (value) this.dataError = false; },
                    onDataError: () => { this.dataError = true; },
                    onData: ({ truncated, grid }) => { this.truncated = truncated; this.grid = grid; },
                    onViewport: (items, total) => this.onViewport(items, total),
                    onUserMove: () => this.onUserMove(),
                    useSheet: () => window.matchMedia('(max-width: 639px)').matches,
                    onSheet: (state, place) => { this.sheet = { open: true, state, place }; },
                });
                engine.map.on('moveend', () => this.persist());
            },

            async onReady(restored) {
                this.status = 'ready';
                engine.setFilters(this.currentFilters());

                if (this.mode === 'province' && this.provinceId) {
                    await this.loadProvinceBounds(!restored);
                }
            },

            currentFilters() {
                return {
                    province_id: this.mode === 'province' ? this.provinceId || null : null,
                    category_id: this.categoryId || null,
                    q: this.q.trim(),
                };
            },

            // ------------------------------------------------------------ Bộ lọc & chế độ

            get provinceLabel() {
                return config.provinces.find((province) => province.id === this.provinceId)?.name ?? config.texts.nationwide;
            },

            get provinceOptions() {
                const query = normalizeProvince(this.provinceQuery);
                return [{ id: '', name: config.texts.nationwide }, ...config.provinces].filter(
                    (province) => normalizeProvince(province.name).includes(query) || normalizeProvince(province.slug ?? '').includes(query),
                );
            },

            openProvincePicker() {
                this.provinceQuery = '';
                this.provinceActive = -1;
                this.provincePickerOpen = true;
            },

            moveProvinceOption(direction) {
                if (!this.provincePickerOpen) this.openProvincePicker();
                const count = this.provinceOptions.length;
                if (!count) return;
                this.provinceActive = this.provinceActive < 0
                    ? (direction > 0 ? 0 : count - 1)
                    : (this.provinceActive + direction + count) % count;
                this.$nextTick(() => this.$refs.provinceList.querySelectorAll('[role="option"]')[this.provinceActive]?.scrollIntoView({ block: 'nearest' }));
            },

            chooseProvince(province) {
                if (!province) return;
                this.provincePickerOpen = false;
                if (province.id) this.selectProvince(province.id);
                else this.resetView();
            },

            async selectProvince(id) {
                this.provinceId = id;
                this.mode = id ? 'province' : 'area';
                this.showSearchArea = false;
                this.provinceNotice = '';
                engine?.setFilters(this.currentFilters());

                if (id) {
                    await this.loadProvinceBounds(true);
                } else {
                    this.provinceBounds = null;
                }
                this.persist();
            },

            async loadProvinceBounds(move) {
                const id = this.provinceId;
                const request = ++boundsRequest;
                const isCurrent = () => request === boundsRequest && this.mode === 'province' && this.provinceId === id;
                this.provinceBounds = null;
                try {
                    const response = await fetch(config.boundsUrl.replace('__ID__', encodeURIComponent(id)), { headers: { Accept: 'application/json' } });
                    const data = response.ok ? await response.json() : null;
                    if (!isCurrent()) return;
                    this.provinceBounds = data?.bounds ?? null;
                    if (!this.provinceBounds) {
                        this.provinceNotice = config.texts.provinceNoArea;
                        return;
                    }
                    if (move && this.status === 'ready') engine?.fitBounds(this.provinceBounds);
                } catch {
                    if (isCurrent()) this.provinceNotice = config.texts.provinceNoArea;
                }
            },

            selectCategory(id) {
                this.categoryId = this.categoryId === id ? '' : id;
                engine?.setFilters(this.currentFilters());
                this.persist();
            },

            updateCategoryScroll() {
                const { categoryCarousel, categoryScroller, categoryStrip } = this.$refs;
                this.categoriesOverflow = categoryStrip.offsetWidth > categoryCarousel.clientWidth;
                this.canScrollCategoriesBack = categoryScroller.scrollLeft > 1;
                this.canScrollCategoriesForward = categoryScroller.scrollLeft + categoryScroller.clientWidth < categoryScroller.scrollWidth - 1;
            },

            scrollCategories(direction) {
                const scroller = this.$refs.categoryScroller;
                scroller.scrollBy({
                    left: direction * Math.round(scroller.clientWidth * 0.8),
                    behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth',
                });
            },

            onSearchInput() {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(() => { engine?.setFilters(this.currentFilters()); this.persist(); }, 400);
            },

            onUserMove() {
                if (this.mode === 'province' && this.provinceBounds) {
                    // Không tự đổi tỉnh khi người dùng kéo bản đồ — chỉ gợi ý chuyển sang xem khu vực này
                    this.showSearchArea = engine?.isOutside(this.provinceBounds) ?? false;
                }
            },

            searchThisArea() {
                this.mode = 'area';
                this.provinceId = '';
                this.provinceBounds = null;
                this.showSearchArea = false;
                engine?.setFilters(this.currentFilters());
                this.persist();
            },

            nearMe() {
                if (!('geolocation' in navigator)) {
                    this.locateError = config.texts.geoUnsupported;
                    return;
                }
                this.locating = true;
                this.locateError = '';
                navigator.geolocation.getCurrentPosition((position) => {
                    this.locating = false;
                    this.mode = 'near';
                    this.provinceId = '';
                    this.provinceBounds = null;
                    this.showSearchArea = false;
                    engine?.setFilters(this.currentFilters());
                    engine?.showMe([position.coords.longitude, position.coords.latitude]);
                }, (error) => {
                    this.locating = false;
                    this.locateError = error.code === error.PERMISSION_DENIED ? config.texts.geoDenied : config.texts.geoFailed;
                }, { enableHighAccuracy: false, timeout: 10000, maximumAge: 300000 });
            },

            resetView() {
                this.mode = 'area';
                this.provinceId = '';
                this.provinceBounds = null;
                this.showSearchArea = false;
                this.provinceNotice = '';
                engine?.setFilters(this.currentFilters());
                engine?.fitDefault();
                this.persist();
            },

            clearFilters() {
                this.categoryId = '';
                this.q = '';
                engine?.setFilters(this.currentFilters());
                this.persist();
            },

            retry() {
                if (this.baseError) {
                    window.location.reload();
                    return;
                }
                this.dataError = false;
                engine?.setFilters(this.currentFilters());
            },

            // ------------------------------------------------------------ Danh sách trong khung nhìn

            onViewport(items, total) {
                this.visibleCount = total;
                this.items = config.explorer ? items : items.slice(0, LIST_LIMIT);
            },

            focusItem(item) {
                engine?.flyTo(item.coordinates, 14);
                engine?.select(item.id, item.coordinates);
            },

            closeSheet() {
                this.sheet = { open: false, state: 'loading', place: null };
                engine?.clearSelection();
            },

            get modeLabel() {
                if (this.mode === 'province') {
                    return config.provinces.find((p) => p.id === this.provinceId)?.name ?? '';
                }
                return this.mode === 'near' ? config.texts.modeNear : config.texts.modeArea;
            },

            get isEmpty() {
                return this.status === 'ready' && !this.loading && !this.dataError && this.visibleCount === 0;
            },

            persist() {
                clearTimeout(saveTimer);
                saveTimer = setTimeout(() => {
                    if (!engine) return;
                    writeState({ ...engine.view(), mode: this.mode === 'near' ? 'area' : this.mode, provinceId: this.provinceId, categoryId: this.categoryId, q: this.q });
                }, 300);
            },

            destroy() {
                categoryObserver?.disconnect();
                boundsRequest++;
                observer?.disconnect();
                clearTimeout(searchTimer);
                clearTimeout(saveTimer);
                engine?.destroy();
                engine = null;
            },
        };
    });
});
