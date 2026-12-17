(function () {
  const cfg = window.KELOLA || {};
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const toast = document.getElementById('toast');
  let toastTimer = null;

  function showToast(msg, isError = false) {
    if (!toast) return;
    toast.textContent = msg;
    toast.classList.toggle('err', isError);
    toast.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove('show'), 2600);
  }

  function formatPct(value) {
    return Number(value).toLocaleString('id-ID', {
      minimumFractionDigits: 1,
      maximumFractionDigits: 1,
    }) + '%';
  }

  function statusClass(status) {
    if (status === 'Sering Digunakan' || status === 'Digunakan') return 'st-ok';
    if (status === 'Jarang Digunakan') return 'st-rare';
    if (status === 'Butuh Update') return 'st-up';
    if (status === 'Dinonaktifkan') return 'st-off';
    return 'st-no';
  }

  function badgeClass(pct) {
    if (pct >= 75) return 'pct-g';
    if (pct >= 50) return 'pct-a';
    return 'pct-r';
  }

  function fillDatalist(datalistId, divisionId) {
    const dl = document.getElementById(datalistId);
    if (!dl) return;
    const menus = (cfg.menusByDivision && cfg.menusByDivision[divisionId]) || [];
    dl.innerHTML = '';
    menus.forEach((menu) => {
      const opt = document.createElement('option');
      opt.value = menu;
      dl.appendChild(opt);
    });
  }

  function openModal(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.hidden = false;
    document.body.style.overflow = 'hidden';
    const firstInput = el.querySelector('input:not([type="hidden"]), select');
    if (firstInput) firstInput.focus();
  }

  function closeAllModals() {
    document.querySelectorAll('.kmodal').forEach((m) => {
      m.hidden = true;
    });
    document.body.style.overflow = '';
  }

  document.querySelectorAll('[data-open-modal]').forEach((btn) => {
    btn.addEventListener('click', () => openModal(btn.dataset.openModal));
  });

  document.querySelectorAll('[data-close-modal]').forEach((btn) => {
    btn.addEventListener('click', closeAllModals);
  });

  document.querySelectorAll('.kmodal').forEach((modal) => {
    modal.addEventListener('click', (e) => {
      if (e.target === modal) closeAllModals();
    });
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeAllModals();
  });

  // Add module modal & dynamic menu datalist
  const addDivSelect = document.getElementById('add-division-id');
  const openAddModBtn = document.getElementById('btn-open-add-module');
  if (openAddModBtn && addDivSelect) {
    openAddModBtn.addEventListener('click', () => {
      fillDatalist('datalist-add-menus', addDivSelect.value);
      openModal('modal-add-module');
    });
    addDivSelect.addEventListener('change', () => {
      fillDatalist('datalist-add-menus', addDivSelect.value);
    });
  }

  // Edit module modal
  const editDivSelect = document.getElementById('edit-division-id');
  const editForm = document.getElementById('form-edit-module');
  if (editDivSelect) {
    editDivSelect.addEventListener('change', () => {
      fillDatalist('datalist-edit-menus', editDivSelect.value);
    });
  }

  document.querySelectorAll('[data-edit-module]').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (!editForm) return;
      editForm.action = btn.dataset.url;
      document.getElementById('edit-division-id').value = btn.dataset.divisionId;
      fillDatalist('datalist-edit-menus', btn.dataset.divisionId);
      document.getElementById('edit-menu').value = btn.dataset.menu;
      document.getElementById('edit-name').value = btn.dataset.name;
      document.getElementById('edit-status').value = btn.dataset.status;
      document.getElementById('edit-notes').value = btn.dataset.notes || '';
      openModal('modal-edit-module');
    });
  });

  // Edit division modal
  const editDivisionForm = document.getElementById('form-edit-division');
  document.querySelectorAll('[data-edit-division]').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (!editDivisionForm) return;
      editDivisionForm.action = `${cfg.updateDivisionBaseUrl}/${btn.dataset.id}`;
      document.getElementById('edit-division-name').value = btn.dataset.name;
      openModal('modal-edit-division');
    });
  });

  // Update dashboard stats live after status AJAX update
  function syncStats(dashboard) {
    if (!dashboard || !dashboard.total) return;

    const t = dashboard.total;
    const setText = (id, val) => {
      const el = document.getElementById(id);
      if (el) el.textContent = val;
    };

    setText('kpi-total', t.total);
    setText('kpi-used', t.used);
    setText('kpi-pct', formatPct(t.pct));
    setText('kpi-unused', t.unused);
    setText('kpi-update', t.update);
    setText('kpi-split', `${t.often} sering · ${t.rarely} jarang`);
    setText('kpi-inactive', t.inactive ? `${t.inactive} dinonaktifkan` : '');
    setText('sidebar-all-total', t.total);

    (dashboard.divisi || []).forEach((d) => {
      const cntEl = document.querySelector(`[data-div-count="${d.id}"]`);
      if (cntEl) cntEl.textContent = `${d.used}/${d.total}`;

      const pctEl = document.querySelector(`[data-div-pct="${d.id}"]`);
      if (pctEl) {
        pctEl.textContent = formatPct(d.pct);
        pctEl.className = `pct-badge ${badgeClass(d.pct)}`;
      }

      if (cfg.activeDivisionId && Number(cfg.activeDivisionId) === Number(d.id)) {
        const sumEl = document.getElementById('active-div-summary');
        if (sumEl) {
          sumEl.innerHTML = `${d.total} modul · <b>${d.used} digunakan</b> (${formatPct(d.pct)}; ${d.often} sering, ${d.rarely} jarang) · ${d.unused} tidak digunakan · ${d.update} butuh update${d.inactive ? ` · ${d.inactive} dinonaktifkan` : ''}`;
        }
        const barEl = document.getElementById('active-div-bar');
        if (barEl) {
          const denom = d.total > 0 ? d.total : 1;
          const okW = d.total > 0 ? (d.used / denom) * 100 : 0;
          const upW = d.total > 0 ? (d.update / denom) * 100 : 0;
          const noW = d.total > 0 ? (d.unused / denom) * 100 : 0;
          barEl.innerHTML = `<i class="p-ok" style="width:${okW}%"></i><i class="p-up" style="width:${upW}%"></i><i class="p-no" style="width:${noW}%"></i>`;
        }
      }
    });
  }

  // Instant inline status update
  document.querySelectorAll('[data-status-select]').forEach((select) => {
    select.addEventListener('change', async () => {
      const newStatus = select.value;
      const prevStatus = select.dataset.prev || newStatus;
      select.disabled = true;

      try {
        const res = await fetch(select.dataset.url, {
          method: 'PATCH',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrf,
          },
          body: JSON.stringify({ status: newStatus }),
        });

        if (!res.ok) {
          throw new Error('Gagal memperbarui status.');
        }

        const payload = await res.json();
        select.dataset.prev = newStatus;
        select.className = `status-select ${statusClass(newStatus)}`;

        // Also update the Edit button's data-status attribute on the same row
        const row = select.closest('tr');
        const editBtn = row?.querySelector('[data-edit-module]');
        if (editBtn) editBtn.dataset.status = newStatus;

        syncStats(payload.dashboard);
        showToast(payload.message || 'Status modul diperbarui.');
      } catch (err) {
        select.value = prevStatus;
        select.className = `status-select ${statusClass(prevStatus)}`;
        showToast(err.message || 'Terjadi kesalahan saat menyimpan.', true);
      } finally {
        select.disabled = false;
      }
    });
  });
})();
