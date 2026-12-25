/* VELNUTRI — progressive enhancement; no API calls or changes to submitted data. */
(() => {
    'use strict';

    if (window.__velnutriInputsInstalled) return;
    window.__velnutriInputsInstalled = true;

    const selector = 'input, select, textarea';
    const ignored = '[data-vn-skip], .leaflet-container, .gm-style, .fc, .cm-editor, .monaco-editor';
    const processed = new WeakMap();
    const fileFields = new Set();
    let counterId = 0;

    function kind(el) {
        if (el.tagName === 'SELECT') return 'select';
        if (el.tagName === 'TEXTAREA') return 'textarea';
        switch (el.type) {
            case 'hidden': case 'submit': case 'reset': case 'button': case 'image': return null;
            case 'checkbox': case 'radio': return 'choice';
            case 'range': return 'range';
            case 'file': return 'file';
            case 'color': return 'color';
            default: return 'field';
        }
    }

    function eligible(el) {
        if (!el.closest('main') || el.closest(ignored)) return false;
        if (el.hidden || el.matches('.sr-only, .hidden, .invisible, .opacity-0, [aria-hidden="true"]')) return false;
        const css = getComputedStyle(el);
        if (css.display === 'none' || Number(css.opacity) === 0) return false;
        if (css.position === 'absolute' && (css.clip !== 'auto' || css.clipPath !== 'none')) return false;
        if (el.matches('input[type="checkbox"], input[type="radio"]') && css.appearance === 'none') return false;
        return Boolean(kind(el));
    }

    function afterField(el, node) {
        // Avoid adding buttons or extra content inside a wrapping label.
        (el.closest('label') || el).after(node);
    }

    function addPassword(el, state) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'vn-password-toggle';
        button.textContent = 'Lihat';
        button.setAttribute('aria-label', 'Tampilkan password');
        button.setAttribute('aria-pressed', 'false');
        if (el.id) button.setAttribute('aria-controls', el.id);
        button.disabled = el.disabled;
        if (el.closest('label')) {
            button.classList.add('vn-standalone');
            afterField(el, button);
        } else {
            const shell = document.createElement('div');
            shell.className = 'vn-password-shell';
            el.before(shell);
            shell.append(el, button);
        }
        button.addEventListener('click', () => {
            if (el.disabled) return;
            const reveal = el.type === 'password';
            el.type = reveal ? 'text' : 'password';
            button.textContent = reveal ? 'Sembunyi' : 'Lihat';
            button.setAttribute('aria-pressed', String(reveal));
            button.setAttribute('aria-label', reveal ? 'Sembunyikan password' : 'Tampilkan password');
        });
        state.toggle = button;
    }

    function addCounter(el, state) {
        if (el.maxLength <= 0) return;
        let id;
        do { id = 'vn-counter-' + (++counterId); } while (document.getElementById(id));
        const counter = document.createElement('span');
        counter.className = 'vn-counter';
        counter.id = id;
        const label = el.closest('label');
        if (label) label.append(counter);
        else afterField(el, counter);
        const described = (el.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean);
        described.push(id);
        el.setAttribute('aria-describedby', described.join(' '));
        state.counter = counter;
    }

    function addPreview(el, state) {
        const preview = document.createElement('div');
        preview.className = 'vn-file-preview';
        preview.hidden = true;
        preview.setAttribute('role', 'status');
        const image = document.createElement('img');
        image.alt = 'Pratinjau file yang dipilih';
        image.hidden = true;
        const detail = document.createElement('div');
        preview.append(image, detail);
        const label = el.closest('label');
        if (label) label.append(preview);
        else afterField(el, preview);
        Object.assign(state, { preview, image, detail, objectUrl: null });
        fileFields.add(el);
    }

    function releasePreview(state) {
        if (state.objectUrl) URL.revokeObjectURL(state.objectUrl);
        state.objectUrl = null;
        state.image.removeAttribute('src');
        state.image.hidden = true;
    }

    function updateFile(el, state) {
        if (!state.preview) return;
        releasePreview(state);
        const files = Array.from(el.files || []);
        state.preview.hidden = !files.length;
        state.detail.replaceChildren();
        if (!files.length) return;

        const title = document.createElement('strong');
        title.textContent = files.length === 1 ? files[0].name : files.length + ' file dipilih';
        const subtitle = document.createElement('span');
        const total = files.reduce((sum, file) => sum + file.size, 0);
        subtitle.textContent = (total / 1024).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' KB · file dipilih';
        state.detail.append(title, subtitle);
        // Do not render HTML or SVG uploaded by users.
        if (files.length === 1 && /^(image\/(png|jpe?g|webp|gif|avif|bmp))$/i.test(files[0].type)) {
            state.objectUrl = URL.createObjectURL(files[0]);
            state.image.src = state.objectUrl;
            state.image.hidden = false;
        }
    }

    function updateRange(el) {
        const min = el.min === '' ? 0 : Number(el.min);
        const max = el.max === '' ? 100 : Number(el.max);
        const value = el.valueAsNumber;
        const pct = max > min && Number.isFinite(value)
            ? Math.max(0, Math.min(100, (value - min) * 100 / (max - min))) : 0;
        el.style.setProperty('--vn-range-fill', pct + '%');
    }

    function update(el, state) {
        if (state.kind === 'range') updateRange(el);
        else if (state.kind !== 'choice') el.dataset.vnFilled = String(el.value !== '');
        if (state.touched && el.willValidate && el.validity) {
            el.dataset.vnInvalid = String(!el.validity.valid);
        } else {
            delete el.dataset.vnInvalid;
        }
        if (state.counter) {
            state.counter.textContent = el.value.length + ' / ' + el.maxLength + ' karakter';
            state.counter.dataset.vnLimit = String(el.value.length >= el.maxLength);
        }
        if (state.toggle) state.toggle.disabled = el.disabled;
    }

    function enhance(el) {
        const existing = processed.get(el);
        if (existing) { update(el, existing); return; }
        if (!eligible(el)) return;
        const state = { kind: kind(el), touched: false };
        processed.set(el, state); // register before adding any helper DOM
        el.dataset.vnControl = state.kind;

        if (state.kind === 'choice') {
            const card = el.closest('label.sport-option, label.equipment-option, label[data-vn-choice-card], label.border.cursor-pointer');
            if (card) card.setAttribute('data-vn-choice-card', '');
        }
        if (el.type === 'password') addPassword(el, state);
        if (state.kind === 'textarea') addCounter(el, state);
        if (state.kind === 'file') {
            addPreview(el, state);
            updateFile(el, state);
        }
        update(el, state);
    }

    function scan(root) {
        if (!(root instanceof Element) && root !== document) return;
        if (root instanceof Element && root.matches(selector)) enhance(root);
        root.querySelectorAll(selector).forEach(enhance);
    }

    function onFieldEvent(event) {
        const el = event.target;
        if (!(el instanceof Element) || !el.matches(selector)) return;
        if (!processed.has(el)) enhance(el);
        const state = processed.get(el);
        if (!state) return;

        if (event.type === 'focusout' || event.type === 'invalid') state.touched = true;
        if (event.type === 'change' && state.kind === 'file') updateFile(el, state);
        update(el, state);
    }

    function init() {
        const main = document.querySelector('main');
        if (!main) return;
        scan(main);

        for (const type of ['input', 'change', 'focusout', 'invalid']) {
            main.addEventListener(type, onFieldEvent, true);
        }
        main.addEventListener('reset', event => {
            // Native reset happens after the event; wait until values are restored.
            setTimeout(() => {
                if (event.defaultPrevented) return;
                Array.from(event.target.elements || []).forEach(el => {
                    const state = processed.get(el);
                    if (!state) return;
                    state.touched = false;
                    if (state.toggle && el.type === 'text') {
                        el.type = 'password';
                        state.toggle.textContent = 'Lihat';
                        state.toggle.setAttribute('aria-pressed', 'false');
                        state.toggle.setAttribute('aria-label', 'Tampilkan password');
                    }
                    if (state.kind === 'file') updateFile(el, state);
                    update(el, state);
                });
            }, 0);
        });

        // Existing pages may add controls dynamically or reveal them in a wizard.
        const observer = new MutationObserver(records => {
            for (const record of records) {
                if (record.type === 'childList') {
                    record.addedNodes.forEach(node => scan(node));
                } else if (record.target.matches(selector)) {
                    enhance(record.target);
                } else if (record.attributeName === 'hidden' || record.attributeName === 'class') {
                    scan(record.target);
                }
            }
            for (const el of fileFields) {
                if (!el.isConnected) {
                    releasePreview(processed.get(el));
                    fileFields.delete(el);
                }
            }
        });

        observer.observe(main, {
            subtree: true,
            childList: true,
            attributes: true,
            attributeFilter: ['hidden', 'class', 'disabled', 'readonly', 'min', 'max', 'value']
        });
        window.addEventListener('pageshow', () => scan(main));
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init, { once: true });
    } else {
        init();
    }
})();
