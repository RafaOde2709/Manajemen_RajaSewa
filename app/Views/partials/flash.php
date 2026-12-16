<?php
$success = session()->getFlashdata('success');
$error   = session()->getFlashdata('error');
$errors  = session()->getFlashdata('errors');
?>

<?php if ($success): ?>
    <div data-alert-box data-auto-dismiss="true" role="status" class="rs-alert-enter mb-4 flex items-start justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
        <p class="font-medium leading-relaxed"><?= esc($success) ?></p>
        <button type="button" data-dismiss-alert aria-label="Tutup notifikasi"
                class="min-h-[36px] min-w-[36px] -my-1 -mr-2 inline-flex items-center justify-center rounded-lg text-emerald-800 hover:bg-emerald-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700">
            <svg class="w-4 h-4" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M18 6 6 18M6 6l12 12"></path>
            </svg>
        </button>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div data-alert-box role="alert" class="rs-alert-enter mb-4 flex items-start justify-between gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">
        <div class="space-y-1">
            <p class="font-semibold"><?= esc($error) ?></p>
            <?php if (is_array($errors) && $errors !== []): ?>
                <ul class="list-disc pl-5 space-y-0.5 text-xs text-red-800">
                    <?php foreach ($errors as $msg): ?>
                        <li><?= esc($msg) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
        <button type="button" data-dismiss-alert aria-label="Tutup pesan error"
                class="min-h-[36px] min-w-[36px] -my-1 -mr-2 inline-flex items-center justify-center rounded-lg text-red-800 hover:bg-red-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-700">
            <svg class="w-4 h-4" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M18 6 6 18M6 6l12 12"></path>
            </svg>
        </button>
    </div>
<?php endif; ?>
