import { API_URL } from '@/lib/api';
import type { Catalog } from '@/lib/types';

const MAPLIBRE = 'https://unpkg.com/maplibre-gl@5.24.2/dist/maplibre-gl';

/**
 * Trang bản đồ chạy trong WebView (iOS / Android) hoặc iframe (web), nên không cần API key hay bản build riêng.
 * Quy tắc nhãn tiếng Việt và nhãn Hoàng Sa / Trường Sa chép từ resources/js/maps/basemap.js — sửa một nơi thì sửa cả hai.
 */
export function mapHtml(map: Catalog['map']): string {
  const config = JSON.stringify({ ...map, api: `${API_URL}/api/discovery/map/places` }).replace(/</g, '\\u003c');
  return `<!doctype html><html lang="vi"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1">
<link rel="stylesheet" href="${MAPLIBRE}.css">
<style>html,body,#map{margin:0;height:100%;background:#F3E9D8}</style></head><body><div id="map"></div>
<script src="${MAPLIBRE}.js"></script><script>
const config = ${config};
const send = (message) => {
  const data = JSON.stringify(message);
  window.ReactNativeWebView ? window.ReactNativeWebView.postMessage(data) : window.parent.postMessage(data, '*');
};
if (!window.maplibregl) send({ type: 'error' });
const map = new maplibregl.Map({ container: 'map', style: config.style_url, bounds: config.bounds, fitBoundsOptions: { padding: 12 },
  minZoom: 3, maxZoom: 18, dragRotate: false, pitchWithRotate: false, touchPitch: false, attributionControl: { compact: true } });
map.touchZoomRotate.disableRotation();
let filters = {}, sequence = 0, loaded = false;
const empty = { type: 'FeatureCollection', features: [] };

function localize() {
  const zones = { type: 'MultiPolygon', coordinates: config.archipelago_zones.map(([w, s, e, n]) => [[[w, s], [e, s], [e, n], [w, n], [w, s]]]) };
  const allowed = ['all', ['has', 'name:vi'], ['in', ['get', 'class'], ['literal', ['island', 'islet', 'archipelago']]]];
  const rule = ['any', ['!', ['within', zones]], allowed];
  for (const layer of map.getStyle().layers) {
    if (layer.type !== 'symbol' || !layer.layout || !layer.layout['text-field']) continue;
    if (!['place', 'water_name', 'mountain_peak', 'aerodrome_label', 'poi', 'transportation_name'].includes(layer['source-layer'])) continue;
    map.setLayoutProperty(layer.id, 'text-field', ['coalesce', ['get', 'name:vi'], ['get', 'name:latin'], ['get', 'name:en'], '']);
    const original = map.getFilter(layer.id);
    map.setFilter(layer.id, original ? ['all', original, rule] : rule);
  }
  map.addSource('islands', { type: 'geojson', data: config.archipelago_labels, attribution: 'Nhãn quần đảo © OpenStreetMap contributors' });
  map.addLayer({ id: 'islands', type: 'symbol', source: 'islands', minzoom: 3.5, maxzoom: 9,
    layout: { 'text-field': ['get', 'name'], 'text-font': ['Noto Sans Italic'], 'text-size': 12, 'text-allow-overlap': true },
    paint: { 'text-color': '#356a93', 'text-halo-color': 'rgba(255,255,255,.85)', 'text-halo-width': 1.4 } });
}

async function load() {
  if (!loaded) return;
  const b = map.getBounds(), clamp = (v, a, z) => Math.min(z, Math.max(a, v));
  const bbox = [clamp(b.getWest(), -180, 180), clamp(b.getSouth(), -85, 85), clamp(b.getEast(), -180, 180), clamp(b.getNorth(), -85, 85)].map((v) => v.toFixed(2));
  const params = new URLSearchParams({ bbox: bbox.join(','), zoom: String(Math.floor(map.getZoom())) });
  for (const key in filters) if (filters[key]) params.set(key, filters[key]);
  const mine = ++sequence;
  try {
    const response = await fetch(config.api + '?' + params, { headers: { Accept: 'application/json' } });
    if (!response.ok) throw new Error();
    const data = await response.json();
    if (mine === sequence) map.getSource('places').setData(data);
  } catch (e) { if (mine === sequence) send({ type: 'dataError' }); }
}

map.on('load', () => {
  localize();
  map.addSource('places', { type: 'geojson', data: empty, cluster: true, clusterRadius: 48, clusterMaxZoom: 14,
    clusterProperties: { total: ['+', ['coalesce', ['get', 'count'], 1]] } });
  const group = ['any', ['has', 'point_count'], ['has', 'cell']], count = ['coalesce', ['get', 'total'], ['get', 'count']];
  map.addLayer({ id: 'groups', type: 'circle', source: 'places', filter: group, paint: { 'circle-color': '#E11D48', 'circle-radius': ['step', count, 18, 10, 23, 50, 29], 'circle-stroke-width': 3, 'circle-stroke-color': '#fff' } });
  map.addLayer({ id: 'counts', type: 'symbol', source: 'places', filter: group, layout: { 'text-field': ['to-string', count], 'text-font': ['Noto Sans Bold'], 'text-size': 13, 'text-allow-overlap': true }, paint: { 'text-color': '#fff' } });
  map.addLayer({ id: 'points', type: 'circle', source: 'places', filter: ['!', group], paint: { 'circle-color': '#E11D48', 'circle-radius': 10, 'circle-stroke-width': 3, 'circle-stroke-color': '#fff' } });
  map.addSource('me', { type: 'geojson', data: empty });
  map.addLayer({ id: 'me', type: 'circle', source: 'me', paint: { 'circle-radius': 8, 'circle-color': '#1F8A8A', 'circle-stroke-width': 3, 'circle-stroke-color': '#fff' } });
  map.on('click', async (event) => {
    const near = [[event.point.x - 12, event.point.y - 12], [event.point.x + 12, event.point.y + 12]];
    const hit = map.queryRenderedFeatures(near, { layers: ['points', 'groups'] })[0];
    if (!hit) return send({ type: 'select', slug: null });
    if (hit.layer.id === 'points') return send({ type: 'select', slug: hit.properties.slug });
    const zoom = hit.properties.cluster_id === undefined ? map.getZoom() + 2 : await map.getSource('places').getClusterExpansionZoom(hit.properties.cluster_id);
    map.easeTo({ center: hit.geometry.coordinates, zoom: Math.min(zoom, 17) });
  });
  map.on('moveend', load);
  loaded = true; load(); send({ type: 'ready' });
});

function receive(event) {
  let message; try { message = JSON.parse(event.data); } catch (e) { return; }
  if (message.type === 'filters') { filters = message.filters; load(); }
  if (message.type === 'me' && loaded) {
    const at = [message.lng, message.lat];
    map.getSource('me').setData({ type: 'Feature', geometry: { type: 'Point', coordinates: at }, properties: {} });
    map.flyTo({ center: at, zoom: 12, duration: 900 });
  }
}
window.addEventListener('message', receive);
document.addEventListener('message', receive);
</script></body></html>`;
}

export type MapMessage = { type: 'ready' | 'error' | 'dataError' } | { type: 'select'; slug: string | null };
export type MapCommand = { type: 'filters'; filters: { category_id?: string | null; province_id?: string | null } } | { type: 'me'; lat: number; lng: number };
export type MapCanvasProps = { html: string; onMessage: (message: MapMessage) => void; ref?: React.Ref<{ send: (command: MapCommand) => void }> };
