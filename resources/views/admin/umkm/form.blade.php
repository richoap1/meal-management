@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-3xl">
        <a href="{{ route('admin.umkm.index') }}" class="text-sm font-semibold text-[#245b49]">
            ← Kembali ke daftar menu UMKM
        </a>
        <div class="mt-4 rounded-2xl border border-[#e0e8de] bg-white p-6 shadow-sm sm:p-8">
            <h1 class="text-2xl font-bold text-[#173d35]">{{ $meal->exists ? 'Edit menu UMKM' : 'Tambah menu UMKM' }}</h1>

            @if ($errors->any())
                <div role="alert" class="mt-4 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                    <p class="font-semibold">Periksa kembali isian:</p>
                    <ul class="mt-2 list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ $meal->exists ? route('admin.umkm.update', $meal) : route('admin.umkm.store') }}"
                enctype="multipart/form-data" class="mt-6 space-y-5">
                @csrf
                @if ($meal->exists)
                    @method('PUT')
                @endif

                <label class="block text-sm font-semibold text-gray-700">
                    Nama menu UMKM
                    <input name="name" value="{{ old('name', $meal->name) }}" required maxlength="150"
                        class="mt-2 w-full rounded-xl border border-gray-300 px-3 py-2.5 font-normal">
                </label>

                <label class="block text-sm font-semibold text-gray-700">
                    Nama UMKM / penjual
                    <input name="seller_name" value="{{ old('seller_name', $meal->seller_name) }}" required maxlength="150"
                        class="mt-2 w-full rounded-xl border border-gray-300 px-3 py-2.5 font-normal"
                        placeholder="Nama usaha">
                </label>

                <label class="block text-sm font-semibold text-gray-700">
                    Deskripsi
                    <textarea name="description" rows="3" maxlength="1000"
                        class="mt-2 w-full rounded-xl border border-gray-300 px-3 py-2.5 font-normal">{{ old('description', $meal->description) }}</textarea>
                </label>

                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block text-sm font-semibold text-gray-700">
                        Waktu makan
                        <select name="type" required class="mt-2 w-full rounded-xl border border-gray-300 px-3 py-2.5 font-normal">
                            @foreach (['breakfast' => 'Sarapan', 'lunch' => 'Makan siang', 'dinner' => 'Makan malam'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('type', $meal->type ?: 'lunch') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="block text-sm font-semibold text-gray-700">
                        Harga per porsi (Rp)
                        <input name="price" type="number" min="0" max="99999999.99" step="0.01" required
                            value="{{ old('price', $meal->price) }}"
                            class="mt-2 w-full rounded-xl border border-gray-300 px-3 py-2.5 font-normal">
                    </label>

                    <label class="block text-sm font-semibold text-gray-700">
                        Energi (kcal per porsi)
                        <input name="calories" type="number" min="1" max="10000"
                            value="{{ old('calories', $meal->calories > 0 ? $meal->calories : null) }}"
                            class="mt-2 w-full rounded-xl border border-gray-300 px-3 py-2.5 font-normal">
                    </label>
                    <label class="block text-sm font-semibold text-gray-700">
                        Karbohidrat (g per porsi)
                        <input name="carbs" type="number" min="0" max="1000"
                            value="{{ old('carbs', $meal->carbs) }}"
                            class="mt-2 w-full rounded-xl border border-gray-300 px-3 py-2.5 font-normal">
                    </label>
                </div>
                <p class="text-xs text-gray-500">Isi energi dan karbohidrat jika informasi per porsi tersedia. Kosongkan jika belum diketahui.</p>

                <fieldset class="space-y-3 rounded-xl border border-gray-200 p-4">
                    <legend class="px-2 text-sm font-semibold text-gray-700">Segmen olahraga (pilih minimal satu)</legend>
                    @php
                        $selectedSegments = session()->hasOldInput()
                            ? old('sport_segments', [])
                            : ($meal->sport_segments ?? []);
                        $selectedSegments = is_array($selectedSegments) ? $selectedSegments : [];
                    @endphp
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach (['binaraga' => 'Binaraga', 'cycling' => 'Cycling', 'runner' => 'Runner', 'normal' => 'Aktivitas normal'] as $value => $label)
                            <label class="flex items-center gap-3 rounded-lg border border-gray-200 px-4 py-3 text-sm">
                                <input type="checkbox" name="sport_segments[]" value="{{ $value }}"
                                    @checked(in_array($value, $selectedSegments, true))
                                    class="rounded border-gray-300 text-emerald-700">
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                    <p class="text-xs text-gray-500">Segmen hanya untuk katalog. Tidak membuktikan bahwa menu sesuai target diet atau bulking personal.</p>
                </fieldset>

                <label class="block text-sm font-semibold text-gray-700">
                    Bahan masakan
                    <textarea name="ingredients" rows="6" required maxlength="5000"
                        class="mt-2 w-full rounded-xl border border-gray-300 px-3 py-2.5 font-normal">{{ old('ingredients', $meal->ingredients) }}</textarea>
                    <span class="mt-1 block text-xs font-normal text-gray-500">Tulis satu bahan per baris. Cantumkan takaran jika diketahui.</span>
                </label>
                <label class="block text-sm font-semibold text-gray-700">
                    Informasi penyajian (opsional)
                    <textarea name="instructions" rows="6"  maxlength="5000"
                        class="mt-2 w-full rounded-xl border border-gray-300 px-3 py-2.5 font-normal">{{ old('instructions', $meal->instructions) }}</textarea>
                </label>
                <label class="block text-sm font-semibold text-gray-700">
                    Foto menu UMKM
                    @if ($meal->image_path)
                        <img src="{{ asset('storage/'.$meal->image_path) }}" alt="{{ $meal->name }}"
                            class="mb-2 mt-2 h-32 w-40 rounded-xl object-cover">
                    @endif
                    <input name="image" type="file" accept="image/jpeg,image/png,image/webp"
                        class="mt-2 block w-full rounded-xl border border-gray-300 px-3 py-2.5 font-normal">
                    <span class="mt-1 block text-xs font-normal text-gray-500">JPG, PNG, atau WebP; maksimal 4 MB.</span>
                </label>
                <input type="hidden" name="is_available" value="0">
                <label class="flex items-center gap-2 text-sm font-semibold text-gray-700">
                    <input type="checkbox" name="is_available" value="1"
                        @checked((bool)old('is_available', $meal->exists ? $meal->is_available : true))
                        class="rounded border-gray-300 text-emerald-700">
                    Tampilkan kepada pengguna
                </label>
                <button type="submit" class="w-full rounded-xl bg-[#173d35] px-5 py-3 text-sm font-semibold text-white hover:bg-[#245b49]">
                    {{ $meal->exists ? 'Simpan perubahan' : 'Tambah menu UMKM' }}
                </button>
            </form>
        </div>
    </div>
@endsection
