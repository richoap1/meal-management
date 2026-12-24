// Nilai gizi yang belum tersedia tidak boleh ditampilkan sebagai 0 kcal.
const numericValue = (value) => {
    if (
        value == null ||
        !['number', 'string'].includes(typeof value) ||
        (typeof value === 'string' && value.trim() === '')
    ) {
        return null;
    }

    const number = Number(value);
    return Number.isFinite(number) ? number : null;
};

const nutritionText = (value, unit) => {
    const number = numericValue(value);

    if (number === null || number < 0 || (unit === 'kcal' && number === 0)) {
        return 'Belum dihitung';
    }

    return number.toLocaleString('id-ID', {
        maximumFractionDigits: 1,
    }) + ' ' + unit;
};

const hasCalories = (value) => {
    const number = numericValue(value);
    return number !== null && number > 0;
};

const formatNutrition = (data) => [
    nutritionText(data?.calories, 'kcal'),
    'Karbohidrat: ' + nutritionText(data?.carbs, 'g'),
    'Protein: ' + nutritionText(data?.protein, 'g'),
    'Lemak: ' + nutritionText(data?.fat, 'g'),
].join(' · ');

const packageCount = (value) => {
    const number = numericValue(value);
    return Number.isSafeInteger(number) && number > 0 ? number : 1;
};

const rupiah = (value) => {
    const number = numericValue(value);
    if (number === null) return 'Belum tersedia';

    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(number);
};

const GREEN = '#173d35';
const MUTED = '#54675d';

function wrapText(ctx, text, maxWidth) {
    const words = String(text ?? '').split(/\s+/);
    const lines = [];
    let line = '';

    for (const word of words) {
        const testLine = line ? line + ' ' + word : word;

        if (ctx.measureText(testLine).width > maxWidth && line) {
            lines.push(line);
            line = word;
        } else {
            line = testLine;
        }

        while (ctx.measureText(line).width > maxWidth && line.length > 1) {
            let cut = line.length - 1;

            while (
                cut > 1 &&
                ctx.measureText(line.slice(0, cut)).width > maxWidth
            ) {
                cut--;
            }

            lines.push(line.slice(0, cut));
            line = line.slice(cut);
        }
    }

    if (line) lines.push(line);

    return lines;
}

function loadImage(src) {
    return new Promise((resolve) => {
        if (!src) return resolve(null);

        let url;

        try {
            url = new URL(src, window.location.href);
        } catch {
            return resolve(null);
        }

        if (url.origin !== window.location.origin) {
            return resolve(null);
        }

        const img = new Image();

        const timer = setTimeout(() => {
            resolve(null);
        }, 3500);

        img.onload = () => {
            clearTimeout(timer);
            resolve(img);
        };

        img.onerror = () => {
            clearTimeout(timer);
            resolve(null);
        };

        img.src = url.href;
    });
}

function drawImageCover(ctx, img, x, y, width, height) {
    if (!img || !img.naturalWidth || !img.naturalHeight) {
        ctx.fillStyle = '#e3ece0';
        ctx.fillRect(x, y, width, height);

        ctx.font = '32px "Segoe UI Emoji", sans-serif';
        ctx.fillStyle = GREEN;
        ctx.fillText('🍽️', x + 30, y + 30);

        return;
    }

    const scale = Math.max(
        width / img.naturalWidth,
        height / img.naturalHeight
    );

    const sourceWidth = width / scale;
    const sourceHeight = height / scale;

    ctx.drawImage(
        img,
        (img.naturalWidth - sourceWidth) / 2,
        (img.naturalHeight - sourceHeight) / 2,
        sourceWidth,
        sourceHeight,
        x,
        y,
        width,
        height
    );
}

