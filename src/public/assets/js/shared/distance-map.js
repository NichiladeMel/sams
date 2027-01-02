/**
 * Shared Leaflet map helpers for the distance visualizer: a single-pin
 * picker (institution admin sets the school's own location) and a
 * two-pin distance modal (board writer pins/confirms the house location
 * against the school, reading the straight-line distance off the map).
 *
 * Geocoding uses the public OSM Nominatim instance, which is rate-limited
 * to ~1 req/sec and is NOT meant for production traffic -- see the
 * README.md "Before shipping" note. It is only used as a starting guess;
 * the person placing the pin always confirms/adjusts it by hand.
 */
(function (window) {
    'use strict';

    const LEAFLET_CSS = 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.css';
    const LEAFLET_JS = 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.js';
    const DEFAULT_CENTER = [7.8731, 80.7718]; // Sri Lanka, used when nothing else is known

    let leafletLoading = null;

    function loadLeaflet() {
        if (window.L) return Promise.resolve(window.L);
        if (leafletLoading) return leafletLoading;

        leafletLoading = new Promise((resolve, reject) => {
            if (!document.querySelector(`link[href="${LEAFLET_CSS}"]`)) {
                const link = document.createElement('link');
                link.rel = 'stylesheet';
                link.href = LEAFLET_CSS;
                document.head.appendChild(link);
            }

            const script = document.createElement('script');
            script.src = LEAFLET_JS;
            script.onload = () => resolve(window.L);
            script.onerror = () => reject(new Error('Could not load the map library.'));
            document.head.appendChild(script);
        });

        return leafletLoading;
    }

    function haversineKm(lat1, lng1, lat2, lng2) {
        const toRad = deg => (deg * Math.PI) / 180;
        const r = 6371;
        const dLat = toRad(lat2 - lat1);
        const dLng = toRad(lng2 - lng1);
        const a = Math.sin(dLat / 2) ** 2
            + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) ** 2;
        return r * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    }

    /** Best-effort geocode via Nominatim. Returns null on any failure -- the
     *  map always falls back to manual pin placement. */
    async function geocode(addressText) {
        if (!addressText) return null;
        try {
            const url = 'https://nominatim.openstreetmap.org/search?format=json&limit=1&q='
                + encodeURIComponent(addressText);
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) return null;
            const results = await response.json();
            if (!Array.isArray(results) || results.length === 0) return null;
            return { lat: Number(results[0].lat), lng: Number(results[0].lon) };
        } catch {
            return null;
        }
    }

    function buildOverlay(titleText) {
        const overlay = document.createElement('div');
        overlay.className = 'distance-map-overlay';
        overlay.innerHTML = `
            <div class="distance-map-card" role="dialog" aria-modal="true">
                <div class="distance-map-head">
                    <h2></h2>
                    <button type="button" class="distance-map-close" aria-label="Close">&times;</button>
                </div>
                <div class="distance-map-canvas"></div>
                <div class="distance-map-footer">
                    <span class="distance-map-readout"></span>
                    <div class="distance-map-actions">
                        <button type="button" class="btn distance-map-cancel">Cancel</button>
                        <button type="button" class="btn btn-primary distance-map-confirm">Confirm</button>
                    </div>
                </div>
            </div>
        `;
        overlay.querySelector('h2').textContent = titleText;
        return overlay;
    }

    function closeOverlay(overlay) {
        overlay.remove();
    }

    /** Single-pin picker: used by the institution admin to set the school's
     *  own fixed location once. */
    async function openPicker({ initialLat, initialLng, addressText, onConfirm }) {
        const overlay = buildOverlay('Pin school location');
        document.body.appendChild(overlay);

        const close = () => closeOverlay(overlay);
        overlay.querySelector('.distance-map-close').addEventListener('click', close);
        overlay.querySelector('.distance-map-cancel').addEventListener('click', close);

        let L;
        try {
            L = await loadLeaflet();
        } catch (error) {
            close();
            alert(error.message);
            return;
        }

        let center = initialLat != null && initialLng != null
            ? [initialLat, initialLng]
            : null;

        if (!center && addressText) {
            const guess = await geocode(addressText);
            if (guess) center = [guess.lat, guess.lng];
        }
        if (!center) center = DEFAULT_CENTER;

        const map = L.map(overlay.querySelector('.distance-map-canvas')).setView(center, center === DEFAULT_CENTER ? 7 : 16);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors',
        }).addTo(map);

        const marker = L.marker(center, { draggable: true }).addTo(map);
        requestAnimationFrame(() => map.invalidateSize());

        overlay.querySelector('.distance-map-confirm').addEventListener('click', () => {
            const position = marker.getLatLng();
            onConfirm(position.lat, position.lng);
            close();
        });
    }

    /** Two-pin distance modal: fixed school marker, draggable house marker,
     *  a connecting line, and a live straight-line distance readout. */
    async function openDistanceModal({
        schoolLat, schoolLng, houseLat, houseLng, addressText, onConfirm,
    }) {
        if (schoolLat == null || schoolLng == null) {
            throw new Error('The institution has not pinned its location yet.');
        }

        const overlay = buildOverlay('Distance to school');
        document.body.appendChild(overlay);

        const close = () => closeOverlay(overlay);
        overlay.querySelector('.distance-map-close').addEventListener('click', close);
        overlay.querySelector('.distance-map-cancel').addEventListener('click', close);

        const readout = overlay.querySelector('.distance-map-readout');

        let L;
        try {
            L = await loadLeaflet();
        } catch (error) {
            close();
            alert(error.message);
            return;
        }

        let houseStart = houseLat != null && houseLng != null
            ? [houseLat, houseLng]
            : null;

        if (!houseStart && addressText) {
            const guess = await geocode(addressText);
            if (guess) houseStart = [guess.lat, guess.lng];
        }

        if (!houseStart) houseStart = [schoolLat, schoolLng];

        const schoolPoint = [schoolLat, schoolLng];
        const map = L.map(overlay.querySelector('.distance-map-canvas'))
            .setView(schoolPoint, 14);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors',
        }).addTo(map);

        L.marker(schoolPoint, { draggable: false }).addTo(map).bindPopup('School');
        const houseMarker = L.marker(houseStart, { draggable: true }).addTo(map).bindPopup('House');
        const line = L.polyline([schoolPoint, houseStart], { color: '#2563eb' }).addTo(map);

        map.fitBounds(line.getBounds(), { padding: [40, 40] });
        requestAnimationFrame(() => {
            map.invalidateSize();
            map.fitBounds(line.getBounds(), { padding: [40, 40] });
        });

        function updateReadout() {
            const position = houseMarker.getLatLng();
            line.setLatLngs([schoolPoint, [position.lat, position.lng]]);
            const km = haversineKm(schoolLat, schoolLng, position.lat, position.lng);
            readout.textContent = `${km.toFixed(2)} km`;
            return km;
        }

        houseMarker.on('drag', updateReadout);
        houseMarker.on('dragend', updateReadout);
        let lastKm = updateReadout();
        houseMarker.on('drag dragend', () => { lastKm = updateReadout(); });

        overlay.querySelector('.distance-map-confirm').addEventListener('click', () => {
            const position = houseMarker.getLatLng();
            onConfirm(position.lat, position.lng, lastKm);
            close();
        });
    }

    window.SamsDistanceMap = { openPicker, openDistanceModal, haversineKm };
})(window);
