<div id="modal-confirm" role="dialog" aria-modal="true" aria-labelledby="confirm-modal-title" aria-hidden="true"
     class="rs-modal hidden fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4">
    <div data-modal-backdrop class="fixed inset-0 bg-slate-900/50"></div>

    <div data-modal-panel class="relative w-full sm:max-w-md bg-white rounded-t-2xl sm:rounded-xl border border-slate-200 shadow-xl p-5 sm:p-6">
        <div class="flex items-start justify-between gap-3 mb-3">
            <h2 id="confirm-modal-title" data-confirm-title class="text-lg font-bold text-slate-900">Konfirmasi Aksi</h2>
            <button type="button" data-modal-close aria-label="Tutup dialog"
                    class="min-h-[44px] min-w-[44px] -mt-2 -mr-2 inline-flex items-center justify-center rounded-lg text-slate-500 hover:text-slate-800 hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700">
                <svg class="w-5 h-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M18 6 6 18M6 6l12 12"></path>
                </svg>
            </button>
        </div>

        <p data-confirm-message class="text-sm text-slate-600 leading-relaxed mb-5">Apakah Anda yakin ingin melanjutkan tindakan ini?</p>

        <form method="post" action="" class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
            <?= csrf_field() ?>
            <button type="button" data-modal-close
                    class="w-full sm:w-auto min-h-[44px] px-4 py-2.5 rounded-lg text-sm font-medium border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-500">
                Batal
            </button>
            <button type="submit" data-confirm-submit data-loading-text="Memproses..."
                    class="w-full sm:w-auto min-h-[44px] px-4 py-2.5 rounded-lg text-sm font-semibold bg-red-600 hover:bg-red-700 text-white transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-600 focus-visible:ring-offset-2">
                Ya, Lanjutkan
            </button>
        </form>
    </div>
</div>