export async function downloadPlanImage(plan) {
    if (!plan || !plan.meal_plan) {
        throw new Error('Generate meal plan terlebih dahulu.');
    }

    const mealDates = Object.keys(plan.meal_plan);
    const fallbackDate = mealDates[0] || plan.start_date || 'Daftar belanja';

    const dailyLists = plan.daily_shopping_lists || {
        [fallbackDate]: {
            items: plan.shopping_list || {},
            budget: plan.daily_budget,
            total_cost: plan.total_cost,
            remaining_budget: plan.remaining_budget,
        },
    };

    const days = Object.entries(dailyLists);

    if (!days.length) {
        throw new Error('Belum ada daftar belanja.');
    }

    const recipes = Object.values(plan.meal_plan).flatMap(
        (day) => Object.values(day || {}).filter(
            (meal) => meal && typeof meal === 'object'
        )
    );

    const imageUrls = [
        ...new Set(
            recipes.map((meal) => meal.image_url).filter(Boolean)
        ),
    ];

    const images = new Map(
        await Promise.all(
            imageUrls.map(async (url) => [
                url,
                await loadImage(url),
            ])
        )
    );

    const canvas = document.createElement('canvas');

    canvas.width = 1080;

    const ctx = canvas.getContext('2d');

    if (!ctx) {
        throw new Error('Browser tidak mendukung HTML Canvas.');
    }

    function render(draw = true) {
        let y = 50;

        const left = 50;
        const right = 1030;
        const contentWidth = 980;

        ctx.textBaseline = 'top';

        const rectangle = (x, top, w, h, color) => {
            if (!draw) return;

            ctx.fillStyle = color;
            ctx.fillRect(x, top, w, h);
        };

        const text = (
            value,
            x,
            top,
            font,
            color = GREEN,
            align = 'left'
        ) => {
            ctx.font = font;

            if (!draw) return;

            ctx.fillStyle = color;
            ctx.textAlign = align;

            ctx.fillText(String(value ?? ''), x, top);

            ctx.textAlign = 'left';
        };

        const paragraph = (
            value,
            x,
            top,
            maxWidth,
            font,
            color,
            lineHeight
        ) => {
            ctx.font = font;

            const lines = wrapText(ctx, value, maxWidth);

            lines.forEach((line, index) => {
                text(
                    line,
                    x,
                    top + index * lineHeight,
                    font,
                    color
                );
            });

            return lines.length * lineHeight;
        };

        // Header branding

        text('VELNUTRI', left, y, 'bold 44px Arial');
        y += 60;

        text(
            'Meal Plan & Daftar Belanja',
            left,
            y,
            'bold 34px Arial'
        );

        y += 50;

        y += paragraph(
            plan.store_name || 'Supermarket pilihan Anda',
            left,
            y,
            contentWidth,
            '25px Arial',
            MUTED,
            34
        );

        y += paragraph(
            `${plan.start_date || ''} — ${plan.end_date || ''}`,
            left,
            y,
            contentWidth,
            '22px Arial',
            MUTED,
            30
        );

        y += 24;

        // Ringkasan anggaran

        rectangle(left, y, contentWidth, 150, GREEN);

        const summary = [
            ['Anggaran', plan.total_budget],
            ['Total belanja', plan.total_cost],
            ['Sisa anggaran', plan.remaining_budget],
        ];

        summary.forEach(([label, value], index) => {
            const x = left + 20 + index * 326;

            text(
                label,
                x,
                y + 26,
                '22px Arial',
                '#d8e6d9'
            );

            text(
                rupiah(value),
                x,
                y + 70,
                'bold 30px Arial',
                '#ffffff'
            );
        });

        y += 185;

        // Daftar belanja harian

        for (const [date, shopping] of days) {
            rectangle(
                left,
                y,
                contentWidth,
                60,
                '#dce8db'
            );

            text(
                date,
                left + 15,
                y + 15,
                'bold 26px Arial'
            );

            text(
                rupiah(shopping.total_cost),
                right - 15,
                y + 15,
                'bold 26px Arial',
                GREEN,
                'right'
            );

            y += 80;

            text(
                'PRODUK / KEMASAN',
                left + 10,
                y,
                'bold 20px Arial',
                MUTED
            );

            text(
                'HARGA',
                right - 10,
                y,
                'bold 20px Arial',
                MUTED,
                'right'
            );

            y += 40;

            const groups = Object.entries(shopping.items || {});

            let itemCount = 0;

            for (const [category, items] of groups) {
                for (const item of items || []) {
                    itemCount++;

                    const rowTop = y;
                    const count = packageCount(item.purchased_packages);
                    const unitPrice = numericValue(item.price);
                    const linePrice = unitPrice === null ? null : unitPrice * count;

                    text(
                        item.icon || '🛒',
                        left + 8,
                        y + 5,
                        '32px "Segoe UI Emoji", sans-serif'
                    );

                    y += paragraph(
                        item.name,
                        left + 60,
                        y,
                        660,
                        'bold 26px Arial',
                        GREEN,
                        32
                    );

                    y += paragraph(
                        [
                            item.brand,
                            count + ' × ' + (item.package || 'kemasan'),
                            category,
                            unitPrice === null ? '' : rupiah(unitPrice) + ' / kemasan',
                        ].filter(Boolean).join(' · '),
                        left + 60,
                        y,
                        660,
                        '20px Arial',
                        MUTED,
                        26
                    );

                    text(
                        rupiah(linePrice),
                        right - 10,
                        rowTop + 5,
                        'bold 25px Arial',
                        GREEN,
                        'right'
                    );

                    y = Math.max(y, rowTop + 60) + 10;

                    rectangle(
                        left,
                        y,
                        contentWidth,
                        1,
                        '#dce3da'
                    );

                    y += 14;
                }
            }

            if (itemCount === 0) {
                y += paragraph(
                    'Belum ada bahan sesuai anggaran.',
                    left,
                    y,
                    contentWidth,
                    '22px Arial',
                    MUTED,
                    28
                );
            }

            // Subtotal harian

            text(
                'Subtotal belanja',
                left + 10,
                y,
                'bold 25px Arial'
            );

            text(
                rupiah(shopping.total_cost),
                right - 10,
                y,
                'bold 25px Arial',
                GREEN,
                'right'
            );

            y += 38;

            text(
                'Sisa anggaran harian',
                left + 10,
                y,
                '22px Arial',
                MUTED
            );

            text(
                rupiah(shopping.remaining_budget),
                right - 10,
                y,
                '22px Arial',
                MUTED,
                'right'
            );

            y += 55;

            // Menu dan foto masakan

            text('Menu masakan', left + 12, y, 'bold 27px Arial', GREEN);
            y += 44;

            // Angka harian berasal dari hasil pencocokan backend, bukan target.
            const dayNutrition = plan.daily_nutrition?.[date];

            const dailyNutritionLabel =
                dayNutrition?.matched !== false && hasCalories(dayNutrition?.calories)
                    ? 'Estimasi gizi hari ini: ' + formatNutrition(dayNutrition)
                    : 'Gizi harian belum dihitung. Menu hanya sebagai inspirasi jika data atau takaran belum lengkap.';

            y += paragraph(
                dailyNutritionLabel,
                left + 12,
                y,
                contentWidth - 24,
                '22px Arial',
                MUTED,
                29
            ) + 25;

            const meals = plan.meal_plan[date] || {};

            const labels = {
                Breakfast: 'Sarapan',
                Lunch: 'Makan siang',
                Dinner: 'Makan malam',
            };

            for (const [type, detail] of Object.entries(meals)) {
                const label = labels[type] || type;

                if (!detail || typeof detail !== 'object') {
                    y += paragraph(
                        `${label}: ${typeof detail === 'string' && detail.trim() ? detail : 'Menu belum tersedia.'}`,
                        left + 10,
                        y,
                        contentWidth - 20,
                        '22px Arial',
                        MUTED,
                        30
                    );

                    y += 20;
                    continue;
                }

                const top = y;

                if (draw) {
                    drawImageCover(
                        ctx,
                        images.get(detail.image_url),
                        left + 10,
                        top,
                        150,
                        110
                    );
                }

                text(
                    label,
                    left + 180,
                    y,
                    '22px Arial',
                    MUTED
                );

                y += 30;

                y += paragraph(
                    detail.recipe?.title ||
                        detail.menu?.join(' · ') ||
                        'Menu VELNUTRI',
                    left + 180,
                    y,
                    780,
                    'bold 26px Arial',
                    GREEN,
                    34
                );

                const ref = detail.reference_nutrition;
                const inspirationOnly = detail.nutrition_status === 'inspiration_only';

                // Gunakan estimasi porsi jika tersedia. Referensi komposisi
                // bahan tidak boleh dijumlah sebagai kalori makan harian.
                let nutritionLabel = 'Informasi gizi belum dihitung.';

                if (!inspirationOnly && hasCalories(detail.calories)) {
                    nutritionLabel = 'Estimasi gizi resep (1 porsi): ' + formatNutrition(detail);
                } else if (hasCalories(ref?.calories)) {
                    nutritionLabel =
                        'Referensi 100 g tiap bahan utama (bukan porsi makan): ' +
                        formatNutrition(ref);
                }

                y += paragraph(
                    nutritionLabel,
                    left + 180,
                    y,
                    780,
                    '20px Arial',
                    MUTED,
                    27
                );

                y = Math.max(y, top + 110) + 25;
            }

            y += 25;
        }

        // Grand total

        rectangle(
            left,
            y,
            contentWidth,
            105,
            GREEN
        );

        text(
            'TOTAL BELANJA',
            left + 20,
            y + 35,
            'bold 30px Arial',
            '#ffffff'
        );

        text(
            rupiah(plan.total_cost),
            right - 20,
            y + 30,
            'bold 38px Arial',
            '#ffffff',
            'right'
        );

        y += 135;

        y += paragraph(
            'Harga merupakan estimasi per kemasan; jumlah per produk mengikuti jumlah kemasan yang dibeli. Gizi adalah estimasi berdasarkan data bahan. Referensi 100 g tiap bahan bukan porsi makan. Gambar masakan merupakan ilustrasi.',
            left,
            y,
            contentWidth,
            '21px Arial',
            MUTED,
            29
        );

        y += 25;

        text(
            'VELNUTRI — Nutrition meets performance.',
            left,
            y,
            'bold 22px Arial'
        );

        return y + 65;
    }

    // Hitung tinggi gambar sesuai jumlah produk dan hari.

    const height = Math.ceil(render(false));

    if (height > 16000) {
        throw new Error(
            'Plan terlalu panjang untuk satu gambar. Pilih rentang tanggal yang lebih pendek.'
        );
    }

    canvas.height = height;

    ctx.fillStyle = '#f6f8f2';
    ctx.fillRect(0, 0, canvas.width, canvas.height);

    render(true);

    const blob = await new Promise((resolve) => {
        canvas.toBlob(resolve, 'image/png');
    });

    if (!blob) {
        throw new Error('Gagal menghasilkan gambar PNG.');
    }

    const url = URL.createObjectURL(blob);

    const link = document.createElement('a');

    link.href = url;

    link.download =
        `VELNUTRI-Meal-Plan-${plan.start_date || 'belanja'}.png`;

    document.body.appendChild(link);

    link.click();

    link.remove();

    setTimeout(() => {
        URL.revokeObjectURL(url);
    }, 2000);
}
