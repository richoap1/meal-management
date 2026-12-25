import { downloadPlanImage } from './plan-image.js';
import { alignPlanDays } from './plan-alignment.js';
import '../css/plan-alignment.css';

const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
const steps = ['profile', 'equipment', 'budget', 'results'];
const state = {
    selectedStore: null,
    isSubscribed: false,
    latestPlan: null,
    umkmMenus: [],
    umkmMessage: '',
    selectedMuscles: new Set(),
    highestStep: 0,
    locationVersion: 0,
};
const $ = (id) => document.getElementById(id);
const escapeHtml = (value) =>
    String(value ?? '').replace(
        /[&<>"']/g,
        (character) =>
            ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;',
            })[character],
    );

function productIcon(category, name) {
    const normalizedName = String(name ?? '').toLocaleLowerCase('id');

    if (normalizedName.includes('beras')) {
        return '🍚';
    }
    if (normalizedName.includes('tepung')) {
        return '🌾';
    }
    if (normalizedName.includes('kentang') || normalizedName.includes('ubi')) {
        return '🥔';
    }
    if (category === 'Protein') {
        return normalizedName.includes('ikan') || normalizedName.includes('udang') ? '🐟' : '🥚';
    }
    if (category === 'Sayuran') {
        return '🥬';
    }
    if (category === 'Karbohidrat') {
        return '🌾';
    }

    return '🛒';
}

function showError(message) {
    $('alert').textContent = message;
    $('alert').hidden = false;
}

function clearError() {
    $('alert').hidden = true;
}

async function request(path, options = {}) {
    const response = await fetch(`/api/${path}`, {
        ...options,
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken, ...options.headers },
    });
    if (!response.ok) {
        const error = await response.json().catch(() => ({}));
        const details = error.errors ? Object.values(error.errors).flat().join(' ') : error.message;
        throw new Error(details || `Request failed (${response.status})`);
    }
    return response.json();
}

function currentSport() {
    return document.querySelector('input[name="sport"]:checked').value;
}

function goToStep(step) {
    const stepIndex = steps.indexOf(step);
    if (stepIndex < 0 || stepIndex > state.highestStep) {
        return;
    }
    clearError();
    document.querySelectorAll('.wizard-step').forEach((panel) => {
        panel.hidden = panel.dataset.step !== step;
    });
    document.querySelectorAll('.progress-step').forEach((button, index) => {
        button.classList.toggle('active', index === stepIndex);
        button.classList.toggle('complete', index < stepIndex);
        button.disabled = index > state.highestStep;
    });
    history.replaceState(null, '', `#${step}`);
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function advanceToStep(step) {
    const nextIndex = steps.indexOf(step);
    state.highestStep = Math.max(state.highestStep, nextIndex);
    goToStep(step);
}

function updateBudgetLabel() {
    const budget = Number($('budget').value);
    $('budgetValue').textContent = Number.isFinite(budget) ? budget.toLocaleString('id-ID') : '0';
}

function invalidateStoreSelection() {
    document.dispatchEvent(
    new CustomEvent('velnutri:stores', {
        detail: []
    })
    );
    state.locationVersion++;
    state.selectedStore = null;
    state.latestPlan = null;
    state.highestStep = 0;
    $('storesPanel').hidden = true;
    $('storeList').replaceChildren();
    document.querySelectorAll('.progress-step').forEach((button, index) => {
        button.disabled = index > 0;
        button.classList.remove('complete');
    });
}

function renderStores(stores) {
    document.dispatchEvent(
        new CustomEvent('velnutri:stores', {
            detail: stores
        })
    );
    $('storeCount').textContent = stores.length
        ? `${stores.length} toko ditemukan dalam radius 40 km`
        : 'Tidak ada toko terdaftar dalam radius 40 km';
    $('storeList').innerHTML = stores.length
        ? stores
              .map(
                  (store, index) => `
        <div class="store-result">
        <button class="store-option ${
            index === 0 ? 'selected' : ''
        }" type="button" data-store-id="${escapeHtml(store.id)}">
            <span><b>${escapeHtml(store.name)}</b><small>${escapeHtml(store.address)}</small></span>
            <strong>${Number(store.distance).toFixed(1)} km</strong>
        </button>
        <a class="store-location-link" href="https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(store.name + ', ' + store.address)}" target="_blank" rel="noopener noreferrer">Lihat di Google Maps ↗</a>
        </div>`,
              )
              .join('')
        : '<p class="empty-state">Coba lokasi lain untuk menemukan toko terdekat.</p>';
    state.selectedStore = stores[0]?.id ?? null;
    $('storesPanel').hidden = false;
    document.querySelectorAll('.store-option').forEach((option) =>
        option.addEventListener('click', () => {
            document
                .querySelectorAll('.store-option')
                .forEach((item) => item.classList.remove('selected'));
            option.classList.add('selected');
            state.selectedStore = option.dataset.storeId;
            state.latestPlan = null;
            state.highestStep = Math.min(state.highestStep, 0);
        }),
    );
}

async function findStores() {
    clearError();
    if (!$('lat').value.trim() || !$('lng').value.trim()) {
        showError('Pilih lokasi terlebih dahulu melalui peta interaktif atau GPS.');
        return;
    }
    const latitude = Number($('lat').value);
    const longitude = Number($('lng').value);
    if (
        !Number.isFinite(latitude) ||
        !Number.isFinite(longitude) ||
        latitude < -90 ||
        latitude > 90 ||
        longitude < -180 ||
        longitude > 180
    ) {
        showError('Masukkan koordinat latitude dan longitude yang valid.');
        return;
    }
    invalidateStoreSelection();
    const version = state.locationVersion;
    $('searchButton').disabled = true;
    $('searchButton').textContent = 'Mencari...';
    try {
        const result = await request('stores/nearest', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ latitude, longitude }),
        });
        if (version === state.locationVersion) renderStores(result.data);
    } catch (error) {
        if (version === state.locationVersion) showError(`Pencarian toko gagal: ${error.message}`);
    } finally {
        $('searchButton').disabled = false;
        $('searchButton').textContent = 'Cari toko dalam radius 40 km';
    }
}

