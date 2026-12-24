<?php $__env->startSection('content'); ?>
<div class="mx-auto max-w-5xl space-y-6">
    <div>
        <h1 class="text-3xl font-bold text-[#173d35]">Membership VELNUTRI</h1>
        <p class="mt-2 text-sm text-gray-600">Rencanakan menu untuk beberapa hari dalam satu meal plan.</p>
    </div>
    <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
        <strong>Mode pengujian Midtrans Sandbox</strong>
        <p>Transaksi ini hanya simulasi. Tidak menggunakan uang asli dan tidak mencairkan dana ke rekening bank.</p>
    </div>
    <?php if(session('success')): ?>
        <div role="status" class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800"><?php echo e(session('success')); ?></div>
    <?php endif; ?>
    <?php if(session('error')): ?>
        <div role="alert" class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700"><?php echo e(session('error')); ?></div>
    <?php endif; ?>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="rounded-2xl bg-[#173d35] p-7 text-white">
            <p class="text-sm font-semibold text-[#bfdbb9]">VELNUTRI MEMBER</p>
            <h2 class="mt-4 text-3xl font-bold">7 hari, satu rencana.</h2>
            <p class="mt-3 text-sm leading-6 text-[#dce7d9]">Susun meal plan, resep, dan daftar belanja dalam satu perjalanan nutrisi.</p>
            <p class="mt-8 text-4xl font-bold">Rp <?php echo e(number_format($price, 0, ',', '.')); ?></p>
            <p class="mt-1 text-sm text-[#dce7d9]">Nominal simulasi membership</p>
            <ul class="mt-8 space-y-3 text-sm text-[#e5eee3]">
                <li>✓ Perencanaan menu beberapa hari</li>
                <li>✓ Daftar belanja terintegrasi</li>
                <li>✓ Katalog resep dan informasi gizi</li>
            </ul>
        </section>

        <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm sm:p-8">
            <?php if($isSubscribed): ?>
                <div class="rounded-2xl bg-[#eff6eb] p-6 text-center">
                    <p class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-[#245b49] text-2xl text-white">✓</p>
                    <h2 class="mt-4 text-2xl font-bold text-[#173d35]">Membership aktif</h2>
                    <p class="mt-2 text-sm text-gray-600">Akses member Anda sudah tersedia.</p>
                </div>
                <a href="<?php echo e(route('planner.index')); ?>" class="mt-5 block rounded-xl bg-[#173d35] px-5 py-3 text-center text-sm font-semibold text-white">Buka Meal Planner</a>
            <?php elseif(! $sandboxEnabled): ?>
                <div class="rounded-xl bg-gray-50 p-5 text-sm text-gray-600">Midtrans Sandbox belum diaktifkan untuk lingkungan pengujian ini.</div>
            <?php elseif($payment && $payment->status === 'pending'): ?>
                <div id="payment-monitor"
                    data-status-url="<?php echo e(route('membership.payment.status', $payment)); ?>"
                    data-csrf="<?php echo e(csrf_token()); ?>"
                    data-has-qr="<?php echo e($payment->gateway_qr_url ? '1' : '0'); ?>">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-xl font-bold text-[#173d35]">Pembayaran QRIS</h2>
                        <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">Menunggu pembayaran</span>
                    </div>
                    <p class="mt-4 text-3xl font-bold text-[#173d35]">Rp <?php echo e(number_format($payment->amount, 0, ',', '.')); ?></p>
                    <p class="mt-1 break-all text-xs text-gray-500">Invoice <?php echo e($payment->invoice_number); ?></p>

                    <?php if($payment->gateway_qr_url): ?>
                        <img src="<?php echo e($payment->gateway_qr_url); ?>" alt="QRIS Midtrans Sandbox"
                            class="mx-auto my-5 h-56 w-56 rounded-xl border border-gray-100 bg-white object-contain p-2">
                        <label for="sandbox-qr-url" class="text-sm font-semibold text-gray-700">URL gambar QRIS</label>
                        <div class="mt-2 flex gap-2">
                            <input id="sandbox-qr-url" readonly value="<?php echo e($payment->gateway_qr_url); ?>"
                                class="min-w-0 flex-1 rounded-lg border border-gray-300 px-3 py-2 text-xs">
                            <button type="button" id="copy-qr-url" class="rounded-lg border border-gray-300 px-3 py-2 text-xs font-semibold">Salin</button>
                        </div>
                        <a href="https://simulator.sandbox.midtrans.com/v2/qris/index" target="_blank" rel="noopener noreferrer"
                            class="mt-4 block rounded-xl bg-[#173d35] px-5 py-3 text-center text-sm font-semibold text-white">
                            Buka Midtrans Simulator ↗
                        </a>
                        <p class="mt-3 text-xs leading-relaxed text-gray-500">Salin URL QRIS ke simulator, lalu selesaikan simulasi pembayaran. Jangan gunakan rekening atau e-wallet asli.</p>
                    <?php else: ?>
                        <p class="mt-5 rounded-lg bg-gray-50 p-4 text-sm text-gray-600">QR belum tersedia. Lanjutkan invoice ini untuk memeriksa atau membuat ulang permintaan dengan nomor invoice yang sama.</p>
                        <form method="POST" action="<?php echo e(route('membership.upgrade')); ?>" class="mt-4">
                            <?php echo csrf_field(); ?>
                            <button type="submit" class="w-full rounded-xl bg-[#173d35] px-5 py-3 text-sm font-semibold text-white">Lanjutkan invoice</button>
                        </form>
                    <?php endif; ?>

                    <button type="button" id="check-payment" class="mt-4 w-full rounded-xl border border-[#a4ba9e] px-4 py-3 text-sm font-semibold text-[#245b49]">Cek status pembayaran</button>
                    <p id="payment-message" role="status" aria-live="polite" class="mt-3 text-center text-xs leading-relaxed text-gray-500">Pengecekan otomatis setiap 8 detik.</p>
                </div>
            <?php else: ?>
                <?php if($payment && $payment->status === 'rejected'): ?>
                    <p class="mb-5 rounded-xl bg-amber-50 p-4 text-sm text-amber-900">Invoice sebelumnya tidak berhasil. Anda dapat membuat invoice simulasi baru.</p>
                <?php endif; ?>
                <h2 class="text-xl font-bold text-[#173d35]">Mulai membership</h2>
                <p class="mt-3 text-sm text-gray-600">Buat QRIS dinamis untuk pembayaran simulasi melalui Midtrans Sandbox.</p>
                <form method="POST" action="<?php echo e(route('membership.upgrade')); ?>" class="mt-6" id="create-sandbox-payment">
                    <?php echo csrf_field(); ?>
                    <button type="submit" class="w-full rounded-xl bg-[#173d35] px-5 py-3 text-sm font-semibold text-white hover:bg-[#245b49]">
                        Buat QRIS · Rp <?php echo e(number_format($price, 0, ',', '.')); ?>

                    </button>
                </form>
            <?php endif; ?>
        </section>
    </div>

    <?php if($payment): ?>
        <section class="rounded-2xl border border-gray-200 bg-white p-6">
            <h2 class="font-semibold text-[#173d35]">Invoice terakhir · Sandbox</h2>
            <p class="mt-2 break-all text-sm text-gray-500"><?php echo e($payment->invoice_number); ?></p>
            <p class="mt-2 text-sm text-gray-600">Rp <?php echo e(number_format($payment->amount, 0, ',', '.')); ?> · <?php echo e(ucfirst($payment->status)); ?></p>
        </section>
    <?php endif; ?>
</div>

<script>
(function () {
    const root = document.getElementById('payment-monitor');
    if (!root) return;

    const button = document.getElementById('check-payment');
    const message = document.getElementById('payment-message');
    const copyButton = document.getElementById('copy-qr-url');
    const qrInput = document.getElementById('sandbox-qr-url');
    let timer;
    let checking = false;
    let finished = false;

    if (copyButton && qrInput) {
        copyButton.addEventListener('click', async () => {
            qrInput.select();
            try {
                await navigator.clipboard.writeText(qrInput.value);
                copyButton.textContent = 'Tersalin';
            } catch (error) {
                copyButton.textContent = 'Tekan Ctrl+C';
            }
        });
    }

    function schedule() {
        clearTimeout(timer);
        if (!finished) timer = setTimeout(check, 8000);
    }

    async function check() {
        if (checking || finished) return;
        clearTimeout(timer);
        checking = true;
        button.disabled = true;
        message.textContent = 'Memeriksa status ke Midtrans…';

        try {
            const response = await fetch(root.dataset.statusUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': root.dataset.csrf
                },
                body: '{}',
                cache: 'no-store'
            });

            if (!response.ok) {
                if (response.status === 401 || response.status === 419 || response.status === 403) {
                    finished = true;
                    message.textContent = 'Sesi login berakhir. Muat ulang halaman.';
                    return;
                }
                throw new Error('Status tidak tersedia');
            }
            const data = await response.json();

            if (data.status === 'approved' || data.status === 'rejected'
                || data.is_subscribed || (data.has_qr && root.dataset.hasQr === '0')) {
                finished = true;
                window.location.reload();
                return;
            }
            message.textContent = data.has_qr
                ? 'Belum ada pembayaran terverifikasi. Pengecekan berlanjut otomatis.'
                : 'QR belum tersedia. Klik Lanjutkan invoice bila diperlukan.';
        } catch (error) {
            message.textContent = 'Status belum bisa diperiksa. Akan dicoba kembali.';
        } finally {
            checking = false;
            button.disabled = finished;
            schedule();
        }
    }

    button.addEventListener('click', check);
    schedule();
})();
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\meal-management\resources\views/membership/index.blade.php ENDPATH**/ ?>