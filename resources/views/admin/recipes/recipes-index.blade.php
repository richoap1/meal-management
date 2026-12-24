@extends('layouts.app')

@section('content')
    @php
        $items = collect($meals ?? []);
        $types = ['breakfast' => 'Sarapan', 'lunch' => 'Makan siang', 'dinner' => 'Makan malam'];
    @endphp
    <div class="flex flex-col gap-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold text-[#173d35]">Kelola resep</h1>
                <p class="mt-1 text-sm text-gray-500">Kelola resep masakan, bahan, langkah memasak, dan informasi gizi.</p>
            </div>
            <a href="{{ route('admin.recipes.create') }}"
                class="rounded-xl bg-[#173d35] px-5 py-3 text-sm font-semibold text-white hover:bg-[#245b49]">
                + Tambah resep
            </a>
        </div>
        @if (session('success'))
            <div role="status" class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        <p class="text-sm text-gray-500">{{ $items->count() }} resep ditemukan</p>
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($items as $meal)
                <article class="overflow-hidden rounded-2xl border border-[#e0e8de] bg-white shadow-sm">
                    <div class="h-48 overflow-hidden bg-[#edf3e9]">
                        @if ($meal->image_path)
                            <img src="{{ asset('storage/'.$meal->image_path) }}"
                                alt="{{ $meal->name }}" loading="lazy" class="h-full w-full object-cover">
                        @else
                            <div class="flex h-full items-center justify-center text-sm text-gray-500">
                                Belum ada gambar
                            </div>
                        @endif
                    </div>
                    <div class="p-5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="rounded-full bg-[#edf3e9] px-3 py-1 text-xs font-semibold text-[#173d35]">
                                {{ $types[$meal->type] ?? 'Menu' }}
                            </span>
                            <span class="text-xs font-medium {{ $meal->is_available ? 'text-emerald-700' : 'text-gray-500' }}">
                                {{ $meal->is_available ? 'Aktif' : 'Tidak aktif' }}
                            </span>
                        </div>
                        <h2 class="mt-3 text-lg font-bold text-[#173d35]">{{ $meal->name }}</h2>

                        <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-gray-600">
                            <span>{{ $meal->calories !== null && $meal->calories > 0 ? number_format($meal->calories, 0, ',', '.').' kcal' : 'Kalori belum diisi' }}</span>
                            <span>{{ $meal->carbs !== null ? number_format($meal->carbs, 0, ',', '.').' g karbohidrat' : 'Karbohidrat belum diisi' }}</span>
                        </div>
                        @if ($meal->description)
                            <p class="mt-3 line-clamp-3 text-sm text-gray-500">{{ $meal->description }}</p>
                        @endif
                        <div class="mt-5 flex items-center gap-4 border-t border-gray-100 pt-4">
                            <a href="{{ route('admin.recipes.edit', $meal) }}"
                                class="text-sm font-semibold text-[#245b49]">Edit</a>
                            <form method="POST" action="{{ route('admin.recipes.destroy', $meal) }}"
                                onsubmit="return confirm('Hapus resep ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-sm font-semibold text-red-600">Hapus</button>
                            </form>
                        </div>
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-gray-300 bg-white p-10 text-center text-sm text-gray-500 sm:col-span-2 lg:col-span-3">
                    Belum ada resep. Klik Tambah untuk membuat data pertama.
                </div>
            @endforelse
        </div>
    </div>
@endsection
