<?php $__env->startPush('scripts'); ?>
    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/shopping-list.css', 'resources/js/shopping-list.js']); ?>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
    <?php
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
    ?>

    <div class="vn-shop" data-shopping-list data-storage-key="<?php echo e($checklistKey); ?>" data-week-label="<?php echo e($weekLabel); ?>">
        <header class="vs-heading">
            <div>
                <h1>Shopping List</h1>
                <p>Siapkan bahan makanan dari meal plan mingguan Anda.</p>
            </div>
            <div class="vs-heading-actions" data-shop-js hidden>
                <button class="vs-btn vs-btn-light" type="button" data-shop-copy <?php if($ingredients->isEmpty()): echo 'disabled'; endif; ?>>Salin daftar</button>
                <button class="vs-btn vs-btn-primary" type="button" data-shop-print <?php if($ingredients->isEmpty()): echo 'disabled'; endif; ?>>Cetak daftar <span aria-hidden="true">↗</span></button>
            </div>
        </header>

        <section class="vs-week" aria-label="Periode daftar belanja">
            <div class="vs-week-main">
                <div class="vs-week-icon" aria-hidden="true">▦</div>
                <div>
                    <p class="vs-muted">Minggu belanja</p>
                    <h2><?php echo e($weekLabel); ?></h2>
                </div>
            </div>
            <div class="vs-week-controls">
                <nav class="vs-week-nav" aria-label="Navigasi minggu">
                    <a class="vs-btn vs-arrow" href="<?php echo e(route('shopping-list.index', ['week' => $weekStart->copy()->subWeek()->toDateString()])); ?>" aria-label="Minggu sebelumnya" title="Minggu sebelumnya">‹</a>
                    <a class="vs-btn vs-btn-light" href="<?php echo e(route('shopping-list.index')); ?>">Minggu ini</a>
                    <a class="vs-btn vs-arrow" href="<?php echo e(route('shopping-list.index', ['week' => $weekStart->copy()->addWeek()->toDateString()])); ?>" aria-label="Minggu berikutnya" title="Minggu berikutnya">›</a>
                </nav>
                <form class="vs-date-form" method="GET" action="<?php echo e(route('shopping-list.index')); ?>">
                    <label class="vs-sr-only" for="vs-week-date">Pilih tanggal</label>
                    <input id="vs-week-date" type="date" name="week" value="<?php echo e($weekStart->toDateString()); ?>" required>
                    <button type="submit" class="vs-btn vs-btn-light">Tampilkan</button>
                    <?php $__errorArgs = ['week'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                        <p class="vs-error" role="alert"><?php echo e($message); ?></p>
                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </form>
            </div>
        </section>

        <?php if($ingredients->isEmpty()): ?>
            <section class="vs-empty">
                <div class="vs-empty-icon" aria-hidden="true">🛒</div>
                <h2>Belum ada bahan belanja</h2>
                <p>Simpan meal plan ke kalender agar daftar bahan minggu ini muncul di sini.</p>
                <div class="vs-empty-actions">
                    <a class="vs-btn vs-btn-primary" href="<?php echo e(route('planner.index')); ?>">Buat meal plan</a>
                    <a class="vs-btn vs-btn-light" href="<?php echo e(route('calendar.index')); ?>">Buka kalender</a>
                </div>
            </section>
        <?php else: ?>
            <div class="vs-stats">
                <article class="vs-stat">
                    <span class="vs-stat-icon vs-tone-green" aria-hidden="true">🧺</span>
                    <div><p>Total bahan</p><strong><?php echo e($ingredients->count()); ?></strong><small>Jenis bahan unik</small></div>
                </article>
                <article class="vs-stat">
                    <span class="vs-stat-icon vs-tone-gold" aria-hidden="true">🍽️</span>
                    <div><p>Menu tersimpan</p><strong><?php echo e($entries->count()); ?></strong><small>Dalam periode ini</small></div>
                </article>
                <article class="vs-stat">
                    <span class="vs-stat-icon vs-tone-blue" aria-hidden="true">✓</span>
                    <div><p>Selesai dibeli</p><strong data-shop-done>0</strong><small data-shop-remaining><?php echo e($ingredients->count()); ?> bahan tersisa</small></div>
                </article>
            </div>

            <div class="vs-workspace">
                <section class="vs-panel vs-list-panel" aria-labelledby="vs-list-heading">
                    <div class="vs-list-heading">
                        <div>
                            <h2 id="vs-list-heading">Daftar bahan</h2>
                            <p>Centang bahan yang sudah Anda beli.</p>
                        </div>
                        <span class="vs-count-pill" data-shop-visible><?php echo e($ingredients->count()); ?> bahan</span>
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
                            <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php if($groups->has($key)): ?>
                                    <button type="button" class="vs-chip" data-shop-category="<?php echo e($key); ?>" aria-pressed="false"><?php echo e($category['label']); ?></button>
                                <?php endif; ?>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>
                    </div>

                    <div class="vs-groups">
                        <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php if($groups->has($key)): ?>
                                <section class="vs-group" data-shop-group="<?php echo e($key); ?>">
                                    <div class="vs-group-heading">
                                        <h3><span aria-hidden="true"><?php echo e($category['icon']); ?></span> <?php echo e($category['label']); ?></h3>
                                        <span data-shop-group-count><?php echo e($groups[$key]->count()); ?> bahan</span>
                                    </div>
                                    <ul class="vs-items">
                                        <?php $__currentLoopData = $groups[$key]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ingredient): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <?php
                                                // Jumlah berubah => centang lama tidak berlaku untuk kebutuhan yang baru.
                                                $itemKey = hash('sha256', json_encode([
                                                    \Illuminate\Support\Str::lower($ingredient['name']),
                                                    $ingredient['quantities'],
                                                    $ingredient['meals'],
                                                ], JSON_INVALID_UTF8_SUBSTITUTE));
                                            ?>
                                            <li class="vs-item" data-shop-item data-item-key="<?php echo e($itemKey); ?>" data-category="<?php echo e($key); ?>" data-name="<?php echo e($ingredient['name']); ?>" data-quantity="<?php echo e($ingredient['quantities']); ?>">
                                                <label class="vs-item-main">
                                                    <input class="vs-check" type="checkbox" data-shop-check disabled>
                                                    <span class="vs-product-icon vs-product-<?php echo e($key); ?>" aria-hidden="true"><?php echo e($category['icon']); ?></span>
                                                    <span class="vs-product-info">
                                                        <strong class="vs-product-name"><?php echo e($ingredient['name']); ?></strong>
                                                        <span class="vs-product-amount"><?php echo e($ingredient['quantities'] !== '' ? $ingredient['quantities'] : 'Jumlah belum ditentukan'); ?></span>
                                                    </span>
                                                    <span class="vs-print-check" aria-hidden="true"></span>
                                                </label>
                                                <details class="vs-sources">
                                                    <summary><?php echo e(count($ingredient['meals'])); ?> menu terkait</summary>
                                                    <ul>
                                                        <?php $__currentLoopData = $ingredient['meals']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $meal): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                            <li><?php echo e($meal); ?></li>
                                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                                    </ul>
                                                </details>
                                            </li>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </ul>
                                </section>
                            <?php endif; ?>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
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
                                <strong data-shop-progress-label>0 dari <?php echo e($ingredients->count()); ?> bahan</strong>
                                <p data-shop-progress-message>Checklist Anda siap digunakan.</p>
                            </div>
                        </div>
                        <progress class="vs-sr-only" data-shop-progress value="0" max="<?php echo e($ingredients->count()); ?>" aria-label="Progres bahan dibeli"></progress>
                        <div class="vs-progress-divider"></div>
                        <div class="vs-progress-footer">
                            <small>Checklist tersimpan di perangkat ini.</small>
                            <button type="button" class="vs-reset" data-shop-reset data-shop-js hidden disabled>Reset</button>
                        </div>
                    </section>

                    <section class="vs-panel vs-overview">
                        <h2>Ringkasan kategori</h2>
                        <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php if($groups->has($key)): ?>
                                <div class="vs-overview-row">
                                    <span class="vs-overview-icon" aria-hidden="true"><?php echo e($category['icon']); ?></span>
                                    <div>
                                        <div class="vs-overview-label"><span><?php echo e($category['label']); ?></span><strong data-shop-category-summary="<?php echo e($key); ?>">0/<?php echo e($groups[$key]->count()); ?></strong></div>
                                        <div class="vs-mini-track" aria-hidden="true"><span data-shop-category-bar="<?php echo e($key); ?>"></span></div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </section>

                    <section class="vs-calendar-link">
                        <div><h2>Butuh mengubah menu?</h2><p>Kelola jadwal makanan dari kalender Anda.</p></div>
                        <a class="vs-btn vs-btn-light" href="<?php echo e(route('calendar.index')); ?>">Buka kalender <span aria-hidden="true">→</span></a>
                    </section>
                </aside>
            </div>
        <?php endif; ?>
        <p class="vs-feedback" data-shop-feedback role="status" aria-live="polite" hidden></p>
        <noscript><p class="vs-noscript">Aktifkan JavaScript untuk menggunakan checklist, filter, dan fitur salin daftar.</p></noscript>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\meal-management\resources\views/shopping-list/index.blade.php ENDPATH**/ ?>