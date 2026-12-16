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
      document.querySelectorAll('[data-sidebar-toggle]').forEach(function (btn) {
        btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        btn.setAttribute('aria-label', collapsed ? 'Perluas sidebar' : 'Ciutkan sidebar');
      });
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
        } else {
          panel.classList.add('hidden');
        }
      });
      return;
    }
  });

  // =========================================================================
  // Navbar Progress Bar, Instant Active Feedback, & Smart Route Prefetch
  // =========================================================================
  var prefetchedUrls = {};
  var navProgressTimer = null;

  function startNavProgress() {
    var bar = document.getElementById('rs-nav-progress');
    if (!bar) return;
    if (navProgressTimer) {
      clearTimeout(navProgressTimer);
      navProgressTimer = null;
    }
    bar.classList.remove('is-done');
    bar.classList.add('is-active');
  }

  function finishNavProgress() {
    var bar = document.getElementById('rs-nav-progress');
    if (!bar) return;
    bar.classList.remove('is-active');
    bar.classList.add('is-done');
    navProgressTimer = setTimeout(function () {
      bar.classList.remove('is-done');
      navProgressTimer = null;
    }, 220);
  }

  function prefetchUrl(url) {
    if (!url || prefetchedUrls[url]) return;
    if (navigator.connection && navigator.connection.saveData) return;
    try {
      var parsed = new URL(url, window.location.origin);
      if (parsed.origin !== window.location.origin) return;
      if (parsed.pathname === window.location.pathname && parsed.search === window.location.search) return;
      prefetchedUrls[url] = true;
      var link = document.createElement('link');
      link.rel = 'prefetch';
      link.href = parsed.href;
      link.as = 'document';
      document.head.appendChild(link);
    } catch (e) {}
  }

  function handleNavPrefetchEvent(e) {
    var navLink = e.target && e.target.closest ? e.target.closest('[data-nav-link]') : null;
    if (navLink && navLink.href) {
      prefetchUrl(navLink.href);
    }
  }

  document.addEventListener('pointerenter', handleNavPrefetchEvent, true);
  document.addEventListener('touchstart', handleNavPrefetchEvent, { passive: true, capture: true });
  document.addEventListener('focusin', handleNavPrefetchEvent);

  document.addEventListener('click', function (e) {
    var navLink = e.target.closest('[data-nav-link]');
    if (!navLink || !navLink.href) return;
    if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;

    var targetNav = navLink.getAttribute('data-nav-link');
    try {
      var targetUrl = new URL(navLink.href, window.location.origin);
      if (targetUrl.pathname === window.location.pathname && targetUrl.search === window.location.search) {
        return;
      }
    } catch (err) {}

    startNavProgress();

    // Instant visual active feedback across desktop sidebar & mobile bottom nav
    document.querySelectorAll('[data-nav-link]').forEach(function (el) {
      var isTarget = el.getAttribute('data-nav-link') === targetNav;
      if (el.classList.contains('rs-sidebar-item')) {
        el.classList.toggle('bg-raja-50', isTarget);
        el.classList.toggle('text-raja-700', isTarget);
        el.classList.toggle('font-semibold', isTarget);
        el.classList.toggle('border-raja-200', isTarget);
        el.classList.toggle('text-slate-600', !isTarget);
        el.classList.toggle('border-transparent', !isTarget);
      } else {
        el.classList.toggle('text-raja-700', isTarget);
        el.classList.toggle('font-semibold', isTarget);
        el.classList.toggle('text-slate-600', !isTarget);
      }
    });
  });

  window.addEventListener('pageshow', function () {
    finishNavProgress();
  });

  // =========================================================================
  // Master Barang: Instant Client-Side Filter (Search + Kategori + Kondisi)
  // =========================================================================
  function initBarangInstantFilter() {
    var root = document.querySelector('[data-barang-filter-root]');
    if (!root) return;

    var form = root.querySelector('[data-barang-filter-form]');
    var searchInput = document.getElementById('barang-search');
    var kategoriSelect = document.getElementById('barang-kategori');
    var kondisiSelect = document.getElementById('barang-kondisi');
    var chips = root.querySelectorAll('[data-kategori-chip]');
    var resetBtns = document.querySelectorAll('[data-barang-reset]');
    var cards = document.querySelectorAll('[data-barang-item="card"]');
    var rows = document.querySelectorAll('[data-barang-item="row"]');
    var emptyBox = document.querySelector('[data-barang-empty]');
    var mobileList = document.querySelector('[data-barang-mobile-list]');
    var desktopTable = document.querySelector('[data-barang-desktop-table]');
    var visibleCountEl = document.querySelector('[data-barang-visible]');

    if (!cards.length && !rows.length) return;

    function syncChips(activeKat) {
      var activeLower = (activeKat || 'all').toLowerCase();
      chips.forEach(function (chip) {
        var chipVal = (chip.getAttribute('data-kategori-chip') || 'all').toLowerCase();
        var isActive = chipVal === activeLower;
        chip.setAttribute('aria-pressed', isActive ? 'true' : 'false');
        chip.classList.toggle('bg-raja-700', isActive);
        chip.classList.toggle('text-white', isActive);
        chip.classList.toggle('border-raja-700', isActive);
        chip.classList.toggle('bg-slate-50', !isActive);
        chip.classList.toggle('text-slate-700', !isActive);
        chip.classList.toggle('border-slate-200', !isActive);
        chip.classList.toggle('hover:bg-slate-100', !isActive);
      });
    }

    function applyFilter(syncUrl) {
      var q = searchInput ? searchInput.value.trim().toLowerCase() : '';
      var kat = kategoriSelect ? kategoriSelect.value : 'all';
      var katLower = (kat || 'all').toLowerCase();
      var kon = kondisiSelect ? kondisiSelect.value : 'all';

      var visibleCount = 0;

      function matchItem(el) {
        if (kon !== 'all' && el.getAttribute('data-kondisi') !== kon) return false;
        if (katLower !== 'all' && (el.getAttribute('data-kategori') || '') !== katLower) return false;
        if (q !== '' && (el.getAttribute('data-search') || '').indexOf(q) === -1) return false;
        return true;
      }

      cards.forEach(function (card) {
        var ok = matchItem(card);
        card.classList.toggle('hidden', !ok);
        if (ok) visibleCount++;
      });

      rows.forEach(function (row) {
        var ok = matchItem(row);
        row.classList.toggle('hidden', !ok);
      });

      var isEmpty = visibleCount === 0;
      if (emptyBox) emptyBox.classList.toggle('hidden', !isEmpty);
      if (mobileList) mobileList.classList.toggle('hidden', isEmpty);
      if (desktopTable) {
        desktopTable.classList.toggle('lg:block', !isEmpty);
      }
      if (visibleCountEl) visibleCountEl.textContent = String(visibleCount);

      var hasFilter = q !== '' || katLower !== 'all' || kon !== 'all';
      resetBtns.forEach(function (btn) {
        if (btn.closest('[data-barang-filter-form]')) {
          btn.classList.toggle('hidden', !hasFilter);
        }
      });

      syncChips(kat);

      if (syncUrl && window.history && window.history.replaceState) {
        var url = new URL(window.location.href);
        if (q !== '') url.searchParams.set('search', searchInput.value.trim());
        else url.searchParams.delete('search');
        if (kat && katLower !== 'all') url.searchParams.set('kategori', kat);
        else url.searchParams.delete('kategori');
        if (kon && kon !== 'all') url.searchParams.set('kondisi', kon);
        else url.searchParams.delete('kondisi');
        window.history.replaceState({}, '', url.pathname + (url.search ? url.search : ''));
      }
    }

    if (form) {
      form.addEventListener('submit', function (e) {
        e.preventDefault();
        applyFilter(true);
      });
    }
    if (searchInput) {
      searchInput.addEventListener('input', function () {
        applyFilter(true);
      });
    }
    if (kategoriSelect) {
      kategoriSelect.addEventListener('change', function () {
        applyFilter(true);
      });
    }
    if (kondisiSelect) {
      kondisiSelect.addEventListener('change', function () {
        applyFilter(true);
      });
    }
    chips.forEach(function (chip) {
      chip.addEventListener('click', function () {
        var val = chip.getAttribute('data-kategori-chip') || 'all';
        if (kategoriSelect) kategoriSelect.value = val;
        applyFilter(true);
      });
    });
    resetBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        if (searchInput) searchInput.value = '';
        if (kategoriSelect) kategoriSelect.value = 'all';
        if (kondisiSelect) kondisiSelect.value = 'all';
        applyFilter(true);
        if (searchInput) searchInput.focus();
      });
    });
  }

  // =========================================================================
  // Master Peminjam: Instant Client-Side Search
  // =========================================================================
  function initPeminjamInstantSearch() {
    var root = document.querySelector('[data-peminjam-filter-root]');
    if (!root) return;

    var form = root.querySelector('[data-peminjam-filter-form]');
    var searchInput = document.getElementById('peminjam-search');
    var resetBtns = document.querySelectorAll('[data-peminjam-reset]');
    var cards = document.querySelectorAll('[data-peminjam-item="card"]');
    var rows = document.querySelectorAll('[data-peminjam-item="row"]');
    var emptyBox = document.querySelector('[data-peminjam-empty]');
    var mobileList = document.querySelector('[data-peminjam-mobile-list]');
    var desktopTable = document.querySelector('[data-peminjam-desktop-table]');

    if (!cards.length && !rows.length) return;

    function applyFilter(syncUrl) {
      var q = searchInput ? searchInput.value.trim().toLowerCase() : '';
      var visibleCount = 0;

      cards.forEach(function (card) {
        var ok = q === '' || (card.getAttribute('data-search') || '').indexOf(q) !== -1;
        card.classList.toggle('hidden', !ok);
        if (ok) visibleCount++;
      });

      var rowNumber = 1;
      rows.forEach(function (row) {
        var ok = q === '' || (row.getAttribute('data-search') || '').indexOf(q) !== -1;
        row.classList.toggle('hidden', !ok);
        if (ok) {
          var firstCell = row.querySelector('td');
          if (firstCell) firstCell.textContent = String(rowNumber++);
        }
      });

      var isEmpty = visibleCount === 0;
      if (emptyBox) emptyBox.classList.toggle('hidden', !isEmpty);
      if (mobileList) mobileList.classList.toggle('hidden', isEmpty);
      if (desktopTable) desktopTable.classList.toggle('lg:block', !isEmpty);

      resetBtns.forEach(function (btn) {
        if (btn.closest('[data-peminjam-filter-form]')) {
          btn.classList.toggle('hidden', q === '');
        }
      });

      if (syncUrl && window.history && window.history.replaceState) {
        var url = new URL(window.location.href);
        if (q !== '') url.searchParams.set('search', searchInput.value.trim());
        else url.searchParams.delete('search');
        window.history.replaceState({}, '', url.pathname + (url.search ? url.search : ''));
      }
    }

    if (form) {
      form.addEventListener('submit', function (e) {
        e.preventDefault();
        applyFilter(true);
      });
    }
    if (searchInput) {
      searchInput.addEventListener('input', function () {
        applyFilter(true);
      });
    }
    resetBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        if (searchInput) searchInput.value = '';
        applyFilter(true);
        if (searchInput) searchInput.focus();
      });
    });
  }

  // =========================================================================
  // Dashboard: AJAX Partial Swap for Status Pills, Search, & Pagination
  // =========================================================================
  function initDashboardAjaxFilter() {
    var listZone = document.getElementById('dashboard-list-zone');
    if (!listZone || !window.fetch || !window.DOMParser) return;

    var abortCtrl = null;

    function highlightStatusPillOptimistic(status) {
      var pillsWrap = document.querySelector('[data-dashboard-pills]');
      if (!pillsWrap) return;
      pillsWrap.querySelectorAll('[data-status-pill]').forEach(function (pill) {
        var val = pill.getAttribute('data-status-pill');
        var isActive = val === status;
        pill.className = 'min-h-[36px] px-3 py-1.5 rounded-md text-xs sm:text-sm font-medium text-center inline-flex items-center justify-center transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-raja-700 ' +
          (isActive
            ? (val === 'T'
                ? 'bg-amber-100 text-amber-950 font-semibold border border-amber-300'
                : (val === 'Y'
                    ? 'bg-raja-100 text-raja-800 font-semibold border border-raja-500'
                    : 'bg-white text-slate-900 font-semibold shadow-xs'))
            : 'text-slate-700 hover:text-slate-900');
      });
    }

    function loadDashboardUrl(targetUrl, pushState, optimisticStatus) {
      if (abortCtrl && typeof abortCtrl.abort === 'function') {
        abortCtrl.abort();
      }
      abortCtrl = typeof AbortController !== 'undefined' ? new AbortController() : null;

      if (optimisticStatus) {
        highlightStatusPillOptimistic(optimisticStatus);
      }
      startNavProgress();
      listZone.classList.add('opacity-60');

      var fetchOpts = {
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin'
      };
      if (abortCtrl) fetchOpts.signal = abortCtrl.signal;

      window.fetch(targetUrl, fetchOpts)
        .then(function (res) {
          if (!res.ok || (res.url && res.url.indexOf('/login') !== -1)) {
            window.location.href = targetUrl;
            return null;
          }
          return res.text();
        })
        .then(function (html) {
          if (!html) return;
          var doc = new window.DOMParser().parseFromString(html, 'text/html');
          var newList = doc.getElementById('dashboard-list-zone');
          if (!newList) {
            window.location.href = targetUrl;
            return;
          }

          listZone.innerHTML = newList.innerHTML;
          listZone.classList.remove('opacity-60');

          var curPills = document.querySelector('[data-dashboard-pills]');
          var newPills = doc.querySelector('[data-dashboard-pills]');
          if (curPills && newPills) {
            curPills.innerHTML = newPills.innerHTML;
          }

          var curSearch = document.getElementById('dashboard-search');
          var newSearch = doc.getElementById('dashboard-search');
          if (curSearch && newSearch) {
            curSearch.value = newSearch.value;
          }

          var curStatusInput = document.querySelector('[data-dashboard-status-input]');
          var newStatusInput = doc.querySelector('[data-dashboard-status-input]');
          if (curStatusInput && newStatusInput) {
            curStatusInput.value = newStatusInput.value;
          }

          var curReset = document.querySelector('[data-dashboard-reset]');
          var newReset = doc.querySelector('[data-dashboard-reset]');
          if (curReset && newReset) {
            curReset.className = newReset.className;
          }

          if (pushState && window.history && window.history.pushState) {
            window.history.pushState({ rsDashboard: true }, '', targetUrl);
          }
          finishNavProgress();
        })
        .catch(function (err) {
          if (err && err.name === 'AbortError') return;
          listZone.classList.remove('opacity-60');
          finishNavProgress();
          window.location.href = targetUrl;
        });
    }

    document.addEventListener('click', function (e) {
      var ajaxLink = e.target.closest('[data-dashboard-ajax]');
      if (!ajaxLink || !ajaxLink.href) return;
      if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;

      e.preventDefault();
      var optStatus = ajaxLink.getAttribute('data-status-pill') || ajaxLink.getAttribute('data-status-pill-trigger');
      if (ajaxLink.hasAttribute('data-dashboard-reset')) optStatus = 'all';
      loadDashboardUrl(ajaxLink.href, true, optStatus);
    });

    var searchForm = document.querySelector('[data-dashboard-search-form]');
    if (searchForm) {
      searchForm.addEventListener('submit', function (e) {
        e.preventDefault();
        var actionUrl = new URL(searchForm.action, window.location.origin);
        var qInput = document.getElementById('dashboard-search');
        var statusInput = searchForm.querySelector('[data-dashboard-status-input]');
        var qVal = qInput ? qInput.value.trim() : '';
        var stVal = statusInput ? statusInput.value : 'all';

        if (qVal !== '') actionUrl.searchParams.set('search', qVal);
        if (stVal && stVal !== 'all') actionUrl.searchParams.set('status', stVal);

        loadDashboardUrl(actionUrl.href, true, stVal || 'all');
      });
    }

    window.addEventListener('popstate', function () {
      if (document.getElementById('dashboard-list-zone')) {
        loadDashboardUrl(window.location.href, false, null);
      }
    });
  }

  // Auto-reopen modal after server validation fail, handle ?open=create, and auto-dismiss success alerts
  document.addEventListener('DOMContentLoaded', function () {
    // Sync aria-expanded with persisted sidebar state across both toggle buttons
    var isCollapsed = document.documentElement.classList.contains('rs-sidebar-collapsed');
    document.querySelectorAll('[data-sidebar-toggle]').forEach(function (btn) {
      btn.setAttribute('aria-expanded', isCollapsed ? 'false' : 'true');
      btn.setAttribute('aria-label', isCollapsed ? 'Perluas sidebar' : 'Ciutkan sidebar');
    });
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

    // Initialize instant client-side filters & AJAX dashboard swap
    initBarangInstantFilter();
    initPeminjamInstantSearch();
    initDashboardAjaxFilter();
  });
})();
