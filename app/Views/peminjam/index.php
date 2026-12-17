<?= $this->extend('layouts/app') ?>

<?php
$searchQuery  = $filters['search'] ?? '';
$hasFilter    = ($searchQuery !== '');
$reopenModal  = (string) (session()->getFlashdata('modal') ?? '');
$reopenAction = (string) (session()->getFlashdata('modal_action') ?? '');
$fieldErrors  = session()->getFlashdata('errors') ?? [];
$flashError   = (string) (session()->getFlashdata('error') ?? '');
$isCreateOpen = ($reopenModal === 'modal-peminjam-create');
$isEditOpen   = ($reopenModal === 'modal-peminjam-edit');

$toWaUrl = static function (?string $phone): ?string {
    if (! $phone) {
        return null;
    }
    $digits = preg_replace('/\D+/', '', $phone);
    if ($digits === '' || strlen($digits) < 8) {
        return null;
    }
    if (str_starts_with($digits, '0')) {
        $digits = '62' . substr($digits, 1);
    }
    return 'https://wa.me/' . $digits;
};

$matchesPeminjam = static function (array $p) use ($searchQuery): bool {
    if ($searchQuery === '') {
        return true;
    }
    $haystack = strtolower(($p['nama'] ?? '') . ' ' . ($p['no_hp'] ?? '') . ' ' . ($p['keterangan'] ?? ''));
    return str_contains($haystack, strtolower($searchQuery));
};

$visiblePeminjamCount = 0;
foreach ($peminjam_list as $pCheck) {
    if ($matchesPeminjam($pCheck)) {
        $visiblePeminjamCount++;
    }
}
?>