function renderUmkmMenus(menus, targetId) {
    const target = $(targetId);
    const emptyMessage =
        state.umkmMessage ||
        ($('excludedFoods').value.trim()
            ? 'Menu UMKM tanpa informasi bahan atau yang mengandung pantangan tidak ditampilkan.'
            : 'Belum ada menu UMKM yang terdaftar untuk pilihan ini. Admin dapat menambahkan menu melalui Recipe Library.');
    target.innerHTML = menus.length
        ? menus
              .map(
                  (menu) => `
        <article class="umkm-menu">
            <img src="${escapeHtml(menu.image_url)}" alt="${escapeHtml(menu.name)}" loading="lazy">
            <div class="umkm-menu-content">
                <span class="umkm-seller">UMKM · ${escapeHtml(menu.seller_name)}</span>
                <h4>${escapeHtml(menu.name)}</h4>
                <p>${escapeHtml(
                    menu.description || 'Menu siap santap dari usaha kuliner lokal.',
                )}</p>
                <strong>
                    Rp ${Number(menu.price || 0).toLocaleString('id-ID')} ·
                    ${formatPlanNutrition(menu.calories, 'kcal')}
                    ${menu.carbs == null ? '' : ` · ${formatPlanNutrition(menu.carbs, 'g')} karbo`}
                </strong>
                <details>
                    <summary>Lihat menu</summary>
                    <p>
                        <b>Bahan:</b>
                        ${escapeHtml(
                            (menu.ingredients || []).join(', ') || 'Informasi bahan belum tersedia',
                        )}
                    </p>
                    <p>
                        <b>Menu:</b>
                        ${escapeHtml(
                            (menu.instructions || []).join(' · ') ||
                                'Silakan hubungi penjual untuk detail menu.',
                        )}
                    </p>
                </details>
            </div>
        </article>`,
              )
              .join('')
        : `<p class="empty-state">${escapeHtml(emptyMessage)}</p>`;
}

async function loadUmkmMenus() {
    $('umkmList').innerHTML = '<p class="empty-state">Memuat menu UMKM...</p>';
    try {
        const params = new URLSearchParams({ sport: currentSport() });
        params.set('sex', $('sex').value);
        params.set('weight', $('weight').value);
        params.set('age', $('age').value);
        params.set('height', $('height').value);
        if ($('excludedFoods').value.trim()) {
            params.set('excluded_foods', $('excludedFoods').value.trim());
        }
        params.set(
            'nutrition_goal',
            currentNutritionGoal()
        );
        const result = await request(`meal-prep/umkm-menus?${params.toString()}`);
        state.umkmMenus = result.data;
        state.umkmMessage = result.message || '';
        renderUmkmMenus(state.umkmMenus, 'umkmList');
    } catch (error) {
        state.umkmMenus = [];
        state.umkmMessage = '';
        $('umkmList').innerHTML = '<p class="empty-state">Menu UMKM tidak dapat dimuat.</p>';
        showError(`Menu UMKM gagal dimuat: ${error.message}`);
    }
}

