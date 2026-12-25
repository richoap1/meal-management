@extends('layouts.app')

@push('scripts')
    @vite(['resources/css/shopping-list.css', 'resources/js/shopping-list.js'])
@endpush

@section('content')
    @php
        // Kelompok tampilan berdasarkan nama bahan, tanpa mengubah data resep.
        $categories = [
            'produce' => ['label' => 'Sayur & buah', 'icon' => '🥬', 'pattern' => '/\\b(sayur|bayam|sawi|pakcoy|pokcoy|kangkung|brokoli|wortel|tomat|kol|kubis|jamur|buncis|kacang panjang|selada|timun|mentimun|apel|pisang|jeruk|alpukat|mangga|pepaya|buah|spinach|carrot|broccoli|lettuce|cucumber|apple|banana|mushroom)\\b/ui'],
            'protein' => ['label' => 'Protein', 'icon' => '🥚', 'pattern' => '/\\b(ayam|sapi|ikan|telur|tempe|tahu|udang|daging|salmon|tuna|tongkol|lele|chicken|beef|fish|egg|eggs|tofu|tempeh|shrimp)\\b/ui'],
            'carbs' => ['label' => 'Karbohidrat', 'icon' => '🍚', 'pattern' => '/\\b(beras|nasi|kentang|ubi|jagung|roti|oat|oatmeal|pasta|mie|mi|singkong|tepung|rice|potato|bread|noodle|noodles|corn)\\b/ui'],
            'dairy' => ['label' => 'Susu & olahan', 'icon' => '🥛', 'pattern' => '/\\b(susu|keju|yogurt|yoghurt|milk|cheese|butter|mentega)\\b/ui'],
            'pantry' => ['label' => 'Bumbu & pelengkap', 'icon' => '🧂', 'pattern' => '/\\b(minyak|garam|gula|merica|lada|bawang|cabai|cabe|kecap|saus|santan|rempah|jahe|kunyit|oil|salt|sugar|pepper|garlic|onion|sauce)\\b/ui'],
            'other' => ['label' => 'Lainnya', 'icon' => '🛒', 'pattern' => null],
        ];
        $groups = $ingredients->groupBy(function ($ingredient) use ($categories) {
            foreach ($categories as $key => $category) {
                if ($category['pattern'] && preg_match($category['pattern'], $ingredient['name'])) {
                    return $key;
                }
            }
            return 'other';
        });
        $weekLabel = $weekStart->copy()->locale('id')->translatedFormat('d M Y')
            .' – '.$weekEnd->copy()->locale('id')->translatedFormat('d M Y');
        $checklistKey = 'velnutri.shopping.v1.'.hash('sha256', (string) auth()->id()).'.'.$weekStart->toDateString();
    @endphp

    <div class="vn-shop" data-shopping-list data-storage-key="{{ $checklistKey }}" data-week-label="{{ $weekLabel }}">
        <header class="vs-heading">
            <div>
                <h1>Shopping List</h1>
                <p>Siapkan bahan makanan dari meal plan mingguan Anda.</p>
            </div>
            <div class="vs-heading-actions" data-shop-js hidden>
                <button class="vs-btn vs-btn-light" type="button" data-shop-copy @disabled($ingredients->isEmpty())>Salin daftar</button>
                <button class="vs-btn vs-btn-primary" type="button" data-shop-print @disabled($ingredients->isEmpty())>Cetak daftar <span aria-hidden="true">↗</span></button>
            </div>
        </header>

        <section class="vs-week" aria-label="Periode daftar belanja">
            <div class="vs-week-main">
                <div class="vs-week-icon" aria-hidden="true">▦</div>
                <div>
                    <p class="vs-muted">Minggu belanja</p>
                    <h2>{{ $weekLabel }}</h2>
                </div>
            </div>
            <div class="vs-week-controls">
                <nav class="vs-week-nav" aria-label="Navigasi minggu">
                    <a class="vs-btn vs-arrow" href="{{ route('shopping-list.index', ['week' => $weekStart->copy()->subWeek()->toDateString()]) }}" aria-label="Minggu sebelumnya" title="Minggu sebelumnya">‹</a>
                    <a class="vs-btn vs-btn-light" href="{{ route('shopping-list.index') }}">Minggu ini</a>
                    <a class="vs-btn vs-arrow" href="{{ route('shopping-list.index', ['week' => $weekStart->copy()->addWeek()->toDateString()]) }}" aria-label="Minggu berikutnya" title="Minggu berikutnya">›</a>
                </nav>
                <form class="vs-date-form" method="GET" action="{{ route('shopping-list.index') }}">
                    <label class="vs-sr-only" for="vs-week-date">Pilih tanggal</label>
                    <input id="vs-week-date" type="date" name="week" value="{{ $weekStart->toDateString() }}" required>
                    <button type="submit" class="vs-btn vs-btn-light">Tampilkan</button>
                    @error('week')
                        <p class="vs-error" role="alert">{{ $message }}</p>
                    @enderror
                </form>
            </div>
        </section>

        @if ($ingredients->isEmpty())
            <section class="vs-empty">
                <div class="vs-empty-icon" aria-hidden="true">🛒</div>
                <h2>Belum ada bahan belanja</h2>
                <p>Simpan meal plan ke kalender agar daftar bahan minggu ini muncul di sini.</p>
                <div class="vs-empty-actions">
                    <a class="vs-btn vs-btn-primary" href="{{ route('planner.index') }}">Buat meal plan</a>
                    <a class="vs-btn vs-btn-light" href="{{ route('calendar.index') }}">Buka kalender</a>
                </div>
            </section>
        @else
            <div class="vs-stats">
                <article class="vs-stat">
                    <span class="vs-stat-icon vs-tone-green" aria-hidden="true">🧺</span>
                    <div><p>Total bahan</p><strong>{{ $ingredients->count() }}</strong><small>Jenis bahan unik</small></div>
                </article>
                <article class="vs-stat">
                    <span class="vs-stat-icon vs-tone-gold" aria-hidden="true">🍽️</span>
                    <div><p>Menu tersimpan</p><strong>{{ $entries->count() }}</strong><small>Dalam periode ini</small></div>
                </article>
                <article class="vs-stat">
                    <span class="vs-stat-icon vs-tone-blue" aria-hidden="true">✓</span>
                    <div><p>Selesai dibeli</p><strong data-shop-done>0</strong><small data-shop-remaining>{{ $ingredients->count() }} bahan tersisa</small></div>
                </article>
            </div>

            <div class="vs-workspace">
                <section class="vs-panel vs-list-panel" aria-labelledby="vs-list-heading">
                    <div class="vs-list-heading">
                        <div>
                            <h2 id="vs-list-heading">Daftar bahan</h2>
                            <p>Centang bahan yang sudah Anda beli.</p>
                        </div>
                        <span class="vs-count-pill" data-shop-visible>{{ $ingredients->count() }} bahan</span>
                    </div>

                    <div class="vs-filters" data-shop-js hidden>
                        <div class="vs-filter-row">
                            <label class="vs-search">
                                <span aria-hidden="true">⌕</span>
                                <span class="vs-sr-only">Cari nama bahan</span>
                                <input type="search" data-shop-search placeholder="Cari bahan makanan..." autocomplete="off">
                            </label>
                            <label>
                                <span class="vs-sr-only">Status belanja</span>
                                <select data-shop-status>
                                    <option value="all">Semua status</option>
                                    <option value="pending">Belum dibeli</option>
                                    <option value="done">Sudah dibeli</option>
                                </select>
                            </label>
                        </div>
                        <div class="vs-chips" role="group" aria-label="Filter kategori">
                            <button type="button" class="vs-chip is-active" data-shop-category="all" aria-pressed="true">Semua</button>
                            @foreach ($categories as $key => $category)
                                @if ($groups->has($key))
                                    <button type="button" class="vs-chip" data-shop-category="{{ $key }}" aria-pressed="false">{{ $category['label'] }}</button>
                                @endif
                            @endforeach
                        </div>
                    </div>

                    <div class="vs-groups">
                        @foreach ($categories as $key => $category)
                            @if ($groups->has($key))
                                <section class="vs-group" data-shop-group="{{ $key }}">
                                    <div class="vs-group-heading">
                                        <h3><span aria-hidden="true">{{ $category['icon'] }}</span> {{ $category['label'] }}</h3>
                                        <span data-shop-group-count>{{ $groups[$key]->count() }} bahan</span>
                                    </div>
                                    <ul class="vs-items">
                                        @foreach ($groups[$key] as $ingredient)
                                            @php
                                                // Jumlah berubah => centang lama tidak berlaku untuk kebutuhan yang baru.
                                                $itemKey = hash('sha256', json_encode([
                                                    \Illuminate\Support\Str::lower($ingredient['name']),
                                                    $ingredient['quantities'],
                                                    $ingredient['meals'],
                                                ], JSON_INVALID_UTF8_SUBSTITUTE));
                                            @endphp
                                            <li class="vs-item" data-shop-item data-item-key="{{ $itemKey }}" data-category="{{ $key }}" data-name="{{ $ingredient['name'] }}" data-quantity="{{ $ingredient['quantities'] }}">
                                                <label class="vs-item-main">
                                                    <input class="vs-check" type="checkbox" data-shop-check disabled>
                                                    <span class="vs-product-icon vs-product-{{ $key }}" aria-hidden="true">{{ $category['icon'] }}</span>
                                                    <span class="vs-product-info">
                                                        <strong class="vs-product-name">{{ $ingredient['name'] }}</strong>
                                                        <span class="vs-product-amount">{{ $ingredient['quantities'] !== '' ? $ingredient['quantities'] : 'Jumlah belum ditentukan' }}</span>
                                                    </span>
                                                    <span class="vs-print-check" aria-hidden="true"></span>
                                                </label>
                                                <details class="vs-sources">
                                                    <summary>{{ count($ingredient['meals']) }} menu terkait</summary>
                                                    <ul>
                                                        @foreach ($ingredient['meals'] as $meal)
                                                            <li>{{ $meal }}</li>
                                                        @endforeach
                                                    </ul>
                                                </details>
                                            </li>
                                        @endforeach
                                    </ul>
                                </section>
                            @endif
                        @endforeach
                        <div class="vs-no-results" data-shop-no-results hidden>
                            <strong>Bahan tidak ditemukan</strong>
                            <p>Ubah kata kunci atau tampilkan semua kategori.</p>
                            <button type="button" class="vs-btn vs-btn-light" data-shop-clear-filter>Reset filter</button>
                        </div>
                    </div>
                </section>

                <aside class="vs-sidebar">
                    <section class="vs-progress-panel" aria-labelledby="vs-progress-heading">
                        <h2 id="vs-progress-heading">Progres belanja</h2>
                        <div class="vs-progress-body">
                            <div class="vs-progress-ring" data-shop-ring>
                                <div class="vs-ring-inner"><strong data-shop-percent>0%</strong><small>selesai</small></div>
                            </div>
                            <div class="vs-progress-copy">
                                <strong data-shop-progress-label>0 dari {{ $ingredients->count() }} bahan</strong>
                                <p data-shop-progress-message>Checklist Anda siap digunakan.</p>
                            </div>
                        </div>
                        <progress class="vs-sr-only" data-shop-progress value="0" max="{{ $ingredients->count() }}" aria-label="Progres bahan dibeli"></progress>
                        <div class="vs-progress-divider"></div>
                        <div class="vs-progress-footer">
                            <small>Checklist tersimpan di perangkat ini.</small>
                            <button type="button" class="vs-reset" data-shop-reset data-shop-js hidden disabled>Reset</button>
                        </div>
                    </section>

                    <section class="vs-panel vs-overview">
                        <h2>Ringkasan kategori</h2>
                        @foreach ($categories as $key => $category)
                            @if ($groups->has($key))
                                <div class="vs-overview-row">
                                    <span class="vs-overview-icon" aria-hidden="true">{{ $category['icon'] }}</span>
                                    <div>
                                        <div class="vs-overview-label"><span>{{ $category['label'] }}</span><strong data-shop-category-summary="{{ $key }}">0/{{ $groups[$key]->count() }}</strong></div>
                                        <div class="vs-mini-track" aria-hidden="true"><span data-shop-category-bar="{{ $key }}"></span></div>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </section>

                    <section class="vs-calendar-link">
                        <div><h2>Butuh mengubah menu?</h2><p>Kelola jadwal makanan dari kalender Anda.</p></div>
                        <a class="vs-btn vs-btn-light" href="{{ route('calendar.index') }}">Buka kalender <span aria-hidden="true">→</span></a>
                    </section>
                </aside>
            </div>
        @endif
        <p class="vs-feedback" data-shop-feedback role="status" aria-live="polite" hidden></p>
        <noscript><p class="vs-noscript">Aktifkan JavaScript untuk menggunakan checklist, filter, dan fitur salin daftar.</p></noscript>
    </div>
@endsection
