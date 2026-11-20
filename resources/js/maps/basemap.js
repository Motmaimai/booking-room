// Tiện ích dùng chung cho bản đồ nền (trang chủ + admin): nhãn tiếng Việt và nhãn hai quần đảo.

export const LABEL_FIELD = ['coalesce', ['get', 'name:vi'], ['get', 'name:latin'], ['get', 'name:en'], ''];

const LABEL_SOURCES = ['place', 'water_name', 'mountain_peak', 'aerodrome_label', 'poi', 'transportation_name'];

/** Khung [w, s, e, n] trong cấu hình → MultiPolygon cho biểu thức "within". */
export function zonesGeometry(boxes = []) {
    if (!boxes.length) return null;

    return {
        type: 'MultiPolygon',
        coordinates: boxes.map(([w, s, e, n]) => [[[w, s], [e, s], [e, n], [w, n], [w, s]]]),
    };
}

/**
 * Ưu tiên tên tiếng Việt (name:vi) cho mọi nhãn bản đồ nền.
 * Trong vùng hai quần đảo: chỉ giữ nhãn đảo / đá / bãi có tên tiếng Việt, ẩn nhãn đơn vị hành chính
 * mà dữ liệu OSM gán cho quần đảo (vd. "Tam Sa", "Yongle Qundao").
 * Chỉ thay đổi cách hiển thị phía client (biểu thức style), không sửa dữ liệu tile của nhà cung cấp.
 */
export function localizeLabels(map, zoneBoxes = []) {
    const zones = zonesGeometry(zoneBoxes);
    const allowedInZones = ['all', ['has', 'name:vi'], ['in', ['get', 'class'], ['literal', ['island', 'islet', 'archipelago']]]];

    for (const layer of map.getStyle().layers) {
        if (layer.type !== 'symbol' || !layer.layout?.['text-field']) continue;
        if (!LABEL_SOURCES.includes(layer['source-layer'])) continue;

        map.setLayoutProperty(layer.id, 'text-field', LABEL_FIELD);

        if (zones) {
            const original = map.getFilter(layer.id);
            const zoneRule = ['any', ['!', ['within', zones]], allowedInZones];
            map.setFilter(layer.id, original ? ['all', original, zoneRule] : zoneRule);
        }
    }
}

/** Nhãn hai quần đảo (OpenFreeMap không có nhãn cấp quần đảo) — nguồn: quan hệ OSM, xem file GeoJSON. */
export function addArchipelagoLabels(map, url) {
    if (!url) return;

    map.addSource('vn-archipelagos', { type: 'geojson', data: url, attribution: 'Nhãn quần đảo © OpenStreetMap contributors' });
    map.addLayer({
        id: 'vn-archipelago-labels',
        type: 'symbol',
        source: 'vn-archipelagos',
        minzoom: 3.5,
        maxzoom: 9,
        layout: {
            'text-field': ['get', 'name'],
            'text-font': ['Noto Sans Italic'],
            'text-size': ['interpolate', ['linear'], ['zoom'], 4, 11, 8, 14],
            'text-letter-spacing': 0.05,
            'text-allow-overlap': true,
        },
        paint: { 'text-color': '#356a93', 'text-halo-color': 'rgba(255,255,255,0.85)', 'text-halo-width': 1.4 },
    });
}
