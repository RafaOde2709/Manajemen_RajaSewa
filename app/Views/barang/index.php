<?= $this->extend('layouts/app') ?>

<?php
$searchQuery     = $filters['search'] ?? '';
$kondisiFilter   = $filters['kondisi'] ?? 'all';
$kategoriFilter  = $filters['kategori'] ?? 'all';
$kategoriOptions = $kategori_options ?? [];
$hasFilter       = ($searchQuery !== '' || $kondisiFilter !== 'all' || $kategoriFilter !== 'all');
$reopenModal     = (string) (session()->getFlashdata('modal') ?? '');
$reopenAction    = (string) (session()->getFlashdata('modal_action') ?? '');
$fieldErrors     = session()->getFlashdata('errors') ?? [];
$flashError      = (string) (session()->getFlashdata('error') ?? '');
$isCreateOpen    = ($reopenModal === 'modal-barang-create');
$isEditOpen      = ($reopenModal === 'modal-barang-edit');

$kondisiBadge = static function (string $kondisi): array {
    return match ($kondisi) {
        'rusak_ringan' => ['Rusak Ringan', 'bg-amber-100 text-amber-900 border-amber-300'],
        'perbaikan'    => ['Perbaikan', 'bg-red-50 text-red-800 border-red-200'],
        default        => ['Baik', 'bg-raja-50 text-raja-700 border-raja-200'],
    };
};

$matchesFilter = static function (array $b) use ($searchQuery, $kondisiFilter, $kategoriFilter): bool {
    if ($kondisiFilter !== 'all' && (string) ($b['kondisi'] ?? '') !== $kondisiFilter) {
        return false;
    }
    $itemKategori = trim((string) ($b['kategori'] ?? ''));
    if ($kategoriFilter !== 'all' && strcasecmp($itemKategori, $kategoriFilter) !== 0) {
        return false;
    }
    if ($searchQuery !== '') {
        $haystack = strtolower(
            ($b['nama_barang'] ?? '') . ' ' . ($b['kode_barang'] ?? '') . ' ' . $itemKategori . ' ' . ($b['catatan'] ?? '')
        );
        if (! str_contains($haystack, strtolower($searchQuery))) {
            return false;
        }
    }
    return true;
};

$totalBarangCount   = count($barang_list);
$visibleBarangCount = 0;
foreach ($barang_list as $bCheck) {
    if ($matchesFilter($bCheck)) {
        $visibleBarangCount++;
    }
}
?>

