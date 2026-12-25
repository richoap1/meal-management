function dayKey(value) {
    const label = String(value ?? '').trim().replace(/\s+/g, ' ');

    if (/^\d{4}-\d{2}-\d{2}$/.test(label)) {
        return label;
    }

    const date = label.match(
        /^(?:[\p{L}]+,?\s+)?(\d{1,2})\s+([\p{L}]+)\s+(\d{4})$/u
    );

    const months = {
        jan: '01',
        feb: '02',
        mar: '03',
        apr: '04',
        may: '05',
        mei: '05',
        jun: '06',
        jul: '07',
        aug: '08',
        agu: '08',
        ags: '08',
        sep: '09',
        oct: '10',
        okt: '10',
        nov: '11',
        dec: '12',
        des: '12',
    };

    const month = date && months[
        date[2].toLowerCase().slice(0, 3)
    ];

    return month
        ? `${date[3]}-${month}-${date[1].padStart(2, '0')}`
        : label.toLowerCase();
}

function element(tag, className, text) {
    const node = document.createElement(tag);

    if (className) {
        node.className = className;
    }

    if (text !== undefined) {
        node.textContent = text;
    }

    return node;
}

export function alignPlanDays() {
    const shoppingList = document.getElementById('shoppingList');
    const mealPlan = document.getElementById('mealPlan');
    const layout = shoppingList?.closest('.plan-columns');

    if (
        !shoppingList ||
        !mealPlan ||
        !layout ||
        mealPlan.closest('.plan-columns') !== layout
    ) {
        return;
    }

    const shoppingSource = [...layout.children].find(
        node => node.contains(shoppingList)
    );

    const mealSource = [...layout.children].find(
        node => node.contains(mealPlan)
    );

    if (
        !shoppingSource ||
        !mealSource ||
        shoppingSource === mealSource
    ) {
        return;
    }

    const days = new Map();

    const put = (node, type, selector) => {
        const label =
            node.dataset.planDay ||
            node.querySelector(selector)?.textContent?.trim();

        if (!label) {
            return;
        }

        const key = dayKey(label);

        if (!days.has(key)) {
            days.set(key, { key, label });
        }

        const day = days.get(key);

        day[type] = node;

        if (type === 'meal') {
            day.label = label;
        }
    };

    for (const node of shoppingList.children) {
        if (node.classList.contains('shopping-day')) {
            put(node, 'shopping', '.shopping-day-heading b');
        }
    }

    for (const node of mealPlan.children) {
        if (node.classList.contains('meal-day')) {
            put(node, 'meal', ':scope > strong');
        }
    }

    let host = layout.querySelector(':scope > .vn-plan-days');

    if (days.size === 0) {
        if (
            host?.children.length &&
            !shoppingList.children.length &&
            !mealPlan.children.length
        ) {
            return;
        }

        host?.remove();

        layout.classList.remove('vn-aligned');
        shoppingSource.classList.remove('vn-plan-source');
        mealSource.classList.remove('vn-plan-source');

        shoppingSource.hidden = false;
        mealSource.hidden = false;

        return;
    }

    if (!host) {
        host = element('div', 'vn-plan-days');
        layout.prepend(host);
    }

    const orderedDays = [...days.values()];

    if (
        orderedDays.every(day =>
            /^\d{4}-\d{2}-\d{2}$/.test(day.key)
        )
    ) {
        orderedDays.sort(
            (a, b) => a.key.localeCompare(b.key)
        );
    }

    const emptyShoppingText =
        !shoppingList.querySelector('.shopping-day')
            ? shoppingList.textContent.trim()
            : '';

    const fragment = document.createDocumentFragment();

    for (const day of orderedDays) {

        // Container utama per tanggal
        const row = element('section', 'vn-plan-day');
        row.dataset.day = day.key;

        // Header tanggal
        const heading = element(
            'header',
            'vn-plan-day-header'
        );

        heading.append(
            element('h3', 'vn-plan-date', day.label)
        );

        const budget = day.shopping?.querySelector(
            '.shopping-day-heading small'
        );

        if (budget) {
            budget.classList.add('vn-plan-budget');
            heading.append(budget);
        }

        row.append(heading);

        // Dua kolom dengan ukuran sama
        const columns = element(
            'div',
            'vn-plan-day-grid'
        );

        // Kolom kiri - daftar belanja
        const left = element(
            'section',
            'vn-plan-side vn-plan-side-shopping'
        );

        left.append(
            element(
                'h4',
                'vn-plan-side-title',
                'Daftar belanja'
            )
        );

        // Kolom kanan - resep
        const right = element(
            'section',
            'vn-plan-side vn-plan-side-meals'
        );

        right.append(
            element(
                'h4',
                'vn-plan-side-title',
                'Resep yang dihasilkan'
            )
        );

        if (day.shopping) {
            const list = element(
                'ul',
                'shopping-list vn-plan-products'
            );

            list.append(day.shopping);
            left.append(list);

        } else {
            left.append(
                element(
                    'p',
                    'vn-plan-empty',
                    emptyShoppingText ||
                    'Belum ada daftar belanja untuk tanggal ini.'
                )
            );
        }

        if (day.meal) {
            const list = element(
                'div',
                'meal-plan vn-plan-recipes'
            );

            list.append(day.meal);
            right.append(list);

        } else {
            right.append(
                element(
                    'p',
                    'vn-plan-empty',
                    'Belum ada resep untuk tanggal ini.'
                )
            );
        }

        columns.append(left, right);
        row.append(columns);
        fragment.append(row);
    }

    host.replaceChildren(fragment);

    layout.classList.add('vn-aligned');

    shoppingSource.classList.add('vn-plan-source');
    mealSource.classList.add('vn-plan-source');

    shoppingSource.hidden = true;
    mealSource.hidden = true;
}