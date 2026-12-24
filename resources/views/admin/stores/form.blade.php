@extends ('layouts.app')
@section ('content')
    <div class="mx-auto max-w-2xl">
        <a href="{{ route('admin.stores.index') }}" class="text-sm font-semibold text-emerald-700"
            >← Back to stores</a
        >
        <div class="mt-4 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <h1 class="text-2xl font-bold text-gray-900">
                {{ $store->exists ? 'Edit store' : 'Add store' }}
            </h1>
            <p class="mt-1 text-sm text-gray-500">Store image and coordinates help users find the nearest location.</p>
            <form
                class="mt-6 space-y-5"
                method="POST"
                action="{{ $store->exists ? route('admin.stores.update', $store) : route('admin.stores.store') }}"
                enctype="multipart/form-data"
            >
                @csrf
                @if ($store->exists)
                    @method ('PUT')
                @endif

                @foreach ([
                        ['name', 'Nama Toko', 'text'],
                        ['address', 'Alamat Toko', 'text']
                    ] as [$field, $label, $type])
                    <label class="block text-sm font-semibold text-gray-700">
                        {{ $label }}
                        <input
                            type="hidden"
                            id="storeLatitude"
                            name="latitude"
                            value="{{ old('latitude', $store->latitude) }}"
                        >
                        <input
                            type="hidden"
                            id="storeLongitude"
                            name="longitude"
                            value="{{ old('longitude', $store->longitude) }}"
                        >
                        @include('partials.location-picker', [
                            'latId' => 'storeLatitude',
                            'lngId' => 'storeLongitude',
                            'allowGps' => true
                        ])
                        @error('latitude')
                            <p class="text-sm text-red-600">{{ $message }}</p>
                        @enderror

                        @error('longitude')
                            <p class="text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </label>
                @endforeach

                <label class="block text-sm font-semibold text-gray-700">
                    Store image
                    <input
                        name="image"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        class="mt-2 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm font-normal"
                    />
                    @error ('image')
                        <span class="mt-1 block text-xs text-red-600">{{ $message }}</span>
                    @enderror
                </label>

                <button
                    class="w-full rounded-lg bg-emerald-700 px-4 py-3 text-sm font-semibold text-white hover:bg-emerald-800"
                >
                    {{ $store->exists ? 'Save changes' : 'Create store' }}
                </button>
            </form>
        </div>
    </div>
@endsection