function updateSportView() {
    const isBodybuilding = currentSport() === 'binaraga';
    $('musclePicker').hidden = !isBodybuilding;
    if (!isBodybuilding) {
        state.selectedMuscles.clear();
        updateMuscleSelection();
    }
    loadUmkmMenus();
    $('planPanel').hidden = true;
    state.latestPlan = null;
    state.highestStep = Math.min(state.highestStep, 0);
}

function updateMuscleSelection() {
    const muscles = [...state.selectedMuscles];
    $('selectedMuscles').textContent = muscles.length
        ? muscles.join(', ')
        : 'Belum ada area dipilih';
    document.querySelectorAll('[data-muscle]').forEach((zone) => {
        const isSelected = state.selectedMuscles.has(zone.dataset.muscle);
        zone.classList.toggle('selected', isSelected);
        zone.setAttribute('aria-pressed', String(isSelected));
    });
    document.querySelectorAll('[data-muscle-choice]').forEach((choice) => {
        const isSelected = state.selectedMuscles.has(choice.dataset.muscleChoice);
        choice.classList.toggle('selected', isSelected);
        choice.setAttribute('aria-pressed', String(isSelected));
    });
}

function toggleMuscle(muscle) {
    if (state.selectedMuscles.has(muscle)) {
        state.selectedMuscles.delete(muscle);
    } else {
        state.selectedMuscles.add(muscle);
    }
    updateMuscleSelection();
    state.latestPlan = null;
    state.highestStep = Math.min(state.highestStep, 2);
}

function syncMuscleModel() {
    const sexInput = document.getElementById('sex');
    if (!sexInput) return;
    const selectedSex = sexInput.value;
    document
        .querySelectorAll('[data-muscle-sex]')
        .forEach(model => {
            const isActive =
                model.dataset.muscleSex === selectedSex;
            model.hidden = !isActive;
            model.classList.toggle('hidden', !isActive);
        });
}

function openMuscleModal() {
    const modal = document.getElementById('muscleModal');
    syncMuscleModel();
    modal.hidden = false;
    updateMuscleSelection();
    $('closeMuscleModal').focus();
}

function closeMuscleModal() {
    $('muscleModal').hidden = true;
    $('openMuscleModal').focus();
}

function validateProfile() {
    if (!state.selectedStore) {
        showError('Cari dan pilih satu toko bahan terlebih dahulu.');
        return false;
    }
    if (['weight', 'age', 'height'].some((id) => !$(id).value)) {
        showError('Lengkapi berat badan, usia, dan tinggi badan untuk estimasi nutrisi.');
        return false;
    }
    if (currentSport() === 'binaraga' && state.selectedMuscles.size === 0) {
        showError('Pilih minimal satu area otot untuk target binaraga.');
        return false;
    }
    return true;
}

function selectedEquipment() {
    return [
        ...document.querySelectorAll(
            'input[name="equipment"]:checked'
        )
    ].map((input) => input.value);
}

function hasCookingEquipment() {
    return selectedEquipment().some((item) =>
        ['kompor', 'rice_cooker', 'oven', 'air_fryer', 'steamer'].includes(item),
    );
}

function formatPlanNutrition(value, unit = '') {
    if (
        value === null || value === undefined ||
        (typeof value === 'string' && value.trim() === '') ||
        !['number', 'string'].includes(typeof value) ||
        !Number.isFinite(Number(value)) || Number(value) < 0 ||
        (unit === 'kcal' && Number(value) === 0)
    ) {
        return 'Belum dihitung';
    }
    return Number(value).toLocaleString('id-ID', {
        maximumFractionDigits: 1,
    }) + (unit ? ' ' + unit : '');
}

