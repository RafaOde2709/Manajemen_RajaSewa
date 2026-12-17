<?= $this->extend('layouts/app') ?>

<?php
$formatDate = static function (?string $date): string {
    if (! $date) {
        return '-';
    }
    $dt = \DateTime::createFromFormat('Y-m-d', $date);
    return $dt ? $dt->format('d/m/Y') : $date;
};

$searchQuery   = $filters['search'] ?? '';
$statusFilter  = $filters['status'] ?? 'all';
$today         = date('Y-m-d');
$hasFilter     = ($searchQuery !== '' || $statusFilter !== 'all');
$reopenModal   = (string) (session()->getFlashdata('modal') ?? '');
$reopenAction  = (string) (session()->getFlashdata('modal_action') ?? '');
$reopenItemId  = (int) (session()->getFlashdata('modal_item_id') ?? 0);
$highlightId   = (int) (session()->getFlashdata('highlight_id') ?? 0);
$fieldErrors   = session()->getFlashdata('errors') ?? [];
$flashError    = (string) (session()->getFlashdata('error') ?? '');

$pg = $pagination ?? [
    'page'        => 1,
    'per_page'    => 20,
    'total'       => count($items),
    'total_pages' => 1,
    'from'        => count($items) > 0 ? 1 : 0,
    'to'          => count($items),
];
$rowStart = max(0, (($pg['page'] - 1) * $pg['per_page']));

$reopenValidasiItem = null;
if ($reopenModal === 'modal-validasi' && $reopenItemId > 0) {
    foreach ($items as $it) {
        if ((int) $it['id'] === $reopenItemId) {
            $reopenValidasiItem = $it;
            break;
        }
    }
}

$isCreateOpen   = ($reopenModal === 'modal-pinjam-create');
$isEditOpen     = ($reopenModal === 'modal-pinjam-edit');
$isValidasiOpen = ($reopenModal === 'modal-validasi');

$buildDashboardUrl = static function (?string $status = null, ?string $search = null, ?int $page = null) use ($searchQuery, $statusFilter): string {
    $params = [];
    $s      = $search ?? $searchQuery;
    $st     = $status ?? $statusFilter;
    if ($s !== '') {
        $params['search'] = $s;
    }
    if ($st !== 'all') {
        $params['status'] = $st;
    }
    if ($page !== null && $page > 1) {
        $params['page'] = $page;
    }
    $qs = http_build_query($params);
    return base_url('dashboard') . ($qs !== '' ? '?' . $qs : '');
};
?>

