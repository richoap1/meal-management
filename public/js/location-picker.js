const number = '[+-]?(?:\\d+(?:\\.\\d+)?|\\.\\d+)';
const coordinatePattern = new RegExp(`^\\s*(${number})\\s*,\\s*(${number})\\s*$`);
const pinPattern = new RegExp(`!3d(${number})!4d(${number})(?:!|$)`);
const valid = (lat, lng) =>
    Number.isFinite(lat) && Number.isFinite(lng) &&
    lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180;

function coordinatePair(value) {
    const match = String(value ?? '').match(coordinatePattern);
    if (!match) return null;
    const lat = Number(match[1]);
    const lng = Number(match[2]);
    return valid(lat, lng) ? { lat, lng } : null;
}

export function parseGoogleMapsInput(value) {
    const input = String(value ?? '').trim();
    const direct = coordinatePair(input);
    if (direct) return direct;
    let url;
    try { url = new URL(input); } catch { return null; }
    const allowedHost = /^(?:(?:www|maps)\.)?google\.(?:com|co\.id)$/i;
    if (url.protocol !== 'https:' || !allowedHost.test(url.hostname) ||
        !(url.pathname.startsWith('/maps') || url.hostname.startsWith('maps.'))) return null;
    // The explicit pin is more precise than the @lat,lng camera center.
    let decodedPath;
    try { decodedPath = decodeURIComponent(url.pathname + url.search + url.hash); }
    catch { return null; }
    const pin = decodedPath.match(pinPattern);
    if (pin) return coordinatePair(`${pin[1]},${pin[2]}`);
    for (const key of ['query', 'q']) {
        const pair = coordinatePair(url.searchParams.get(key));
        if (pair) return pair;
    }
    // A viewport center or shortened redirect is not a confirmed user pin.
    return null;
}