function mealNutritionLabel(detail) {
    if (detail?.calories != null && Number(detail.calories) > 0) {
        return [
            'Estimasi 1 porsi',
            formatPlanNutrition(detail.calories, 'kcal'),
            formatPlanNutrition(detail.carbs, 'g') + ' karbo',
            formatPlanNutrition(detail.protein, 'g') + ' protein',
            formatPlanNutrition(detail.fat, 'g') + ' lemak',
        ].join(' · ');
    }

    const ref = detail?.reference_nutrition;
    if (ref?.calories != null && Number(ref.calories) > 0) {
        return 'Referensi 100 g tiap bahan utama (bukan porsi): ' +
            formatPlanNutrition(ref.calories, 'kcal') + ' · ' +
            formatPlanNutrition(ref.carbs, 'g') + ' karbo · ' +
            formatPlanNutrition(ref.protein, 'g') + ' protein · ' +
            formatPlanNutrition(ref.fat, 'g') + ' lemak';
    }
    return 'Informasi gizi belum lengkap';
}


function renderPlan(result) {
    const sportLabels = {
        binaraga: 'Binaraga',
        cycling: `Cycling`,
        runner: `Runner`,
        normal: `Aktivitas Normal`
    };
    state.latestPlan = result;
    $('planStoreName').textContent =
    `Supermarket: ${result.store_name || 'Toko pilihan Anda'}`;
    $('totalCost').textContent = `Rp ${Number(result.total_cost).toLocaleString('id-ID')}`;
    $('remainingBudget').textContent = `Rp ${Number(result.remaining_budget).toLocaleString(
        'id-ID',
    )}`;
    $('dailyBudget').textContent = `Rp ${Number(result.daily_budget).toLocaleString('id-ID')}`;
    $('totalBudget').textContent = `Rp ${Number(result.total_budget).toLocaleString('id-ID')}`;
    $('totalCalories').textContent = formatPlanNutrition(result.daily_calories, 'kcal');
    $('maxCarbs').textContent = formatPlanNutrition(result.carb_target ?? result.max_carbs_per_day, 'g');
    if ($('actualCarbs')) {
        $('actualCarbs').textContent = formatPlanNutrition(result.daily_carbs, 'g');
    }
    const muscleDescription = result.muscle_groups.length
        ? ` · Fokus otot: ${result.muscle_groups.join(', ')}`
        : '';
    $('planType').textContent =
        `${sportLabels[result.sport] ?? 'Aktivitas normal'} · ` +
        `${Object.keys(result.meal_plan ?? {}).length} hari · ` +
        `Anggaran Rp ${Number(result.daily_budget).toLocaleString('id-ID')} per hari · ` +
        `Target estimasi: ${formatPlanNutrition(result.recommended_calories, 'kcal')} · ` +
        `${formatPlanNutrition(result.carb_target, 'g')} karbo · ` +
        `${formatPlanNutrition(result.protein_target, 'g')} protein / hari` +
        `${Array.isArray(result.muscle_groups) && result.muscle_groups.length
            ? ' · Fokus otot: ' + result.muscle_groups.join(', ')
            : ''}`;
    const assessment = result.bmi_assessment;
    const modeLabels = {
        balanced: 'menu seimbang',
        weight_management: 'diet pengelolaan berat dengan defisit ringan',
        balanced_weight_management:
            'menu seimbang untuk pengelolaan berat (tanpa defisit kalori khusus untuk remaja)',
        balanced_weight_support: 'menu seimbang untuk dukungan berat badan',
        sport_performance: 'mode performa binaraga (otomasi BMI dikecualikan)',
    };
    const bmiDescription =
        assessment.category === 'exempt'
            ? assessment.label
            : `BMI ${Number(assessment.value).toFixed(1)} · ${assessment.label} · acuan ${
                  assessment.reference
              }`;
    $('bmiSummary').textContent = `${bmiDescription}. Resep otomatis: ${
        modeLabels[result.nutrition_mode] ?? 'menu seimbang'
    }. Hasil BMI hanya skrining umum, bukan diagnosis. ${result.nutrition_message || ''}`;
    const equipmentLabels = {
        kompor: 'kompor & wajan',
        rice_cooker: 'rice cooker',
        oven: 'oven',
        air_fryer: 'air fryer',
        steamer: 'kukusan',
        blender: 'blender',
        knife: 'pisau & talenan',
        measuring_tools: 'gelas ukur / timbangan',
        food_storage: 'wadah penyimpanan makanan',
    };
    $('equipmentSummary').textContent = `Peralatan yang dipilih: ${result.equipment
        .map((item) => equipmentLabels[item] || item)
        .join(', ')}.`;
    const dailyRows = Array.isArray(result.daily_plan)
        ? result.daily_plan.filter(row =>
            row && typeof row.date === 'string' && row.date.trim()
        )
        : [];

    const mealsByDay = dailyRows.length
        ? Object.fromEntries(
            dailyRows.map(row => [row.date, row.meals ?? {}])
        )
        : (result.meal_plan ?? {});

    const dailyShoppingLists = dailyRows.length
        ? Object.fromEntries(
            dailyRows
                .filter(row => row.shopping && typeof row.shopping === 'object')
                .map(row => [row.date, row.shopping])
        )
        : (
            result.daily_shopping_lists &&
            Object.keys(result.daily_shopping_lists).length
                ? result.daily_shopping_lists
                : Object.keys(mealsByDay).length === 1 && result.shopping_list
                    ? {
                        [Object.keys(mealsByDay)[0]]: {
                            budget: result.daily_budget,
                            total_cost: result.total_cost,
                            remaining_budget: result.remaining_budget,
                            items: result.shopping_list,
                        },
                    }
                    : {}
        );

    const formatDailyPlanMoney = value =>
        value === null || value === undefined || value === '' ||
        !Number.isFinite(Number(value))
            ? 'Belum tersedia'
            : 'Rp ' + Number(value).toLocaleString('id-ID');

    $('shoppingList').innerHTML = Object.entries(dailyShoppingLists)
        .map(([day, shopping]) => {
            const products = Object.entries(shopping.items ?? {})
                .flatMap(([category, items]) =>
                    (Array.isArray(items) ? items : []).map(item => {
                        const packages = Number(item.purchased_packages ?? 1);
                        const price = item.price;
                        const totalPrice = price !== null && price !== undefined &&
                            price !== '' && Number.isFinite(Number(price)) &&
                            Number.isFinite(packages)
                                ? Number(price) * packages
                                : null;

                        const icon = item.icon ||
                            (typeof productIcon === 'function'
                                ? productIcon(category, item.name)
                                : '🛒');

                        return `
                            <li class="product-item">
                                <img
                                    ${item.image_url
                                        ? `src="${escapeHtml(item.image_url)}"`
                                        : 'hidden'}
                                    alt="${escapeHtml(item.name)}"
                                    loading="lazy"
                                    onerror="this.hidden=true; this.nextElementSibling.hidden=false;"
                                >
                                <span
                                    class="product-image-fallback"
                                    role="img"
                                    aria-label="${escapeHtml(item.name)}"
                                    ${item.image_url ? 'hidden' : ''}
                                >${escapeHtml(icon)}</span>
                                <span>
                                    <b>${escapeHtml(item.name)}</b>
                                    <small>
                                        ${item.brand ? escapeHtml(item.brand) + ' · ' : ''}
                                        ${packages} × ${escapeHtml(item.package)} ·
                                        ${escapeHtml(category)} ·
                                        ${formatDailyPlanMoney(totalPrice)}
                                        (${formatDailyPlanMoney(price)} / kemasan)
                                    </small>
                                </span>
                            </li>
                        `;
                    })
                ).join('');

            return `
                <li class="shopping-day" data-plan-day="${escapeHtml(day)}">
                    <div class="shopping-day-heading">
                        <b>${escapeHtml(day)}</b>
                        <small>
                            Belanja ${formatDailyPlanMoney(shopping.total_cost)} ·
                            sisa ${formatDailyPlanMoney(shopping.remaining_budget)}
                            dari ${formatDailyPlanMoney(shopping.budget)}
                        </small>
                    </div>
                    <ul class="daily-shopping-products">
                        ${products || '<li>Belum ada produk yang dipilih pada tanggal ini.</li>'}
                    </ul>
                </li>
            `;
        }).join('') || '<li>Data daftar belanja harian belum tersedia.</li>';
    $('mealPlan').innerHTML = Object.entries(mealsByDay)
        .map(
            ([day, meals]) => `
        <div class="meal-day" data-plan-day="${escapeHtml(day)}"><strong>${escapeHtml(day)}</strong>
            ${Object.entries(meals)
                .map(([time, detail]) =>
                    typeof detail === 'string'
                        ? `<p class="meal-warning">${escapeHtml(time)}: ${escapeHtml(detail)}</p>`
                        : `<article class="recipe-card"><img src="${escapeHtml(
                              detail.image_url,
                          )}" alt="${escapeHtml(detail.recipe.title)}" loading="lazy"><div>
                <span class="recipe-time">${escapeHtml(time)} · ${escapeHtml(mealNutritionLabel(detail))}</span>
                <h4>${escapeHtml(detail.recipe.title)}</h4><p>${escapeHtml(
                    detail.menu.join(' · '),
                )}</p>
                <details><summary>Lihat resep</summary><p><b>${detail.recipe.servings ? 'Bahan (1 porsi, berat mentah/kering):' : 'Bahan referensi (takaran belum dihitung):'}</b></p>
                    <ul class="recipe-ingredients">${detail.recipe.ingredients
                        .map(
                            (ingredient) =>
                                `<li>${escapeHtml(ingredient.name)}: ${escapeHtml(
                                    ingredient.quantity,
                                )}
                                ${ingredient.nutrition_per_100g ? `<small> · Ref. 100 g: ${escapeHtml(formatPlanNutrition(ingredient.nutrition_per_100g.kcal, 'kcal'))}</small>` : ''}
                                </li>`,
                        )
                        .join('')}</ul>
                    <ol>${detail.recipe.steps
                        .map((step) => `<li>${escapeHtml(step)}</li>`)
                        .join('')}</ol>
                </details></div></article>`,
                )
                .join('')}
        </div>`,
        )
        .join('');
        alignPlanDays();
    renderUmkmMenus(state.umkmMenus, 'resultUmkmList');
    advanceToStep('results');
    const nutrition = result.nutrition_target;

