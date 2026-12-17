<?php
$currentUri = trim(uri_string(), '/');
$activeNav  = 'dashboard';
$crumbGroup = 'Operasional';
$crumbPage  = 'Aset Keluar';

if (str_starts_with($currentUri, 'barang')) {
    $activeNav  = 'barang';
    $crumbGroup = 'Master Data';
    $crumbPage  = 'Master Barang';
} elseif (str_starts_with($currentUri, 'peminjam')) {
    $activeNav  = 'peminjam';
    $crumbGroup = 'Master Data';
    $crumbPage  = 'Master Peminjam';
}
$userName  = $user['name'] ?? 'Admin';
$userRole  = ($user['role'] ?? 'admin') === 'owner' ? 'Owner' : 'Admin';
$cssVer    = (string) (@filemtime(FCPATH . 'assets/css/app.css') ?: '1');
$jsVer    = (string) (@filemtime(FCPATH . 'assets/js/app.js') ?: '1');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="description" content="Dashboard operasional Manajemen Aset Gudang Samata RajaSewa untuk pemantauan stok, peminjaman barang keluar, dan validasi pengembalian.">
    <meta name="theme-color" content="#2F6F2E">
    <title><?= esc($title ?? 'Dashboard RajaSewa Samata') ?></title>
    <link rel="preload" href="<?= base_url('assets/fonts/plus-jakarta-sans-var.woff2') ?>" as="font" type="font/woff2" crossorigin>
    <script>try{if(localStorage.getItem('rs_sidebar_collapsed')==='1'){document.documentElement.classList.add('rs-sidebar-collapsed')}}catch(e){}</script>
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css?v=' . $cssVer) ?>">
</head>
<body class="min-h-screen bg-[#F4F7F5] text-slate-900 antialiased">
    <div id="rs-nav-progress" class="rs-nav-progress" aria-hidden="true"></div>

    <div class="min-h-screen lg:flex">
        <!-- Light Collapsible Desktop Sidebar (lg and up) -->
        <aside class="rs-sidebar hidden lg:flex lg:flex-col lg:shrink-0 lg:fixed lg:inset-y-0 z-30 bg-white border-r border-slate-200 overflow-x-hidden">
            <!-- Brand Header + Collapse Toggle (harmonized RajaSewa Green) -->
            <div class="rs-sidebar-head h-14 px-4 bg-raja-700 text-white border-b border-raja-800 flex items-center justify-between gap-2 shrink-0">
                <a href="<?= base_url('dashboard') ?>" title="Dashboard RajaSewa"
                   class="flex items-center gap-2.5 min-w-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/80 rounded-lg">
                    <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#1E2229] p-1 border border-white/15">
                        <picture class="h-full w-full">
                            <source srcset="<?= base_url('logo-112-light.webp') ?>" type="image/webp">
                            <img src="<?= base_url('logo-112-light.png') ?>" alt="Logo RajaSewa" width="112" height="112" class="h-full w-full object-contain">
                        </picture>
                    </span>
                    <span class="rs-sidebar-label min-w-0">
                        <span class="block text-sm font-bold tracking-tight text-white truncate">Raja<span class="text-raja-100">Sewa</span></span>
                        <span class="block text-[11px] text-raja-100 truncate">Gudang Samata</span>
                    </span>
                </a>

                <button type="button"
                        data-sidebar-toggle
                        aria-expanded="true"
                        aria-label="Ciutkan sidebar"
                        title="Ciutkan / perluas sidebar"
                        class="rs-sidebar-label min-h-[36px] min-w-[36px] inline-flex items-center justify-center rounded-lg text-raja-100 hover:text-white hover:bg-raja-800 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/80">
                    <svg class="rs-collapse-icon w-4 h-4" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m15 18-6-6 6-6"></path>
                    </svg>
                </button>
            </div>

            <!-- Primary Quick Action -->
            <div class="px-3 pt-4">
                <?php if ($activeNav === 'dashboard'): ?>
                    <button type="button"
                            data-modal-open="modal-pinjam-create"
                            aria-label="Catat Aset Keluar"
                            title="Catat Aset Keluar"
                            class="rs-sidebar-item w-full min-h-[42px] px-3 py-2 rounded-lg bg-raja-700 hover:bg-raja-800 text-white text-sm font-semibold inline-flex items-center justify-center gap-2 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700 focus-visible:ring-offset-2">
                        <svg class="w-4 h-4 shrink-0" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14"></path>
                            <path d="M12 5v14"></path>
                        </svg>
                        <span class="rs-sidebar-label truncate">Catat Keluar</span>
                    </button>
                <?php else: ?>
                    <a href="<?= base_url('dashboard?open=create') ?>"
                       aria-label="Catat Aset Keluar"
                       title="Catat Aset Keluar"
                       class="rs-sidebar-item w-full min-h-[42px] px-3 py-2 rounded-lg bg-raja-700 hover:bg-raja-800 text-white text-sm font-semibold inline-flex items-center justify-center gap-2 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700 focus-visible:ring-offset-2">
                        <svg class="w-4 h-4 shrink-0" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14"></path>
                            <path d="M12 5v14"></path>
                        </svg>
                        <span class="rs-sidebar-label truncate">Catat Keluar</span>
                    </a>
                <?php endif; ?>
            </div>

            <!-- Navigation Links -->
            <nav aria-label="Navigasi Utama" class="flex-1 px-3 py-4 space-y-5 overflow-y-auto">
                <div>
                    <p class="rs-sidebar-label px-2.5 mb-2 text-[11px] font-semibold text-slate-500">OPERASIONAL</p>
                    <a href="<?= base_url('dashboard') ?>"
                       data-nav-link="dashboard"
                       aria-label="Dashboard Aset"
                       title="Dashboard Aset"
                       class="rs-sidebar-item flex items-center gap-3 px-2.5 py-2.5 min-h-[44px] rounded-lg text-sm transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700 <?= $activeNav === 'dashboard' ? 'bg-raja-50 text-raja-700 font-semibold border border-raja-200' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 border border-transparent' ?>">
                        <svg class="w-5 h-5 shrink-0" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="3" width="7" height="9" rx="1"></rect>
                            <rect x="14" y="3" width="7" height="5" rx="1"></rect>
                            <rect x="14" y="12" width="7" height="9" rx="1"></rect>
                            <rect x="3" y="16" width="7" height="5" rx="1"></rect>
                        </svg>
                        <span class="rs-sidebar-label truncate">Dashboard</span>
                    </a>
                </div>

                <div>
                    <p class="rs-sidebar-label px-2.5 mb-2 text-[11px] font-semibold text-slate-500">MASTER DATA</p>
                    <div class="space-y-1">
                        <a href="<?= base_url('barang') ?>"
                           data-nav-link="barang"
                           aria-label="Master Barang"
                           title="Master Barang"
                           class="rs-sidebar-item flex items-center gap-3 px-2.5 py-2.5 min-h-[44px] rounded-lg text-sm transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700 <?= $activeNav === 'barang' ? 'bg-raja-50 text-raja-700 font-semibold border border-raja-200' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 border border-transparent' ?>">
                            <svg class="w-5 h-5 shrink-0" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"></path>
                                <path d="m3.3 7 8.7 5 8.7-5"></path>
                                <path d="M12 22V12"></path>
                            </svg>
                            <span class="rs-sidebar-label truncate">Master Barang</span>
                        </a>

                        <a href="<?= base_url('peminjam') ?>"
                           data-nav-link="peminjam"
                           aria-label="Master Peminjam"
                           title="Master Peminjam"
                           class="rs-sidebar-item flex items-center gap-3 px-2.5 py-2.5 min-h-[44px] rounded-lg text-sm transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700 <?= $activeNav === 'peminjam' ? 'bg-raja-50 text-raja-700 font-semibold border border-raja-200' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 border border-transparent' ?>">
                            <svg class="w-5 h-5 shrink-0" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                                <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                            </svg>
                            <span class="rs-sidebar-label truncate">Master Peminjam</span>
                        </a>
                    </div>
                </div>
            </nav>

            <!-- Sidebar Footer: Expand/Collapse button always reachable even when collapsed -->
            <div class="p-3 border-t border-slate-200 space-y-2">
                <button type="button"
                        data-sidebar-toggle
                        aria-expanded="true"
                        aria-label="Ciutkan atau perluas sidebar"
                        title="Ciutkan / perluas sidebar"
                        class="rs-sidebar-item w-full min-h-[40px] px-2.5 py-2 rounded-lg text-xs font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100 inline-flex items-center gap-2.5 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700">
                    <svg class="rs-collapse-icon w-4 h-4 shrink-0" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect width="18" height="18" x="3" y="3" rx="2"></rect>
                        <path d="M9 3v18"></path>
                        <path d="m16 15-3-3 3-3"></path>
                    </svg>
                    <span class="rs-sidebar-label truncate">Ciutkan Menu</span>
                </button>
            </div>
        </aside>

        <!-- Main Column (shifts smoothly & stays centered when sidebar collapses) -->
        <div class="rs-main-wrap flex-1 flex flex-col min-w-0">
            <!-- Desktop Top Utility Bar (>= lg, harmonized RajaSewa Green) -->
            <header class="hidden lg:flex sticky top-0 z-20 h-14 bg-raja-700 text-white border-b border-raja-800 px-6 lg:px-8 items-center justify-between gap-4">
                <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-raja-100">
                    <a href="<?= base_url('dashboard') ?>" class="hover:text-white font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/80 rounded">RajaSewa</a>
                    <span aria-hidden="true" class="text-raja-200">/</span>
                    <span><?= esc($crumbGroup) ?></span>
                    <span aria-hidden="true" class="text-raja-200">/</span>
                    <span class="font-semibold text-white"><?= esc($crumbPage) ?></span>
                </nav>

                <div class="flex items-center gap-3">
                    <div class="flex items-center gap-2 px-3 py-1.5 rounded-lg bg-raja-800/80 border border-white/15 text-xs">
                        <span class="h-2 w-2 rounded-full bg-raja-200" aria-hidden="true"></span>
                        <span class="font-semibold text-white"><?= esc($userName) ?></span>
                        <span class="px-1.5 py-0.5 rounded bg-white/15 text-[10px] font-semibold uppercase tracking-wide text-raja-50"><?= esc($userRole) ?></span>
                    </div>
                    <form method="post" action="<?= base_url('logout') ?>">
                        <?= csrf_field() ?>
                        <button type="submit"
                                data-loading-text="Keluar..."
                                class="min-h-[38px] px-3 py-1.5 rounded-lg text-xs font-semibold text-white bg-white/10 hover:bg-red-600 hover:border-red-600 border border-white/25 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/80">
                            Keluar
                        </button>
                    </form>
                </div>
            </header>

            <!-- Mobile / Tablet Top Header (< lg, harmonized RajaSewa Green) -->
            <header class="lg:hidden sticky top-0 z-30 h-14 bg-raja-700 text-white border-b border-raja-800 px-4 flex items-center justify-between gap-3">
                <a href="<?= base_url('dashboard') ?>" class="flex items-center gap-2 min-w-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/80 rounded-md">
                    <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#1E2229] p-1 border border-white/15">
                        <picture class="h-full w-full">
                            <source srcset="<?= base_url('logo-112-light.webp') ?>" type="image/webp">
                            <img src="<?= base_url('logo-112-light.png') ?>" alt="Logo RajaSewa" width="112" height="112" class="h-full w-full object-contain">
                        </picture>
                    </span>
                    <span class="flex items-baseline gap-1.5 min-w-0">
                        <span class="text-base font-bold tracking-tight text-white truncate">Raja<span class="text-raja-100">Sewa</span></span>
                        <span class="text-xs text-raja-100 shrink-0">Samata</span>
                    </span>
                </a>

                <div class="flex items-center gap-2 shrink-0">
                    <span class="text-xs font-medium text-raja-50 max-w-[110px] truncate"><?= esc($userName) ?></span>
                    <span class="px-1.5 py-0.5 rounded bg-white/15 text-[10px] font-semibold uppercase text-raja-50"><?= esc($userRole) ?></span>
                    <form method="post" action="<?= base_url('logout') ?>">
                        <?= csrf_field() ?>
                        <button type="submit"
                                data-loading-text="..."
                                class="min-h-[44px] px-3 inline-flex items-center text-xs font-semibold text-white hover:bg-raja-800 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/80">
                            Keluar
                        </button>
                    </form>
                </div>
            </header>

            <!-- Page Main Content (stays gracefully centered with breathing room) -->
            <main class="flex-1 w-full max-w-[1260px] mx-auto px-4 sm:px-6 lg:px-8 pt-5 lg:pt-6 rs-main-safe">
                <?= $this->include('partials/flash') ?>
                <?= $this->renderSection('content') ?>
            </main>
        </div>
    </div>

    <!-- Mobile / Tablet Bottom Navigation (< lg) with safe-area padding -->
    <nav aria-label="Navigasi Bawah Mobile" class="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-white border-t border-slate-200 rs-bottom-nav">
        <div class="grid grid-cols-3 h-16 max-w-xl mx-auto">
            <a href="<?= base_url('dashboard') ?>"
               data-nav-link="dashboard"
               class="relative flex flex-col items-center justify-center gap-1 text-xs transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-raja-700 <?= $activeNav === 'dashboard' ? 'text-raja-700 font-semibold' : 'text-slate-600 hover:text-slate-900' ?>">
                <?php if ($activeNav === 'dashboard'): ?>
                    <span class="absolute top-0 inset-x-4 h-0.5 bg-raja-500 rounded-b"></span>
                <?php endif; ?>
                <svg class="w-5 h-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="3" width="7" height="9" rx="1"></rect>
                    <rect x="14" y="3" width="7" height="5" rx="1"></rect>
                    <rect x="14" y="12" width="7" height="9" rx="1"></rect>
                    <rect x="3" y="16" width="7" height="5" rx="1"></rect>
                </svg>
                <span>Dashboard</span>
            </a>

            <a href="<?= base_url('barang') ?>"
               data-nav-link="barang"
               class="relative flex flex-col items-center justify-center gap-1 text-xs transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-raja-700 <?= $activeNav === 'barang' ? 'text-raja-700 font-semibold' : 'text-slate-600 hover:text-slate-900' ?>">
                <?php if ($activeNav === 'barang'): ?>
                    <span class="absolute top-0 inset-x-4 h-0.5 bg-raja-500 rounded-b"></span>
                <?php endif; ?>
                <svg class="w-5 h-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"></path>
                    <path d="m3.3 7 8.7 5 8.7-5"></path>
                    <path d="M12 22V12"></path>
                </svg>
                <span>Barang</span>
            </a>

            <a href="<?= base_url('peminjam') ?>"
               data-nav-link="peminjam"
               class="relative flex flex-col items-center justify-center gap-1 text-xs transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-raja-700 <?= $activeNav === 'peminjam' ? 'text-raja-700 font-semibold' : 'text-slate-600 hover:text-slate-900' ?>">
                <?php if ($activeNav === 'peminjam'): ?>
                    <span class="absolute top-0 inset-x-4 h-0.5 bg-raja-500 rounded-b"></span>
                <?php endif; ?>
                <svg class="w-5 h-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
                <span>Peminjam</span>
            </a>
        </div>
    </nav>

    <?= $this->include('partials/confirm_modal') ?>
    <?= $this->renderSection('modals') ?>

    <script src="<?= base_url('assets/js/app.js?v=' . $jsVer) ?>" defer></script>
</body>
</html>
