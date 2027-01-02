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

    /** Looks up up to $limit matches for free-text $query via Nominatim.
     *  Returns [] on any failure -- callers always still have manual pin
     *  placement as a fallback. */
    async function searchLocations(query, limit = 5) {
        if (!query) return [];
        try {
            const url = 'https://nominatim.openstreetmap.org/search?format=json&countrycodes=lk&limit=' + limit
                + '&q=' + encodeURIComponent(query);
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) return [];
            const results = await response.json();
            if (!Array.isArray(results)) return [];
            return results.map(result => ({
                lat: Number(result.lat),
                lng: Number(result.lon),
                label: result.display_name,
            }));
        } catch {
            return [];
        }
    }

    /** Best-effort single-match geocode, used to seed the initial pin. */
    async function geocode(addressText) {
        const [match] = await searchLocations(addressText, 1);
        return match || null;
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
                <div class="distance-map-reference-address" hidden>
                    <span class="distance-map-reference-label">Address provided</span>
                    <span class="distance-map-reference-text"></span>
                </div>
                <div class="distance-map-body">
                    <div class="distance-map-canvas"></div>
                    <div class="distance-map-search">
                        <div class="distance-map-search-box">
                            <span class="distance-map-search-icon" aria-hidden="true">🔍</span>
                            <input
                                type="text"
                                class="distance-map-search-input"
                                placeholder="Search for a location"
                            >
                            <button type="button" class="distance-map-search-clear" aria-label="Clear search" hidden>&times;</button>
                        </div>
                        <ul class="distance-map-search-results"></ul>
                    </div>
                </div>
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

    /** Shows the applicant/institution's provided address text above the
     *  search box, for reference while placing the pin. */
    function showReferenceAddress(overlay, addressText) {
        if (!addressText) return;
        const wrap = overlay.querySelector('.distance-map-reference-address');
        overlay.querySelector('.distance-map-reference-text').textContent = addressText;
        wrap.hidden = false;
    }

    /** Wires the sidepane's search box: looks up the typed text and lists
     *  matches, calling onSelect(lat, lng) when one is picked. */
    function wireSearch(overlay, onSelect) {
        const input = overlay.querySelector('.distance-map-search-input');
        const clearButton = overlay.querySelector('.distance-map-search-clear');
        const results = overlay.querySelector('.distance-map-search-results');

        function showMessage(text) {
            results.replaceChildren();
            const item = document.createElement('li');
            item.className = 'distance-map-search-empty';
            item.textContent = text;
            results.appendChild(item);
        }

        function reset() {
            input.value = '';
            clearButton.hidden = true;
            results.replaceChildren();
        }

        async function runSearch() {
            const query = input.value.trim();
            if (!query) {
                results.replaceChildren();
                return;
            }

            showMessage('Searching…');
            const matches = await searchLocations(query);

            if (matches.length === 0) {
                showMessage('No matches found.');
                return;
            }

            results.replaceChildren();
            matches.forEach(match => {
                const item = document.createElement('li');
                item.className = 'distance-map-search-result';
                item.textContent = match.label;
                item.addEventListener('click', () => {
                    input.value = match.label;
                    results.replaceChildren();
                    onSelect(match.lat, match.lng);
                });
                results.appendChild(item);
            });
        }

        input.addEventListener('input', () => {
            clearButton.hidden = input.value === '';
        });
        input.addEventListener('keydown', event => {
            if (event.key === 'Enter') {
                event.preventDefault();
                runSearch();
            }
        });
        clearButton.addEventListener('click', reset);
    }

    /** Single-pin picker: used by the institution admin to set the school's
     *  own fixed location once. */
    async function openPicker({ initialLat, initialLng, addressText, onConfirm }) {
        const overlay = buildOverlay('Pin school location');
        document.body.appendChild(overlay);
        showReferenceAddress(overlay, addressText);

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

        const map = L.map(overlay.querySelector('.distance-map-canvas'), { zoomControl: false })
            .setView(center, center === DEFAULT_CENTER ? 7 : 16);
        L.control.zoom({ position: 'topright' }).addTo(map);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors',
        }).addTo(map);

        const marker = L.marker(center, { draggable: true }).addTo(map);
        requestAnimationFrame(() => map.invalidateSize());

        wireSearch(overlay, (lat, lng) => {
            marker.setLatLng([lat, lng]);
            map.setView([lat, lng], 16);
        });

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
        showReferenceAddress(overlay, addressText);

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
        const map = L.map(overlay.querySelector('.distance-map-canvas'), { zoomControl: false })
            .setView(schoolPoint, 14);
        L.control.zoom({ position: 'topright' }).addTo(map);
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

        let lastKm = updateReadout();
        houseMarker.on('drag dragend', () => { lastKm = updateReadout(); });

        wireSearch(overlay, (lat, lng) => {
            houseMarker.setLatLng([lat, lng]);
            lastKm = updateReadout();
            map.fitBounds(line.getBounds(), { padding: [40, 40] });
        });

        overlay.querySelector('.distance-map-confirm').addEventListener('click', () => {
            const position = houseMarker.getLatLng();
            onConfirm(position.lat, position.lng, lastKm);
            close();
        });
    }

    window.SamsDistanceMap = { openPicker, openDistanceModal, haversineKm };
})(window);