const formatNutrition = (value, unit) => {

    if (value === null || value === undefined) {
        return 'Belum dihitung';
    }

    return Number(value).toLocaleString('id-ID') + ' ' + unit;

};


const nutritionLabels = {
    diet: 'Diet',
    maintenance: 'Maintenance',
    bulking: 'Bulking',
    };
    $('nutritionProgram').textContent =
        nutritionLabels[nutrition.goal];
    $('targetCalories').textContent =
        formatNutrition(nutrition.calories, 'kcal');
    $('targetCarbs').textContent =
        formatNutrition(nutrition.carbs, 'g');
    $('targetProtein').textContent =
        formatNutrition(nutrition.protein, 'g');
    $('targetFat').textContent =
        formatNutrition(nutrition.fat, 'g');
    $('nutritionFitStatus').textContent =
        result.nutrition_matched
            ? 'Kombinasi bahan mendekati estimasi target makronutrien. Kecukupan gizi keseluruhan tetap memerlukan penilaian lebih lanjut.'
            : 'Menu merupakan inspirasi. Data nutrisi atau kombinasi bahan belum mencukupi untuk dinyatakan sesuai target.';
}

async function savePlanToCalendar() {
    if (!state.latestPlan) {
        return;
    }
    $('saveCalendarButton').disabled = true;
    const start = new Date(`${state.latestPlan.start_date}T00:00:00`);
    const entries = Object.values(state.latestPlan.meal_plan).flatMap((meals, dayIndex) =>
        Object.entries(meals)
            .filter(([, detail]) => typeof detail !== 'string')
            .map(([type, detail]) => {
                const date = new Date(start);
                date.setDate(date.getDate() + dayIndex);
                return {
                    date: `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(
                        2,
                        '0',
                    )}-${String(date.getDate()).padStart(2, '0')}`,
                    type,
                    title: detail.recipe.title,
                    recipe: detail.recipe,
                    ingredients: detail.recipe.ingredients,
                    calories: detail.calories,
                    carbs: detail.carbs,
                    image_url: detail.image_url,
                };
            }),
    );
    try {
        const response = await fetch('/calendar/entries', {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({ store_id: state.selectedStore, entries }),
        });
        const result = await response.json().catch(() => ({}));
        if (!response.ok) {
            throw new Error(result.message || `Request failed (${response.status})`);
        }
        $('saveCalendarButton').textContent = 'Tersimpan ke kalender';
    } catch (error) {
        showError(`Penyimpanan kalender gagal: ${error.message}`);
        $('saveCalendarButton').disabled = false;
    }
}

