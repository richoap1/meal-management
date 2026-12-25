function initShoppingList() {
    const root = document.querySelector('[data-shopping-list]');
    if (!root || root.dataset.initialized === 'true') return;
    root.dataset.initialized = 'true';

    const find = (selector) => root.querySelector(selector);
    const findAll = (selector) => [...root.querySelectorAll(selector)];
    const items = findAll('[data-shop-item]');
    const groups = findAll('[data-shop-group]');
    const chips = findAll('[data-shop-category]');
    const search = find('[data-shop-search]');
    const status = find('[data-shop-status]');
    const feedback = find('[data-shop-feedback]');
    const reset = find('[data-shop-reset]');
    const storageKey = root.dataset.storageKey;
    const validKeys = new Set(items.map((item) => item.dataset.itemKey));
    let activeCategory = 'all';
    let checked = new Set();
    let feedbackTimer;
    let storageAvailable = true;

    function notify(message) {
        if (!feedback) return;
        window.clearTimeout(feedbackTimer);
        feedback.textContent = message;
        feedback.hidden = false;
        feedbackTimer = window.setTimeout(() => { feedback.hidden = true; }, 4200);
    }

    function readChecklist() {
        try {
            const saved = JSON.parse(window.localStorage.getItem(storageKey) || '[]');
            return new Set(Array.isArray(saved) ? saved.filter((key) => validKeys.has(key)) : []);
        } catch {
            storageAvailable = false;
            return new Set();
        }
    }

    function saveChecklist() {
        try {
            window.localStorage.setItem(storageKey, JSON.stringify([...checked]));
        } catch {
            storageAvailable = false;
            notify('Centang tetap berfungsi, tetapi browser tidak dapat menyimpannya.');
        }
    }

    function setText(selector, value) {
        const node = find(selector);
        if (node) node.textContent = value;
    }

    function updateProgress() {
        const total = items.length;
        const done = checked.size;
        const percent = total ? Math.round(done / total * 100) : 0;

        setText('[data-shop-done]', done);
        setText('[data-shop-remaining]', `${total - done} bahan tersisa`);
        setText('[data-shop-percent]', `${percent}%`);
        setText('[data-shop-progress-label]', `${done} dari ${total} bahan`);
        setText('[data-shop-progress-message]', total && done === total
            ? 'Semua bahan sudah dicentang. Belanja selesai!'
            : (done ? 'Lanjutkan checklist hingga semua bahan tersedia.' : 'Checklist Anda siap digunakan.'));

        const ring = find('[data-shop-ring]');
        if (ring) ring.style.setProperty('--vs-progress', `${percent}%`);
        const progress = find('[data-shop-progress]');
        if (progress) progress.value = done;
        if (reset) reset.disabled = done === 0;

        for (const group of groups) {
            const category = group.dataset.shopGroup;
            const members = [...group.querySelectorAll('[data-shop-item]')];
            const count = members.filter((item) => checked.has(item.dataset.itemKey)).length;
            setText(`[data-shop-category-summary="${category}"]`, `${count}/${members.length}`);
            const bar = find(`[data-shop-category-bar="${category}"]`);
            if (bar) bar.style.width = `${members.length ? count / members.length * 100 : 0}%`;
        }
    }

    function normalize(value) {
        return String(value || '').normalize('NFKD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('id-ID').trim();
    }

    function applyFilters() {
        const query = normalize(search?.value);
        const mode = status?.value || 'all';
        let visible = 0;
        for (const group of groups) {
            let groupVisible = 0;
            for (const item of group.querySelectorAll('[data-shop-item]')) {
                const isDone = checked.has(item.dataset.itemKey);
                const matchName = normalize(item.dataset.name).includes(query);
                const matchCategory = activeCategory === 'all' || item.dataset.category === activeCategory;
                const matchStatus = mode === 'all' || (mode === 'done' ? isDone : !isDone);
                item.hidden = !(matchName && matchCategory && matchStatus);
                if (!item.hidden) groupVisible++;
            }
            group.hidden = groupVisible === 0;
            const badge = group.querySelector('[data-shop-group-count]');
            if (badge) badge.textContent = `${groupVisible} bahan`;
            visible += groupVisible;
        }
        setText('[data-shop-visible]', `${visible} bahan`);
        const empty = find('[data-shop-no-results]');
        if (empty) empty.hidden = visible !== 0;
    }

    function syncChecklist() {
        for (const item of items) {
            const isDone = checked.has(item.dataset.itemKey);
            const input = item.querySelector('[data-shop-check]');
            if (input) input.checked = isDone;
            item.classList.toggle('is-checked', isDone);
        }
        updateProgress();
        applyFilters();
    }

    function selectCategory(category) {
        activeCategory = category;
        for (const chip of chips) {
            const active = chip.dataset.shopCategory === category;
            chip.classList.toggle('is-active', active);
            chip.setAttribute('aria-pressed', String(active));
        }
        applyFilters();
    }

    function clearFilters() {
        if (search) search.value = '';
        if (status) status.value = 'all';
        selectCategory('all');
    }

    async function copyList() {
        // Always export the entire week's list, regardless of screen filters.
        const lines = [`VELNUTRI — Shopping List`, root.dataset.weekLabel, ''];
        for (const group of groups) {
            const heading = group.querySelector('h3')?.textContent.trim() || '';
            lines.push(heading);
            for (const item of group.querySelectorAll('[data-shop-item]')) {
                const mark = checked.has(item.dataset.itemKey) ? '✓' : '□';
                const quantity = item.dataset.quantity ? ` — ${item.dataset.quantity}` : '';
                lines.push(`${mark} ${item.dataset.name}${quantity}`);
            }
            lines.push('');
        }

        const text = lines.join('\n');
        try {
            if (navigator.clipboard?.writeText) {
                await navigator.clipboard.writeText(text);
            } else {
                const field = document.createElement('textarea');
                field.value = text;
                field.setAttribute('readonly', '');
                field.style.position = 'fixed';
                field.style.opacity = '0';
                document.body.append(field);
                const previouslyFocused = document.activeElement;
                try {
                    field.select();
                    if (!document.execCommand('copy')) throw new Error('Copy not supported');
                } finally {
                    field.remove();
                    previouslyFocused?.focus?.();
                }
            }
            notify('Daftar belanja mingguan berhasil disalin.');
        } catch {
            notify('Daftar tidak dapat disalin. Gunakan tombol Cetak daftar.');
        }
    }

    // Restore the checklist for the signed-in user and chosen week.
    checked = readChecklist();
    for (const item of items) {
        const input = item.querySelector('[data-shop-check]');
        if (!input) continue;
        input.disabled = false;
        input.addEventListener('change', () => {
            if (input.checked) checked.add(item.dataset.itemKey);
            else checked.delete(item.dataset.itemKey);
            saveChecklist();
            syncChecklist();
        });
    }

    for (const chip of chips) chip.addEventListener('click', () => selectCategory(chip.dataset.shopCategory));
    search?.addEventListener('input', applyFilters);
    status?.addEventListener('change', applyFilters);
    find('[data-shop-clear-filter]')?.addEventListener('click', clearFilters);

    reset?.addEventListener('click', () => {
        if (!window.confirm('Reset semua centang belanja untuk minggu ini?')) return;
        checked.clear();
        saveChecklist();
        syncChecklist();
        if (storageAvailable) notify('Checklist minggu ini telah direset.');
    });
    find('[data-shop-copy]')?.addEventListener('click', copyList);
    find('[data-shop-print]')?.addEventListener('click', () => window.print());

    window.addEventListener('storage', (event) => {
        if (event.key === storageKey || event.key === null) {
            checked = readChecklist();
            syncChecklist();
        }
    });

    for (const element of findAll('[data-shop-js]')) element.hidden = false;
    syncChecklist();
    if (!storageAvailable) notify('Checklist tidak dapat dipulihkan dari penyimpanan browser.');
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initShoppingList, { once: true });
} else {
    initShoppingList();
}