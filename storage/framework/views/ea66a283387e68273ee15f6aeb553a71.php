<?php $__env->startSection('content'); ?>
    <div class="overflow-hidden rounded-[2rem] bg-[#f4f6ef]">
        <section class="relative grid min-h-[570px] items-center gap-10 px-6 py-16 sm:px-12 lg:grid-cols-[1.05fr_.95fr] lg:px-16">
            <div class="relative z-10 max-w-2xl">
                <div class="mb-7 inline-flex items-center gap-2 rounded-full border border-[#dce6d8] bg-white/80 px-4 py-2 text-xs font-semibold tracking-[0.12em] text-[#426b55]">
                    <span class="h-2 w-2 rounded-full bg-[#9bb58d]"></span> PERSONAL NUTRITION, REIMAGINED
                </div>
                <h1 class="text-4xl font-semibold leading-[1.08] tracking-tight text-[#173d35] sm:text-5xl lg:text-6xl">
                    Eat with purpose.<br><span class="font-serif italic font-normal text-[#789477]">Live in balance.</span>
                </h1>
                <p class="mt-7 max-w-xl text-base leading-8 text-[#68776d] sm:text-lg">
                    Kenali kebutuhan nutrisi, susun meal plan sesuai aktivitas, kendalikan anggaran, dan temukan bahan makanan dalam satu pengalaman yang lebih terarah.
                </p>
                <div class="mt-9 flex flex-col gap-3 sm:flex-row">
                    <?php if(auth()->guard()->check()): ?>
                        <a href="<?php echo e(Auth::user()->role === 'admin'
                            ? route('admin.dashboard')
                            : route('planner.index')); ?>"
                            class="inline-flex items-center justify-center rounded-xl bg-[#173d35] px-7 py-4 text-sm font-semibold text-white shadow-lg shadow-[#173d35]/15 transition hover:-translate-y-0.5 hover:bg-[#245b49]">
                            Buka Dashboard
                            <span class="ml-3" aria-hidden="true">→</span>
                        </a>
                    <?php else: ?>
                        <a href="<?php echo e(route('register')); ?>"
                            class="inline-flex items-center justify-center rounded-xl bg-[#173d35] px-7 py-4 text-sm font-semibold text-white shadow-lg shadow-[#173d35]/15 transition hover:-translate-y-0.5 hover:bg-[#245b49]">
                            Mulai perjalanan Anda
                            <span class="ml-3" aria-hidden="true">→</span>
                        </a>
                    <?php endif; ?>
                    <a href="#features"
                        class="inline-flex items-center justify-center rounded-xl border border-[#d5dfd3] bg-white/80 px-7 py-4 text-sm font-semibold text-[#315744] transition hover:bg-white">
                        Jelajahi fitur
                    </a>
                </div>
                <p class="mt-8 text-xs font-medium tracking-wide text-[#87958a]">NOURISH BETTER, LIVE SMARTER.</p>
            </div>
            <div class="relative mx-auto w-full max-w-lg">
                <div class="absolute -right-8 -top-8 h-48 w-48 rounded-full bg-[#dce8d5]"></div>
                <div class="absolute -bottom-8 -left-8 h-40 w-40 rounded-full bg-[#e8ddc9]"></div>
                <div class="relative rounded-[2rem] border border-white/80 bg-white/80 p-5 shadow-2xl shadow-[#173d35]/10 backdrop-blur">
                    <div class="flex items-center justify-between border-b border-[#edf0e9] pb-4">
                        <div><p class="text-xs font-semibold tracking-[0.14em] text-[#8a988d]">YOUR DAILY BALANCE</p><p class="mt-1 text-lg font-semibold text-[#173d35]">Nutrition overview</p></div>
                        <img src="<?php echo e(asset('images/velnutri-mark.svg')); ?>" alt="VELNUTRI" class="h-11 w-11">
                    </div>
                    <div class="mt-5 rounded-2xl bg-[#f3f6ef] p-5">
                        <p class="text-sm text-[#718078]">Daily energy target</p>
                        <div class="mt-1 flex items-end gap-2"><span class="text-4xl font-semibold tracking-tight text-[#173d35]">2,150</span><span class="pb-1 text-sm text-[#829084]">kcal</span></div>
                        <div class="mt-4 h-2 overflow-hidden rounded-full bg-[#dfe7da]"><div class="h-full w-[72%] rounded-full bg-[#789477]"></div></div>
                        <div class="mt-2 flex justify-between text-xs text-[#829084]"><span>Daily progress</span><span>72%</span></div>
                    </div>
                    <div class="mt-4 grid grid-cols-3 gap-3">
                        <div class="rounded-xl border border-[#edf0e9] p-3"><span class="text-xs text-[#89958b]">Protein</span><p class="mt-1 text-lg font-semibold text-[#315744]">112g</p></div>
                        <div class="rounded-xl border border-[#edf0e9] p-3"><span class="text-xs text-[#89958b]">Carbs</span><p class="mt-1 text-lg font-semibold text-[#315744]">245g</p></div>
                        <div class="rounded-xl border border-[#edf0e9] p-3"><span class="text-xs text-[#89958b]">Fat</span><p class="mt-1 text-lg font-semibold text-[#315744]">68g</p></div>
                    </div>
                    <div class="mt-4 flex items-center gap-3 rounded-xl bg-[#173d35] p-4 text-white"><span class="grid h-10 w-10 place-items-center rounded-full bg-white/10 text-xl">✦</span><div><p class="text-sm font-semibold">A plan that fits you</p><p class="mt-0.5 text-xs text-white/65">Nutrition, meals, and budget in harmony.</p></div></div>
                    <p class="mt-3 text-center text-[10px] text-[#9aa59b]">Illustrative preview · Not personal nutrition advice</p>
                </div>
            </div>
        </section>

        <section id="features" class="bg-white px-6 py-16 sm:px-12 lg:px-16">
            <div class="mx-auto max-w-3xl text-center">
                <p class="text-xs font-bold tracking-[0.2em] text-[#8a9b83]">THE VELNUTRI EXPERIENCE</p>
                <h2 class="mt-4 text-3xl font-semibold tracking-tight text-[#173d35] sm:text-4xl">A thoughtful way to manage what you eat.</h2>
                <p class="mt-4 leading-7 text-[#718078]">Semua yang Anda butuhkan untuk membuat keputusan makan yang lebih terencana, dalam satu platform.</p>
            </div>
            <div class="mt-12 grid gap-5 md:grid-cols-2 lg:grid-cols-4">
                <?php $__currentLoopData = [['01', 'Nutrition insight', 'Pahami kebutuhan energi dan nutrisi berdasarkan profil serta aktivitas Anda.', '◒'], ['02', 'Personal meal plan', 'Susun menu dan jadwal makan yang selaras dengan target harian.', '✳'], ['03', 'Budget & basket', 'Rencanakan belanja, hitung estimasi biaya, dan kelola kebutuhan bahan.', '⌑'], ['04', 'Nearby stores', 'Temukan toko dan penyedia bahan makanan yang relevan di sekitar Anda.', '⌖']]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $feature): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <article class="rounded-2xl border border-[#e8ede6] bg-[#fbfcf8] p-6 transition hover:-translate-y-1 hover:shadow-lg hover:shadow-[#173d35]/5">
                        <div class="flex items-center justify-between"><span class="text-xs font-bold tracking-widest text-[#a0ad9b]"><?php echo e($feature[0]); ?></span><span class="grid h-11 w-11 place-items-center rounded-xl bg-[#eaf0e6] text-xl text-[#426b55]"><?php echo e($feature[3]); ?></span></div>
                        <h3 class="mt-7 text-lg font-semibold text-[#234b3c]"><?php echo e($feature[1]); ?></h3>
                        <p class="mt-3 text-sm leading-6 text-[#758278]"><?php echo e($feature[2]); ?></p>
                    </article>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </section>
        <section class="flex flex-col items-center justify-between gap-6 bg-[#173d35] px-6 py-12 text-center sm:px-12 md:flex-row md:text-left lg:px-16">
            <div><p class="text-xs font-bold tracking-[0.2em] text-[#b8cbaE]">START WITH A BETTER PLAN</p><h2 class="mt-3 text-2xl font-semibold text-white sm:text-3xl">Small choices. Better habits.</h2></div>
            <a href="<?php echo e(route('register')); ?>" class="rounded-xl bg-[#e3eadb] px-7 py-4 text-sm font-semibold text-[#173d35] transition hover:bg-white">Buat akun VELNUTRI →</a>
        </section>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\meal-management\resources\views/welcome.blade.php ENDPATH**/ ?>