function currentNutritionGoal() {
    return document.querySelector(
        'input[name="nutrition_goal"]:checked'
    )?.value || 'maintenance';
}

function updateNutritionGoal() {

    const age = Number($('age').value);
    const isEligibleAge = age >= 20 && age <= 64;

    document.querySelectorAll(
        'input[name="nutrition_goal"]'
    ).forEach(input => {

        if (input.value !== 'maintenance') {
            input.disabled = !isEligibleAge;

            if (input.disabled && input.checked) {

                document.querySelector(
                    'input[name="nutrition_goal"][value="maintenance"]'
                ).checked = true;

            }
        }

    });

    const goal = currentNutritionGoal();

    const descriptions = {
        diet: 'Program pengelolaan berat badan dengan penyesuaian energi.',

        maintenance:
            'Program untuk menjaga keseimbangan energi harian.',

        bulking:
            'Program dukungan peningkatan berat badan dan latihan.'
    };

    $('nutritionGoalHint').textContent = isEligibleAge
        ? descriptions[goal]
        : 'Menu seimbang tersedia tanpa target perubahan berat badan otomatis.';

    $('goalReviewField').hidden =
        goal === 'maintenance';

    state.latestPlan = null;

    state.highestStep = Math.min(
        state.highestStep,
        0
    );
}