<?= $this->section('content') ?>
    <!-- Page Header -->
    <div class="rs-enter rs-enter-1 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
        <div class="flex items-center gap-3">
            <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-raja-100 text-raja-700">
                <svg class="w-5 h-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="3" width="7" height="9" rx="1"></rect>
                    <rect x="14" y="3" width="7" height="5" rx="1"></rect>
                    <rect x="14" y="12" width="7" height="9" rx="1"></rect>
                    <rect x="3" y="16" width="7" height="5" rx="1"></rect>
                </svg>
            </span>
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Aset Dipinjam / Keluar</h1>
                <p class="text-xs sm:text-sm text-slate-600">Pantau stok dan validasi pengembalian gudang Samata.</p>
            </div>
        </div>

        <button type="button"
                data-modal-open="modal-pinjam-create"
                class="w-full sm:w-auto lg:hidden min-h-[44px] px-4 py-2.5 rounded-lg bg-raja-700 hover:bg-raja-800 text-white text-sm font-semibold inline-flex items-center justify-center gap-2 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700 focus-visible:ring-offset-2 shrink-0">
            <svg class="w-4 h-4" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5 12h14"></path>
                <path d="M12 5v14"></path>
            </svg>
            <span>Catat Aset Keluar</span>
        </button>
    </div>

    <!-- Full-Width Filter Bar -->
    <section aria-label="Pencarian dan Filter" class="rs-enter rs-enter-1 rounded-xl border border-slate-200 bg-white p-3 mb-4" data-dashboard-filter-bar>
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-2.5">
            <form method="get" action="<?= base_url('dashboard') ?>" data-dashboard-search-form class="flex-1 flex flex-col sm:flex-row gap-2">
                <input type="hidden" name="status" value="<?= esc($statusFilter) ?>" data-dashboard-status-input>

                <div class="relative flex-1">
                    <label for="dashboard-search" class="sr-only">Cari barang atau peminjam</label>
                    <svg class="w-4 h-4 text-slate-500 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"></circle>
                        <path d="m21 21-4.3-4.3"></path>
                    </svg>
                    <input type="search" id="dashboard-search" name="search" value="<?= esc($searchQuery) ?>"
                           placeholder="Cari nama barang, peminjam, atau catatan..."
                           class="w-full min-h-[42px] pl-10 pr-3.5 py-2 rounded-lg border border-slate-200 bg-slate-50/70 focus:bg-white text-sm text-slate-900 placeholder:text-slate-500 focus:border-raja-700 focus:outline-none focus:ring-2 focus:ring-raja-500/25 transition-colors">
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit"
                            class="flex-1 sm:flex-none min-h-[42px] px-4 py-2 rounded-lg bg-raja-700 hover:bg-raja-800 text-white text-sm font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700 focus-visible:ring-offset-2">
                        Cari
                    </button>
                    <a href="<?= base_url('dashboard') ?>"
                       data-dashboard-ajax
                       data-dashboard-reset
                       class="<?= $hasFilter ? '' : 'hidden ' ?>min-h-[42px] px-3.5 py-2 inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-sm font-medium text-slate-700 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-500">
                        Reset
                    </a>
                </div>
            </form>

            <!-- Status Filter Pills -->
            <div data-dashboard-pills class="grid grid-cols-3 md:flex items-center gap-1 bg-slate-100 p-1 rounded-lg shrink-0" role="navigation" aria-label="Filter status pengembalian">
                <a href="<?= esc($buildDashboardUrl('all', null, 1)) ?>"
                   data-dashboard-ajax
                   data-status-pill="all"
                   class="min-h-[36px] px-3 py-1.5 rounded-md text-xs sm:text-sm font-medium text-center inline-flex items-center justify-center transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700 <?= $statusFilter === 'all' ? 'bg-white text-slate-900 font-semibold shadow-xs' : 'text-slate-700 hover:text-slate-900' ?>">
                    Semua
                </a>
                <a href="<?= esc($buildDashboardUrl('T', null, 1)) ?>"
                   data-dashboard-ajax
                   data-status-pill="T"
                   class="min-h-[36px] px-3 py-1.5 rounded-md text-xs sm:text-sm font-medium text-center inline-flex items-center justify-center transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700 <?= $statusFilter === 'T' ? 'bg-amber-100 text-amber-950 font-semibold border border-amber-300' : 'text-slate-700 hover:text-slate-900' ?>">
                    Belum (T)
                </a>
                <a href="<?= esc($buildDashboardUrl('Y', null, 1)) ?>"
                   data-dashboard-ajax
                   data-status-pill="Y"
                   class="min-h-[36px] px-3 py-1.5 rounded-md text-xs sm:text-sm font-medium text-center inline-flex items-center justify-center transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700 <?= $statusFilter === 'Y' ? 'bg-raja-100 text-raja-800 font-semibold border border-raja-500' : 'text-slate-700 hover:text-slate-900' ?>">
                    Balik (Y)
                </a>
            </div>
        </div>
    </section>

    <!-- 3 Tinted Horizontal KPI Banner Cards (SIMPEL IQIS style adapted to RajaSewa) -->
    <section aria-label="Ringkasan Aset" class="rs-enter rs-enter-2 grid grid-cols-1 sm:grid-cols-3 gap-3.5 mb-5">
        <!-- Banner 1: Solid RajaSewa Deep Green (Primary Focal) -->
        <a href="<?= esc($buildDashboardUrl('T', null, 1)) ?>"
           data-dashboard-ajax
           data-status-pill-trigger="T"
           class="group rounded-xl bg-raja-700 hover:bg-raja-800 text-white px-5 py-4 flex flex-col items-center justify-center text-center transition-all duration-200 hover:-translate-y-1 hover:shadow-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700 focus-visible:ring-offset-2">
            <span data-count-up="<?= (int) ($summary['belum_balik'] ?? 0) ?>" class="text-2xl sm:text-3xl font-bold tabular-nums leading-tight"><?= (int) ($summary['belum_balik'] ?? 0) ?></span>
            <span class="text-xs font-semibold text-raja-100 mt-1">Belum Balik (T)</span>
            <span class="text-[11px] text-raja-200 mt-0.5">Menunggu validasi</span>
        </a>

        <!-- Banner 2: Soft RajaSewa Mint -->
        <a href="<?= esc($buildDashboardUrl('Y', null, 1)) ?>"
           data-dashboard-ajax
           data-status-pill-trigger="Y"
           class="group rounded-xl bg-raja-100 hover:bg-raja-200/70 border border-raja-200 text-raja-800 px-5 py-4 flex flex-col items-center justify-center text-center transition-all duration-200 hover:-translate-y-1 hover:shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700 focus-visible:ring-offset-2">
            <span data-count-up="<?= (int) ($summary['sudah_balik'] ?? 0) ?>" class="text-2xl sm:text-3xl font-bold tabular-nums leading-tight"><?= (int) ($summary['sudah_balik'] ?? 0) ?></span>
            <span class="text-xs font-semibold text-raja-800 mt-1">Sudah Balik (Y)</span>
            <span class="text-[11px] text-raja-700 mt-0.5">Tervalidasi kembali</span>
        </a>

        <!-- Banner 3: Soft Rose/Warm Alert Tint -->
        <a href="<?= base_url('barang') ?>"
           class="group rounded-xl bg-rose-100/80 hover:bg-rose-100 border border-rose-200 text-rose-900 px-5 py-4 flex flex-col items-center justify-center text-center transition-all duration-200 hover:-translate-y-1 hover:shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-600 focus-visible:ring-offset-2">
            <span data-count-up="<?= (int) ($summary['total_unit_keluar'] ?? 0) ?>" class="text-2xl sm:text-3xl font-bold tabular-nums leading-tight"><?= (int) ($summary['total_unit_keluar'] ?? 0) ?></span>
            <span class="text-xs font-semibold text-rose-900 mt-1">Unit di Luar</span>
            <span class="text-[11px] text-rose-800 mt-0.5"><?= (int) ($summary['total_jenis_barang'] ?? 0) ?> jenis aset Samata</span>
        </a>
    </section>

    <!-- 2-Column Main Workspace (4:8 split on xl) -->
    <div class="xl:grid xl:grid-cols-12 xl:gap-5 xl:items-start">
        <!-- Left Panel (4 cols): Tabbed Stok Gudang (real progress bars) + Peminjam Aktif -->
        <aside aria-label="Monitor Gudang Samata" class="rs-enter rs-enter-3 xl:col-span-4 rounded-xl border border-slate-200 bg-white p-4 mb-5 xl:mb-0">
            <!-- Interactive Tab Header -->
            <div role="tablist" aria-label="Tab monitor gudang" class="grid grid-cols-2 gap-1.5 bg-slate-100 p-1 rounded-lg mb-4">
                <button type="button"
                        role="tab"
                        aria-selected="true"
                        aria-controls="tab-panel-stok"
                        data-tab-group="monitor"
                        data-tab-target="tab-panel-stok"
                        class="min-h-[38px] px-3 py-1.5 rounded-md text-xs font-semibold bg-raja-700 text-white transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700">
                    Stok Gudang
                </button>
                <button type="button"
                        role="tab"
                        aria-selected="false"
                        aria-controls="tab-panel-peminjam"
                        data-tab-group="monitor"
                        data-tab-target="tab-panel-peminjam"
                        class="min-h-[38px] px-3 py-1.5 rounded-md text-xs font-medium text-slate-700 hover:bg-slate-100 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700">
                    Peminjam Aktif (<?= count($peminjam_aktif ?? []) ?>)
                </button>
            </div>

            <!-- Tab 1: Real Stock Availability Bars from MySQL -->
            <div id="tab-panel-stok" role="tabpanel" data-tab-panel-group="monitor" class="rs-tab-panel space-y-3">
                <div class="flex items-center justify-between text-xs">
                    <span class="font-semibold text-slate-800">Ketersediaan Unit per Aset</span>
                    <a href="<?= base_url('barang') ?>" class="font-medium text-raja-700 hover:underline">Kelola</a>
                </div>

                <?php if (empty($barang_options)): ?>
                    <p class="text-xs text-slate-600 py-4 text-center">Belum ada barang di Master Barang.</p>
                <?php else: ?>
                    <ul class="space-y-3">
                        <?php foreach ($barang_options as $bIdx => $b): ?>
                            <?php
                            $total    = max(1, (int) ($b['stok_total'] ?? 1));
                            $tersedia = (int) ($b['stok_tersedia'] ?? 0);
                            $pct      = (int) round(($tersedia / $total) * 100);
                            $barColor = $tersedia <= 0 ? 'bg-red-500' : ($tersedia < $total ? 'bg-amber-500' : 'bg-raja-500');
                            $txtColor = $tersedia <= 0 ? 'text-red-700' : ($tersedia < $total ? 'text-amber-800' : 'text-raja-700');
                            ?>
                            <li>
                                <div class="flex items-center justify-between gap-2 text-xs mb-1">
                                    <span class="font-semibold text-slate-800 truncate"><?= esc($b['nama_barang']) ?></span>
                                    <span class="shrink-0 font-bold tabular-nums <?= $txtColor ?>"><?= $tersedia ?>/<?= $total ?></span>
                                </div>
                                <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden">
                                    <div class="rs-bar-fill h-full rounded-full <?= $barColor ?>" style="width: <?= max(4, $pct) ?>%; --bar-i: <?= min(10, (int) $bIdx) ?>;"></div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <!-- Tab 2: Peminjam Aktif (T) -->
            <div id="tab-panel-peminjam" role="tabpanel" data-tab-panel-group="monitor" class="rs-tab-panel hidden space-y-3">
                <div class="flex items-center justify-between text-xs">
                    <span class="font-semibold text-slate-800">Peminjam Belum Mengembalikan</span>
                    <a href="<?= base_url('peminjam') ?>" class="font-medium text-raja-700 hover:underline">Semua</a>
                </div>

                <?php if (empty($peminjam_aktif)): ?>
                    <p class="text-xs text-slate-600 py-4 text-center">Semua barang sudah kembali ke gudang Samata.</p>
                <?php else: ?>
                    <ul class="divide-y divide-slate-100">
                        <?php foreach ($peminjam_aktif as $holder): ?>
                            <li class="py-2.5 first:pt-0 last:pb-0">
                                <a href="<?= esc($buildDashboardUrl('T', (string) $holder['nama'], 1)) ?>"
                                   data-dashboard-ajax
                                   data-status-pill-trigger="T"
                                   class="flex items-center justify-between gap-2 group rounded-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700">
                                    <span class="text-xs font-semibold text-slate-800 group-hover:text-raja-700 truncate"><?= esc($holder['nama']) ?></span>
                                    <span class="shrink-0 text-xs font-semibold text-amber-900 bg-amber-100 border border-amber-300 px-2 py-0.5 rounded tabular-nums">
                                        <?= (int) $holder['total_unit'] ?> unit
                                    </span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </aside>

        <!-- Right Panel (8 cols): Daftar Aset Keluar Card -->
        <section aria-label="Daftar Aset Keluar" class="rs-enter rs-enter-4 xl:col-span-8 min-w-0">
            <div id="dashboard-list-zone" data-dashboard-list class="rounded-xl border border-slate-200 bg-white overflow-hidden transition-opacity duration-150">
                <!-- Card Header with Count Badge -->
                <div class="px-4 sm:px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3">
                    <h2 class="text-base font-bold text-slate-900">Daftar Aset Keluar</h2>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold bg-raja-50 text-raja-700 border border-raja-200 tabular-nums">
                        <?= (int) $pg['total'] ?> Transaksi
                    </span>
                </div>

                <?php if (empty($items)): ?>
                    <div class="px-6 py-12 text-center">
                        <?php if ($hasFilter): ?>
                            <h3 class="text-base font-semibold text-slate-900">Tidak ada data yang cocok dengan filter ini</h3>
                            <p class="text-sm text-slate-600 mt-1 max-w-md mx-auto">Coba ubah kata kunci pencarian atau reset filter untuk melihat semua catatan aset Samata.</p>
                            <a href="<?= base_url('dashboard') ?>"
                               data-dashboard-ajax
                               class="mt-5 inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-sm font-semibold text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700">
                                Reset Filter
                            </a>
                        <?php else: ?>
                            <h3 class="text-base font-semibold text-slate-900">Belum ada aset keluar yang tercatat</h3>
                            <p class="text-sm text-slate-600 mt-1 max-w-md mx-auto">Catat barang yang dipinjam atau keluar dari gudang Samata agar stok dan pengembalian tetap terpantau.</p>
                            <button type="button" data-modal-open="modal-pinjam-create"
                                    class="mt-5 inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 rounded-lg bg-raja-700 hover:bg-raja-800 text-white text-sm font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700 focus-visible:ring-offset-2">
                                Catat Aset Keluar
                            </button>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <!-- Mobile & Tablet Responsive Card List (< lg) -->
                    <div class="p-3.5 grid grid-cols-1 sm:grid-cols-2 gap-3 lg:hidden">
                        <?php foreach ($items as $cIdx => $item): ?>
                            <?php
                            $isReturned = ($item['sudah_balik'] === 'Y');
                            $isFresh    = ($highlightId > 0 && (int) $item['id'] === $highlightId);
                            ?>
                            <article class="rounded-xl border <?= $isReturned ? 'border-slate-200' : 'border-amber-300' ?> bg-white p-3.5 flex flex-col justify-between gap-3 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-xs <?= $isFresh ? 'rs-row-highlight' : ($cIdx < 8 ? 'rs-row-stagger' : '') ?>"<?= (! $isFresh && $cIdx < 8) ? ' style="--stagger-i: ' . (int) $cIdx . ';"' : '' ?>>
                                <div class="space-y-2">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <h3 class="text-sm font-bold text-slate-900 break-words"><?= esc($item['nama_barang']) ?></h3>
                                            <p class="text-xs font-medium text-slate-600 tabular-nums mt-0.5">
                                                <?= (int) $item['jumlah'] ?> unit
                                            </p>
                                        </div>
                                        <?php if ($isReturned): ?>
                                            <span class="shrink-0 inline-flex items-center gap-1 text-xs font-semibold text-raja-700">
                                                <span class="inline-flex h-5 w-5 items-center justify-center rounded bg-raja-50 text-raja-700 border border-raja-200 font-bold">Y</span>
                                                <span>Balik</span>
                                            </span>
                                        <?php else: ?>
                                            <span class="shrink-0 inline-flex items-center gap-1 text-xs font-semibold text-amber-900">
                                                <span class="inline-flex h-5 w-5 items-center justify-center rounded bg-amber-100 text-amber-900 border border-amber-300 font-bold">T</span>
                                                <span>Belum</span>
                                            </span>
                                        <?php endif; ?>
                                    </div>

                                    <dl class="grid grid-cols-2 gap-x-3 gap-y-1.5 text-xs pt-1">
                                        <div>
                                            <dt class="text-slate-500">Peminjam</dt>
                                            <dd class="font-semibold text-slate-900 mt-0.5"><?= esc($item['nama_peminjam']) ?></dd>
                                        </div>
                                        <div>
                                            <dt class="text-slate-500">Tgl Pinjam</dt>
                                            <dd class="font-medium text-slate-800 tabular-nums mt-0.5"><?= esc($formatDate($item['tgl_pinjam'])) ?></dd>
                                        </div>
                                        <div>
                                            <dt class="text-slate-500">Validasi</dt>
                                            <dd class="font-medium text-slate-800 mt-0.5"><?= esc($item['validator_name'] ?: '-') ?></dd>
                                        </div>
                                        <div>
                                            <dt class="text-slate-500">Tgl Balik</dt>
                                            <dd class="font-medium text-slate-800 tabular-nums mt-0.5"><?= esc($formatDate($item['tgl_balik'])) ?></dd>
                                        </div>
                                    </dl>

                                    <?php if (! empty($item['catatan'])): ?>
                                        <p class="pt-2 border-t border-slate-100 text-xs text-slate-700 leading-relaxed">
                                            <span class="font-semibold text-slate-900">Catatan:</span> <?= esc($item['catatan']) ?>
                                        </p>
                                    <?php endif; ?>
                                </div>

                                <div class="pt-2.5 border-t border-slate-100 flex items-center gap-2">
                                    <?php if (! $isReturned): ?>
                                        <button type="button"
                                                data-modal-open="modal-validasi"
                                                data-action="<?= base_url('peminjaman/validasi/' . (int) $item['id']) ?>"
                                                data-barang="<?= esc($item['nama_barang']) ?>"
                                                data-peminjam="<?= esc($item['nama_peminjam']) ?>"
                                                data-jumlah="<?= (int) $item['jumlah'] ?>"
                                                data-today="<?= esc($today) ?>"
                                                data-catatan="<?= esc($item['catatan'] ?? '') ?>"
                                                class="flex-1 min-h-[44px] px-3 py-2 rounded-lg bg-raja-700 hover:bg-raja-800 text-white text-sm font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700">
                                            Validasi Balik
                                        </button>
                                    <?php elseif (($user['role'] ?? 'admin') === 'owner'): ?>
                                        <button type="button"
                                                data-modal-open="modal-confirm"
                                                data-action="<?= base_url('peminjaman/batal-validasi/' . (int) $item['id']) ?>"
                                                data-title="Batalkan Validasi Balik?"
                                                data-message="Status <?= esc($item['nama_barang']) ?> (<?= (int) $item['jumlah'] ?> unit) akan dikembalikan ke Belum Balik (T) dan stok tersedia dikurangi."
                                                data-submit-label="Ya, Batalkan Validasi"
                                                data-variant="warning"
                                                class="flex-1 min-h-[44px] px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs sm:text-sm font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-500">
                                            Batal Validasi
                                        </button>
                                    <?php endif; ?>

                                    <button type="button"
                                            data-modal-open="modal-pinjam-edit"
                                            data-action="<?= base_url('peminjaman/update/' . (int) $item['id']) ?>"
                                            data-barang-id="<?= (int) $item['barang_id'] ?>"
                                            data-peminjam-id="<?= (int) $item['peminjam_id'] ?>"
                                            data-jumlah="<?= (int) $item['jumlah'] ?>"
                                            data-tgl-pinjam="<?= esc($item['tgl_pinjam'] ?? '') ?>"
                                            data-catatan="<?= esc($item['catatan'] ?? '') ?>"
                                            data-status="<?= esc($item['sudah_balik']) ?>"
                                            aria-label="Edit <?= esc($item['nama_barang']) ?>"
                                            class="min-h-[44px] min-w-[44px] px-2.5 inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700">
                                        <svg class="w-4 h-4" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path d="M12 20h9"></path>
                                            <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"></path>
                                        </svg>
                                    </button>

                                    <?php if (($user['role'] ?? 'admin') === 'owner'): ?>
                                        <button type="button"
                                                data-modal-open="modal-confirm"
                                                data-action="<?= base_url('peminjaman/delete/' . (int) $item['id']) ?>"
                                                data-title="Hapus Catatan Aset Keluar?"
                                                data-message="Data <?= esc($item['nama_barang']) ?> untuk <?= esc($item['nama_peminjam']) ?> akan dihapus permanen. Jika statusnya Belum Balik, stok otomatis dikembalikan."
                                                data-submit-label="Ya, Hapus"
                                                data-variant="danger"
                                                aria-label="Hapus <?= esc($item['nama_barang']) ?>"
                                                class="min-h-[44px] min-w-[44px] px-2.5 inline-flex items-center justify-center rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 text-red-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-600">
                                            <svg class="w-4 h-4" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <path d="M3 6h18"></path>
                                                <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"></path>
                                                <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"></path>
                                            </svg>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>

                    <!-- Desktop Table (>= lg): Clean compact columns fit inside 8-col card cleanly -->
                    <div class="hidden lg:block overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                                    <th scope="col" class="py-3 px-4">Barang &amp; Catatan</th>
                                    <th scope="col" class="py-3 px-2 text-center w-12">Jml</th>
                                    <th scope="col" class="py-3 px-3">Peminjam</th>
                                    <th scope="col" class="py-3 px-3">Status</th>
                                    <th scope="col" class="py-3 px-3">Validasi</th>
                                    <th scope="col" class="py-3 px-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-sm">
                                <?php foreach ($items as $rIdx => $item): ?>
                                    <?php
                                    $isReturned = ($item['sudah_balik'] === 'Y');
                                    $isFresh    = ($highlightId > 0 && (int) $item['id'] === $highlightId);
                                    ?>
                                    <tr class="<?= $isFresh ? 'rs-row-highlight' : ($isReturned ? 'hover:bg-slate-50/80' : 'bg-amber-50/35 hover:bg-amber-50/65') ?> <?= (! $isFresh && $rIdx < 8) ? 'rs-row-stagger' : '' ?> transition-colors"<?= (! $isFresh && $rIdx < 8) ? ' style="--stagger-i: ' . (int) $rIdx . ';"' : '' ?>>
                                        <td class="py-3 px-4">
                                            <p class="font-semibold text-slate-900 leading-snug"><?= esc($item['nama_barang']) ?></p>
                                            <?php if (! empty($item['catatan'])): ?>
                                                <p class="text-xs text-slate-500 mt-0.5 truncate max-w-[220px]" title="<?= esc($item['catatan']) ?>"><?= esc($item['catatan']) ?></p>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 px-2 text-center font-bold text-slate-900 tabular-nums"><?= (int) $item['jumlah'] ?></td>
                                        <td class="py-3 px-3">
                                            <p class="font-medium text-slate-800 leading-snug"><?= esc($item['nama_peminjam']) ?></p>
                                            <p class="text-xs text-slate-500 tabular-nums"><?= esc($formatDate($item['tgl_pinjam'])) ?></p>
                                        </td>
                                        <td class="py-3 px-3 whitespace-nowrap">
                                            <?php if ($isReturned): ?>
                                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-raja-700">
                                                    <span class="inline-flex h-5 w-5 items-center justify-center rounded bg-raja-50 text-raja-700 border border-raja-200 font-bold">Y</span>
                                                    <span>Balik</span>
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-amber-900">
                                                    <span class="inline-flex h-5 w-5 items-center justify-center rounded bg-amber-100 text-amber-900 border border-amber-300 font-bold">T</span>
                                                    <span>Belum</span>
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 px-3 text-xs whitespace-nowrap">
                                            <?php if ($isReturned): ?>
                                                <p class="font-semibold text-slate-800"><?= esc($item['validator_name'] ?: '-') ?></p>
                                                <p class="text-slate-500 tabular-nums"><?= esc($formatDate($item['tgl_balik'])) ?></p>
                                            <?php else: ?>
                                                <span class="text-slate-500">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 px-4 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center justify-end gap-1.5">
                                                <?php if (! $isReturned): ?>
                                                    <button type="button"
                                                            data-modal-open="modal-validasi"
                                                            data-action="<?= base_url('peminjaman/validasi/' . (int) $item['id']) ?>"
                                                            data-barang="<?= esc($item['nama_barang']) ?>"
                                                            data-peminjam="<?= esc($item['nama_peminjam']) ?>"
                                                            data-jumlah="<?= (int) $item['jumlah'] ?>"
                                                            data-today="<?= esc($today) ?>"
                                                            data-catatan="<?= esc($item['catatan'] ?? '') ?>"
                                                            class="min-h-[36px] px-3 py-1.5 rounded-lg border border-raja-700 bg-raja-50 hover:bg-raja-700 text-raja-700 hover:text-white text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700">
                                                        Validasi Balik
                                                    </button>
                                                <?php elseif (($user['role'] ?? 'admin') === 'owner'): ?>
                                                    <button type="button"
                                                            data-modal-open="modal-confirm"
                                                            data-action="<?= base_url('peminjaman/batal-validasi/' . (int) $item['id']) ?>"
                                                            data-title="Batalkan Validasi Balik?"
                                                            data-message="Status <?= esc($item['nama_barang']) ?> (<?= (int) $item['jumlah'] ?> unit) akan dikembalikan ke Belum Balik (T) dan stok tersedia dikurangi."
                                                            data-submit-label="Ya, Batalkan Validasi"
                                                            data-variant="warning"
                                                            class="min-h-[36px] px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-500">
                                                        Batal
                                                    </button>
                                                <?php endif; ?>

                                                <button type="button"
                                                        data-modal-open="modal-pinjam-edit"
                                                        data-action="<?= base_url('peminjaman/update/' . (int) $item['id']) ?>"
                                                        data-barang-id="<?= (int) $item['barang_id'] ?>"
                                                        data-peminjam-id="<?= (int) $item['peminjam_id'] ?>"
                                                        data-jumlah="<?= (int) $item['jumlah'] ?>"
                                                        data-tgl-pinjam="<?= esc($item['tgl_pinjam'] ?? '') ?>"
                                                        data-catatan="<?= esc($item['catatan'] ?? '') ?>"
                                                        data-status="<?= esc($item['sudah_balik']) ?>"
                                                        aria-label="Edit <?= esc($item['nama_barang']) ?>"
                                                        class="min-h-[36px] min-w-[36px] inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700">
                                                    <svg class="w-4 h-4" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                        <path d="M12 20h9"></path>
                                                        <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"></path>
                                                    </svg>
                                                </button>

                                                <?php if (($user['role'] ?? 'admin') === 'owner'): ?>
                                                    <button type="button"
                                                            data-modal-open="modal-confirm"
                                                            data-action="<?= base_url('peminjaman/delete/' . (int) $item['id']) ?>"
                                                            data-title="Hapus Catatan Aset Keluar?"
                                                            data-message="Data <?= esc($item['nama_barang']) ?> untuk <?= esc($item['nama_peminjam']) ?> akan dihapus permanen. Jika statusnya Belum Balik, stok otomatis dikembalikan."
                                                            data-submit-label="Ya, Hapus"
                                                            data-variant="danger"
                                                            aria-label="Hapus <?= esc($item['nama_barang']) ?>"
                                                            class="min-h-[36px] min-w-[36px] inline-flex items-center justify-center rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 text-red-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-600">
                                                        <svg class="w-4 h-4" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                            <path d="M3 6h18"></path>
                                                            <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"></path>
                                                            <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"></path>
                                                        </svg>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination & Count Footer -->
                    <div class="px-4 sm:px-5 py-3 border-t border-slate-100 bg-slate-50/60 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs text-slate-600">
                        <p class="tabular-nums">
                            Menampilkan <span class="font-semibold text-slate-900"><?= (int) $pg['from'] ?>-<?= (int) $pg['to'] ?></span>
                            dari <span class="font-semibold text-slate-900"><?= (int) $pg['total'] ?></span> transaksi
                        </p>

                        <?php if ((int) $pg['total_pages'] > 1): ?>
                            <nav aria-label="Navigasi halaman transaksi" class="inline-flex items-center gap-1.5">
                                <?php if ((int) $pg['page'] > 1): ?>
                                    <a href="<?= esc($buildDashboardUrl(null, null, (int) $pg['page'] - 1)) ?>"
                                       data-dashboard-ajax
                                       class="min-h-[36px] px-3 py-1.5 inline-flex items-center rounded-lg border border-slate-300 bg-white hover:bg-slate-50 font-medium text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700">
                                        Sebelumnya
                                    </a>
                                <?php endif; ?>

                                <span class="px-2.5 py-1.5 font-semibold text-slate-800 tabular-nums">
                                    Hal <?= (int) $pg['page'] ?> / <?= (int) $pg['total_pages'] ?>
                                </span>

                                <?php if ((int) $pg['page'] < (int) $pg['total_pages']): ?>
                                    <a href="<?= esc($buildDashboardUrl(null, null, (int) $pg['page'] + 1)) ?>"
                                       data-dashboard-ajax
                                       class="min-h-[36px] px-3 py-1.5 inline-flex items-center rounded-lg border border-slate-300 bg-white hover:bg-slate-50 font-medium text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700">
                                        Berikutnya
                                    </a>
                                <?php endif; ?>
                            </nav>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </div>