<?= $this->section('content') ?>
    <!-- Page Header -->
    <div class="rs-enter rs-enter-1 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Master Peminjam</h1>
            <p class="text-sm text-slate-600 mt-0.5">Kelola daftar kru, staf, atau penyewa yang mengambil barang dari Samata.</p>
        </div>

        <button type="button"
                data-modal-open="modal-peminjam-create"
                class="w-full sm:w-auto min-h-[44px] px-4 py-2.5 rounded-lg bg-raja-700 hover:bg-raja-800 text-white text-sm font-semibold inline-flex items-center justify-center gap-2 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700 focus-visible:ring-offset-2 shrink-0">
            <svg class="w-4 h-4" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5 12h14"></path>
                <path d="M12 5v14"></path>
            </svg>
            <span>Tambah Peminjam</span>
        </button>
    </div>

    <!-- Search Toolbar (instant client-side search with SSR fallback) -->
    <section aria-label="Pencarian Peminjam" class="rs-enter rs-enter-2 rounded-xl border border-slate-200 bg-white p-3 mb-4" data-peminjam-filter-root>
        <form method="get" action="<?= base_url('peminjam') ?>" data-peminjam-filter-form class="flex flex-col sm:flex-row gap-2.5">
            <div class="relative flex-1">
                <label for="peminjam-search" class="sr-only">Cari nama, nomor HP, atau keterangan</label>
                <svg class="w-4 h-4 text-slate-500 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"></circle>
                    <path d="m21 21-4.3-4.3"></path>
                </svg>
                <input type="search" id="peminjam-search" name="search" value="<?= esc($searchQuery) ?>"
                       placeholder="Cari nama peminjam, nomor HP, atau keterangan..."
                       class="w-full min-h-[44px] pl-10 pr-3.5 py-2 rounded-lg border border-slate-300 bg-white text-sm text-slate-900 placeholder:text-slate-500 focus:border-raja-700 focus:outline-none focus:ring-2 focus:ring-raja-500/25">
            </div>

            <div class="flex items-center gap-2">
                <button type="submit"
                        class="flex-1 sm:flex-none min-h-[44px] px-4 py-2 rounded-lg bg-raja-700 hover:bg-raja-800 text-white text-sm font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700 focus-visible:ring-offset-2">
                    Cari
                </button>
                <button type="button"
                        data-peminjam-reset
                        class="<?= $hasFilter ? '' : 'hidden ' ?>min-h-[44px] px-3.5 py-2 inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-sm font-medium text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-500">
                    Reset
                </button>
            </div>
        </form>
    </section>

    <!-- Data Section -->
    <?php if (empty($peminjam_list)): ?>
        <div class="rounded-xl border border-slate-200 bg-white px-6 py-12 text-center">
            <h2 class="text-base font-semibold text-slate-900">Belum ada data peminjam</h2>
            <p class="text-sm text-slate-600 mt-1 max-w-md mx-auto">Tambahkan daftar kru atau penyewa agar pencatatan aset keluar lebih cepat.</p>
            <button type="button" data-modal-open="modal-peminjam-create"
                    class="mt-5 inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 rounded-lg bg-raja-700 hover:bg-raja-800 text-white text-sm font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700 focus-visible:ring-offset-2">
                Tambah Peminjam
            </button>
        </div>
    <?php else: ?>
        <div data-peminjam-empty class="<?= $visiblePeminjamCount === 0 ? '' : 'hidden ' ?>rounded-xl border border-slate-200 bg-white px-6 py-12 text-center mb-4">
            <h2 class="text-base font-semibold text-slate-900">Peminjam tidak ditemukan</h2>
            <p class="text-sm text-slate-600 mt-1 max-w-md mx-auto">Tidak ada data peminjam yang cocok dengan kata kunci pencarian.</p>
            <button type="button" data-peminjam-reset
                    class="mt-5 inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-sm font-semibold text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700">
                Reset Pencarian
            </button>
        </div>

        <!-- Mobile & Tablet Responsive Card List (< lg) -->
        <div data-peminjam-mobile-list class="<?= $visiblePeminjamCount === 0 ? 'hidden ' : '' ?>grid grid-cols-1 sm:grid-cols-2 gap-3 lg:hidden">
            <?php foreach ($peminjam_list as $p): ?>
                <?php
                $activeCount = (int) ($p['sedang_pinjam_count'] ?? 0);
                $waUrl       = $toWaUrl($p['no_hp'] ?? null);
                $pSearch     = strtolower(($p['nama'] ?? '') . ' ' . ($p['no_hp'] ?? '') . ' ' . ($p['keterangan'] ?? ''));
                $pVisible    = $matchesPeminjam($p);
                ?>
                <article data-peminjam-item="card"
                         data-search="<?= esc($pSearch) ?>"
                         class="<?= $pVisible ? '' : 'hidden ' ?>rounded-xl border border-slate-200 bg-white p-4 flex flex-col justify-between gap-3">
                    <div class="space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <h2 class="text-base font-bold text-slate-900 break-words"><?= esc($p['nama']) ?></h2>
                                <p class="text-xs text-slate-600 mt-0.5"><?= esc($p['keterangan'] ?: 'Tanpa keterangan') ?></p>
                            </div>
                            <?php if ($activeCount > 0): ?>
                                <span class="shrink-0 inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold bg-amber-100 text-amber-900 border border-amber-300 tabular-nums">
                                    <?= $activeCount ?> aktif
                                </span>
                            <?php else: ?>
                                <span class="shrink-0 inline-flex items-center px-2.5 py-1 rounded-md text-xs font-medium bg-slate-100 text-slate-600">
                                    0 aktif
                                </span>
                            <?php endif; ?>
                        </div>

                        <p class="text-xs text-slate-600 tabular-nums">
                            No. HP / WA: <span class="font-medium text-slate-900"><?= esc($p['no_hp'] ?: '-') ?></span>
                        </p>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center gap-2">
                        <?php if ($waUrl): ?>
                            <a href="<?= esc($waUrl) ?>" target="_blank" rel="noopener noreferrer"
                               class="min-h-[44px] px-3 py-2 inline-flex items-center justify-center rounded-lg bg-raja-50 hover:bg-raja-100 border border-raja-200 text-xs font-semibold text-raja-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700">
                                Chat WA
                            </a>
                        <?php endif; ?>

                        <button type="button"
                                data-modal-open="modal-peminjam-edit"
                                data-action="<?= base_url('peminjam/update/' . (int) $p['id']) ?>"
                                data-nama="<?= esc($p['nama']) ?>"
                                data-nohp="<?= esc($p['no_hp'] ?? '') ?>"
                                data-keterangan="<?= esc($p['keterangan'] ?? '') ?>"
                                class="flex-1 min-h-[44px] px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-sm font-semibold text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700">
                            Edit
                        </button>

                        <?php if (($user['role'] ?? 'admin') === 'owner'): ?>
                            <button type="button"
                                    data-modal-open="modal-confirm"
                                    data-action="<?= base_url('peminjam/delete/' . (int) $p['id']) ?>"
                                    data-title="Hapus Peminjam?"
                                    data-message="Hapus <?= esc($p['nama']) ?> dari Master Peminjam? Peminjam dengan barang aktif atau riwayat transaksi akan ditolak."
                                    data-submit-label="Ya, Hapus"
                                    data-variant="danger"
                                    aria-label="Hapus <?= esc($p['nama']) ?>"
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
        <div data-peminjam-desktop-table class="<?= $visiblePeminjamCount === 0 ? 'hidden ' : 'hidden lg:block ' ?>rs-enter rs-enter-3 rounded-xl border border-slate-200 bg-white overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                            <th scope="col" class="py-3 px-3.5">No</th>
                            <th scope="col" class="py-3 px-3.5">Nama Peminjam</th>
                            <th scope="col" class="py-3 px-3.5">No. HP / WA</th>
                            <th scope="col" class="py-3 px-3.5">Keterangan</th>
                            <th scope="col" class="py-3 px-3.5 text-center">Sedang Pinjam</th>
                            <th scope="col" class="py-3 px-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 text-sm">
                        <?php foreach ($peminjam_list as $idx => $p): ?>
                            <?php
                            $activeCount = (int) ($p['sedang_pinjam_count'] ?? 0);
                            $waUrl       = $toWaUrl($p['no_hp'] ?? null);
                            $pSearch     = strtolower(($p['nama'] ?? '') . ' ' . ($p['no_hp'] ?? '') . ' ' . ($p['keterangan'] ?? ''));
                            $pVisible    = $matchesPeminjam($p);
                            ?>
                            <tr data-peminjam-item="row"
                                data-search="<?= esc($pSearch) ?>"
                                class="<?= $pVisible ? '' : 'hidden ' ?>hover:bg-slate-50/70 transition-colors">
                                <td class="py-2.5 px-3.5 text-xs text-slate-500 tabular-nums"><?= $idx + 1 ?></td>
                                <td class="py-2.5 px-3.5 font-semibold text-slate-900"><?= esc($p['nama']) ?></td>
                                <td class="py-2.5 px-3.5 text-slate-700 tabular-nums">
                                    <?php if ($waUrl): ?>
                                        <a href="<?= esc($waUrl) ?>" target="_blank" rel="noopener noreferrer"
                                           class="inline-flex items-center gap-1.5 text-raja-700 hover:underline font-medium">
                                            <?= esc($p['no_hp']) ?>
                                            <span class="text-xs px-1.5 py-0.5 rounded bg-raja-50 border border-raja-200">WA</span>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-slate-500">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-2.5 px-3.5 text-slate-600"><?= esc($p['keterangan'] ?: '-') ?></td>
                                <td class="py-2.5 px-3.5 text-center tabular-nums">
                                    <?php if ($activeCount > 0): ?>
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold bg-amber-100 text-amber-900 border border-amber-300">
                                            <?= $activeCount ?> transaksi
                                        </span>
                                    <?php else: ?>
                                        <span class="text-xs text-slate-500">0</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-2.5 px-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <button type="button"
                                                data-modal-open="modal-peminjam-edit"
                                                data-action="<?= base_url('peminjam/update/' . (int) $p['id']) ?>"
                                                data-nama="<?= esc($p['nama']) ?>"
                                                data-nohp="<?= esc($p['no_hp'] ?? '') ?>"
                                                data-keterangan="<?= esc($p['keterangan'] ?? '') ?>"
                                                aria-label="Edit <?= esc($p['nama']) ?>"
                                                class="min-h-[38px] px-3 py-1.5 inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-medium text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700">
                                            Edit
                                        </button>

                                        <?php if (($user['role'] ?? 'admin') === 'owner'): ?>
                                            <button type="button"
                                                    data-modal-open="modal-confirm"
                                                    data-action="<?= base_url('peminjam/delete/' . (int) $p['id']) ?>"
                                                    data-title="Hapus Peminjam?"
                                                    data-message="Hapus <?= esc($p['nama']) ?> dari Master Peminjam? Peminjam dengan barang aktif atau riwayat transaksi akan ditolak."
                                                    data-submit-label="Ya, Hapus"
                                                    data-variant="danger"
                                                    aria-label="Hapus <?= esc($p['nama']) ?>"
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

    <!-- Modal: Tambah Peminjam -->
    <div id="modal-peminjam-create" role="dialog" aria-modal="true" aria-labelledby="title-peminjam-create" aria-hidden="true"
         class="rs-modal hidden fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4">
        <div data-modal-backdrop class="fixed inset-0 bg-slate-900/50"></div>

        <div data-modal-panel class="relative w-full sm:max-w-md bg-white rounded-t-2xl sm:rounded-xl border border-slate-200 shadow-xl p-5 sm:p-6 max-h-[90vh] overflow-y-auto">
            <div class="flex items-start justify-between gap-3 mb-4">
                <div>
                    <h2 id="title-peminjam-create" class="text-lg font-bold text-slate-900">Tambah Peminjam</h2>
                    <p class="text-xs text-slate-600 mt-0.5">Catat nama kru, staf, atau penyewa baru.</p>
                </div>
                <button type="button" data-modal-close aria-label="Tutup form tambah peminjam"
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

            <form method="post" action="<?= base_url('peminjam/store') ?>" class="space-y-4">
                <?= csrf_field() ?>

                <div>
                    <label for="peminjam-create-nama" class="block text-sm font-medium text-slate-700 mb-1.5">Nama Peminjam</label>
                    <input type="text" id="peminjam-create-nama" name="nama" required maxlength="100"
                           value="<?= esc($isCreateOpen ? (old('nama') ?? '') : '') ?>"
                           placeholder="Misal: TAUFIQ"
                           aria-invalid="<?= ($isCreateOpen && isset($fieldErrors['nama'])) ? 'true' : 'false' ?>"
                           class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg border <?= ($isCreateOpen && isset($fieldErrors['nama'])) ? 'border-red-500' : 'border-slate-300' ?> bg-white text-sm text-slate-900 placeholder:text-slate-500 focus:border-raja-700 focus:outline-none focus:ring-2 focus:ring-raja-500/25">
                    <?php if ($isCreateOpen && isset($fieldErrors['nama'])): ?>
                        <p data-field-error class="mt-1 text-xs text-red-700"><?= esc($fieldErrors['nama']) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="peminjam-create-nohp" class="block text-sm font-medium text-slate-700 mb-1.5">No. HP / WhatsApp (Opsional)</label>
                    <input type="tel" id="peminjam-create-nohp" name="no_hp" maxlength="25"
                           value="<?= esc($isCreateOpen ? (old('no_hp') ?? '') : '') ?>"
                           placeholder="Misal: 081234567890"
                           aria-invalid="<?= ($isCreateOpen && isset($fieldErrors['no_hp'])) ? 'true' : 'false' ?>"
                           class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg border <?= ($isCreateOpen && isset($fieldErrors['no_hp'])) ? 'border-red-500' : 'border-slate-300' ?> bg-white text-sm text-slate-900 tabular-nums placeholder:text-slate-500 focus:border-raja-700 focus:outline-none focus:ring-2 focus:ring-raja-500/25">
                    <?php if ($isCreateOpen && isset($fieldErrors['no_hp'])): ?>
                        <p data-field-error class="mt-1 text-xs text-red-700"><?= esc($fieldErrors['no_hp']) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="peminjam-create-ket" class="block text-sm font-medium text-slate-700 mb-1.5">Keterangan (Opsional)</label>
                    <input type="text" id="peminjam-create-ket" name="keterangan" maxlength="150"
                           value="<?= esc($isCreateOpen ? (old('keterangan') ?? '') : '') ?>"
                           placeholder="Misal: Kru Lapangan / Penyewa"
                           class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg border border-slate-300 bg-white text-sm text-slate-900 placeholder:text-slate-500 focus:border-raja-700 focus:outline-none focus:ring-2 focus:ring-raja-500/25">
                </div>

                <div class="pt-2 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
                    <button type="button" data-modal-close
                            class="w-full sm:w-auto min-h-[44px] px-4 py-2.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-sm font-medium text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-500">
                        Batal
                    </button>
                    <button type="submit" data-loading-text="Menyimpan..."
                            class="w-full sm:w-auto min-h-[44px] px-5 py-2.5 rounded-lg bg-raja-700 hover:bg-raja-800 text-white text-sm font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700 focus-visible:ring-offset-2">
                        Simpan Peminjam
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Edit Peminjam -->
    <div id="modal-peminjam-edit" role="dialog" aria-modal="true" aria-labelledby="title-peminjam-edit" aria-hidden="true"
         class="rs-modal hidden fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4">
        <div data-modal-backdrop class="fixed inset-0 bg-slate-900/50"></div>

        <div data-modal-panel class="relative w-full sm:max-w-md bg-white rounded-t-2xl sm:rounded-xl border border-slate-200 shadow-xl p-5 sm:p-6 max-h-[90vh] overflow-y-auto">
            <div class="flex items-start justify-between gap-3 mb-4">
                <div>
                    <h2 id="title-peminjam-edit" class="text-lg font-bold text-slate-900">Edit Peminjam</h2>
                    <p class="text-xs text-slate-600 mt-0.5">Perbarui nama, kontak WA, atau keterangan.</p>
                </div>
                <button type="button" data-modal-close aria-label="Tutup form edit peminjam"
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

                <div>
                    <label for="peminjam-edit-nama" class="block text-sm font-medium text-slate-700 mb-1.5">Nama Peminjam</label>
                    <input type="text" id="peminjam-edit-nama" name="nama" required maxlength="100"
                           value="<?= esc($isEditOpen ? (old('nama') ?? '') : '') ?>"
                           aria-invalid="<?= ($isEditOpen && isset($fieldErrors['nama'])) ? 'true' : 'false' ?>"
                           class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg border <?= ($isEditOpen && isset($fieldErrors['nama'])) ? 'border-red-500' : 'border-slate-300' ?> bg-white text-sm text-slate-900 focus:border-raja-700 focus:outline-none focus:ring-2 focus:ring-raja-500/25">
                    <?php if ($isEditOpen && isset($fieldErrors['nama'])): ?>
                        <p data-field-error class="mt-1 text-xs text-red-700"><?= esc($fieldErrors['nama']) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="peminjam-edit-nohp" class="block text-sm font-medium text-slate-700 mb-1.5">No. HP / WhatsApp</label>
                    <input type="tel" id="peminjam-edit-nohp" name="no_hp" maxlength="25"
                           value="<?= esc($isEditOpen ? (old('no_hp') ?? '') : '') ?>"
                           aria-invalid="<?= ($isEditOpen && isset($fieldErrors['no_hp'])) ? 'true' : 'false' ?>"
                           class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg border <?= ($isEditOpen && isset($fieldErrors['no_hp'])) ? 'border-red-500' : 'border-slate-300' ?> bg-white text-sm text-slate-900 tabular-nums focus:border-raja-700 focus:outline-none focus:ring-2 focus:ring-raja-500/25">
                    <?php if ($isEditOpen && isset($fieldErrors['no_hp'])): ?>
                        <p data-field-error class="mt-1 text-xs text-red-700"><?= esc($fieldErrors['no_hp']) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="peminjam-edit-ket" class="block text-sm font-medium text-slate-700 mb-1.5">Keterangan</label>
                    <input type="text" id="peminjam-edit-ket" name="keterangan" maxlength="150"
                           value="<?= esc($isEditOpen ? (old('keterangan') ?? '') : '') ?>"
                           class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg border border-slate-300 bg-white text-sm text-slate-900 focus:border-raja-700 focus:outline-none focus:ring-2 focus:ring-raja-500/25">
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
