(function () {
  'use strict';

  var activeModal = null;
  var lastTrigger = null;
  var closeTimer = null;
  var prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function getFocusable(container) {
    return Array.prototype.slice.call(
      container.querySelectorAll(
        'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
      )
    );
  }

  function openModal(modalId, triggerEl) {
    var modal = document.getElementById(modalId);
    if (!modal) return;

    if (closeTimer) {
      clearTimeout(closeTimer);
      closeTimer = null;
    }

    if (activeModal && activeModal !== modal) {
      hideModalImmediate(activeModal);
    }

    lastTrigger = triggerEl || document.activeElement;
    activeModal = modal;
    modal.classList.remove('hidden');
    modal.setAttribute('aria-hidden', 'false');
    document.body.classList.add('overflow-hidden');

    // Trigger transition on next animation frame so CSS enter animation plays cleanly
    window.requestAnimationFrame(function () {
      modal.classList.add('is-open');
    });

    var focusables = getFocusable(modal);
    if (focusables.length > 0) {
      focusables[0].focus();
    }
  }

  function hideModalImmediate(modal) {
    if (!modal) return;
    modal.classList.remove('is-open');
    modal.classList.add('hidden');
    modal.setAttribute('aria-hidden', 'true');
  }

  function closeModal(modal, restoreFocus) {
    if (!modal) return;
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('overflow-hidden');
    activeModal = null;

    var finalize = function () {
      modal.classList.add('hidden');
      closeTimer = null;
    };

    if (prefersReduced) {
      finalize();
    } else {
      closeTimer = setTimeout(finalize, 230);
    }

    if (restoreFocus !== false && lastTrigger && typeof lastTrigger.focus === 'function') {
      lastTrigger.focus();
      lastTrigger = null;
    }
  }

  // Clear stale server error notices when opening a modal fresh via user click
  function clearModalErrors(modal) {
    if (!modal) return;
    modal.querySelectorAll('[data-modal-error-banner], [data-field-error]').forEach(function (el) {
      el.remove();
    });
    modal.querySelectorAll('[aria-invalid="true"]').forEach(function (el) {
      el.setAttribute('aria-invalid', 'false');
      el.classList.remove('border-red-500');
      el.classList.add('border-slate-300');
    });
  }

  function dismissAlert(alertBox) {
    if (!alertBox || alertBox.dataset.dismissing === '1') return;
    alertBox.dataset.dismissing = '1';
    if (prefersReduced) {
      alertBox.remove();
      return;
    }
    alertBox.classList.add('rs-alert-leave');
    setTimeout(function () {
      if (alertBox.parentNode) alertBox.remove();
    }, 180);
  }

  // Click delegation for modals and alerts
  document.addEventListener('click', function (e) {
    var openBtn = e.target.closest('[data-modal-open]');
    if (openBtn) {
      var targetId = openBtn.getAttribute('data-modal-open');
      clearModalErrors(document.getElementById(targetId));
      populateModal(targetId, openBtn);
      openModal(targetId, openBtn);
      return;
    }

    var closeBtn = e.target.closest('[data-modal-close]');
    if (closeBtn) {
      var modal = closeBtn.closest('[role="dialog"]');
      closeModal(modal, true);
      return;
    }

    if (activeModal && e.target.hasAttribute('data-modal-backdrop')) {
      closeModal(activeModal, true);
      return;
    }

    var dismissBtn = e.target.closest('[data-dismiss-alert]');
    if (dismissBtn) {
      var alertBox = dismissBtn.closest('[data-alert-box]');
      dismissAlert(alertBox);
    }
  });

  // Keyboard Escape and Tab trap inside modal
  document.addEventListener('keydown', function (e) {
    if (!activeModal) return;

    if (e.key === 'Escape') {
      e.preventDefault();
      closeModal(activeModal, true);
      return;
    }

    if (e.key === 'Tab') {
      var focusables = getFocusable(activeModal);
      if (focusables.length === 0) return;

      var first = focusables[0];
      var last = focusables[focusables.length - 1];

      if (e.shiftKey && document.activeElement === first) {
        e.preventDefault();
        last.focus();
      } else if (!e.shiftKey && document.activeElement === last) {
        e.preventDefault();
        first.focus();
      }
    }
  });

  // Populate dynamic modals from data-* attributes
  function populateModal(modalId, btn) {
    var modal = document.getElementById(modalId);
    if (!modal) return;

    if (modalId === 'modal-validasi') {
      var form = modal.querySelector('form');
      if (form) form.action = btn.getAttribute('data-action') || '';
      setText(modal, '[data-field="nama_barang"]', btn.getAttribute('data-barang') || '-');
      setText(modal, '[data-field="nama_peminjam"]', btn.getAttribute('data-peminjam') || '-');
      setText(modal, '[data-field="jumlah"]', (btn.getAttribute('data-jumlah') || '1') + ' unit');
      setVal(modal, '[name="tgl_balik"]', btn.getAttribute('data-today') || todayLocal());
      setVal(modal, '[name="catatan"]', btn.getAttribute('data-catatan') || '');
    }

    if (modalId === 'modal-pinjam-edit') {
      var editForm = modal.querySelector('form');
      if (editForm) editForm.action = btn.getAttribute('data-action') || '';
      var isReturned = btn.getAttribute('data-status') === 'Y';
      var barangSelect = modal.querySelector('[name="barang_id"]');
      var jumlahInput = modal.querySelector('[name="jumlah"]');
      var lockNotice = modal.querySelector('[data-lock-notice]');

      setVal(modal, '[name="barang_id"]', btn.getAttribute('data-barang-id') || '');
      setVal(modal, '[name="peminjam_id"]', btn.getAttribute('data-peminjam-id') || '');
      setVal(modal, '[name="jumlah"]', btn.getAttribute('data-jumlah') || '1');
      setVal(modal, '[name="tgl_pinjam"]', btn.getAttribute('data-tgl-pinjam') || '');
      setVal(modal, '[name="catatan"]', btn.getAttribute('data-catatan') || '');

      if (barangSelect && jumlahInput) {
        if (isReturned) {
          barangSelect.setAttribute('data-locked', 'true');
          jumlahInput.readOnly = true;
          jumlahInput.classList.add('bg-slate-100', 'text-slate-500');
          if (lockNotice) lockNotice.classList.remove('hidden');
        } else {
          barangSelect.removeAttribute('data-locked');
          jumlahInput.readOnly = false;
          jumlahInput.classList.remove('bg-slate-100', 'text-slate-500');
          if (lockNotice) lockNotice.classList.add('hidden');
        }
      }
    }

    if (modalId === 'modal-barang-edit') {
      var bForm = modal.querySelector('form');
      if (bForm) bForm.action = btn.getAttribute('data-action') || '';
      setVal(modal, '[name="kode_barang"]', btn.getAttribute('data-kode') || '');
      setVal(modal, '[name="nama_barang"]', btn.getAttribute('data-nama') || '');
      setVal(modal, '[name="kategori"]', btn.getAttribute('data-kategori') || '');
      setVal(modal, '[name="stok_total"]', btn.getAttribute('data-stok') || '1');
      setVal(modal, '[name="kondisi"]', btn.getAttribute('data-kondisi') || 'baik');
      setVal(modal, '[name="catatan"]', btn.getAttribute('data-catatan') || '');
    }

    if (modalId === 'modal-peminjam-edit') {
      var pForm = modal.querySelector('form');
      if (pForm) pForm.action = btn.getAttribute('data-action') || '';
      setVal(modal, '[name="nama"]', btn.getAttribute('data-nama') || '');
      setVal(modal, '[name="no_hp"]', btn.getAttribute('data-nohp') || '');
      setVal(modal, '[name="keterangan"]', btn.getAttribute('data-keterangan') || '');
    }

    if (modalId === 'modal-confirm') {
      var cForm = modal.querySelector('form');
      if (cForm) cForm.action = btn.getAttribute('data-action') || '';
      setText(modal, '[data-confirm-title]', btn.getAttribute('data-title') || 'Konfirmasi Aksi');
      setText(modal, '[data-confirm-message]', btn.getAttribute('data-message') || 'Lanjutkan tindakan ini?');
      var submitBtn = modal.querySelector('[data-confirm-submit]');
      if (submitBtn) {
        submitBtn.textContent = btn.getAttribute('data-submit-label') || 'Ya, Lanjutkan';
        var variant = btn.getAttribute('data-variant') || 'danger';
        submitBtn.className =
          variant === 'warning'
            ? 'w-full sm:w-auto min-h-[44px] px-4 py-2.5 rounded-lg text-sm font-semibold bg-amber-600 hover:bg-amber-700 text-white transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-600 focus-visible:ring-offset-2'
            : 'w-full sm:w-auto min-h-[44px] px-4 py-2.5 rounded-lg text-sm font-semibold bg-red-600 hover:bg-red-700 text-white transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-600 focus-visible:ring-offset-2';
      }
    }
  }

  function setText(root, selector, value) {
    var el = root.querySelector(selector);
    if (el) el.textContent = value;
  }

  function setVal(root, selector, value) {
    var el = root.querySelector(selector);
    if (el) el.value = value;
  }

  function todayLocal() {
    var d = new Date();
    var m = String(d.getMonth() + 1).padStart(2, '0');
    var day = String(d.getDate()).padStart(2, '0');
    return d.getFullYear() + '-' + m + '-' + day;
  }

  // Prevent locked select change in modal-pinjam-edit when status is Y
  document.addEventListener('change', function (e) {
    if (e.target.matches('[name="barang_id"][data-locked="true"]')) {
      var editTrigger = lastTrigger;
      if (editTrigger) {
        e.target.value = editTrigger.getAttribute('data-barang-id') || e.target.value;
      }
    }
  });

  // Password visibility toggle (login page)
  document.addEventListener('click', function (e) {
    var toggle = e.target.closest('[data-toggle-password]');
    if (!toggle) return;
    var inputId = toggle.getAttribute('data-toggle-password');
    var input = document.getElementById(inputId);
    if (!input) return;

    var isPassword = input.type === 'password';
    input.type = isPassword ? 'text' : 'password';
    toggle.setAttribute('aria-pressed', isPassword ? 'true' : 'false');
    toggle.textContent = isPassword ? 'Sembunyikan' : 'Lihat';
  });

  // Loading feedback on POST form submission to prevent double submit
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form || form.method.toLowerCase() !== 'post') return;
    var submitBtn = form.querySelector('button[type="submit"]');
    if (submitBtn && !submitBtn.disabled) {
      submitBtn.disabled = true;
      var loadingText = submitBtn.getAttribute('data-loading-text') || 'Memproses...';
      submitBtn.textContent = loadingText;
    }
  });

  // Sidebar collapse toggle (desktop, persisted in localStorage)
  document.addEventListener('click', function (e) {
    var sbToggle = e.target.closest('[data-sidebar-toggle]');
    if (sbToggle) {
      var collapsed = document.documentElement.classList.toggle('rs-sidebar-collapsed');
      sbToggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
      sbToggle.setAttribute('aria-label', collapsed ? 'Perluas sidebar' : 'Ciutkan sidebar');
      try {
        localStorage.setItem('rs_sidebar_collapsed', collapsed ? '1' : '0');
      } catch (err) {}
      return;
    }

    // Tab switcher for dashboard left monitor card
    var tabBtn = e.target.closest('[data-tab-target]');
    if (tabBtn) {
      var group = tabBtn.getAttribute('data-tab-group');
      var targetId = tabBtn.getAttribute('data-tab-target');
      if (!group || !targetId) return;

      document.querySelectorAll('[data-tab-group="' + group + '"][data-tab-target]').forEach(function (btn) {
        var active = btn === tabBtn;
        btn.setAttribute('aria-selected', active ? 'true' : 'false');
        if (active) {
          btn.classList.add('bg-raja-700', 'text-white', 'font-semibold');
          btn.classList.remove('text-slate-700', 'hover:bg-slate-100');
        } else {
          btn.classList.remove('bg-raja-700', 'text-white', 'font-semibold');
          btn.classList.add('text-slate-700', 'hover:bg-slate-100');
        }
      });

      document.querySelectorAll('[data-tab-panel-group="' + group + '"]').forEach(function (panel) {
        if (panel.id === targetId) {
          panel.classList.remove('hidden');
          // Replay stock bar sweep cleanly when switching back to Stok Gudang tab
          if (!prefersReduced) {
            panel.querySelectorAll('.rs-bar-fill').forEach(function (bar) {
              bar.style.animation = 'none';
              void bar.offsetWidth;
              bar.style.animation = '';
            });
          }
        } else {
          panel.classList.add('hidden');
        }
      });
      return;
    }
  });

  // Auto-reopen modal after server validation fail, handle ?open=create, and auto-dismiss success alerts
  document.addEventListener('DOMContentLoaded', function () {
    // Sync aria-expanded with persisted sidebar state
    var sbBtn = document.querySelector('[data-sidebar-toggle]');
    if (sbBtn) {
      var isCollapsed = document.documentElement.classList.contains('rs-sidebar-collapsed');
      sbBtn.setAttribute('aria-expanded', isCollapsed ? 'false' : 'true');
      sbBtn.setAttribute('aria-label', isCollapsed ? 'Perluas sidebar' : 'Ciutkan sidebar');
    }
    var marker = document.querySelector('[data-reopen-modal]');
    if (marker) {
      var modalId = marker.getAttribute('data-reopen-modal');
      if (modalId) {
        openModal(modalId, null);
      }
    } else if (window.location.search.indexOf('open=create') !== -1) {
      if (document.getElementById('modal-pinjam-create')) {
        openModal('modal-pinjam-create', null);
        if (window.history && window.history.replaceState) {
          var url = new URL(window.location.href);
          url.searchParams.delete('open');
          window.history.replaceState({}, '', url.pathname + url.search);
        }
      }
    }

    // Lightweight one-shot KPI count-up (360ms, skipped under prefers-reduced-motion)
    if (!prefersReduced && window.requestAnimationFrame) {
      document.querySelectorAll('[data-count-up]').forEach(function (el) {
        var target = parseInt(el.getAttribute('data-count-up') || '0', 10);
        if (!target || target <= 0) return;
        var duration = 360;
        var startTime = null;
        el.textContent = '0';
        function tick(now) {
          if (!startTime) startTime = now;
          var p = Math.min(1, (now - startTime) / duration);
          var eased = 1 - Math.pow(1 - p, 3);
          el.textContent = String(Math.round(eased * target));
          if (p < 1) {
            window.requestAnimationFrame(tick);
          } else {
            el.textContent = String(target);
          }
        }
        window.requestAnimationFrame(tick);
      });
    }

    // Auto-dismiss success banners after 5s (keep error alerts until dismissed manually)
    document.querySelectorAll('[data-alert-box][data-auto-dismiss="true"]').forEach(function (box) {
      setTimeout(function () {
        dismissAlert(box);
      }, 5000);
    });
  });
})();
