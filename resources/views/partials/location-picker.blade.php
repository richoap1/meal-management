
<div
    class="location-picker"
    data-location-picker
    data-lat-id="{{ $latId }}"
    data-lng-id="{{ $lngId }}"
>
    <button
        class="location-picker-button"
        type="button"
        data-enable-map
    >
        Buka Peta Interaktif
    </button>

    <div class="location-picker-map-area" data-map-area hidden>
        <div
            class="location-picker-map"
            data-map
            aria-label="Peta lokasi VELNUTRI"
        ></div>

        <p class="location-picker-hint">
            Klik titik pada peta untuk menentukan lokasi.
        </p>
    </div>

    <div class="location-picker-actions">
        <a
            class="location-picker-link"
            href="https://www.google.com/maps"
            target="_blank"
            rel="noopener noreferrer"
        >
            Buka Google Maps ↗
        </a>

        @if ($allowGps ?? false)
            <button
                class="location-picker-link"
                type="button"
                data-gps
            >
                Gunakan Lokasi Saya
            </button>
        @endif
    </div>

    <label class="location-picker-label">
        Tautan Google Maps atau Koordinat

        <input
            type="text"
            data-map-input
            placeholder="Contoh: -7.2575, 112.7521"
            autocomplete="off"
        >
    </label>

    <p class="location-picker-hint">
        Pilih titik melalui peta atau salin koordinat lokasi
        dari Google Maps.
    </p>

    <button
        class="location-picker-button secondary"
        type="button"
        data-use-input
    >
        Gunakan Titik Ini
    </button>

    <p
        class="location-picker-status"
        data-status
        role="status"
        aria-live="polite"
    >
        Lokasi belum dipilih.
    </p>

    <a
        class="location-picker-link"
        data-preview
        target="_blank"
        rel="noopener noreferrer"
        hidden
    >
        Lihat lokasi di Google Maps ↗
    </a>
</div>

@once
    @push('scripts')
        <link
            rel="stylesheet"
            href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
            integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
            crossorigin=""
        >

        <script
            src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
            crossorigin=""
        ></script>

        <link
            rel="stylesheet"
            href="{{ asset('css/location-picker.css') }}"
        >

        <script
            type="module"
            src="{{ asset('js/location-picker.js') }}"
        ></script>
    @endpush
@endonce
