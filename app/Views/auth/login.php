<?php $fieldErrors = session()->getFlashdata('errors') ?? []; ?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= esc($title ?? 'Masuk Dashboard - RajaSewa Samata') ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">

    <div class="min-h-screen lg:grid lg:grid-cols-12">
        <!-- Desktop Left Operational Brand Panel -->
        <aside class="hidden lg:flex lg:col-span-5 xl:col-span-5 flex-col justify-between bg-[#1E2229] text-slate-50 p-10 xl:p-12 border-r border-slate-800">
            <div class="flex items-center gap-3.5">
                <img src="<?= base_url('logo-200-light.png') ?>" alt="Logo RajaSewa" width="200" height="200" fetchpriority="high" class="h-14 w-14 shrink-0 object-contain">
                <div>
                    <p class="text-2xl font-bold tracking-tight text-white">Raja<span class="text-raja-500">Sewa</span></p>
                    <p class="text-sm text-slate-300 mt-0.5">Manajemen Aset Gudang Samata</p>
                </div>
            </div>

            <div class="space-y-6 max-w-md">
                <div>
                    <h2 class="text-xl font-bold text-white leading-snug">Buku keluar-masuk aset, langsung dari HP dan desktop.</h2>
                    <p class="text-sm text-slate-300 mt-2 leading-relaxed">
                        Menggantikan catatan spreadsheet manual agar stok tersedia dan status pengembalian tercatat jelas setiap hari.
                    </p>
                </div>

                <ol class="space-y-3.5 text-sm">
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-amber-100 text-amber-900 border border-amber-300 text-xs font-bold tabular-nums">T</span>
                        <div>
                            <p class="font-semibold text-white">Catat Aset Keluar</p>
                            <p class="text-xs text-slate-300 mt-0.5">Pilih barang dan peminjam, stok tersedia langsung berkurang.</p>
                        </div>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-emerald-50 text-emerald-800 border border-emerald-200 text-xs font-bold tabular-nums">Y</span>
                        <div>
                            <p class="font-semibold text-white">Validasi Barang Balik</p>
                            <p class="text-xs text-slate-300 mt-0.5">Nama validator dan tanggal kembali tercatat otomatis, stok kembali penuh.</p>
                        </div>
                    </li>
                </ol>
            </div>

            <p class="text-xs text-slate-400">Ekosistem RajaSewa Makassar (Gudang Samata)</p>
        </aside>

        <!-- Right / Mobile Full Form Area -->
        <main class="min-h-screen lg:col-span-7 xl:col-span-7 flex flex-col justify-center px-4 py-8 sm:px-8">
            <div class="w-full max-w-sm mx-auto">
                <div class="rounded-xl border border-slate-200 bg-white overflow-hidden">
                    <!-- Mobile/Tablet Charcoal Header (< lg) -->
                    <div class="lg:hidden bg-[#1E2229] px-6 py-4 text-white border-b border-slate-800 flex items-center gap-3">
                        <img src="<?= base_url('logo-200-light.png') ?>" alt="Logo RajaSewa" width="200" height="200" fetchpriority="high" class="h-10 w-10 shrink-0 object-contain">
                        <div>
                            <p class="text-lg font-bold tracking-tight text-white">Raja<span class="text-raja-500">Sewa</span></p>
                            <p class="text-xs text-slate-300">Manajemen Aset Gudang Samata</p>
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
                                <input type="text" id="username" name="username" value="<?= esc(old('username')) ?>"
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

    <script src="<?= base_url('assets/js/app.js') ?>" defer></script>
</body>
</html>