<?= $this->endSection() ?>

<?= $this->section('modals') ?>
    <?php if ($reopenModal !== ''): ?>
        <div data-reopen-modal="<?= esc($reopenModal) ?>" class="hidden" aria-hidden="true"></div>
    <?php endif; ?>

    <!-- Modal: Catat Aset Keluar -->
    <div id="modal-pinjam-create" role="dialog" aria-modal="true" aria-labelledby="title-pinjam-create" aria-hidden="true"
         class="rs-modal hidden fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4">
        <div data-modal-backdrop class="fixed inset-0 bg-slate-900/50"></div>

        <div data-modal-panel class="relative w-full sm:max-w-lg bg-white rounded-t-2xl sm:rounded-xl border border-slate-200 shadow-xl p-5 sm:p-6 max-h-[90vh] overflow-y-auto">
            <div class="flex items-start justify-between gap-3 mb-4">
                <div>
                    <h2 id="title-pinjam-create" class="text-lg font-bold text-slate-900">Catat Aset Keluar</h2>
                    <p class="text-xs text-slate-600 mt-0.5">Stok tersedia di Samata otomatis berkurang setelah disimpan.</p>
                </div>
                <button type="button" data-modal-close aria-label="Tutup form catat keluar"
                        class="min-h-[44px] min-w-[44px] -mt-2 -mr-2 inline-flex items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700">
                    <svg class="w-5 h-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M18 6 6 18M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <?php if ($isCreateOpen && $flashError !== ''): ?>
                <div data-modal-error-banner role="alert" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-900">
                    <?= esc($flashError) ?>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= base_url('peminjaman/store') ?>" class="space-y-4">
                <?= csrf_field() ?>

                <div>
                    <label for="create-barang-id" class="block text-sm font-medium text-slate-700 mb-1.5">Barang</label>
                    <?php $oldCreateBarang = $isCreateOpen ? (string) old('barang_id') : ''; ?>
                    <select id="create-barang-id" name="barang_id" required
                            aria-invalid="<?= ($isCreateOpen && isset($fieldErrors['barang_id'])) ? 'true' : 'false' ?>"
                            class="w-full min-h-[44px] px-3 py-2.5 rounded-lg border <?= ($isCreateOpen && isset($fieldErrors['barang_id'])) ? 'border-red-500' : 'border-slate-300' ?> bg-white text-sm text-slate-900 focus:border-raja-700 focus:outline-none focus:ring-2 focus:ring-raja-500/25">
                        <option value="">Pilih barang...</option>
                        <?php foreach ($barang_options as $b): ?>
                            <?php $habis = ((int) $b['stok_tersedia'] <= 0); ?>
                            <option value="<?= (int) $b['id'] ?>" <?= $habis ? 'disabled' : '' ?> <?= $oldCreateBarang === (string) $b['id'] ? 'selected' : '' ?>>
                                <?= esc($b['nama_barang']) ?> (Tersedia: <?= (int) $b['stok_tersedia'] ?><?= $habis ? ' - Habis' : '' ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($isCreateOpen && isset($fieldErrors['barang_id'])): ?>
                        <p data-field-error class="mt-1 text-xs text-red-700"><?= esc($fieldErrors['barang_id']) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="create-peminjam-id" class="block text-sm font-medium text-slate-700 mb-1.5">Dipinjam / Keluar Oleh</label>
                    <?php $oldCreatePeminjam = $isCreateOpen ? (string) old('peminjam_id') : ''; ?>
                    <select id="create-peminjam-id" name="peminjam_id" required
                            aria-invalid="<?= ($isCreateOpen && isset($fieldErrors['peminjam_id'])) ? 'true' : 'false' ?>"
                            class="w-full min-h-[44px] px-3 py-2.5 rounded-lg border <?= ($isCreateOpen && isset($fieldErrors['peminjam_id'])) ? 'border-red-500' : 'border-slate-300' ?> bg-white text-sm text-slate-900 focus:border-raja-700 focus:outline-none focus:ring-2 focus:ring-raja-500/25">
                        <option value="">Pilih peminjam...</option>
                        <?php foreach ($peminjam_options as $p): ?>
                            <option value="<?= (int) $p['id'] ?>" <?= $oldCreatePeminjam === (string) $p['id'] ? 'selected' : '' ?>><?= esc($p['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($isCreateOpen && isset($fieldErrors['peminjam_id'])): ?>
                        <p data-field-error class="mt-1 text-xs text-red-700"><?= esc($fieldErrors['peminjam_id']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="create-jumlah" class="block text-sm font-medium text-slate-700 mb-1.5">Jumlah Unit</label>
                        <input type="number" id="create-jumlah" name="jumlah" value="<?= esc($isCreateOpen ? (old('jumlah') ?? '1') : '1') ?>" min="1" required
                               aria-invalid="<?= ($isCreateOpen && isset($fieldErrors['jumlah'])) ? 'true' : 'false' ?>"
                               class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg border <?= ($isCreateOpen && isset($fieldErrors['jumlah'])) ? 'border-red-500' : 'border-slate-300' ?> bg-white text-sm text-slate-900 tabular-nums focus:border-raja-700 focus:outline-none focus:ring-2 focus:ring-raja-500/25">
                        <?php if ($isCreateOpen && isset($fieldErrors['jumlah'])): ?>
                            <p data-field-error class="mt-1 text-xs text-red-700"><?= esc($fieldErrors['jumlah']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label for="create-tgl-pinjam" class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Pinjam</label>
                        <input type="date" id="create-tgl-pinjam" name="tgl_pinjam" value="<?= esc($isCreateOpen ? (old('tgl_pinjam') ?? $today) : $today) ?>"
                               aria-invalid="<?= ($isCreateOpen && isset($fieldErrors['tgl_pinjam'])) ? 'true' : 'false' ?>"
                               class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg border <?= ($isCreateOpen && isset($fieldErrors['tgl_pinjam'])) ? 'border-red-500' : 'border-slate-300' ?> bg-white text-sm text-slate-900 tabular-nums focus:border-raja-700 focus:outline-none focus:ring-2 focus:ring-raja-500/25">
                        <?php if ($isCreateOpen && isset($fieldErrors['tgl_pinjam'])): ?>
                            <p data-field-error class="mt-1 text-xs text-red-700"><?= esc($fieldErrors['tgl_pinjam']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div>
                    <label for="create-catatan" class="block text-sm font-medium text-slate-700 mb-1.5">Catatan (Opsional)</label>
                    <textarea id="create-catatan" name="catatan" rows="2"
                              placeholder="Keperluan acara atau kelengkapan barang..."
                              class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 bg-white text-sm text-slate-900 placeholder:text-slate-500 focus:border-raja-700 focus:outline-none focus:ring-2 focus:ring-raja-500/25"><?= esc($isCreateOpen ? (old('catatan') ?? '') : '') ?></textarea>
                </div>

                <div class="pt-2 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
                    <button type="button" data-modal-close
                            class="w-full sm:w-auto min-h-[44px] px-4 py-2.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-sm font-medium text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-500">
                        Batal
                    </button>
                    <button type="submit" data-loading-text="Menyimpan..."
                            class="w-full sm:w-auto min-h-[44px] px-5 py-2.5 rounded-lg bg-raja-700 hover:bg-raja-800 text-white text-sm font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700 focus-visible:ring-offset-2">
                        Simpan Aset Keluar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Edit Aset Keluar -->
    <div id="modal-pinjam-edit" role="dialog" aria-modal="true" aria-labelledby="title-pinjam-edit" aria-hidden="true"
         class="rs-modal hidden fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4">
        <div data-modal-backdrop class="fixed inset-0 bg-slate-900/50"></div>

        <div data-modal-panel class="relative w-full sm:max-w-lg bg-white rounded-t-2xl sm:rounded-xl border border-slate-200 shadow-xl p-5 sm:p-6 max-h-[90vh] overflow-y-auto">
            <div class="flex items-start justify-between gap-3 mb-4">
                <div>
                    <h2 id="title-pinjam-edit" class="text-lg font-bold text-slate-900">Edit Catatan Aset</h2>
                    <p class="text-xs text-slate-600 mt-0.5">Perbarui detail peminjaman atau catatan kondisi.</p>
                </div>
                <button type="button" data-modal-close aria-label="Tutup form edit"
                        class="min-h-[44px] min-w-[44px] -mt-2 -mr-2 inline-flex items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700">
                    <svg class="w-5 h-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M18 6 6 18M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <?php if ($isEditOpen && $flashError !== ''): ?>
                <div data-modal-error-banner role="alert" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-900">
                    <?= esc($flashError) ?>
                </div>
            <?php endif; ?>

            <p data-lock-notice class="hidden mb-4 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-900">
                Barang dan jumlah tidak bisa diubah karena sudah divalidasi balik. Batalkan validasi terlebih dahulu jika ingin mengubahnya.
            </p>

            <form method="post" action="<?= esc($isEditOpen ? $reopenAction : '') ?>" class="space-y-4">
                <?= csrf_field() ?>

                <div>
                    <label for="edit-barang-id" class="block text-sm font-medium text-slate-700 mb-1.5">Barang</label>
                    <?php $oldEditBarang = $isEditOpen ? (string) old('barang_id') : ''; ?>
                    <select id="edit-barang-id" name="barang_id" required
                            aria-invalid="<?= ($isEditOpen && isset($fieldErrors['barang_id'])) ? 'true' : 'false' ?>"
                            class="w-full min-h-[44px] px-3 py-2.5 rounded-lg border <?= ($isEditOpen && isset($fieldErrors['barang_id'])) ? 'border-red-500' : 'border-slate-300' ?> bg-white text-sm text-slate-900 focus:border-raja-700 focus:outline-none focus:ring-2 focus:ring-raja-500/25">
                        <?php foreach ($barang_options as $b): ?>
                            <option value="<?= (int) $b['id'] ?>" <?= $oldEditBarang === (string) $b['id'] ? 'selected' : '' ?>>
                                <?= esc($b['nama_barang']) ?> (Tersedia: <?= (int) $b['stok_tersedia'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($isEditOpen && isset($fieldErrors['barang_id'])): ?>
                        <p data-field-error class="mt-1 text-xs text-red-700"><?= esc($fieldErrors['barang_id']) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="edit-peminjam-id" class="block text-sm font-medium text-slate-700 mb-1.5">Dipinjam / Keluar Oleh</label>
                    <?php $oldEditPeminjam = $isEditOpen ? (string) old('peminjam_id') : ''; ?>
                    <select id="edit-peminjam-id" name="peminjam_id" required
                            aria-invalid="<?= ($isEditOpen && isset($fieldErrors['peminjam_id'])) ? 'true' : 'false' ?>"
                            class="w-full min-h-[44px] px-3 py-2.5 rounded-lg border <?= ($isEditOpen && isset($fieldErrors['peminjam_id'])) ? 'border-red-500' : 'border-slate-300' ?> bg-white text-sm text-slate-900 focus:border-raja-700 focus:outline-none focus:ring-2 focus:ring-raja-500/25">
                        <?php foreach ($peminjam_options as $p): ?>
                            <option value="<?= (int) $p['id'] ?>" <?= $oldEditPeminjam === (string) $p['id'] ? 'selected' : '' ?>><?= esc($p['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($isEditOpen && isset($fieldErrors['peminjam_id'])): ?>
                        <p data-field-error class="mt-1 text-xs text-red-700"><?= esc($fieldErrors['peminjam_id']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="edit-jumlah" class="block text-sm font-medium text-slate-700 mb-1.5">Jumlah Unit</label>
                        <input type="number" id="edit-jumlah" name="jumlah" value="<?= esc($isEditOpen ? (old('jumlah') ?? '1') : '') ?>" min="1" required
                               aria-invalid="<?= ($isEditOpen && isset($fieldErrors['jumlah'])) ? 'true' : 'false' ?>"
                               class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg border <?= ($isEditOpen && isset($fieldErrors['jumlah'])) ? 'border-red-500' : 'border-slate-300' ?> bg-white text-sm text-slate-900 tabular-nums focus:border-raja-700 focus:outline-none focus:ring-2 focus:ring-raja-500/25">
                        <?php if ($isEditOpen && isset($fieldErrors['jumlah'])): ?>
                            <p data-field-error class="mt-1 text-xs text-red-700"><?= esc($fieldErrors['jumlah']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label for="edit-tgl-pinjam" class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Pinjam</label>
                        <input type="date" id="edit-tgl-pinjam" name="tgl_pinjam" value="<?= esc($isEditOpen ? (old('tgl_pinjam') ?? '') : '') ?>"
                               aria-invalid="<?= ($isEditOpen && isset($fieldErrors['tgl_pinjam'])) ? 'true' : 'false' ?>"
                               class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg border <?= ($isEditOpen && isset($fieldErrors['tgl_pinjam'])) ? 'border-red-500' : 'border-slate-300' ?> bg-white text-sm text-slate-900 tabular-nums focus:border-raja-700 focus:outline-none focus:ring-2 focus:ring-raja-500/25">
                        <?php if ($isEditOpen && isset($fieldErrors['tgl_pinjam'])): ?>
                            <p data-field-error class="mt-1 text-xs text-red-700"><?= esc($fieldErrors['tgl_pinjam']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div>
                    <label for="edit-catatan" class="block text-sm font-medium text-slate-700 mb-1.5">Catatan</label>
                    <textarea id="edit-catatan" name="catatan" rows="2"
                              placeholder="Catatan atau kondisi barang..."
                              class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 bg-white text-sm text-slate-900 placeholder:text-slate-500 focus:border-raja-700 focus:outline-none focus:ring-2 focus:ring-raja-500/25"><?= esc($isEditOpen ? (old('catatan') ?? '') : '') ?></textarea>
                </div>

                <div class="pt-2 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
                    <button type="button" data-modal-close
                            class="w-full sm:w-auto min-h-[44px] px-4 py-2.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-sm font-medium text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-500">
                        Batal
                    </button>
                    <button type="submit" data-loading-text="Menyimpan..."
                            class="w-full sm:w-auto min-h-[44px] px-5 py-2.5 rounded-lg bg-raja-700 hover:bg-raja-800 text-white text-sm font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700 focus-visible:ring-offset-2">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Validasi Balik -->
    <div id="modal-validasi" role="dialog" aria-modal="true" aria-labelledby="title-validasi" aria-hidden="true"
         class="rs-modal hidden fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4">
        <div data-modal-backdrop class="fixed inset-0 bg-slate-900/50"></div>

        <div data-modal-panel class="relative w-full sm:max-w-md bg-white rounded-t-2xl sm:rounded-xl border border-slate-200 shadow-xl p-5 sm:p-6 max-h-[90vh] overflow-y-auto">
            <div class="flex items-start justify-between gap-3 mb-4">
                <div>
                    <div class="flex items-center gap-2">
                        <h2 id="title-validasi" class="text-lg font-bold text-slate-900">Validasi Barang Balik</h2>
                        <span class="inline-flex h-5 w-5 items-center justify-center rounded bg-raja-50 text-raja-700 border border-raja-200 text-xs font-bold">Y</span>
                    </div>
                    <p class="text-xs text-slate-600 mt-0.5">Validator tercatat otomatis sebagai <strong class="text-slate-800"><?= esc($user['name'] ?? 'Admin') ?></strong>.</p>
                </div>
                <button type="button" data-modal-close aria-label="Tutup form validasi balik"
                        class="min-h-[44px] min-w-[44px] -mt-2 -mr-2 inline-flex items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700">
                    <svg class="w-5 h-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M18 6 6 18M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <?php if ($isValidasiOpen && $flashError !== ''): ?>
                <div data-modal-error-banner role="alert" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-900">
                    <?= esc($flashError) ?>
                </div>
            <?php endif; ?>

            <div class="border-y border-slate-200 py-3 mb-4 space-y-0.5 text-sm">
                <p class="font-bold text-slate-900" data-field="nama_barang"><?= esc($reopenValidasiItem['nama_barang'] ?? '-') ?></p>
                <p class="text-xs text-slate-600">
                    Peminjam: <span class="font-semibold text-slate-800" data-field="nama_peminjam"><?= esc($reopenValidasiItem['nama_peminjam'] ?? '-') ?></span>
                    (<span class="tabular-nums" data-field="jumlah"><?= (int) ($reopenValidasiItem['jumlah'] ?? 1) ?> unit</span>)
                </p>
            </div>

            <form method="post" action="<?= esc($isValidasiOpen ? $reopenAction : '') ?>" class="space-y-4">
                <?= csrf_field() ?>

                <div>
                    <label for="validasi-tgl-balik" class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Balik</label>
                    <input type="date" id="validasi-tgl-balik" name="tgl_balik" value="<?= esc($isValidasiOpen ? (old('tgl_balik') ?? $today) : $today) ?>" required
                           aria-invalid="<?= ($isValidasiOpen && isset($fieldErrors['tgl_balik'])) ? 'true' : 'false' ?>"
                           class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg border <?= ($isValidasiOpen && isset($fieldErrors['tgl_balik'])) ? 'border-red-500' : 'border-slate-300' ?> bg-white text-sm text-slate-900 tabular-nums focus:border-raja-700 focus:outline-none focus:ring-2 focus:ring-raja-500/25">
                    <?php if ($isValidasiOpen && isset($fieldErrors['tgl_balik'])): ?>
                        <p data-field-error class="mt-1 text-xs text-red-700"><?= esc($fieldErrors['tgl_balik']) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="validasi-catatan" class="block text-sm font-medium text-slate-700 mb-1.5">Catatan Kondisi / Minus (Opsional)</label>
                    <textarea id="validasi-catatan" name="catatan" rows="2"
                              placeholder="Misal: aman, atau baterai minus 1..."
                              class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 bg-white text-sm text-slate-900 placeholder:text-slate-500 focus:border-raja-700 focus:outline-none focus:ring-2 focus:ring-raja-500/25"><?= esc($isValidasiOpen ? (old('catatan') ?? '') : '') ?></textarea>
                </div>

                <div class="pt-2 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
                    <button type="button" data-modal-close
                            class="w-full sm:w-auto min-h-[44px] px-4 py-2.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-sm font-medium text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-500">
                        Batal
                    </button>
                    <button type="submit" data-loading-text="Memvalidasi..."
                            class="w-full sm:w-auto min-h-[44px] px-5 py-2.5 rounded-lg bg-raja-700 hover:bg-raja-800 text-white text-sm font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700 focus-visible:ring-offset-2">
                        Konfirmasi Barang Balik
                    </button>
                </div>
            </form>
        </div>
    </div>
<?= $this->endSection() ?>