<?= $this->section('content') ?>
    <!-- Page Header -->
    <div class="rs-enter rs-enter-1 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Master Barang</h1>
            <p class="text-sm text-slate-600 mt-0.5">Kelola daftar inventaris aset dan pantau stok tersedia di gudang Samata.</p>
        </div>

        <button type="button"
                data-modal-open="modal-barang-create"
                class="w-full sm:w-auto min-h-[44px] px-4 py-2.5 rounded-lg bg-raja-700 hover:bg-raja-800 text-white text-sm font-semibold inline-flex items-center justify-center gap-2 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700 focus-visible:ring-offset-2 shrink-0">
            <svg class="w-4 h-4" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5 12h14"></path>
                <path d="M12 5v14"></path>
            </svg>
            <span>Tambah Barang</span>
        </button>
    </div>

    <!-- Filter Bar (instant client-side filtering with SSR fallback) -->
    <section aria-label="Pencarian dan Filter Barang" class="rs-enter rs-enter-2 rounded-xl border border-slate-200 bg-white p-3 mb-4 space-y-2.5" data-barang-filter-root>
        <form method="get" action="<?= base_url('barang') ?>" data-barang-filter-form class="flex flex-col sm:flex-row gap-2.5">
            <div class="relative flex-1">
                <label for="barang-search" class="sr-only">Cari nama, kode, atau kategori barang</label>
                <svg class="w-4 h-4 text-slate-500 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"></circle>
                    <path d="m21 21-4.3-4.3"></path>
                </svg>
                <input type="search" id="barang-search" name="search" value="<?= esc($searchQuery) ?>"
                       placeholder="Cari nama, kode, atau kategori barang..."
                       class="w-full min-h-[44px] pl-10 pr-3.5 py-2 rounded-lg border border-slate-300 bg-white text-sm text-slate-900 placeholder:text-slate-500 focus:border-raja-700 focus:outline-none focus:ring-2 focus:ring-raja-500/25">
            </div>

            <?php if (! empty($kategoriOptions)): ?>
                <div class="sm:w-44">
                    <label for="barang-kategori" class="sr-only">Filter kategori barang</label>
                    <select id="barang-kategori" name="kategori"
                            class="w-full min-h-[44px] px-3 py-2 rounded-lg border border-slate-300 bg-white text-sm text-slate-900 focus:border-raja-700 focus:outline-none focus:ring-2 focus:ring-raja-500/25">
                        <option value="all" <?= $kategoriFilter === 'all' ? 'selected' : '' ?>>Semua Kategori</option>
                        <?php foreach ($kategoriOptions as $katOpt): ?>
                            <option value="<?= esc($katOpt) ?>" <?= strcasecmp($kategoriFilter, $katOpt) === 0 ? 'selected' : '' ?>><?= esc($katOpt) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="sm:w-44">
                <label for="barang-kondisi" class="sr-only">Filter kondisi barang</label>
                <select id="barang-kondisi" name="kondisi"
                        class="w-full min-h-[44px] px-3 py-2 rounded-lg border border-slate-300 bg-white text-sm text-slate-900 focus:border-raja-700 focus:outline-none focus:ring-2 focus:ring-raja-500/25">
                    <option value="all" <?= $kondisiFilter === 'all' ? 'selected' : '' ?>>Semua Kondisi</option>
                    <option value="baik" <?= $kondisiFilter === 'baik' ? 'selected' : '' ?>>Baik</option>
                    <option value="rusak_ringan" <?= $kondisiFilter === 'rusak_ringan' ? 'selected' : '' ?>>Rusak Ringan</option>
                    <option value="perbaikan" <?= $kondisiFilter === 'perbaikan' ? 'selected' : '' ?>>Perbaikan</option>
                </select>
            </div>

            <div class="flex items-center gap-2">
                <button type="submit"
                        class="flex-1 sm:flex-none min-h-[44px] px-4 py-2 rounded-lg bg-raja-700 hover:bg-raja-800 text-white text-sm font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700 focus-visible:ring-offset-2">
                    Terapkan
                </button>
                <button type="button"
                        data-barang-reset
                        class="<?= $hasFilter ? '' : 'hidden ' ?>min-h-[44px] px-3.5 py-2 inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-sm font-medium text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-500">
                    Reset
                </button>
            </div>
        </form>

        <?php if (! empty($kategoriOptions)): ?>
            <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100">
                <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Pilih cepat kategori barang">
                    <button type="button"
                            data-kategori-chip="all"
                            aria-pressed="<?= $kategoriFilter === 'all' ? 'true' : 'false' ?>"
                            class="min-h-[34px] px-3 py-1 rounded-lg text-xs font-semibold border transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700 <?= $kategoriFilter === 'all' ? 'bg-raja-700 text-white border-raja-700' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100' ?>">
                        Semua
                    </button>
                    <?php foreach ($kategoriOptions as $katOpt): ?>
                        <?php $isKatActive = (strcasecmp($kategoriFilter, $katOpt) === 0); ?>
                        <button type="button"
                                data-kategori-chip="<?= esc($katOpt) ?>"
                                aria-pressed="<?= $isKatActive ? 'true' : 'false' ?>"
                                class="min-h-[34px] px-3 py-1 rounded-lg text-xs font-semibold border transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700 <?= $isKatActive ? 'bg-raja-700 text-white border-raja-700' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100' ?>">
                            <?= esc($katOpt) ?>
                        </button>
                    <?php endforeach; ?>
                </div>

                <p class="text-xs text-slate-600 tabular-nums shrink-0" data-barang-count data-total="<?= $totalBarangCount ?>">
                    Menampilkan <span class="font-semibold text-slate-900" data-barang-visible><?= $visibleBarangCount ?></span> dari <span class="font-semibold text-slate-900"><?= $totalBarangCount ?></span> barang
                </p>
            </div>
        <?php endif; ?>
    </section>

    <!-- Data Section -->
    <?php if (empty($barang_list)): ?>
        <div class="rounded-xl border border-slate-200 bg-white px-6 py-12 text-center">
            <h2 class="text-base font-semibold text-slate-900">Belum ada data barang</h2>
            <p class="text-sm text-slate-600 mt-1 max-w-md mx-auto">Tambahkan daftar alat dan inventaris Samata agar bisa dipilih saat mencatat aset keluar.</p>
            <button type="button" data-modal-open="modal-barang-create"
                    class="mt-5 inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 rounded-lg bg-raja-700 hover:bg-raja-800 text-white text-sm font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700 focus-visible:ring-offset-2">
                Tambah Barang
            </button>
        </div>
    <?php else: ?>
        <!-- Live Filter Empty State -->
        <div data-barang-empty class="<?= $visibleBarangCount === 0 ? '' : 'hidden ' ?>rounded-xl border border-slate-200 bg-white px-6 py-12 text-center mb-4">
            <h2 class="text-base font-semibold text-slate-900">Barang tidak ditemukan</h2>
            <p class="text-sm text-slate-600 mt-1 max-w-md mx-auto">Tidak ada barang yang cocok dengan pencarian, kategori, atau filter kondisi saat ini.</p>
            <button type="button" data-barang-reset
                    class="mt-5 inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-sm font-semibold text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700">
                Reset Filter
            </button>
        </div>

        <!-- Mobile & Tablet Responsive Card List (< lg) -->
        <div data-barang-mobile-list class="<?= $visibleBarangCount === 0 ? 'hidden ' : '' ?>grid grid-cols-1 sm:grid-cols-2 gap-3 lg:hidden">
            <?php foreach ($barang_list as $b): ?>
                <?php
                [$kondisiLabel, $kondisiClass] = $kondisiBadge((string) $b['kondisi']);
                $stokTersedia = (int) $b['stok_tersedia'];
                $stokTotal    = (int) $b['stok_total'];
                $itemKat      = trim((string) ($b['kategori'] ?? ''));
                $itemSearch   = strtolower(($b['nama_barang'] ?? '') . ' ' . ($b['kode_barang'] ?? '') . ' ' . $itemKat . ' ' . ($b['catatan'] ?? ''));
                $isVisible    = $matchesFilter($b);
                ?>
                <article data-barang-item="card"
                         data-search="<?= esc($itemSearch) ?>"
                         data-kondisi="<?= esc($b['kondisi']) ?>"
                         data-kategori="<?= esc(strtolower($itemKat)) ?>"
                         class="<?= $isVisible ? '' : 'hidden ' ?>rounded-xl border border-slate-200 bg-white p-4 flex flex-col justify-between gap-3">
                    <div class="space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-xs font-medium text-slate-500">
                                    <?= esc($b['kode_barang'] ?: 'Tanpa Kode') ?>
                                    <?= $b['kategori'] ? ' / ' . esc($b['kategori']) : '' ?>
                                </p>
                                <h2 class="text-base font-bold text-slate-900 break-words mt-0.5"><?= esc($b['nama_barang']) ?></h2>
                            </div>
                            <span class="shrink-0 inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold border <?= $kondisiClass ?>">
                                <?= esc($kondisiLabel) ?>
                            </span>
                        </div>

                        <div class="flex items-center justify-between pt-2 border-t border-slate-100 text-xs">
                            <span class="text-slate-600 font-medium">Stok Tersedia</span>
                            <span class="font-bold tabular-nums <?= $stokTersedia <= 0 ? 'text-red-700' : 'text-raja-700' ?>">
                                <?= $stokTersedia ?> / <?= $stokTotal ?> unit
                            </span>
                        </div>

                        <?php if (! empty($b['catatan'])): ?>
                            <p class="text-xs text-slate-600"><?= esc($b['catatan']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center gap-2">
                        <button type="button"
                                data-modal-open="modal-barang-edit"
                                data-action="<?= base_url('barang/update/' . (int) $b['id']) ?>"
                                data-kode="<?= esc($b['kode_barang'] ?? '') ?>"
                                data-nama="<?= esc($b['nama_barang']) ?>"
                                data-kategori="<?= esc($b['kategori'] ?? '') ?>"
                                data-stok="<?= $stokTotal ?>"
                                data-kondisi="<?= esc($b['kondisi']) ?>"
                                data-catatan="<?= esc($b['catatan'] ?? '') ?>"
                                class="flex-1 min-h-[44px] px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-sm font-semibold text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700">
                            Edit Barang
                        </button>

                        <?php if (($user['role'] ?? 'admin') === 'owner'): ?>
                            <button type="button"
                                    data-modal-open="modal-confirm"
                                    data-action="<?= base_url('barang/delete/' . (int) $b['id']) ?>"
                                    data-title="Hapus Barang?"
                                    data-message="Hapus <?= esc($b['nama_barang']) ?> dari Master Barang? Barang yang masih dipinjam atau punya riwayat transaksi akan ditolak."
                                    data-submit-label="Ya, Hapus"
                                    data-variant="danger"
                                    aria-label="Hapus <?= esc($b['nama_barang']) ?>"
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

        <!-- Desktop Table (>= lg) -->
        <div data-barang-desktop-table class="<?= $visibleBarangCount === 0 ? 'hidden ' : 'hidden lg:block ' ?>rs-enter rs-enter-3 rounded-xl border border-slate-200 bg-white overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                            <th scope="col" class="py-3 px-3.5">Kode</th>
                            <th scope="col" class="py-3 px-3.5">Nama Barang</th>
                            <th scope="col" class="py-3 px-3.5">Kategori</th>
                            <th scope="col" class="py-3 px-3.5 text-center">Stok (Tersedia / Total)</th>
                            <th scope="col" class="py-3 px-3.5">Kondisi</th>
                            <th scope="col" class="py-3 px-3.5">Catatan</th>
                            <th scope="col" class="py-3 px-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 text-sm">
                        <?php foreach ($barang_list as $b): ?>
                            <?php
                            [$kondisiLabel, $kondisiClass] = $kondisiBadge((string) $b['kondisi']);
                            $stokTersedia = (int) $b['stok_tersedia'];
                            $stokTotal    = (int) $b['stok_total'];
                            $itemKat      = trim((string) ($b['kategori'] ?? ''));
                            $itemSearch   = strtolower(($b['nama_barang'] ?? '') . ' ' . ($b['kode_barang'] ?? '') . ' ' . $itemKat . ' ' . ($b['catatan'] ?? ''));
                            $isVisible    = $matchesFilter($b);
                            ?>
                            <tr data-barang-item="row"
                                data-search="<?= esc($itemSearch) ?>"
                                data-kondisi="<?= esc($b['kondisi']) ?>"
                                data-kategori="<?= esc(strtolower($itemKat)) ?>"
                                class="<?= $isVisible ? '' : 'hidden ' ?>hover:bg-slate-50/70 transition-colors">
                                <td class="py-2.5 px-3.5 text-xs font-medium text-slate-600 tabular-nums"><?= esc($b['kode_barang'] ?: '-') ?></td>
                                <td class="py-2.5 px-3.5 font-semibold text-slate-900"><?= esc($b['nama_barang']) ?></td>
                                <td class="py-2.5 px-3.5 text-slate-600"><?= esc($b['kategori'] ?: '-') ?></td>
                                <td class="py-2.5 px-3.5 text-center tabular-nums">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold <?= $stokTersedia <= 0 ? 'bg-red-50 text-red-700 border border-red-200' : 'bg-slate-100 text-slate-800' ?>">
                                        <?= $stokTersedia ?> / <?= $stokTotal ?>
                                    </span>
                                </td>
                                <td class="py-2.5 px-3.5">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold border <?= $kondisiClass ?>">
                                        <?= esc($kondisiLabel) ?>
                                    </span>
                                </td>
                                <td class="py-2.5 px-3.5 text-xs text-slate-600 max-w-[220px]">
                                    <?= $b['catatan'] ? esc($b['catatan']) : '<span class="text-slate-500">-</span>' ?>
                                </td>
                                <td class="py-2.5 px-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <button type="button"
                                                data-modal-open="modal-barang-edit"
                                                data-action="<?= base_url('barang/update/' . (int) $b['id']) ?>"
                                                data-kode="<?= esc($b['kode_barang'] ?? '') ?>"
                                                data-nama="<?= esc($b['nama_barang']) ?>"
                                                data-kategori="<?= esc($b['kategori'] ?? '') ?>"
                                                data-stok="<?= $stokTotal ?>"
                                                data-kondisi="<?= esc($b['kondisi']) ?>"
                                                data-catatan="<?= esc($b['catatan'] ?? '') ?>"
                                                aria-label="Edit <?= esc($b['nama_barang']) ?>"
                                                class="min-h-[38px] px-3 py-1.5 inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-medium text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700">
                                            Edit
                                        </button>

                                        <?php if (($user['role'] ?? 'admin') === 'owner'): ?>
                                            <button type="button"
                                                    data-modal-open="modal-confirm"
                                                    data-action="<?= base_url('barang/delete/' . (int) $b['id']) ?>"
                                                    data-title="Hapus Barang?"
                                                    data-message="Hapus <?= esc($b['nama_barang']) ?> dari Master Barang? Barang yang masih dipinjam atau punya riwayat transaksi akan ditolak."
                                                    data-submit-label="Ya, Hapus"
                                                    data-variant="danger"
                                                    aria-label="Hapus <?= esc($b['nama_barang']) ?>"
                                                    class="min-h-[38px] min-w-[38px] inline-flex items-center justify-center rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 text-red-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-600">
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
        </div>
    <?php endif; ?>
<?= $this->endSection() ?>

<?= $this->section('modals') ?>
    <?php if ($reopenModal !== ''): ?>
        <div data-reopen-modal="<?= esc($reopenModal) ?>" class="hidden" aria-hidden="true"></div>
    <?php endif; ?>

    <!-- Modal: Tambah Barang -->
    <div id="modal-barang-create" role="dialog" aria-modal="true" aria-labelledby="title-barang-create" aria-hidden="true"
         class="rs-modal hidden fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4">
        <div data-modal-backdrop class="fixed inset-0 bg-slate-900/50"></div>

        <div data-modal-panel class="relative w-full sm:max-w-lg bg-white rounded-t-2xl sm:rounded-xl border border-slate-200 shadow-xl p-5 sm:p-6 max-h-[90vh] overflow-y-auto">
            <div class="flex items-start justify-between gap-3 mb-4">
                <div>
                    <h2 id="title-barang-create" class="text-lg font-bold text-slate-900">Tambah Barang</h2>
                    <p class="text-xs text-slate-600 mt-0.5">Tambahkan aset inventaris baru di gudang Samata.</p>
                </div>
                <button type="button" data-modal-close aria-label="Tutup form tambah barang"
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

            <form method="post" action="<?= base_url('barang/store') ?>" class="space-y-4">
                <?= csrf_field() ?>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="barang-create-kode" class="block text-sm font-medium text-slate-700 mb-1.5">Kode Barang (Opsional)</label>
                        <input type="text" id="barang-create-kode" name="kode_barang" maxlength="30"
                               value="<?= esc($isCreateOpen ? (old('kode_barang') ?? '') : '') ?>"
                               placeholder="Misal: RS-008"
                               aria-invalid="<?= ($isCreateOpen && isset($fieldErrors['kode_barang'])) ? 'true' : 'false' ?>"
                               class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg border <?= ($isCreateOpen && isset($fieldErrors['kode_barang'])) ? 'border-red-500' : 'border-slate-300' ?> bg-white text-sm text-slate-900 placeholder:text-slate-500 focus:border-raja-700 focus:outline-none focus:ring-2 focus:ring-raja-500/25">
                        <?php if ($isCreateOpen && isset($fieldErrors['kode_barang'])): ?>
                            <p data-field-error class="mt-1 text-xs text-red-700"><?= esc($fieldErrors['kode_barang']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label for="barang-create-kategori" class="block text-sm font-medium text-slate-700 mb-1.5">Kategori (Opsional)</label>
                        <input type="text" id="barang-create-kategori" name="kategori" maxlength="80"
                               value="<?= esc($isCreateOpen ? (old('kategori') ?? '') : '') ?>"
                               placeholder="Kamera, Drone, Audio..."
                               class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg border border-slate-300 bg-white text-sm text-slate-900 placeholder:text-slate-500 focus:border-raja-700 focus:outline-none focus:ring-2 focus:ring-raja-500/25">
                    </div>
                </div>

                <div>
                    <label for="barang-create-nama" class="block text-sm font-medium text-slate-700 mb-1.5">Nama Barang</label>
                    <input type="text" id="barang-create-nama" name="nama_barang" required maxlength="150"
                           value="<?= esc($isCreateOpen ? (old('nama_barang') ?? '') : '') ?>"
                           placeholder="Misal: SONY A7 MARK 3"
                           aria-invalid="<?= ($isCreateOpen && isset($fieldErrors['nama_barang'])) ? 'true' : 'false' ?>"
                           class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg border <?= ($isCreateOpen && isset($fieldErrors['nama_barang'])) ? 'border-red-500' : 'border-slate-300' ?> bg-white text-sm text-slate-900 placeholder:text-slate-500 focus:border-raja-700 focus:outline-none focus:ring-2 focus:ring-raja-500/25">
                    <?php if ($isCreateOpen && isset($fieldErrors['nama_barang'])): ?>
                        <p data-field-error class="mt-1 text-xs text-red-700"><?= esc($fieldErrors['nama_barang']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="barang-create-stok" class="block text-sm font-medium text-slate-700 mb-1.5">Stok Total</label>
                        <input type="number" id="barang-create-stok" name="stok_total"
                               value="<?= esc($isCreateOpen ? (old('stok_total') ?? '1') : '1') ?>" min="1" required
                               aria-invalid="<?= ($isCreateOpen && isset($fieldErrors['stok_total'])) ? 'true' : 'false' ?>"
                               class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg border <?= ($isCreateOpen && isset($fieldErrors['stok_total'])) ? 'border-red-500' : 'border-slate-300' ?> bg-white text-sm text-slate-900 tabular-nums focus:border-raja-700 focus:outline-none focus:ring-2 focus:ring-raja-500/25">
                        <?php if ($isCreateOpen && isset($fieldErrors['stok_total'])): ?>
                            <p data-field-error class="mt-1 text-xs text-red-700"><?= esc($fieldErrors['stok_total']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label for="barang-create-kondisi" class="block text-sm font-medium text-slate-700 mb-1.5">Kondisi</label>
                        <?php $oldCreateKondisi = $isCreateOpen ? (string) (old('kondisi') ?? 'baik') : 'baik'; ?>
                        <select id="barang-create-kondisi" name="kondisi" required
                                class="w-full min-h-[44px] px-3 py-2.5 rounded-lg border border-slate-300 bg-white text-sm text-slate-900 focus:border-raja-700 focus:outline-none focus:ring-2 focus:ring-raja-500/25">
                            <option value="baik" <?= $oldCreateKondisi === 'baik' ? 'selected' : '' ?>>Baik</option>
                            <option value="rusak_ringan" <?= $oldCreateKondisi === 'rusak_ringan' ? 'selected' : '' ?>>Rusak Ringan</option>
                            <option value="perbaikan" <?= $oldCreateKondisi === 'perbaikan' ? 'selected' : '' ?>>Perbaikan</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="barang-create-catatan" class="block text-sm font-medium text-slate-700 mb-1.5">Catatan (Opsional)</label>
                    <textarea id="barang-create-catatan" name="catatan" rows="2" placeholder="Keterangan kelengkapan atau kondisi..."
                              class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 bg-white text-sm text-slate-900 placeholder:text-slate-500 focus:border-raja-700 focus:outline-none focus:ring-2 focus:ring-raja-500/25"><?= esc($isCreateOpen ? (old('catatan') ?? '') : '') ?></textarea>
                </div>

                <div class="pt-2 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
                    <button type="button" data-modal-close
                            class="w-full sm:w-auto min-h-[44px] px-4 py-2.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-sm font-medium text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-500">
                        Batal
                    </button>
                    <button type="submit" data-loading-text="Menyimpan..."
                            class="w-full sm:w-auto min-h-[44px] px-5 py-2.5 rounded-lg bg-raja-700 hover:bg-raja-800 text-white text-sm font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700 focus-visible:ring-offset-2">
                        Simpan Barang
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Edit Barang -->
    <div id="modal-barang-edit" role="dialog" aria-modal="true" aria-labelledby="title-barang-edit" aria-hidden="true"
         class="rs-modal hidden fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4">
        <div data-modal-backdrop class="fixed inset-0 bg-slate-900/50"></div>

        <div data-modal-panel class="relative w-full sm:max-w-lg bg-white rounded-t-2xl sm:rounded-xl border border-slate-200 shadow-xl p-5 sm:p-6 max-h-[90vh] overflow-y-auto">
            <div class="flex items-start justify-between gap-3 mb-4">
                <div>
                    <h2 id="title-barang-edit" class="text-lg font-bold text-slate-900">Edit Barang</h2>
                    <p class="text-xs text-slate-600 mt-0.5">Perbarui informasi atau stok total aset.</p>
                </div>
                <button type="button" data-modal-close aria-label="Tutup form edit barang"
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

            <form method="post" action="<?= esc($isEditOpen ? $reopenAction : '') ?>" class="space-y-4">
                <?= csrf_field() ?>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="barang-edit-kode" class="block text-sm font-medium text-slate-700 mb-1.5">Kode Barang</label>
                        <input type="text" id="barang-edit-kode" name="kode_barang" maxlength="30"
                               value="<?= esc($isEditOpen ? (old('kode_barang') ?? '') : '') ?>"
                               aria-invalid="<?= ($isEditOpen && isset($fieldErrors['kode_barang'])) ? 'true' : 'false' ?>"
                               class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg border <?= ($isEditOpen && isset($fieldErrors['kode_barang'])) ? 'border-red-500' : 'border-slate-300' ?> bg-white text-sm text-slate-900 focus:border-raja-700 focus:outline-none focus:ring-2 focus:ring-raja-500/25">
                        <?php if ($isEditOpen && isset($fieldErrors['kode_barang'])): ?>
                            <p data-field-error class="mt-1 text-xs text-red-700"><?= esc($fieldErrors['kode_barang']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label for="barang-edit-kategori" class="block text-sm font-medium text-slate-700 mb-1.5">Kategori</label>
                        <input type="text" id="barang-edit-kategori" name="kategori" maxlength="80"
                               value="<?= esc($isEditOpen ? (old('kategori') ?? '') : '') ?>"
                               class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg border border-slate-300 bg-white text-sm text-slate-900 focus:border-raja-700 focus:outline-none focus:ring-2 focus:ring-raja-500/25">
                    </div>
                </div>

                <div>
                    <label for="barang-edit-nama" class="block text-sm font-medium text-slate-700 mb-1.5">Nama Barang</label>
                    <input type="text" id="barang-edit-nama" name="nama_barang" required maxlength="150"
                           value="<?= esc($isEditOpen ? (old('nama_barang') ?? '') : '') ?>"
                           aria-invalid="<?= ($isEditOpen && isset($fieldErrors['nama_barang'])) ? 'true' : 'false' ?>"
                           class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg border <?= ($isEditOpen && isset($fieldErrors['nama_barang'])) ? 'border-red-500' : 'border-slate-300' ?> bg-white text-sm text-slate-900 focus:border-raja-700 focus:outline-none focus:ring-2 focus:ring-raja-500/25">
                    <?php if ($isEditOpen && isset($fieldErrors['nama_barang'])): ?>
                        <p data-field-error class="mt-1 text-xs text-red-700"><?= esc($fieldErrors['nama_barang']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="barang-edit-stok" class="block text-sm font-medium text-slate-700 mb-1.5">Stok Total</label>
                        <input type="number" id="barang-edit-stok" name="stok_total" min="1" required
                               value="<?= esc($isEditOpen ? (old('stok_total') ?? '1') : '') ?>"
                               aria-invalid="<?= ($isEditOpen && isset($fieldErrors['stok_total'])) ? 'true' : 'false' ?>"
                               class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg border <?= ($isEditOpen && isset($fieldErrors['stok_total'])) ? 'border-red-500' : 'border-slate-300' ?> bg-white text-sm text-slate-900 tabular-nums focus:border-raja-700 focus:outline-none focus:ring-2 focus:ring-raja-500/25">
                        <?php if ($isEditOpen && isset($fieldErrors['stok_total'])): ?>
                            <p data-field-error class="mt-1 text-xs text-red-700"><?= esc($fieldErrors['stok_total']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label for="barang-edit-kondisi" class="block text-sm font-medium text-slate-700 mb-1.5">Kondisi</label>
                        <?php $oldEditKondisi = $isEditOpen ? (string) (old('kondisi') ?? 'baik') : 'baik'; ?>
                        <select id="barang-edit-kondisi" name="kondisi" required
                                class="w-full min-h-[44px] px-3 py-2.5 rounded-lg border border-slate-300 bg-white text-sm text-slate-900 focus:border-raja-700 focus:outline-none focus:ring-2 focus:ring-raja-500/25">
                            <option value="baik" <?= $oldEditKondisi === 'baik' ? 'selected' : '' ?>>Baik</option>
                            <option value="rusak_ringan" <?= $oldEditKondisi === 'rusak_ringan' ? 'selected' : '' ?>>Rusak Ringan</option>
                            <option value="perbaikan" <?= $oldEditKondisi === 'perbaikan' ? 'selected' : '' ?>>Perbaikan</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="barang-edit-catatan" class="block text-sm font-medium text-slate-700 mb-1.5">Catatan</label>
                    <textarea id="barang-edit-catatan" name="catatan" rows="2"
                              class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 bg-white text-sm text-slate-900 focus:border-raja-700 focus:outline-none focus:ring-2 focus:ring-raja-500/25"><?= esc($isEditOpen ? (old('catatan') ?? '') : '') ?></textarea>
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
<?= $this->endSection() ?>