async function generatePlan() {
    clearError();
    const budget = Number($('budget').value);
    if (!state.selectedStore) {
        showError('Pilih toko bahan sebelum membuat plan.');
        advanceToStep('profile');
        return;
    }
    if (!Number.isFinite(budget) || budget < 25000) {
        showError('Anggaran minimum adalah Rp 25.000.');
        return;
    }
    if (!$('startDate').value || (state.isSubscribed && !$('endDate').value)) {
        showError('Pilih tanggal mulai dan tanggal selesai untuk plan membership.');
        return;
    }
    if (!hasCookingEquipment()) {
        showError('Pilih minimal satu alat masak utama yang tersedia di rumah.');
        advanceToStep('equipment');
        return;
    }
    await loadUmkmMenus();
    $('generateButton').disabled = true;
    $('generateButton').textContent = 'Menyusun plan...';
    const body = {
        store_id: state.selectedStore,
        latitude: Number($('lat').value),
        longitude: Number($('lng').value),
        budget,
        is_subscribed: state.isSubscribed,
        sport: currentSport(),
        sex: $('sex').value,
        weight: Number($('weight').value),
        age: Number($('age').value),
        height: Number($('height').value),
        muscle_groups: [...state.selectedMuscles],
        excluded_foods: $('excludedFoods').value,
        equipment: selectedEquipment(),
        start_date: $('startDate').value,
        end_date: $('endDate').value,
        nutrition_goal: currentNutritionGoal(),
        activity_level: $('activityLevel').value,
        nutrition_confirmed: $('nutritionConfirmed').checked,
        goal_reviewed: $('goalReviewed').checked,
    };
    try {
        renderPlan(
            await request('meal-prep/generate', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(body),
            }),
        );
    } catch (error) {
    const message = String(error.message || '');

    if (
        message.includes(
            'Program perubahan berat badan otomatis tidak tersedia'
        )
    ) {
        advanceToStep('profile');
        showError(
            'Program diet atau bulking otomatis belum tersedia ' +
            'untuk profil Anda. Anda dapat memilih menu seimbang ' +
            'atau berkonsultasi dengan ahli gizi.'
        );
        return;
    }

    showError(`Plan gagal dibuat: ${message}`);
    }   finally {
        $('generateButton').disabled = false;
        $('generateButton').textContent = 'Generate meal plan';
    }
}

function todayAsDateInput() {
    const today = new Date();
    return `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(
        today.getDate(),
    ).padStart(2, '0')}`;
}

document.querySelectorAll('[data-next-step]').forEach((button) =>
    button.addEventListener('click', () => {
        if (button.dataset.nextStep === 'equipment' && !validateProfile()) {
            return;
        }
        if (button.dataset.nextStep === 'budget' && !hasCookingEquipment()) {
            showError('Pilih minimal satu alat masak utama yang tersedia di rumah.');
            return;
        }
        advanceToStep(button.dataset.nextStep);
    }),
);
document
    .querySelectorAll('[data-prev-step]')
    .forEach((button) => button.addEventListener('click', () => goToStep(button.dataset.prevStep)));
document
    .querySelectorAll('[data-go-step]')
    .forEach((button) => button.addEventListener('click', () => goToStep(button.dataset.goStep)));
document
    .querySelectorAll('input[name="sport"]')
    .forEach((input) => input.addEventListener('change', updateSportView));
