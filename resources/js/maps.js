import L from 'leaflet';

const TILES = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
const ATTRIBUTION = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors';
const ROUTE_STYLE = { color: '#0f766e', weight: 5, opacity: 0.85 };
const PIN_STYLE = { radius: 9, color: '#fff', weight: 3, fillColor: '#ea580c', fillOpacity: 1 };

function baseMap(el) {
    const map = L.map(el, { scrollWheelZoom: false, tap: true });
    L.tileLayer(TILES, { maxZoom: 19, attribution: ATTRIBUTION }).addTo(map);
    return map;
}

function num(v) {
    const n = parseFloat(v);
    return Number.isFinite(n) ? n : null;
}

function parseRoute(el) {
    try {
        const r = JSON.parse(el.dataset.route || '[]');
        return Array.isArray(r) ? r : [];
    } catch {
        return [];
    }
}

/** Read-only map on the event page: route line plus meeting pin. */
function initViewMap(el) {
    const map = baseMap(el);
    const lat = num(el.dataset.lat);
    const lng = num(el.dataset.lng);
    const route = parseRoute(el);
    const layers = [];

    if (route.length > 1) {
        const line = L.polyline(route, ROUTE_STYLE).addTo(map);
        layers.push(line);
        L.circleMarker(route[route.length - 1], { ...PIN_STYLE, radius: 6, fillColor: '#0f766e' }).addTo(map).bindTooltip('Finish');
    }
    if (lat !== null && lng !== null) {
        const pin = L.circleMarker([lat, lng], PIN_STYLE).addTo(map);
        if (el.dataset.label) pin.bindPopup(el.dataset.label);
        layers.push(pin);
    }

    if (layers.length) {
        map.fitBounds(L.featureGroup(layers).getBounds(), { padding: [24, 24], maxZoom: 15 });
    } else {
        map.setView([51.5, -0.12], 10);
    }
}

/** Parse a GPX file in the browser so the route shows before upload. */
export function parseGpxText(text) {
    const doc = new DOMParser().parseFromString(text, 'application/xml');
    let nodes = [...doc.getElementsByTagNameNS('*', 'trkpt')];
    if (!nodes.length) nodes = [...doc.getElementsByTagNameNS('*', 'rtept')];
    const pts = nodes
        .map((n) => [parseFloat(n.getAttribute('lat')), parseFloat(n.getAttribute('lon'))])
        .filter(([a, b]) => Number.isFinite(a) && Number.isFinite(b));
    let km = 0;
    for (let i = 1; i < pts.length; i++) km += L.latLng(pts[i - 1]).distanceTo(L.latLng(pts[i])) / 1000;
    return { points: pts, km };
}

/** Editable map: tap to set a pin; optional GPX preview. Writes into hidden inputs in the same form. */
function initPickerMap(el) {
    const form = el.closest('form');
    const latInput = form.querySelector('[data-lat-input]');
    const lngInput = form.querySelector('[data-lng-input]');
    const coords = form.querySelector('[data-picker-coords]');
    const gpxInput = form.querySelector('[data-gpx-input]');
    const distanceInput = form.querySelector('[data-distance-input]');
    const removeGpx = form.querySelector('[data-remove-gpx]');
    const locateBtn = form.querySelector('[data-picker-locate]');

    const map = baseMap(el);
    let pin = null;
    let line = null;

    const setPin = (lat, lng, pan = false) => {
        latInput.value = lat.toFixed(6);
        lngInput.value = lng.toFixed(6);
        if (pin) pin.setLatLng([lat, lng]);
        else pin = L.circleMarker([lat, lng], PIN_STYLE).addTo(map);
        if (coords) coords.textContent = `${lat.toFixed(4)}, ${lng.toFixed(4)}`;
        if (pan) map.setView([lat, lng], Math.max(map.getZoom() || 0, 14));
    };

    const drawRoute = (points) => {
        if (line) line.remove();
        line = null;
        if (points.length > 1) {
            line = L.polyline(points, ROUTE_STYLE).addTo(map);
            map.fitBounds(line.getBounds(), { padding: [20, 20] });
        }
    };

    const lat = num(latInput.value);
    const lng = num(lngInput.value);
    const route = parseRoute(el);
    drawRoute(route);
    if (lat !== null && lng !== null) {
        setPin(lat, lng);
        if (route.length < 2) map.setView([lat, lng], 14);
    } else if (route.length < 2) {
        map.setView([51.5, -0.12], 5);
    }

    map.on('click', (e) => setPin(e.latlng.lat, e.latlng.lng));

    locateBtn?.addEventListener('click', () => {
        if (!navigator.geolocation) return alert('Your browser can’t share its location.');
        locateBtn.disabled = true;
        navigator.geolocation.getCurrentPosition(
            (p) => { setPin(p.coords.latitude, p.coords.longitude, true); locateBtn.disabled = false; },
            () => { alert('Couldn’t get your location. Tap the map instead.'); locateBtn.disabled = false; },
            { enableHighAccuracy: true, timeout: 10000 },
        );
    });

    removeGpx?.addEventListener('change', () => drawRoute(removeGpx.checked ? [] : route));

    gpxInput?.addEventListener('change', async () => {
        const file = gpxInput.files?.[0];
        if (!file) return drawRoute(route);
        const { points, km } = parseGpxText(await file.text());
        if (points.length < 2) return alert('That GPX file has no route in it.');
        drawRoute(points);
        if (!latInput.value) setPin(points[0][0], points[0][1]);
        if (distanceInput && !distanceInput.value) distanceInput.value = km.toFixed(1);
    });

    // Leaflet needs a nudge if the map was laid out while hidden.
    setTimeout(() => map.invalidateSize(), 200);
}

export function initMaps() {
    document.querySelectorAll('[data-map-view]').forEach(initViewMap);
    document.querySelectorAll('[data-map-picker]').forEach(initPickerMap);
}
