function initCalendar() {
    'use strict';
    const root = document.getElementById('vnCalendar');
    if (!root) return;
    const byId = id => document.getElementById(id);
    const grid = byId('vnCalGrid');
    const modal = byId('mealModal');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const types = {
        breakfast: { label: 'Sarapan', symbol: '☀', css: 'breakfast', order: 0 },
        lunch: { label: 'Makan siang', symbol: '◉', css: 'lunch', order: 1 },
        dinner: { label: 'Makan malam', symbol: '☾', css: 'dinner', order: 2 },
        other: { label: 'Menu lainnya', symbol: '•', css: 'other', order: 3 },
    };
    const locale = 'id-ID';
    const dateAt = (year, month, day) => {
        const d = new Date(0);
        d.setFullYear(year, month, day);
        d.setHours(12, 0, 0, 0);
        return d;
    };
    const dateKey = (d) => [
        String(d.getFullYear()).padStart(4, '0'),
        String(d.getMonth() + 1).padStart(2, '0'),
        String(d.getDate()).padStart(2, '0'),
    ].join('-');
    const parseKey = value => {
        const key = String(value ?? '').slice(0, 10);
        const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(key);
        if (!match) return null;
        const date = dateAt(Number(match[1]), Number(match[2]) - 1, Number(match[3]));
        return dateKey(date) === key ? date : null;
    };
    const addDays = (date, count) => dateAt(date.getFullYear(), date.getMonth(), date.getDate() + count);
    const firstMonth = date => dateAt(date.getFullYear(), date.getMonth(), 1);
    const firstWeek = date => addDays(date, -((date.getDay() + 6) % 7));
    const today = () => {
        const d = new Date();
        return dateAt(d.getFullYear(), d.getMonth(), d.getDate());
    };
    const typeOf = value => {
        const v = String(value ?? '').toLowerCase().trim();
        if (/breakfast|sarapan|makan pagi/.test(v)) return 'breakfast';
        if (/lunch|makan siang|siang/.test(v)) return 'lunch';
        if (/dinner|makan malam|malam/.test(v)) return 'dinner';
        return 'other';
    };
    const formatDate = (date, options) => new Intl.DateTimeFormat(locale, options).format(date);
    const formatNumber = val => Number(val).toLocaleString(locale, { maximumFractionDigits: 1 });
    const hasNumber = value => value !== null && value !== undefined &&
        String(value).trim() !== '' && Number.isFinite(Number(value)) && Number(value) >= 0;
    const esc = v => String(v ?? '').replace(/[&<>"']/g, char => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    })[char]);
    const safeImage = value => {
        if (typeof value !== 'string' || !value.trim()) return '';
        try {
            const url = new URL(value, window.location.origin);
            return ['http:', 'https:'].includes(url.protocol) ? url.href : '';
        } catch {
            return '';
        }
    };
    const array = value => Array.isArray(value) ? value : [];
    const normalize = events => {
        const unique = new Map();
        for (const raw of array(events)) {
            const date = parseKey(raw?.start);
            if (!date || raw.id === undefined || raw.id === null) continue;
            const data = raw.extendedProps ?? {};
            const id = String(raw.id);
            unique.set(id, {
                id, date: dateKey(date), title: String(raw.title ?? 'Menu'),
                data, type: typeOf(data.type ?? raw.type),
            });
        }
        return [...unique.values()];
    };

    const state = {
        selected: today(),
        cursor: today(),
        view: 'month',
        filter: 'all',
        query: '',
        events: [],
        loaded: false,
        loading: false,
        active: null,
        mutation: false,
        readVersion: 0,
    };
    const matches = event =>
        (state.filter === 'all' || event.type === state.filter) &&
        (!state.query || [event.title, event.data.type, event.data.store?.name]
            .join(' ').toLocaleLowerCase(locale).includes(state.query));
    const visibleEvents = () => state.events.filter(matches);
    const byDate = events => {
        const grouped = new Map();
        for (const e of events) {
            if (!grouped.has(e.date)) grouped.set(e.date, []);
            grouped.get(e.date).push(e);
        }
        for (const list of grouped.values()) list.sort((a, b) =>
            types[a.type].order - types[b.type].order ||
            a.title.localeCompare(b.title, locale) ||
            a.id.localeCompare(b.id)
        );
        return grouped;
    };
    const periodDates = () => {
        if (state.view === 'week') {
            const start = firstWeek(state.cursor);
            return { start, end: addDays(start, 6), gridStart: start, count: 7 };
        }
        const start = firstMonth(state.cursor);
        const next = dateAt(start.getFullYear(), start.getMonth() + 1, 1);
        const end = addDays(next, -1);
        const gridStart = firstWeek(start);
        const offset = (start.getDay() + 6) % 7;
        const count = Math.ceil((offset + end.getDate()) / 7) * 7;
        return { start, end, gridStart, count };
    };
    const showFeedback = (text = '', retry = false, bad = false) => {
        const wrap = byId('vnCalFeedback');
        byId('vnCalFeedbackText').textContent = text;
        byId('vnCalRetry').hidden = !retry;
        wrap.hidden = !text;
        wrap.classList.toggle('is-error', bad);
    };

    function renderCalendar() {
        const p = periodDates();
        const selectedKey = dateKey(state.selected);
        const todayKey = dateKey(today());
        const filtered = visibleEvents();
        const groups = byDate(filtered);
        const periodEvents = state.events.filter(e => e.date >= dateKey(p.start) && e.date <= dateKey(p.end));
        const selectedEvents = groups.get(selectedKey) ?? [];
        byId('vnStatMeals').textContent = state.loaded ? periodEvents.length : '—';
        byId('vnStatDays').textContent = state.loaded ? new Set(periodEvents.map(e => e.date)).size : '—';
        byId('vnStatSelected').textContent = state.loaded
            ? state.events.filter(e => e.date === selectedKey).length : '—';

        byId('vnCalPeriod').textContent = state.view === 'month'
            ? formatDate(p.start, { month: 'long', year: 'numeric' })
            : formatDate(p.start, { day: 'numeric', month: 'short' }) + ' – ' +
                formatDate(p.end, { day: 'numeric', month: 'short', year: 'numeric' });

        grid.classList.toggle('is-week', state.view === 'week');
        grid.setAttribute('aria-busy', String(state.loading));
        const cells = [];
        for (let i = 0; i < p.count; i++) {
            const date = addDays(p.gridStart, i);
            const key = dateKey(date);
            const entries = groups.get(key) ?? [];
            const isOutside = state.view === 'month' && date.getMonth() !== p.start.getMonth();
            const isSelected = key === selectedKey;
            const isToday = key === todayKey;
            const classes = ['vn-cal-day', isOutside ? 'is-outside' : '',
                isSelected ? 'is-selected' : '', isToday ? 'is-today' : ''].filter(Boolean).join(' ');
            const maxPreview = state.view === 'week' ? 5 : 2;
            const preview = entries.slice(0, maxPreview).map(event => {
                const t = types[event.type];
                return `<button type="button" class="vn-cal-event vn-cal-${t.css}"
                    data-event-id="${esc(event.id)}" title="${esc(t.label + ' · ' + event.title)}">
                    <i class="vn-cal-dot vn-cal-${t.css}" aria-hidden="true"></i>
                    <span>${esc(event.title)}</span>
                </button>`;
            }).join('');
            const dots = [...new Set(entries.map(e => e.type))]
                .map(type => `<i class="vn-cal-dot vn-cal-${types[type].css}" aria-hidden="true"></i>`).join('');
            cells.push(`<div class="${classes}" data-cell-date="${key}">
                <button type="button" class="vn-cal-day-number" data-date="${key}"
                    aria-pressed="${isSelected}" ${isToday ? 'aria-current="date"' : ''}
                    aria-label="${esc(formatDate(date, { dateStyle: 'full' }) + ', ' + entries.length + ' menu')}">
                    <span>${date.getDate()}</span>
                    ${entries.length ? `<small>${entries.length}</small>` : ''}
                </button>
                <div class="vn-cal-events">${preview}
                    ${entries.length > maxPreview ? `<button type="button" class="vn-cal-more" data-date="${key}">+${entries.length - maxPreview} menu</button>` : ''}
                </div>
                <div class="vn-cal-mobile-dots" aria-hidden="true">${dots}</div>
            </div>`);
        }
        grid.innerHTML = cells.join('');
        root.querySelectorAll('[data-view]').forEach(el => el.setAttribute('aria-pressed', String(el.dataset.view === state.view)));
        root.querySelectorAll('[data-meal-filter]').forEach(el => el.setAttribute('aria-pressed', String(el.dataset.mealFilter === state.filter)));
        renderAgenda(selectedEvents);
    }

    function renderAgenda(events) {
        byId('vnAgendaWeekday').textContent = formatDate(state.selected, { weekday: 'long' });
        byId('vnAgendaDate').textContent = formatDate(state.selected, { day: 'numeric', month: 'long', year: 'numeric' });
        byId('vnAgendaCount').textContent = state.loaded ? events.length + ' menu' : 'Memuat…';
        const summary = byId('vnAgendaNutrition');
        const list = byId('vnAgendaList');
        // Jangan menganggap data gizi yang hilang sebagai nol, atau total
        // menu yang difilter sebagai total kebutuhan harian.
        const allDay = state.events.filter(e => e.date === dateKey(state.selected));
        summary.hidden = true;
        if (allDay.length && allDay.every(e => hasNumber(e.data.calories)
            && e.data.recipe?.nutrition_status !== 'inspiration_only')) {
            const sum = allDay.reduce((total, e) => total + Number(e.data.calories), 0);
            summary.innerHTML = '<span>Energi tercatat · seluruh menu hari ini</span><strong>' + formatNumber(sum) + ' kcal</strong>';
            summary.hidden = false;
        }
        if (!state.loaded) {
            list.innerHTML = `<div class="vn-cal-empty"><span aria-hidden="true">◷</span><p>${state.loading ? 'Memuat jadwal…' : 'Jadwal belum dapat dimuat.'}</p></div>`;
            return;
        }
        if (!events.length) {
            list.innerHTML = `<div class="vn-cal-empty"><span aria-hidden="true">▦</span>
                <h3>${state.filter !== 'all' || state.query ? 'Tidak ada menu yang cocok' : 'Belum ada jadwal'}</h3>
                <p>${state.filter !== 'all' || state.query ? 'Coba ubah filter atau pencarian.' : 'Pilih tanggal lain atau buat meal plan baru.'}</p></div>`;
            return;
        }
        list.innerHTML = events.map(event => {
            const t = types[event.type];
            const img = safeImage(event.data.image_url);
            const kcal = event.data.recipe?.nutrition_status !== 'inspiration_only' && hasNumber(event.data.calories)
                ? formatNumber(event.data.calories) + ' kcal' : 'Gizi belum dihitung';
            return `<button type="button" class="vn-cal-agenda-card" data-event-id="${esc(event.id)}">
                <span class="vn-cal-thumb vn-cal-${t.css}">
                    ${img ? `<img alt="" loading="lazy" src="${esc(img)}">` : ''}
                    <span aria-hidden="true">${t.symbol}</span>
                </span>
                <span class="vn-cal-agenda-text"><small class="vn-cal-type vn-cal-${t.css}">${t.label}</small>
                    <strong>${esc(event.title)}</strong><small>${kcal}</small></span>
                <span class="vn-cal-card-arrow" aria-hidden="true">›</span>
            </button>`;
        }).join('');
    }

    function selectDate(date, focus = false) {
        state.selected = date;
        state.cursor = date;
        renderCalendar();
        if (focus) grid.querySelector('[data-date="' + dateKey(date) + '"]')?.focus();
    }
    function navigate(delta) {
        if (state.view === 'week') {
            selectDate(addDays(state.cursor, delta * 7));
        } else {
            const target = dateAt(state.cursor.getFullYear(), state.cursor.getMonth() + delta, 1);
            const last = dateAt(target.getFullYear(), target.getMonth() + 1, 0).getDate();
            selectDate(dateAt(target.getFullYear(), target.getMonth(), Math.min(state.selected.getDate(), last)));
        }
    }

    async function api(url, options = {}) {
        const response = await fetch(url, {
            credentials: 'same-origin',
            ...options,
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf, ...options.headers },
        });
        const data = await response.json().catch(() => null);
        if (!response.ok || data === null) {
            const message = data?.errors ? Object.values(data.errors).flat().join(' ') : data?.message;
            throw new Error(message || 'Permintaan gagal (' + response.status + ').');
        }
        return data;
    }
    async function loadEvents() {
        const version = ++state.readVersion;
        state.loading = true;
        showFeedback('Memuat jadwal Anda…');
        renderCalendar();
        try {
            const raw = await api(root.dataset.eventsUrl);
            if (version !== state.readVersion) return false;
            if (!Array.isArray(raw)) throw new Error('Format data jadwal tidak valid.');
            state.events = normalize(raw);
            state.loaded = true;
            showFeedback();
            return true;
        } catch (error) {
            if (version !== state.readVersion) return false;
            showFeedback(error.message || 'Jadwal gagal dimuat.', true, true);
            return false;
        } finally {
            if (version === state.readVersion) {
                state.loading = false;
                renderCalendar();
            }
        }
    }

    function nutrientTile(label, value, unit) {
        return `<div><small>${label}</small><strong>${hasNumber(value) ? formatNumber(value) + ' ' + unit : 'Belum tersedia'}</strong></div>`;
    }
    function storeDetails(store) {
        if (!store || typeof store !== 'object') return '';
        const latitude = store.latitude;
        const longitude = store.longitude;
        const validCoords = latitude !== '' && longitude !== '' && latitude != null && longitude != null
            && Number.isFinite(Number(latitude)) && Number.isFinite(Number(longitude))
            && Math.abs(Number(latitude)) <= 90 && Math.abs(Number(longitude)) <= 180;
        const query = validCoords ? Number(latitude) + ',' + Number(longitude)
            : [store.name, store.address].filter(Boolean).join(', ');
        return `<div class="vn-cal-store"><h3>Toko bahan</h3><strong>${esc(store.name ?? 'Toko')}</strong>
            <p>${esc(store.address ?? '')}</p>
            ${query ? `<a target="_blank" rel="noopener noreferrer" href="https://www.google.com/maps/search/?api=1&amp;query=${encodeURIComponent(query)}">Buka Google Maps ↗</a>` : ''}
        </div>`;
    }
    function openMeal(id) {
        const event = state.events.find(item => item.id === String(id));
        if (!event || state.mutation) return;
        state.active = event.id;
        const data = event.data;
        const recipe = data.recipe ?? {};
        const t = types[event.type];
        const image = safeImage(data.image_url);
        const ingredients = array(data.ingredients).length ? array(data.ingredients) : array(recipe.ingredients);
        const steps = array(recipe.steps);
        const ingredientHtml = ingredients.map(item => {
            if (typeof item === 'string') return '<li>' + esc(item) + '</li>';
            return '<li><strong>' + esc(item?.name ?? 'Bahan') + '</strong><span>' +
                esc(item?.quantity ?? '') + '</span></li>';
        }).join('');
        const stepsHtml = steps.map(step => '<li>' + esc(typeof step === 'string' ? step : (step?.description ?? step?.instruction ?? '')) + '</li>').join('');
        const n = data.nutrition_totals ?? recipe.nutrition_totals ?? {};
        const isInspiration = recipe.nutrition_status === 'inspiration_only';
        byId('modalTitle').textContent = event.title;
        byId('vnModalMeta').textContent = t.label + ' · ' + formatDate(parseKey(event.date), { dateStyle: 'full' });
        byId('modalBody').innerHTML = `
            ${image ? `<img class="vn-cal-recipe-image" src="${esc(image)}" alt="${esc(event.title)}">` : ''}
            <div class="vn-cal-nutrients">
                ${nutrientTile('Energi', isInspiration ? null : (data.calories ?? n.kcal), 'kcal')}
                ${nutrientTile('Karbohidrat', isInspiration ? null : (data.carbs ?? n.carbs), 'g')}
                ${nutrientTile('Protein', isInspiration ? null : (data.protein ?? n.protein), 'g')}
                ${nutrientTile('Lemak', isInspiration ? null : (data.fat ?? n.fat), 'g')}
            </div>
            ${recipe.nutrition_status === 'inspiration_only' ? '<p class="vn-cal-note">Inspirasi menu; takaran dan target gizi personal belum dihitung.</p>' : ''}
            ${storeDetails(data.store)}
            <section class="vn-cal-detail-section"><h3>Bahan masakan</h3>
                ${ingredientHtml ? `<ul class="vn-cal-ingredients">${ingredientHtml}</ul>` : '<p>Data bahan belum tersedia.</p>'}
            </section>
            <section class="vn-cal-detail-section"><h3>Cara memasak</h3>
                ${stepsHtml ? `<ol class="vn-cal-steps">${stepsHtml}</ol>` : '<p>Langkah memasak belum tersedia.</p>'}
            </section>`;
        byId('vnCalMoveDate').value = event.date;
        byId('vnCalEditPanel').hidden = true;
        byId('vnCalDeleteConfirm').hidden = true;
        modalStatus();
        if (!modal.open) modal.showModal();
    }

    function modalStatus(message = '', bad = false) {
        const el = byId('vnCalModalStatus');
        el.textContent = message;
        el.hidden = !message;
        el.classList.toggle('is-error', bad);
    }
    function setMutation(busy) {
        state.mutation = busy;
        modal.querySelectorAll('button, input').forEach(el => { el.disabled = busy; });
    }
    function entryEndpoint(id) {
        return root.dataset.entryUrl.replace(/\/$/, '') + '/' + encodeURIComponent(id);
    }
    async function mutate(method, date = null) {
        if (state.mutation || state.active === null) return;
        const id = state.active;
        if (method === 'PATCH' && !parseKey(date)) {
            modalStatus('Pilih tanggal yang valid.', true);
            return;
        }
        if (method === 'PATCH' && state.events.find(e => e.id === id)?.date === date) {
            byId('vnCalEditPanel').hidden = true;
            modalStatus('Tanggal tidak berubah.');
            return;
        }
        ++state.readVersion; // Hindari respons GET lama menimpa perubahan.
        state.loading = false;
        setMutation(true);
        modalStatus(method === 'DELETE' ? 'Menghapus jadwal…' : 'Menyimpan tanggal…');
        try {
            const response = await api(entryEndpoint(id), {
                method,
                ...(method === 'PATCH' ? {
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ date }),
                } : {}),
            });
            if (response.status !== 'success') throw new Error('Perubahan belum dikonfirmasi oleh server.');
            if (method === 'DELETE') {
                state.events = state.events.filter(e => e.id !== id);
                renderCalendar();
                showFeedback('Jadwal berhasil dihapus.');
            } else {
                state.events = state.events.map(e => e.id === id ? { ...e, date } : e);
                selectDate(parseKey(date));
                showFeedback('Jadwal berhasil dipindahkan.');
            }
            modal.close();
        } catch (error) {
            modalStatus(error.message || 'Perubahan gagal disimpan.', true);
        } finally {
            setMutation(false);
        }
    }

    root.addEventListener('error', event => {
        if (event.target instanceof HTMLImageElement) {
            if (event.target.closest('.vn-cal-thumb')) event.target.remove();
            else if (event.target.classList.contains('vn-cal-recipe-image')) event.target.hidden = true;
        }
    }, true);
    root.addEventListener('click', event => {
        const target = event.target.closest('button');
        if (target?.dataset.eventId) {
            const item = state.events.find(e => e.id === target.dataset.eventId);
            if (item && !state.mutation) {
                if (grid.contains(target)) selectDate(parseKey(item.date));
                openMeal(item.id);
            }
            return;
        }
        if (target?.dataset.view) {
            state.view = target.dataset.view === 'week' ? 'week' : 'month';
            state.cursor = state.selected;
            renderCalendar();
            return;
        }
        if (target?.dataset.mealFilter) {
            state.filter = target.dataset.mealFilter;
            renderCalendar();
            return;
        }
        const date = target?.dataset.date ?? event.target.closest('[data-cell-date]')?.dataset.cellDate;
        if (date && parseKey(date)) selectDate(parseKey(date), Boolean(target?.dataset.date));
    });
    byId('vnCalPrev').addEventListener('click', () => navigate(-1));
    byId('vnCalNext').addEventListener('click', () => navigate(1));
    byId('vnCalToday').addEventListener('click', () => selectDate(today()));
    byId('vnCalRetry').addEventListener('click', loadEvents);
    byId('vnCalSearch').addEventListener('input', event => {
        state.query = event.target.value.trim().toLocaleLowerCase(locale);
        renderCalendar();
    });
    grid.addEventListener('keydown', event => {
        const button = event.target.closest('.vn-cal-day-number');
        const delta = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 }[event.key];
        if (button && delta) {
            event.preventDefault();
            selectDate(addDays(parseKey(button.dataset.date), delta), true);
        }
    });
    byId('closeModal').addEventListener('click', () => { if (!state.mutation) modal.close(); });
    modal.addEventListener('cancel', event => { if (state.mutation) event.preventDefault(); });
    modal.addEventListener('click', event => {
        if (event.target === modal && !state.mutation) {
            const r = modal.getBoundingClientRect();
            if (event.clientX < r.left || event.clientX > r.right || event.clientY < r.top || event.clientY > r.bottom) modal.close();
        }
    });
    modal.addEventListener('close', () => {
        const id = state.active;
        state.active = null;
        const target = Array.from(root.querySelectorAll('[data-event-id]')).find(el => el.dataset.eventId === id && el.offsetParent !== null);
        (target ?? grid.querySelector('[data-date="' + dateKey(state.selected) + '"]'))?.focus();
    });
    byId('vnCalMoveShow').addEventListener('click', () => {
        byId('vnCalDeleteConfirm').hidden = true;
        byId('vnCalEditPanel').hidden = false;
        modalStatus();
        byId('vnCalMoveDate').focus();
    });
    byId('vnCalMoveCancel').addEventListener('click', () => { byId('vnCalEditPanel').hidden = true; modalStatus(); });
    byId('vnCalMoveForm').addEventListener('submit', event => {
        event.preventDefault();
        mutate('PATCH', byId('vnCalMoveDate').value);
    });
    byId('vnCalDeleteShow').addEventListener('click', () => {
        byId('vnCalEditPanel').hidden = true;
        byId('vnCalDeleteConfirm').hidden = false;
        modalStatus();
        byId('vnCalDeleteYes').focus();
    });
    byId('vnCalDeleteCancel').addEventListener('click', () => { byId('vnCalDeleteConfirm').hidden = true; modalStatus(); });
    byId('vnCalDeleteYes').addEventListener('click', () => mutate('DELETE'));

    renderCalendar();
    loadEvents();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initCalendar, { once: true });
} else {
    initCalendar();
}