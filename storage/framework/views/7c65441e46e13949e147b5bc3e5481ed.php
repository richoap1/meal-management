<?php $__env->startSection('content'); ?>
    <div class="meal-page">
        <section class="meal-hero">
            <div>
                <p class="eyebrow">SMART MEAL PLANNER</p>
                <h1>Plan meals that fit <span>your training.</span></h1>
                <p class="hero-copy">Pilih program, perlengkapan dapur, dan anggaran untuk menyusun menu serta menemukan UMKM kuliner yang sesuai.</p>
            </div>
            <div class="hero-badge"><span>●</span> Nutrisi sesuai cabang olahraga</div>
        </section>

        <div class="planner-progress" aria-label="Tahapan perencanaan">
            <button class="progress-step active" type="button" data-go-step="profile">
                <span>01</span> Profil & penyedia
            </button>
            <span aria-hidden="true">→</span>
            <button class="progress-step" type="button" data-go-step="equipment">
                <span>02</span> Peralatan
            </button>
            <span aria-hidden="true">→</span>
            <button class="progress-step" type="button" data-go-step="budget">
                <span>03</span> Anggaran
            </button>
            <span aria-hidden="true">→</span>
            <button class="progress-step" type="button" data-go-step="results">
                <span>04</span> Hasil plan
            </button>
        </div>

        <div id="alert" class="planner-alert" role="alert" hidden></div>

        <section class="planner-card wizard-step" data-step="profile">
            <div class="card-title">
                <span class="step">01</span>
                <div>
                    <h2>Profil latihan & penyedia makanan</h2>
                    <p>Target kalori dan karbohidrat mengikuti kebutuhan cabang olahraga Anda.</p>
                </div>
            </div>

            <?php
            $sportPrograms = [
                [
                    'value' => 'binaraga',
                    'title' => 'Binaraga',
                    'description' => 'Program untuk latihan beban dan pembentukan otot.',
                    'x' => '0%',
                    'y' => '0%',
                ],
                [
                    'value' => 'cycling',
                    'title' => 'Cycling',
                    'description' => 'Program untuk mendukung aktivitas bersepeda.',
                    'x' => '100%',
                    'y' => '0%',
                ],
                [
                    'value' => 'runner',
                    'title' => 'Runner',
                    'description' => 'Program untuk aktivitas lari dan pemulihan.',
                    'x' => '0%',
                    'y' => '100%',
                ],
                [
                    'value' => 'normal',
                    'title' => 'Aktivitas normal',
                    'description' => 'Perencanaan makanan untuk aktivitas sehari-hari.',
                    'x' => '100%',
                     'y' => '100%',
                ],
            ];
            ?>
            <fieldset
                class="sport-3d-fieldset"
                style="--sport-sprite: url('<?php echo e(asset('images/activity-3d.png')); ?>');"
            >
                <legend>Pilih olahraga atau program makan</legend>
                <div class="sport-3d-grid">
                    <?php $__currentLoopData = $sportPrograms; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $program): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <label class="sport-3d-card">
                            <input
                                type="radio"
                                name="sport"
                                value="<?php echo e($program['value']); ?>"
                                class="sport-3d-input"
                                <?php if($program['value'] === 'binaraga'): echo 'checked'; endif; ?>
                            >
                            <span
                                class="sport-3d-indicator"
                                aria-hidden="true"
                            >
                                ✓
                            </span>
                            <div class="sport-3d-visual">
                                <span
                                    class="sport-3d-image"
                                    style="
                                        --sprite-x: <?php echo e($program['x']); ?>;
                                        --sprite-y: <?php echo e($program['y']); ?>;
                                    "
                                    aria-hidden="true"
                                ></span>
                            </div>
                            <div class="sport-3d-content">
                                <strong class="sport-3d-name">
                                    <?php echo e($program['title']); ?>

                                </strong>
                                <span class="sport-3d-description">
                                    <?php echo e($program['description']); ?>

                                </span>
                            </div>
                        </label>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            </fieldset>

            <div id="musclePicker" class="muscle-picker" hidden>
                <div>
                    <h3>Target pembentukan otot</h3>
                    <p>Pilih area otot yang ingin lebih signifikan dibentuk.</p>
                </div>
                <button id="openMuscleModal" class="planner-button secondary" type="button">
                    Pilih bagian otot
                </button>
                <span id="selectedMuscles" class="selection-note">Belum ada area dipilih</span>
            </div>

            <div class="profile-fields">
                <label
                    >Jenis kelamin untuk estimasi metabolisme<select id="sex">
                        <option value="female">Perempuan</option>
                        <option value="male">Laki-laki</option>
                    </select></label
                >
                <label
                    >Berat badan (kg)<input
                        id="weight"
                        type="number"
                        min="20"
                        max="300"
                        step=".1"
                        value="60"
                        required
                /></label>
                <label
                    >Usia (tahun; desimal untuk remaja)<input
                        id="age"
                        type="number"
                        min="13"
                        max="100"
                        step=".1"
                        value="25"
                        required
                /></label>
                <label
                    >Tinggi badan (cm)<input
                        id="height"
                        type="number"
                        min="100"
                        max="230"
                        step=".1"
                        value="165"
                        required
                /></label>
            </div>
            <fieldset class="nutrition-goal-card">
            <legend>Tujuan program nutrisi</legend>
            <div class="nutrition-goal-grid">
                <label class="nutrition-option">
                    <input type="radio"
                        name="nutrition_goal"
                        value="diet">
                    <span class="nutrition-icon">⚖️</span>
                    <strong>Diet</strong>
                    <small>
                        Program pengelolaan berat badan.
                    </small>
                </label>
                <label class="nutrition-option">
                    <input type="radio"
                        name="nutrition_goal"
                        value="maintenance"
                        checked>
                    <span class="nutrition-icon">🌿</span>
                    <strong>Maintenance</strong>
                    <small>
                        Mempertahankan keseimbangan energi.
                    </small>
                </label>
                <label class="nutrition-option">
                    <input type="radio"
                        name="nutrition_goal"
                        value="bulking">
                    <span class="nutrition-icon">💪</span>
                    <strong>Bulking</strong>
                    <small>
                        Mendukung kenaikan berat badan.
                    </small>
                </label>
            </div>
            <label class="planner-field">
                Tingkat aktivitas harian
                <select id="activityLevel">
                    <option value="sedentary">
                        Sangat ringan
                    </option>
                    <option value="light">
                        Ringan
                    </option>
                    <option value="moderate" selected>
                        Sedang
                    </option>
                    <option value="active">
                        Aktif
                    </option>
                </select>
            </label>
            <label class="nutrition-confirmation">
                <input type="checkbox"
                    id="nutritionConfirmed">
                <span>
                    Saya berusia 20–64 tahun, tidak sedang hamil
                    atau menyusui, dan tidak memiliki kondisi
                    kesehatan atau riwayat gangguan makan yang
                    memerlukan pengaturan gizi khusus.
                </span>
            </label>
            <label class="nutrition-confirmation"
                id="goalReviewField"
                hidden>
                <input type="checkbox"
                    id="goalReviewed">
                <span>
                    Saya telah berkonsultasi dengan ahli gizi
                    mengenai tujuan perubahan berat badan ini.
                </span>
            </label>
            <p id="nutritionGoalHint" class="field-hint">
                Pilih program yang sesuai dengan kebutuhan Anda.
            </p>
        </fieldset>
            <label class="planner-field"
                >Makanan atau bahan yang tidak bisa dikonsumsi
                <textarea
                    id="excludedFoods"
                    rows="3"
                    maxlength="1000"
                    placeholder="Contoh: udang, susu, kacang tanah"
                ></textarea
                ><small
                    >Pisahkan dengan koma atau baris baru. Bahan yang cocok akan dikeluarkan dari
                    daftar belanja dan resep. Untuk alergi serius, tetap periksa label produk dan
                    risiko kontaminasi silang.</small
                >
            </label>
            <!-- prettier-ignore -->
            <p class="field-hint">
                BMI digunakan sebagai skrining umum, bukan diagnosis. Usia 13–18 memakai kurva
                BMI-menurut-umur WHO 2007; usia 19+ memakai ambang BMI dewasa. Binaraga
                dikecualikan dari otomasi BMI. Diet penurunan berat untuk dewasa memakai defisit
                ringan; remaja tidak diberi target defisit kalori. Konsultasikan tenaga kesehatan
                untuk kebutuhan khusus.
            </p>

            <article class="planner-card location-card">
                <div class="card-title">
                    <span class="step">A</span>
                    <div>
                        <h3>Supermarket & toko bahan</h3>
                        <p>Pilih toko untuk daftar belanja plan Anda.</p>
                    </div>
                </div>
                <p class="field-hint">
                    Tentukan lokasi melalui peta interaktif, GPS,
                    atau koordinat Google Maps untuk menemukan supermarket
                    dalam radius maksimal 40 KM dari lokasi Anda.
                </p>
                <input id="lat" type="hidden" value="">
                <input id="lng" type="hidden" value="">
                <?php echo $__env->make('partials.location-picker', [
                    'latId' => 'lat',
                    'lngId' => 'lng',
                    'allowGps' => true
                ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                <p class="field-hint">Produk dan harga merupakan katalog referensi. Harga dan ketersediaan aktual tidak terhubung langsung dengan toko; konfirmasi ke cabang sebelum belanja.</p>
                <button id="searchButton" class="planner-button secondary" type="button">
                    Cari toko dalam radius 40 km
                </button>
                <div id="storesPanel" class="stores-panel" hidden>
                    <p id="storeCount" class="panel-hint">Toko di sekitar Anda</p>
                    <div id="storeList" class="store-list"></div>
                </div>
            </article>

            <article class="planner-card umkm-card">
                <div class="card-title">
                    <span class="step">B</span>
                    <div>
                        <h3>Menu UMKM sesuai pilihan Anda</h3>
                        <p>Temukan hidangan siap santap dari usaha kuliner lokal.</p>
                    </div>
                </div>
                <div id="umkmList" class="umkm-list" aria-live="polite">
                    <p class="empty-state">Pilih program untuk melihat menu UMKM yang sesuai.</p>
                </div>
            </article>

            <div class="wizard-actions">
                <span></span
                ><button class="planner-button primary" type="button" data-next-step="equipment">
                    Lanjut: pilih peralatan
                </button>
            </div>
        </section>

        <section class="planner-card wizard-step" data-step="equipment" hidden>
            <div class="card-title">
                <span class="step">02</span>
                <div>
                    <h2>Peralatan di rumah</h2>
                    <p>Pilih alat masak dan perlengkapan dapur yang tersedia agar saran resep sesuai kondisi rumah.</p>
                </div>
            </div>
            <fieldset class="equipment-options">
                <?php
                $equipmentGroups = [
                    'Alat masak' => [
                        ['kompor', 'Kompor & wajan', '0%', '0%'],
                        ['rice_cooker', 'Rice cooker', '50%', '0%'],
                        ['oven', 'Oven', '100%', '0%'],
                        ['air_fryer', 'Air fryer', '0%', '50%'],
                        ['steamer', 'Kukusan', '50%', '50%'],
                        ['blender', 'Blender', '100%', '50%'],
                    ],

                    'Kitchen set & perlengkapan' => [
                        ['knife', 'Pisau & talenan', '0%', '100%'],
                        ['measuring_tools', 'Gelas ukur / timbangan', '50%', '100%'],
                        ['food_storage', 'Wadah penyimpanan makanan', '100%', '100%'],
                    ],
                ];
            ?>
            <?php $__currentLoopData = $equipmentGroups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $legend => $items): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <fieldset
                    class="equipment-visual-fieldset"
                    style="--equipment-sprite: url('<?php echo e(asset('images/equipment-3d.png')); ?>');"
                >
                    <legend><?php echo e($legend); ?></legend>
                    <div class="equipment-visual-grid">
                        <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$value, $label, $x, $y]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <label class="equipment-visual-card">
                                <input
                                    type="checkbox"
                                    name="equipment"
                                    value="<?php echo e($value); ?>"
                                    class="equipment-visual-input"
                                >
                                <span
                                    class="equipment-visual-check"
                                    aria-hidden="true"
                                >
                                    ✓
                                </span>
                                <span
                                    class="equipment-visual-image"
                                    style="--sprite-x: <?php echo e($x); ?>; --sprite-y: <?php echo e($y); ?>;"
                                    aria-hidden="true"
                                ></span>

                                <span class="equipment-visual-name">
                                    <?php echo e($label); ?>

                                </span>
                            </label>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </fieldset>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </fieldset>
            <p class="field-hint">Pilih minimal satu peralatan. Bahan dan langkah resep akan menyesuaikan pilihan Anda.</p>
            <div class="wizard-actions">
                <button class="planner-button secondary" type="button" data-prev-step="profile">
                    Kembali</button
                ><button class="planner-button primary" type="button" data-next-step="budget">
                    Lanjut: atur anggaran
                </button>
            </div>
        </section>

        <section class="planner-card budget-card wizard-step" data-step="budget" hidden>
            <div class="card-title">
                <span class="step">03</span>
                <div>
                    <h2>Anggaran & jadwal plan</h2>
                    <p>Tentukan batas belanja dan tanggal menu yang ingin dibuat.</p>
                </div>
            </div>
            <div class="budget-value"><span>Rp</span><output id="budgetValue">150.000</output></div>
            <input
                id="budget"
                class="budget-slider"
                type="range"
                min="25000"
                max="1000000"
                step="5000"
                value="150000"
            />
            <div class="slider-labels"><span>Rp 25 ribu</span><span>Rp 1 juta</span></div>
            <div class="date-fields">
                <label>Tanggal mulai<input id="startDate" type="date" /></label
                ><label id="endDateField" hidden
                    >Tanggal selesai<input id="endDate" type="date"
                /></label>
            </div>
            <aside class="membership-inline">
                <p class="eyebrow">MEMBERSHIP</p>
                <h3>Lebih banyak hari, lebih sedikit berpikir.</h3>
                <p>Member dapat menyusun plan untuk rentang tanggal lebih panjang.</p>
                <button id="membershipButton" class="planner-button dark" type="button">
                    Menjadi member</button
                ><small id="membershipNote">Status membership dimuat dari akun Anda.</small>
            </aside>
            <div class="wizard-actions">
                <button class="planner-button secondary" type="button" data-prev-step="equipment">
                    Kembali</button
                ><button id="generateButton" class="planner-button primary" type="button">
                    Generate meal plan
                </button>
            </div>
        </section>

        <section id="planPanel" class="planner-card wizard-step" data-step="results" hidden>
            <div class="card-title">
                <span class="step">04</span>
                <div>
                    <h2>Hasil meal plan Anda</h2>
                    <p id="planType">Daily plan</p>
                </div>
            </div>
            <p id="bmiSummary" class="bmi-summary" role="status"></p>
            <div class="plan-summary">
                <div><small>Anggaran per hari</small><strong id="dailyBudget">Rp 0</strong></div>
                <div>
                    <small>Anggaran seluruh plan</small><strong id="totalBudget">Rp 0</strong>
                </div>
                <div>
                    <small>Total belanja seluruh plan</small><strong id="totalCost">Rp 0</strong>
                </div>
                <div>
                    <small>Sisa anggaran seluruh plan</small
                    ><strong id="remainingBudget">Rp 0</strong>
                </div>
                <div>
                    <small>Kalori plan / hari</small><strong id="totalCalories">Belum dihitung</strong>
                </div>
                <div>
                    <small>Target karbohidrat / hari</small
                    ><strong id="maxCarbs">Belum diatur</strong>
                </div>
            </div>
            <p id="equipmentSummary" class="field-hint"></p>
            <div class="plan-export-actions">
                <button
                    id="saveCalendarButton"
                    class="planner-button primary"
                    type="button"
                >
                    Simpan plan ke kalender
                </button>
                <button
                    id="downloadPlanImageButton"
                    class="planner-button secondary"
                    type="button"
                >
                    📥 Download Meal Plan
                </button>
            </div>
            <p class="field-hint" id="planStoreName"></p>
            <p class="field-hint">
                Harga adalah estimasi per kemasan.
                Konfirmasi harga dan stok langsung ke toko.
            </p>
            <div class="plan-columns">
                <div>
                    <h3>Daftar belanja</h3>
                    <ul id="shoppingList" class="shopping-list"></ul>
                </div>
                <div>
                    <h3>Menu plan</h3>
                    <div id="mealPlan" class="meal-plan"></div>
                </div>
            </div>
            <article class="umkm-results">
                <h3>Menu UMKM sesuai target Anda</h3>
                <p class="panel-hint">Dukung usaha lokal dan cek langsung ketersediaan menu ke penjual.</p>
                <div id="resultUmkmList" class="umkm-list"></div>
            </article>
            <div class="wizard-actions">
                <button class="planner-button secondary" type="button" data-prev-step="budget">
                    Kembali ke anggaran</button
                ><button class="planner-button primary" type="button" data-go-step="profile">
                    Buat plan baru
                </button>
            </div>
            <div class="plan-summary">
                <div>
                    <small>Program nutrisi</small>
                    <strong id="nutritionProgram">-</strong>
                </div>
                <div>
                    <small>Target kalori / hari</small>
                    <strong id="targetCalories">-</strong>
                </div>
                <div>
                    <small>Target karbohidrat</small>
                    <strong id="targetCarbs">-</strong>
                </div>
                <div>
                    <small>Target protein</small>
                    <strong id="targetProtein">-</strong>
                </div>
                <div>
                    <small>Target lemak</small>
                    <strong id="targetFat">-</strong>
                </div>
            </div>
            <p id="nutritionFitStatus" class="field-hint"></p>
        </section>
    </div>

    <div id="muscleModal" class="modal-backdrop" hidden>
        <section
            class="muscle-dialog"
            role="dialog"
            aria-modal="true"
            aria-labelledby="muscleDialogTitle"
        >
            <button id="closeMuscleModal" class="modal-close" type="button" aria-label="Tutup">
                &times;
            </button>
            <p class="eyebrow">BINARAGA</p>
            <h2 id="muscleDialogTitle">Pilih area otot target</h2>
            <p>Pilih satu atau beberapa bagian pada ilustrasi.</p>
            <div class="muscle-map-layout">
                <?php
                $muscleRegions = [
                    // Tampak depan - Dada
                    [
                        'Dada',
                        '16% 19%, 19% 17.5%, 24.8% 18%, 30.5% 17.5%, 34% 20%, 34% 24%, 30% 26.5%, 25% 25%, 20% 26.5%, 16% 24%'
                    ],
                    // Tampak depan - Bahu kiri
                    [
                        'Bahu',
                        '10.5% 20%, 12% 17.5%, 16.5% 16.8%, 18% 18.5%, 16% 21.5%, 14% 24%, 10.8% 24.5%'
                    ],
                    // Tampak depan - Bahu kanan
                    [
                        'Bahu',
                        '32% 18.5%, 33.5% 16.8%, 37.5% 17.8%, 39.3% 21%, 39.2% 24.5%, 36% 24%, 34% 21.5%'
                    ],
                    // Tampak depan - Lengan kiri
                    [
                        'Lengan',
                        '11% 24%, 15% 24%, 16% 27%, 13.5% 33%, 12% 38%, 8.5% 45%, 5% 46%, 6% 38%, 8% 32%'
                    ],
                    // Tampak depan - Lengan kanan
                    [
                        'Lengan',
                        '35% 24%, 39% 24%, 41% 32%, 43% 38%, 45% 46%, 41.5% 46%, 38% 39%, 36% 33%, 34% 27%'
                    ],
                    // Tampak depan - Perut
                    [
                        'Perut',
                        '16.5% 26.5%, 21% 27%, 25% 25.5%, 29% 27%, 33.5% 26.5%, 32.5% 33%, 33% 40.7%, 25% 41.5%, 17% 40.7%, 17.5% 33%'
                    ],
                    // Tampak depan - Kaki kiri
                    [
                        'Kaki',
                        '14% 55%, 24% 55%, 23% 60%, 21.5% 66%, 20.2% 74%, 17.5% 82%, 17% 90%, 13% 90%, 12% 81%, 12% 73%, 14.5% 66%'
                    ],
                    // Tampak depan - Kaki kanan
                    [
                        'Kaki',
                        '26% 55%, 36% 55%, 35.8% 62%, 35% 67%, 37.5% 74%, 37% 82%, 37% 90%, 33% 90%, 32% 82%, 29.5% 74%, 29.5% 66%'
                    ],
                    // Tampak belakang - Bahu kiri
                    [
                        'Bahu',
                        '60.5% 20%, 62% 17.5%, 66.5% 16.8%, 68% 19%, 66% 22%, 63% 24.5%, 60.5% 24%'
                    ],
                    // Tampak belakang - Bahu kanan
                    [
                        'Bahu',
                        '82% 19%, 83.5% 16.8%, 88% 18%, 89.5% 21%, 89.5% 24%, 86.5% 24.5%, 84% 22%'
                    ],
                    // Tampak belakang - Punggung
                    [
                        'Punggung',
                        '66.5% 20%, 70% 17%, 75% 17.5%, 80% 17%, 83.5% 20%, 84% 27%, 82.5% 34%, 83% 39%, 75% 39.5%, 67% 39%, 67.5% 34%, 66% 27%'
                    ],
                    // Tampak belakang - Lengan kiri
                    [
                        'Lengan',
                        '60.5% 24%, 64% 23.5%, 66% 27%, 64% 33%, 61.5% 39%, 58.5% 45.5%, 55% 46%, 56% 39%, 57% 33%'
                    ],
                    // Tampak belakang - Lengan kanan
                    [
                        'Lengan',
                        '84% 27%, 86% 23.5%, 89.5% 24%, 92% 33%, 94% 39%, 95% 46%, 91.5% 45.5%, 88.5% 39%, 86% 33%'
                    ],
                    // Tampak belakang - Glutes
                    [
                        'Glutes',
                        '66.5% 40%, 75% 39.5%, 83.5% 40%, 85% 45%, 85.8% 52%, 80% 54%, 75% 51.5%, 70% 54%, 64.2% 52%, 65% 45%'
                    ],
                    // Tampak belakang - Kaki kiri
                    [
                        'Kaki',
                        '64% 55%, 74.5% 55%, 73% 61%, 70.5% 68%, 70% 76%, 67.5% 84%, 67% 90%, 63% 90%, 62% 82%, 62% 74%, 64.5% 67%'
                    ],
                    // Tampak belakang - Kaki kanan
                    [
                        'Kaki',
                        '75.5% 55%, 86% 55%, 86% 63%, 85.5% 68%, 88% 75%, 87% 82%, 87% 90%, 83% 90%, 82% 82%, 79.5% 75%, 78.5% 67%'
                    ],
                ];
            ?>
            <div class="muscle-3d-viewer" data-muscle-sex="male" hidden>
                <div class="muscle-3d-stage">
                    <img
                        src="<?php echo e(asset('images/muscle-3d.png')); ?>"
                        alt="Anatomi otot tubuh tampak depan dan belakang"
                        class="muscle-3d-image"
                        draggable="false"
                    >
                    <?php $__currentLoopData = $muscleRegions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$muscle, $shape]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <button
                            type="button"
                            class="muscle-3d-hotspot"
                            data-muscle="<?php echo e($muscle); ?>"
                            aria-label="Pilih otot <?php echo e($muscle); ?>"
                            aria-pressed="false"
                            title="<?php echo e($muscle); ?>"
                            tabindex="-1"
                            style="--muscle-shape: polygon(<?php echo e($shape); ?>);"
                        ></button>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
                <div class="muscle-3d-labels">
                    <span>TAMPAK DEPAN</span>
                    <span>TAMPAK BELAKANG</span>
                </div>
            </div>
            <?php
            $femaleMuscleRegions = [
                // Dada - tampak depan
                [
                    'Dada',
                    '19.5% 18.7%, 22% 20.7%, 25.6% 22.1%, 29.4% 20.6%, 31.9% 18.7%, 33.6% 23%, 33.5% 27.8%, 30.8% 29%, 25.7% 28.3%, 20.6% 29%, 18% 27.3%, 18% 23.4%'
                ],
                // Bahu kiri
                [
                    'Bahu',
                    '13.6% 20%, 15% 17.5%, 19% 16.8%, 20% 19%, 18.5% 23%, 15% 24.5%, 13.6% 23%'
                ],
                // Bahu kanan
                [
                    'Bahu',
                    '31.5% 17.2%, 35% 16.8%, 37.3% 19.5%, 38% 23%, 35.5% 24.5%, 33.5% 22%'
                ],
                // Lengan kiri
                [
                    'Lengan',
                    '14% 23.5%, 17.8% 23.5%, 18% 27.5%, 16% 32%, 12.5% 37%, 9% 43%, 9% 46.5%, 6.8% 46.5%, 7.5% 41%, 10.5% 34%, 12.7% 27%'
                ],
                // Lengan kanan
                [
                    'Lengan',
                    '34% 23.5%, 37.5% 23.5%, 39% 29%, 41.5% 35%, 43.5% 41%, 44.5% 46.5%, 41.5% 46.5%, 40% 42%, 36.8% 36%, 34% 30%'
                ],
                // Perut
                [
                    'Perut',
                    '19% 29.2%, 25.7% 28.8%, 32.5% 29.2%, 32% 34%, 33.3% 39.1%, 29% 40.4%, 25.7% 40.8%, 21% 40.1%, 18.4% 38.8%, 19.6% 34%'
                ],
                // Kaki kiri - tampak depan
                [
                    'Kaki',
                    '14.8% 49.8%, 25.5% 50.8%, 24.5% 57%, 22.5% 64%, 21.5% 70%, 20.5% 77%, 18.5% 84%, 18% 92%, 14.5% 92%, 14% 83%, 13.8% 75%, 15.7% 68%, 15.5% 60%'
                ],
                // Kaki kanan - tampak depan
                [
                    'Kaki',
                    '26.4% 50.8%, 36.5% 49.8%, 36.7% 57%, 35.7% 64%, 35% 69%, 37% 76%, 36.5% 83%, 36.5% 92%, 32.5% 92%, 32% 83%, 30.5% 76%, 30.5% 69%, 28% 61%'
                ],
                // Bahu kiri - tampak belakang
                [
                    'Bahu',
                    '61.8% 20%, 63.5% 17.5%, 67.5% 16.8%, 69% 19.5%, 67.5% 22.5%, 64.5% 24.5%, 61.5% 23%'
                ],
                // Bahu kanan - tampak belakang
                [
                    'Bahu',
                    '79.8% 17.2%, 83.5% 16.8%, 85.8% 19.5%, 86.5% 23%, 83.5% 24.5%, 81% 22%'
                ],
                // Punggung
                [
                    'Punggung',
                    '66.5% 19%, 70% 16.9%, 74.2% 18%, 79% 16.9%, 82.5% 19%, 82.8% 26%, 80.6% 32%, 81% 38.2%, 74.2% 39%, 67% 38.2%, 67.8% 32%, 66% 26%'
                ],
                // Lengan kiri - tampak belakang
                [
                    'Lengan',
                    '61.8% 23.3%, 65.5% 23.3%, 66.2% 27%, 64% 32.5%, 60.8% 37.5%, 58.2% 42.7%, 57.5% 46.5%, 54.8% 46.5%, 56% 40%, 58% 34%, 60% 28%'
                ],
                // Lengan kanan - tampak belakang
                [
                    'Lengan',
                    '82.2% 27%, 83.5% 23.3%, 86.5% 23.3%, 88.5% 29%, 90.5% 34%, 92.5% 41%, 93% 46.5%, 90% 46.5%, 89% 42%, 86% 37%, 84% 32%'
                ],
                // Glutes - tampak belakang
                [
                    'Glutes',
                    '65.7% 39%, 74% 38.5%, 82.5% 39%, 84.5% 44%, 85% 49.8%, 79.5% 51%, 74.2% 49%, 68.5% 51%, 63.3% 49.8%, 64% 44%'
                ],
                // Kaki kiri - tampak belakang
                [
                    'Kaki',
                    '63% 50%, 73.8% 51%, 72.8% 57%, 70.5% 63%, 69.5% 70%, 69% 77%, 67% 84%, 67% 92%, 62.7% 92%, 63% 84%, 62% 76%, 62.5% 70%, 64% 63%'
                ],
                // Kaki kanan - tampak belakang
                [
                    'Kaki',
                    '74.6% 51%, 85.3% 50%, 85.5% 57%, 84.3% 64%, 84.5% 70%, 86.5% 77%, 85.7% 84%, 85.5% 92%, 81.4% 92%, 81% 84%, 79% 77%, 78.7% 69%, 76.5% 63%'
                ],
            ];
        ?>
        <div class="muscle-3d-viewer" data-muscle-sex="female">
                    <div class="muscle-3d-stage">
                    <img
                    src="<?php echo e(asset('images/muscle-female-3d.png')); ?>"
                    alt="Anatomi otot perempuan"
                    class="muscle-3d-image"
                    draggable="false"
                >
                <?php $__currentLoopData = $femaleMuscleRegions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$muscle, $shape]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>

                    <button
                        type="button"
                        class="muscle-3d-hotspot"
                        data-muscle="<?php echo e($muscle); ?>"
                        aria-label="Pilih otot <?php echo e($muscle); ?>"
                        aria-pressed="false"
                        title="<?php echo e($muscle); ?>"
                        tabindex="-1"
                        style="--muscle-shape: polygon(<?php echo e($shape); ?>);"
                    ></button>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
            <div class="muscle-3d-labels">
                <span>TAMPAK DEPAN</span>
                <span>TAMPAK BELAKANG</span>
            </div>
        </div>
                <div class="muscle-legend" aria-label="Pilihan area otot">
                    <button
                        type="button"
                        class="muscle-choice"
                        data-muscle-choice="Dada"
                        aria-pressed="false"
                    >
                        Dada
                    </button>
                    <button
                        type="button"
                        class="muscle-choice"
                        data-muscle-choice="Bahu"
                        aria-pressed="false"
                    >
                        Bahu
                    </button>
                    <button
                        type="button"
                        class="muscle-choice"
                        data-muscle-choice="Lengan"
                        aria-pressed="false"
                    >
                        Lengan
                    </button>
                    <button
                        type="button"
                        class="muscle-choice"
                        data-muscle-choice="Perut"
                        aria-pressed="false"
                    >
                        Perut
                    </button>
                    <button
                        type="button"
                        class="muscle-choice"
                        data-muscle-choice="Punggung"
                        aria-pressed="false"
                    >
                        Punggung
                    </button>
                    <button
                        type="button"
                        class="muscle-choice"
                        data-muscle-choice="Glutes"
                        aria-pressed="false"
                    >
                        Glutes
                    </button>
                    <button
                        type="button"
                        class="muscle-choice"
                        data-muscle-choice="Kaki"
                        aria-pressed="false"
                    >
                        Kaki
                    </button>
                </div>
            </div>
            <button id="saveMuscles" class="planner-button primary" type="button">
                Simpan area otot
            </button>
        </section>
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/planner.css', 'resources/js/planner.js']); ?>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\meal-management\resources\views/planner.blade.php ENDPATH**/ ?>