document.querySelectorAll('[data-muscle], [data-muscle-choice]').forEach((choice) => {
    choice.addEventListener('click', () =>
        toggleMuscle(choice.dataset.muscle || choice.dataset.muscleChoice),
    );
    if (choice.tagName.toLowerCase() === 'g') {
        choice.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                toggleMuscle(choice.dataset.muscle);
            }
        });
    }
});
$('openMuscleModal').addEventListener('click', openMuscleModal);
$('sex').addEventListener('change', syncMuscleModel); syncMuscleModel();
$('closeMuscleModal').addEventListener('click', closeMuscleModal);
$('saveMuscles').addEventListener('click', closeMuscleModal);
$('muscleModal').addEventListener('click', (event) => {
    if (event.target === $('muscleModal')) {
        closeMuscleModal();
    }
});
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && !$('muscleModal').hidden) {
        closeMuscleModal();
    }
});
$('budget').addEventListener('input', () => {
    updateBudgetLabel();
    state.latestPlan = null;
    state.highestStep = Math.min(state.highestStep, 2);
});
$('lat').addEventListener('change', () => {
    clearError();
    invalidateStoreSelection();
});
$('searchButton').addEventListener('click', findStores);
$('generateButton').addEventListener('click', generatePlan);
$('membershipButton').addEventListener('click', () => {
    window.location.href = '/membership';
});
$('saveCalendarButton').addEventListener('click', savePlanToCalendar);
document.querySelectorAll('input[name="equipment"]').forEach((input) =>
    input.addEventListener('change', () => {
        state.latestPlan = null;
        state.highestStep = Math.min(state.highestStep, 2);
    }),
);
document.querySelectorAll('#sex, #weight, #age, #height, #startDate, #endDate').forEach((input) =>
    input.addEventListener('change', () => {
        state.latestPlan = null;
        state.highestStep = Math.min(state.highestStep, 2);
        if (['sex', 'weight', 'age', 'height'].includes(input.id)) {
            loadUmkmMenus();
        }
    }),
);
$('excludedFoods').addEventListener('input', () => {
    state.latestPlan = null;
    state.highestStep = Math.min(state.highestStep, 2);
});
$('excludedFoods').addEventListener('change', loadUmkmMenus);

const today = todayAsDateInput();
$('startDate').value = today;
$('startDate').min = today;
const subscriptionEnd = new Date(`${today}T00:00:00`);
subscriptionEnd.setDate(subscriptionEnd.getDate() + 6);
$('endDate').value = `${subscriptionEnd.getFullYear()}-${String(
    subscriptionEnd.getMonth() + 1,
).padStart(2, '0')}-${String(subscriptionEnd.getDate()).padStart(2, '0')}`;
$('endDate').min = today;
$('startDate').addEventListener('change', () => {
    $('endDate').min = $('startDate').value;
    if (state.isSubscribed && $('endDate').value < $('startDate').value) {
        $('endDate').value = $('startDate').value;
    }
});
updateBudgetLabel();
updateMuscleSelection();
updateSportView();
goToStep('profile');
request('membership')
    .then((result) => {
        state.isSubscribed = result.is_subscribed;
        $('membershipButton').textContent = state.isSubscribed
            ? 'Membership aktif'
            : 'Menjadi member';
        $('endDateField').hidden = !state.isSubscribed;
    })
    .catch((error) => showError(`Status membership gagal dimuat: ${error.message}`));

    $('downloadPlanImageButton').addEventListener(
    'click',
    async function () {
        if (!state.latestPlan) {
            showError('Generate meal plan terlebih dahulu.');
            return;
        }
        this.disabled = true;
        const originalText = this.textContent;
        this.textContent = 'Membuat gambar...';
        try {
            await downloadPlanImage(state.latestPlan);
        } catch (error) {
            showError(
                `Gagal membuat gambar: ${error.message}`
            );
        } finally {
            this.disabled = false;
            this.textContent = originalText;
        }
    }
);

document.querySelectorAll(
    'input[name="nutrition_goal"]')
    .forEach(input => {
        input.addEventListener('change', () => {
            updateNutritionGoal();
            loadUmkmMenus();
        });

    });

    $('age').addEventListener(
        'change',
        updateNutritionGoal
    );
        [
            'activityLevel',
            'nutritionConfirmed',
            'goalReviewed'
        ].forEach(id => {
    $(id).addEventListener('change', () => {
        state.latestPlan = null;
        state.highestStep = Math.min(
            state.highestStep,
            0
        );
    });
});
updateNutritionGoal();