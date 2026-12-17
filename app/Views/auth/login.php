<?php
$fieldErrors = session()->getFlashdata('errors') ?? [];
$cssVer      = (string) (@filemtime(FCPATH . 'assets/css/app.css') ?: '1');
$jsVer       = (string) (@filemtime(FCPATH . 'assets/js/app.js') ?: '1');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="description" content="Portal login Manajemen Aset Gudang Samata RajaSewa untuk pencatatan barang keluar dan validasi pengembalian.">
    <meta name="theme-color" content="#2F6F2E">
    <title><?= esc($title ?? 'Masuk Dashboard - RajaSewa Samata') ?></title>
    <link rel="preload" href="<?= base_url('assets/fonts/plus-jakarta-sans-var.woff2') ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css?v=' . $cssVer) ?>">
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">

    <div class="min-h-screen lg:grid lg:grid-cols-12">
        <!-- Desktop Left Operational Brand Panel -->
        <aside class="hidden lg:flex lg:col-span-5 xl:col-span-5 relative overflow-hidden flex-col justify-between bg-[#1E2229] text-white p-10 xl:p-12 border-r border-slate-800">
            <picture aria-hidden="true" class="pointer-events-none absolute inset-0">
                <source srcset="<?= base_url('camera.webp') ?>" type="image/webp">
                <img src="<?= base_url('camera.jpg') ?>" alt="" width="1200" height="800" fetchpriority="high" class="h-full w-full object-cover object-center">
            </picture>
            <div aria-hidden="true" class="pointer-events-none absolute inset-0 bg-[#1E2229]/80"></div>

            <div class="relative z-10 flex items-center gap-3.5">
                <span class="inline-flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-[#1E2229] p-1.5 border border-white/15">
                    <picture class="h-full w-full">
                        <source srcset="<?= base_url('logo-112-light.webp') ?>" type="image/webp">
                        <img src="<?= base_url('logo-112-light.png') ?>" alt="Logo RajaSewa" width="112" height="112" class="h-full w-full object-contain">
                    </picture>
                </span>
                <div>
                    <p class="text-2xl font-bold tracking-tight text-white">Raja<span class="text-raja-100">Sewa</span></p>
                    <p class="text-sm text-raja-50 mt-0.5">Manajemen Aset Gudang Samata</p>
                </div>
            </div>

            <div class="relative z-10 space-y-6 max-w-md">
                <div>
                    <h2 class="text-xl font-bold text-white leading-snug">Buku keluar-masuk aset, langsung dari HP dan desktop.</h2>
                    <p class="text-sm text-raja-50 mt-2 leading-relaxed">
                        Menggantikan catatan spreadsheet manual agar stok tersedia dan status pengembalian tercatat jelas setiap hari.
                    </p>
                </div>

                <ol class="space-y-3.5 text-sm">
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-amber-100 text-amber-900 border border-amber-300 text-xs font-bold tabular-nums">T</span>
                        <div>
                            <p class="font-semibold text-white">Catat Aset Keluar</p>
                            <p class="text-xs text-raja-50 mt-0.5">Pilih barang dan peminjam, stok tersedia langsung berkurang.</p>
                        </div>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-emerald-50 text-emerald-800 border border-emerald-200 text-xs font-bold tabular-nums">Y</span>
                        <div>
                            <p class="font-semibold text-white">Validasi Barang Balik</p>
                            <p class="text-xs text-raja-50 mt-0.5">Nama validator dan tanggal kembali tercatat otomatis, stok kembali penuh.</p>
                        </div>
                    </li>
                </ol>
            </div>

            <p class="relative z-10 text-xs text-slate-300">Ekosistem RajaSewa Makassar (Gudang Samata)</p>
        </aside>

        <!-- Right / Mobile Full Form Area -->
        <main class="min-h-screen lg:col-span-7 xl:col-span-7 flex flex-col justify-center px-4 py-8 sm:px-8">
            <div class="w-full max-w-sm mx-auto">
                <div class="rounded-xl border border-slate-200 bg-white overflow-hidden">
                    <!-- Mobile/Tablet RajaSewa Green Header (< lg) -->
                    <div class="lg:hidden bg-raja-700 px-6 py-4 text-white border-b border-raja-800 flex items-center gap-3">
                        <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#1E2229] p-1 border border-white/15">
                            <picture class="h-full w-full">
                                <source srcset="<?= base_url('logo-112-light.webp') ?>" type="image/webp">
                                <img src="<?= base_url('logo-112-light.png') ?>" alt="Logo RajaSewa" width="112" height="112" class="h-full w-full object-contain">
                            </picture>
                        </span>
                        <div>
                            <p class="text-lg font-bold tracking-tight text-white">Raja<span class="text-raja-100">Sewa</span></p>
                            <p class="text-xs text-raja-50">Manajemen Aset Gudang Samata</p>
                        </div>
                    </div>

                    <div class="p-6 sm:p-7">
                        <h1 class="text-xl font-bold tracking-tight text-slate-900 mb-1">Masuk Dashboard</h1>
                        <p class="text-sm text-slate-600 mb-5">Gunakan akun petugas untuk mencatat barang keluar dan validasi pengembalian.</p>

                        <?= $this->include('partials/flash') ?>

                        <form method="post" action="<?= base_url('login') ?>" class="space-y-4">
                            <?= csrf_field() ?>

                            <div>
                                <label for="username" class="block text-sm font-medium text-slate-700 mb-1.5">Username</label>
                                <input type="text" id="username" name="username" value="<?= esc(session()->getFlashdata('old_username') ?? '') ?>"
                                       required autocomplete="username" autofocus
                                       placeholder="Masukkan username"
                                       aria-invalid="<?= isset($fieldErrors['username']) ? 'true' : 'false' ?>"
                                       class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg border <?= isset($fieldErrors['username']) ? 'border-red-500' : 'border-slate-300' ?> bg-white text-sm text-slate-900 placeholder:text-slate-500 focus:border-raja-700 focus:outline-none focus:ring-2 focus:ring-raja-500/25">
                                <?php if (isset($fieldErrors['username'])): ?>
                                    <p class="mt-1 text-xs text-red-700"><?= esc($fieldErrors['username']) ?></p>
                                <?php endif; ?>
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
                                    <button type="button" data-toggle-password="password" aria-pressed="false"
                                            class="text-xs font-medium text-raja-700 hover:underline px-1 py-0.5 rounded focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700">
                                        Lihat
                                    </button>
                                </div>
                                <input type="password" id="password" name="password"
                                       required autocomplete="current-password"
                                       placeholder="Masukkan password"
                                       aria-invalid="<?= isset($fieldErrors['password']) ? 'true' : 'false' ?>"
                                       class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg border <?= isset($fieldErrors['password']) ? 'border-red-500' : 'border-slate-300' ?> bg-white text-sm text-slate-900 placeholder:text-slate-500 focus:border-raja-700 focus:outline-none focus:ring-2 focus:ring-raja-500/25">
                                <?php if (isset($fieldErrors['password'])): ?>
                                    <p class="mt-1 text-xs text-red-700"><?= esc($fieldErrors['password']) ?></p>
                                <?php endif; ?>
                            </div>

                            <button type="submit" data-loading-text="Memeriksa akun..."
                                    class="w-full min-h-[44px] px-4 py-2.5 rounded-lg bg-raja-700 hover:bg-raja-800 text-white text-sm font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700 focus-visible:ring-offset-2">
                                Masuk ke Dashboard
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="<?= base_url('assets/js/app.js?v=' . $jsVer) ?>" defer></script>
</body>
</html>