function initializePicker(root) {
    const get = selector => root.querySelector(selector);

    const latitude = document.getElementById(root.dataset.latId);
    const longitude = document.getElementById(root.dataset.lngId);

    const input = get('[data-map-input]');
    const status = get('[data-status]');
    const preview = get('[data-preview]');
    const enableMap = get('[data-enable-map]');

    const isPlanner = root.dataset.latId === 'lat';

    let position = null;
    let map = null;
    let marker = null;
    let radiusCircle = null;
    let storeLayer = null;
    let nearbyStores = [];
    let selectionVersion = 0;

    function message(text, kind = '') {
        status.textContent = text;
        status.dataset.kind = kind;
    }

    function drawUserLocation() {
        if (!map || !position) return;

        if (!marker) {
            marker = L.marker(position).addTo(map);
            marker.bindPopup('Lokasi terpilih');
        } else {
            marker.setLatLng(position);
        }

        if (isPlanner) {
            if (!radiusCircle) {
                radiusCircle = L.circle(position, {
                    radius: 40000,
                    color: '#245b49',
                    fillColor: '#789477',
                    fillOpacity: 0.08,
                    weight: 2,
                    interactive: false
                }).addTo(map);
            } else {
                radiusCircle.setLatLng(position);
            }
        }

        map.setView(position, 13);
    }

    function renderStoreMarkers() {
        if (!map || !storeLayer) return;

        storeLayer.clearLayers();

        const points = position ? [position] : [];

        nearbyStores.forEach(store => {
            if (store.latitude == null || store.longitude == null) {
                return;
            }

            const lat = Number(store.latitude);
            const lng = Number(store.longitude);

            if (!valid(lat, lng)) return;

            const popup = document.createElement('div');

            const title = document.createElement('strong');
            title.textContent = store.name;

            const address = document.createElement('p');
            address.textContent = store.address;

            const distance = document.createElement('p');
            distance.textContent =
                `${Number(store.distance).toFixed(1)} KM`;

            popup.append(title, address, distance);

            L.circleMarker([lat, lng], {
                radius: 8,
                color: '#173d35',
                fillColor: '#4caf50',
                fillOpacity: 0.95,
                weight: 2
            })
            .bindPopup(popup)
            .addTo(storeLayer);

            points.push([lat, lng]);
        });

        if (nearbyStores.length && points.length > 1) {
            map.fitBounds(L.latLngBounds(points), {
                padding: [30, 30],
                maxZoom: 14
            });
        }
    }

    function setLocation(lat, lng, label, notify = true) {
        if (!valid(lat, lng)) {
            message('Koordinat lokasi tidak valid.', 'error');
            return;
        }

        selectionVersion++;

        position = { lat, lng };

        latitude.value = lat.toFixed(6);
        longitude.value = lng.toFixed(6);

        input.value =
            `${latitude.value}, ${longitude.value}`;

        message(
            `${label} · ${latitude.value}, ${longitude.value}`,
            'ready'
        );

        preview.href =
            'https://www.google.com/maps/search/?api=1&query=' +
            encodeURIComponent(input.value);

        preview.hidden = false;

        drawUserLocation();

        if (notify) {
            latitude.dispatchEvent(
                new Event('change', { bubbles: true })
            );
        }
    }

    function applyInput() {
        const result = parseGoogleMapsInput(input.value);

        if (!result) {
            message(
                'Lokasi tidak valid. Salin koordinat atau tautan pin dari Google Maps.',
                'error'
            );
            return;
        }

        setLocation(
            result.lat,
            result.lng,
            'Lokasi berhasil dipilih'
        );
    }

    get('[data-use-input]').addEventListener('click', applyInput);

    input.addEventListener('input', () => {
        selectionVersion++;

        if (position) {
            position = null;

            latitude.value = '';
            longitude.value = '';

            preview.hidden = true;

            if (marker) {
                marker.remove();
                marker = null;
            }

            if (radiusCircle) {
                radiusCircle.remove();
                radiusCircle = null;
            }

            latitude.dispatchEvent(
                new Event('change', { bubbles: true })
            );
        }

        message('Konfirmasi lokasi dengan tombol Gunakan Titik Ini.');
    });

    input.addEventListener('keydown', event => {
        if (event.key === 'Enter') {
            event.preventDefault();
            applyInput();
        }
    });

    const gps = get('[data-gps]');

    gps?.addEventListener('click', () => {
        if (!navigator.geolocation) {
            message(
                'Browser tidak mendukung GPS.',
                'error'
            );
            return;
        }

        const version = ++selectionVersion;

        gps.disabled = true;

        message('Sedang mencari lokasi Anda...');

        navigator.geolocation.getCurrentPosition(
            result => {
                if (version === selectionVersion) {
                    setLocation(
                        result.coords.latitude,
                        result.coords.longitude,
                        'Lokasi GPS ditemukan'
                    );
                }

                gps.disabled = false;
            },

            () => {
                if (version === selectionVersion) {
                    message(
                        'Akses lokasi ditolak atau GPS tidak tersedia.',
                        'error'
                    );
                }

                gps.disabled = false;
            },

            {
                enableHighAccuracy: true,
                timeout: 10000,
                maximumAge: 60000
            }
        );
    });

    enableMap.addEventListener('click', () => {
        if (!window.L) {
            message(
                'Leaflet gagal dimuat. Periksa koneksi internet.',
                'error'
            );
            return;
        }

        get('[data-map-area]').hidden = false;

        if (map) {
            map.invalidateSize();
            return;
        }

        try {
            map = L.map(get('[data-map]')).setView(
                position || [-7.2575, 112.7521],
                position ? 13 : 12
            );

            L.tileLayer(
                'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
                {
                    maxZoom: 19,
                    attribution:
                        '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
                }
            ).addTo(map);

            storeLayer = L.layerGroup().addTo(map);

            map.on('click', event => {
                const point = event.latlng.wrap();

                setLocation(
                    point.lat,
                    point.lng,
                    'Titik peta dipilih'
                );
            });

            drawUserLocation();
            renderStoreMarkers();

            enableMap.hidden = true;

            requestAnimationFrame(() => {
                map.invalidateSize();
            });

        } catch (error) {
            if (map) {
                map.remove();
                map = null;
                marker = null;
                radiusCircle = null;
                storeLayer = null;
            }

            get('[data-map-area]').hidden = true;

            message(
                `Peta gagal dimuat: ${error.message}`,
                'error'
            );
        }
    });

    if (isPlanner) {
        document.addEventListener('velnutri:stores', event => {
            nearbyStores = Array.isArray(event.detail)
                ? event.detail
                : [];

            renderStoreMarkers();
        });
    }

    if (latitude.value.trim() && longitude.value.trim()) {
        const existing = coordinatePair(
            `${latitude.value},${longitude.value}`
        );

        if (existing) {
            setLocation(
                existing.lat,
                existing.lng,
                'Lokasi tersimpan',
                false
            );
        }
    }
}

if (typeof document !== 'undefined') {
    document
        .querySelectorAll('[data-location-picker]')
        .forEach(initializePicker);
}