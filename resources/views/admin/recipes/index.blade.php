@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-6xl space-y-6">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold text-[#173d35]">Koleksi resep VELNUTRI</h1>
                <p class="mt-2 text-sm text-gray-600">Temukan inspirasi menu sehari-hari beserta bahan dan langkah memasak.</p>
            </div>
            <a href="{{ route('planner.index') }}"
               class="rounded-xl bg-[#173d35] px-5 py-3 text-sm font-semibold text-white hover:bg-[#245b49]">
                Buat meal plan
            </a>
        </header>

        <div class="space-y-4 rounded-2xl border border-[#dfe7de] bg-white p-4 shadow-sm">
            <label for="recipeSearch" class="block text-sm font-semibold text-[#173d35]">Cari resep atau bahan</label>
            <input id="recipeSearch" type="search"
                   placeholder="Contoh: ayam, tempe, salmon..."
                   class="w-full rounded-xl border border-gray-200 bg-[#f7f9f4] px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-[#789477]">
            <div class="flex flex-wrap items-center gap-2" aria-label="Filter resep">
                @foreach (['all' => 'Semua', 'Breakfast' => 'Sarapan', 'Lunch' => 'Makan siang', 'Dinner' => 'Makan malam', 'Main course' => 'Menu utama'] as $value => $label)
                    <button type="button"
                            class="recipe-filter rounded-full border border-[#dfe7de] px-4 py-2 text-xs font-semibold transition"
                            data-filter="{{ $value }}"
                            aria-pressed="{{ $value === 'all' ? 'true' : 'false' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>
            <div class="flex flex-wrap items-center gap-2" aria-label="Filter kategori resep">
                @foreach (['all' => 'Semua kategori', 'Diet' => 'Diet', 'Non-diet' => 'Non-diet'] as $value => $label)
                    <button type="button"
                            class="recipe-mode-filter rounded-full border border-[#dfe7de] px-3 py-1.5 text-xs font-semibold"
                            data-mode-filter="{{ $value }}"
                            aria-pressed="{{ $value === 'all' ? 'true' : 'false' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>
            <p id="recipeCount" class="text-sm text-gray-500" aria-live="polite">{{ count($recipes) }} resep ditemukan</p>
        </div>

        <div id="recipeGrid" class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($recipes as $recipe)
                <article class="recipe-library-card overflow-hidden rounded-2xl border border-[#e0e8de] bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-lg"
                         data-type="{{ $recipe['type'] }}"
                         data-mode="{{ $recipe['mode'] }}"
                         data-search="{{ $recipe['title'].' '.implode(' ', $recipe['ingredients']) }}">
                    <div class="relative overflow-hidden bg-[#edf3e9]">
                        <img src="{{ $recipe['image'] }}"
                             alt="{{ $recipe['title'] }}"
                             loading="lazy"
                             class="aspect-[4/3] w-full object-cover"
                             onerror="this.onerror=null;this.src='{{ asset('images/velnutri-mark.svg') }}';this.style.objectFit='contain';">
                        @if($recipe['image_is_illustration'] ?? false)
                            <span class="absolute bottom-3 left-3 rounded-full bg-white/90 px-3 py-1 text-xs text-[#173d35]">Ilustrasi menu</span>
                        @endif
                    </div>
                    <div class="space-y-3 p-5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="rounded-full bg-[#e8f0e5] px-3 py-1 text-xs font-semibold text-[#245b49]">
                                {{ ['Breakfast' => 'Sarapan', 'Lunch' => 'Makan siang', 'Dinner' => 'Makan malam', 'Main course' => 'Menu utama'][$recipe['type']] ?? $recipe['type'] }}
                            </span>
                            @if(isset($recipe['calories']) && $recipe['calories'] > 0)
                                <span class="text-xs font-semibold text-gray-500">± {{ $recipe['calories'] }} kcal</span>
                            @else
                                <span class="text-xs text-gray-500">Gizi belum dihitung</span>
                            @endif
                        </div>
                        <h2 class="text-lg font-bold leading-tight text-[#173d35]">{{ $recipe['title'] }}</h2>
                        @if(isset($recipe['carbs']))
                            <p class="text-xs text-gray-500">Karbohidrat (estimasi): {{ $recipe['carbs'] }} g</p>
                        @endif
                        @if(!empty($recipe['equipment']))
                            <p class="text-xs text-gray-600">{{ implode(' · ', $recipe['equipment']) }}</p>
                        @endif
                        <details class="group rounded-xl border border-[#e0e8de] bg-[#f7f9f4] p-3">
                            <summary class="cursor-pointer text-sm font-semibold text-[#245b49]">
                                Lihat bahan &amp; cara memasak
                            </summary>
                            <h3 class="mt-4 text-sm font-bold text-[#173d35]">Bahan</h3>
                            <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-gray-600">
                                @forelse($recipe['ingredients'] as $ingredient)
                                    <li>{{ $ingredient }}</li>
                                @empty
                                    <li>Belum dicantumkan.</li>
                                @endforelse
                            </ul>
                            <h3 class="mt-4 text-sm font-bold text-[#173d35]">Cara memasak</h3>
                            <ol class="mt-2 list-decimal space-y-2 pl-5 text-sm leading-6 text-gray-600">
                                @forelse($recipe['steps'] as $step)
                                    <li>{{ $step }}</li>
                                @empty
                                    <li>Belum dicantumkan.</li>
                                @endforelse
                            </ol>
                        </details>
                        @if(!empty($recipe['source']))
                            <p class="text-xs text-gray-500">Sumber: {{ $recipe['source'] }}</p>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
        <p id="recipeEmpty" class="rounded-2xl bg-white p-8 text-center text-sm text-gray-500" hidden>Tidak ada resep yang cocok dengan pencarian Anda.</p>
        <p class="text-xs text-gray-500">Informasi gizi yang ditampilkan adalah estimasi, bukan hasil pemeriksaan ahli gizi. Sesuaikan bahan dengan kebutuhan dan pantangan Anda.</p>
    </div>
@endsection

@push('scripts')
    <style>
        .recipe-filter[aria-pressed="true"], .recipe-mode-filter[aria-pressed="true"] { background: #173d35; color: white; border-color: #173d35; }
        .recipe-filter[aria-pressed="false"], .recipe-mode-filter[aria-pressed="false"] { background: #fff; color: #245b49; }
        #recipeGrid .recipe-library-card[hidden], #recipeEmpty[hidden] { display: none !important; }
    </style>
    <script>
        (() => {
            const search = document.getElementById('recipeSearch');
            const filters = [...document.querySelectorAll('.recipe-filter')];
            const cards = [...document.querySelectorAll('.recipe-library-card')];
            const modeFilters = [...document.querySelectorAll('.recipe-mode-filter')];
            let selected = 'all';
            let selectedMode = 'all';

            function applyFilter() {
                const q = search.value.trim().toLocaleLowerCase('id-ID');
                let count = 0;
                for (const card of cards) {
                    const typeMatches = selected === 'all' || selected.toLowerCase() === card.dataset.type.toLowerCase();
                    const searchMatches = card.dataset.search.toLocaleLowerCase('id-ID').includes(q);
                    const modeMatches = selectedMode === 'all' || selectedMode === card.dataset.mode;
                    card.hidden = !(typeMatches && searchMatches && modeMatches);
                    if (!card.hidden) count++;
                }
                document.getElementById('recipeCount').textContent = count + ' resep ditemukan';
                document.getElementById('recipeEmpty').hidden = count !== 0;
            }

            search.addEventListener('input', applyFilter);
            filters.forEach(button => button.addEventListener('click', () => {
                selected = button.dataset.filter;
                filters.forEach(item => item.setAttribute('aria-pressed', String(item === button)));
                applyFilter();
            }));
            modeFilters.forEach(button => button.addEventListener('click', () => {
                selectedMode = button.dataset.modeFilter;
                modeFilters.forEach(item => item.setAttribute('aria-pressed', String(item === button)));
                applyFilter();
            }));
        })();
    </script>
@endpush
