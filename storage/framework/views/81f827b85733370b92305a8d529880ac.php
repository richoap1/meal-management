<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>VELNUTRI — Smart Nutrition Ecosystem</title>
    <meta name="description" content="VELNUTRI membantu Anda merencanakan makanan, memahami kebutuhan nutrisi, mengelola anggaran, dan menemukan bahan makanan.">
    <meta name="theme-color" content="#173d35">
    <link rel="icon" type="image/svg+xml" href="<?php echo e(asset('favicon.svg')); ?>">

    <!-- CSRF Token sangat penting untuk AJAX (FullCalendar Drop) -->
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>" />

    <!-- Load CSS dan JS bawaan Laravel (Vite) -->
    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>

    <!-- Tempat untuk memuat CSS/JS spesifik halaman (seperti script FullCalendar) -->
    <?php echo $__env->yieldPushContent('scripts'); ?>
    <link rel="stylesheet" href="<?php echo e(asset('css/inputs.css')); ?>">
    <script src="<?php echo e(asset('js/inputs.js')); ?>" defer></script>
</head>

<body class="min-h-screen bg-gray-50 text-gray-800 antialiased">
    <nav
        class="sticky top-0 z-40 border-b border-[#e2e8e1] bg-[#fbfcf8]/95 px-4 py-3 shadow-sm backdrop-blur print:hidden sm:px-6"
    >
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3">
            <a href="/" class="inline-flex items-center gap-3" aria-label="VELNUTRI beranda">
                <img src="<?php echo e(asset('images/velnutri-mark.svg')); ?>" alt="" class="h-10 w-10" width="40" height="40">
                <span class="flex flex-col leading-none">
                    <span class="text-[1.18rem] font-bold tracking-[0.12em] text-[#173d35]">VELNUTRI</span>
                    <span class="mt-1 text-[0.58rem] font-semibold tracking-[0.19em] text-[#8a988d]">SMART NUTRITION</span>
                </span>
            </a>
            <button
                type="button"
                class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-gray-200 px-3 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 xl:hidden"
                aria-controls="primary-navigation"
                aria-expanded="false"
                aria-label="Open navigation menu"
                data-nav-toggle
            >
                <svg
                    class="size-5"
                    xmlns="http://www.w3.org/2000/svg"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    aria-hidden="true"
                >
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
                <span>Menu</span>
            </button>

            <div
                id="primary-navigation"
                class="hidden w-full flex-col gap-3 border-t border-gray-100 pt-3 xl:flex xl:w-auto xl:flex-1 xl:flex-row xl:items-center xl:justify-end xl:gap-4 xl:border-0 xl:pt-0"
                data-nav-menu
            >
                <div
                    class="grid grid-cols-2 gap-2 sm:grid-cols-3 xl:flex xl:flex-wrap xl:items-center"
                >
                    <?php if(auth()->guard()->guest()): ?>
                        <a
                            href="<?php echo e(route('login')); ?>"
                            class="rounded-xl px-3 py-3 text-sm font-semibold text-gray-600 transition hover:bg-gray-50 hover:text-emerald-700"
                            >Login</a
                        >
                        <a
                            href="<?php echo e(route('register')); ?>"
                            class="rounded-xl bg-emerald-700 px-3 py-3 text-center text-sm font-semibold text-white transition hover:bg-emerald-800"
                            >Daftar</a
                        >
                    <?php else: ?>
                        <a
                            href="<?php echo e(route('planner.index')); ?>"
                            class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                            'rounded-xl px-3 py-3 text-sm font-semibold transition-colors',
                            'bg-emerald-50 text-emerald-800' => request()->routeIs('planner.*'),
                            'text-gray-600 hover:bg-gray-50 hover:text-emerald-700' => ! request()->routeIs('planner.*'),
                        ]); ?>"
                            <?php if(request()->routeIs('planner.*')): ?> aria-current="page" <?php endif; ?>
                            >My Planner</a
                        >
                        <a
                            href="<?php echo e(route('calendar.index')); ?>"
                            class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                            'rounded-xl px-3 py-3 text-sm font-semibold transition-colors',
                            'bg-emerald-50 text-emerald-800' => request()->routeIs('calendar.*'),
                            'text-gray-600 hover:bg-gray-50 hover:text-emerald-700' => ! request()->routeIs('calendar.*'),
                        ]); ?>"
                            <?php if(request()->routeIs('calendar.*')): ?> aria-current="page" <?php endif; ?>
                            >Calendar</a
                        >
                        <a
                            href="<?php echo e(route('shopping-list.index')); ?>"
                            class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                            'rounded-xl px-3 py-3 text-sm font-semibold transition-colors',
                            'bg-emerald-50 text-emerald-800' => request()->routeIs('shopping-list.*'),
                            'text-gray-600 hover:bg-gray-50 hover:text-emerald-700' => ! request()->routeIs('shopping-list.*'),
                        ]); ?>"
                            <?php if(request()->routeIs('shopping-list.*')): ?> aria-current="page" <?php endif; ?>
                            >Shopping list</a
                        >
                        <?php if(Auth::user()->role !== 'admin'): ?>
                            <a
                                href="<?php echo e(route('recipes.index')); ?>"
                                class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                                    'rounded-xl px-3 py-3 text-sm font-semibold transition-colors',
                                    'bg-emerald-50 text-emerald-800' => request()->routeIs('recipes.*'),
                                    'text-gray-600 hover:bg-gray-50 hover:text-emerald-700' => !request()->routeIs('recipes.*'),
                                ]); ?>"
                                <?php if(request()->routeIs('recipes.*')): ?>
                                    aria-current="page"
                                <?php endif; ?>
                            >
                                Recipes
                            </a>
                        <?php endif; ?>
                        <a
                            href="<?php echo e(route('membership.index')); ?>"
                            class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                            'rounded-xl px-3 py-3 text-sm font-semibold transition-colors',
                            'bg-emerald-50 text-emerald-800' => request()->routeIs('membership.*'),
                            'text-gray-600 hover:bg-gray-50 hover:text-emerald-700' => ! request()->routeIs('membership.*'),
                        ]); ?>"
                            <?php if(request()->routeIs('membership.*')): ?> aria-current="page" <?php endif; ?>
                            >Membership</a
                        >
                        <?php if(Auth::user()->role === 'admin'): ?>
                            <a
                                href="<?php echo e(route('admin.dashboard')); ?>"
                                class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                                'rounded-xl px-3 py-3 text-sm font-semibold transition-colors',
                                'bg-emerald-50 text-emerald-800' => request()->routeIs('admin.dashboard'),
                                'text-gray-600 hover:bg-gray-50 hover:text-emerald-700' => ! request()->routeIs('admin.dashboard'),
                            ]); ?>"
                                <?php if(request()->routeIs('admin.dashboard')): ?> aria-current="page" <?php endif; ?>
                                >Dashboard</a
                            >
                            <a
                                href="<?php echo e(route('admin.stores.index')); ?>"
                                class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                                'rounded-xl px-3 py-3 text-sm font-semibold transition-colors',
                                'bg-emerald-50 text-emerald-800' => request()->routeIs('admin.stores.*'),
                                'text-gray-600 hover:bg-gray-50 hover:text-emerald-700' => ! request()->routeIs('admin.stores.*'),
                            ]); ?>"
                                <?php if(request()->routeIs('admin.stores.*')): ?> aria-current="page" <?php endif; ?>
                                >Stores</a
                            >
                            <a
                                href="<?php echo e(route('admin.recipes.index')); ?>"
                                class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                                'rounded-xl px-3 py-3 text-sm font-semibold transition-colors',
                                'bg-emerald-50 text-emerald-800' => request()->routeIs('admin.recipes.*'),
                                'text-gray-600 hover:bg-gray-50 hover:text-emerald-700' => ! request()->routeIs('admin.recipes.*'),
                            ]); ?>"
                                <?php if(request()->routeIs('admin.recipes.*')): ?> aria-current="page" <?php endif; ?>
                                >Manage Recipes</a
                            >
                            <a href="<?php echo e(route('admin.umkm.index')); ?>"
                                class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                                    'rounded-xl px-3 py-3 text-sm font-semibold transition-colors',

                                    'bg-emerald-50 text-emerald-800'
                                        => request()->routeIs('admin.umkm.*'),

                                    'text-gray-600 hover:bg-gray-50 hover:text-emerald-700'
                                        => !request()->routeIs('admin.umkm.*'),
                                ]); ?>"
                                <?php if(request()->routeIs('admin.umkm.*')): ?>
                                    aria-current="page"
                                <?php endif; ?>
                            >
                                Menu UMKM
                            </a>
                            <a
                                href="<?php echo e(route('admin.users.index')); ?>"
                                class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                                'rounded-xl px-3 py-3 text-sm font-semibold transition-colors',
                                'bg-emerald-50 text-emerald-800' => request()->routeIs('admin.users.*'),
                                'text-gray-600 hover:bg-gray-50 hover:text-emerald-700' => ! request()->routeIs('admin.users.*'),
                            ]); ?>"
                                <?php if(request()->routeIs('admin.users.*')): ?> aria-current="page" <?php endif; ?>
                                >Users</a
                            >
                            <a
                                href="<?php echo e(route('admin.payments.index')); ?>"
                                class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                                'rounded-xl px-3 py-3 text-sm font-semibold transition-colors',
                                'bg-emerald-50 text-emerald-800' => request()->routeIs('admin.payments.*'),
                                'text-gray-600 hover:bg-gray-50 hover:text-emerald-700' => ! request()->routeIs('admin.payments.*'),
                            ]); ?>"
                                <?php if(request()->routeIs('admin.payments.*')): ?> aria-current="page" <?php endif; ?>
                                >Payments</a
                            >
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                <?php if(auth()->guard()->check()): ?>
                    <div
                        class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 pt-3 xl:border-l xl:border-t-0 xl:py-1 xl:pl-4 xl:pt-0"
                    >
                        <span class="text-sm text-gray-500 border-l border-gray-300 pl-4"
                            >Halo,
                            <span
                                class="font-semibold text-gray-700"
                                ><?php echo e(Auth::user()->name); ?></span
                            ></span
                        >

                        <form action="<?php echo e(route('logout')); ?>" method="POST" class="inline">
                            <?php echo csrf_field(); ?>
                            <button
                                type="submit"
                                class="min-h-11 rounded-xl px-3 text-sm font-semibold text-gray-600 transition hover:bg-red-50 hover:text-red-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500"
                            >
                                Logout
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <main class="mx-auto max-w-7xl p-4 sm:p-6">
        <?php echo $__env->yieldContent('content'); ?>
    </main>
    <footer class="border-t border-[#e2e8e1] bg-white/70 px-4 py-6 text-center print:hidden">
        <p class="text-xs font-semibold tracking-[0.16em] text-[#173d35]">VELNUTRI</p>
        <p class="mt-1 text-xs text-gray-500">Nourish Better, Live Smarter.</p>
    </footer>
</body>
</html>
<?php /**PATH C:\laragon\www\meal-management\resources\views/layouts/app.blade.php ENDPATH**/ ?>