(function () {
  const R = window.REPORTS || {};
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];
  const esc = (s) => String(s ?? '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const pf = (n) => Number(n).toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
  const sg = (n) => (n > 0 ? '+' : '') + pf(n);
  const cls = { 'Sering Digunakan': 'ok', 'Digunakan': 'ok', 'Jarang Digunakan': 'rare', 'Tidak Digunakan': 'no', 'Butuh Update': 'up', 'Dinonaktifkan': 'off' };
  const OFTEN = 'Sering Digunakan';
  const INACTIVE = 'Dinonaktifkan';
  const isUsed = (s) => s === OFTEN || s === 'Jarang Digunakan' || s === 'Digunakan';
  const counted = (s) => s !== INACTIVE;

  /* ================= Tab halaman ================= */
  function showTab(name) {
    $$('.ptab').forEach((t) => t.classList.toggle('is-active', t.dataset.tab === name));
    $$('.tabpane').forEach((p) => { p.hidden = p.dataset.pane !== name; });
    history.replaceState(null, '', '#' + name);
  }
  $$('.ptab').forEach((t) => t.addEventListener('click', () => showTab(t.dataset.tab)));
  const startTab = location.hash.replace('#', '');
  if (['audit', 'grafik', 'log'].includes(startTab)) showTab(startTab);

  /* ================= Data audit ================= */
  const modules = R.modules || [];
  const byId = new Map(modules.map((m) => [String(m.id), m]));
  const divisions = R.divisions || [];
  const changes = new Map();   // id modul -> { status, notes }
  const deletes = new Set((R.oldDeletes || []).map(String)); // id modul yang akan dihapus
  const divNotes = new Map();  // nama divisi -> { status, note, touched }
  (R.oldDivNotes || []).forEach((n) => divNotes.set(n.name, { status: n.status || '', note: n.note || '', touched: true }));
  let newMods = [];            // { key, division_id, menu, name, status, notes }
  let newKey = 0;
  let currentDiv = null;

  (R.oldUpdates || []).forEach((u) => { if (byId.has(String(u.module_id))) changes.set(String(u.module_id), { status: u.status, notes: u.notes || '' }); });
  (R.oldNew || []).forEach((n) => newMods.push({ key: ++newKey, division_id: String(n.division_id), menu: n.menu || '', name: n.name || '', status: n.status || OFTEN, notes: n.notes || '' }));

  const statusOf = (m) => (changes.get(String(m.id))?.status) ?? m.status;
  const divName = (id) => (divisions.find((d) => String(d.id) === String(id)) || {}).name || '';

  function stats(divId) {
    const mods = modules.filter((m) => divId == null || String(m.division_id) === String(divId));
    const news = newMods.filter((n) => divId == null || String(n.division_id) === String(divId));
    const kept = mods.filter((m) => !deletes.has(String(m.id)) && counted(statusOf(m)));
    const newKept = news.filter((n) => counted(n.status));
    const before = { used: mods.filter((m) => isUsed(m.status)).length, total: mods.filter((m) => counted(m.status)).length };
    const after = {
      used: kept.filter((m) => isUsed(statusOf(m))).length + newKept.filter((n) => isUsed(n.status)).length,
      total: kept.length + newKept.length,
    };
    const pct = (x) => (x.total ? Math.round((x.used / x.total) * 1000) / 10 : 0);
    const changed = mods.filter((m) => changes.has(String(m.id)) || deletes.has(String(m.id))).length + news.length;
    return { before, after, pctBefore: pct(before), pctAfter: pct(after), changed };
  }

  /* ---------- Daftar divisi (kiri) ---------- */
  function renderDivs() {
    $('#audit-divs').innerHTML = divisions.map((d) => {
      const st = stats(d.id);
      return `<button type="button" class="adiv ${String(d.id) === String(currentDiv) ? 'is-active' : ''}" data-div="${d.id}">
        <span class="adiv-name">${esc(d.name)}</span>
        <span class="adiv-pct">${pf(st.pctAfter)}%</span>
        ${st.changed ? `<span class="adiv-badge">${st.changed}</span>` : ''}
      </button>`;
    }).join('');
    $$('.adiv').forEach((b) => b.addEventListener('click', () => { currentDiv = b.dataset.div; $('#audit-search').value = ''; renderAll(); }));
  }

  /* ---------- Kepala divisi ---------- */
  function renderHead() {
    const st = stats(currentDiv);
    const mods = modules.filter((m) => String(m.division_id) === String(currentDiv));
    const count = (s) => mods.filter((m) => !deletes.has(String(m.id)) && statusOf(m) === s).length + newMods.filter((n) => String(n.division_id) === String(currentDiv) && n.status === s).length;
    const d = st.pctAfter - st.pctBefore;
    $('#audit-head').innerHTML = `
      <div><h3>${esc(divName(currentDiv))}</h3>
        <small>${st.after.total} modul aktif${mods.some((m) => deletes.has(String(m.id))) ? ` <span class="st-pill del">${mods.filter((m) => deletes.has(String(m.id))).length} akan dihapus</span>` : ''} · <span class="st-pill ok">${count(OFTEN)} Sering</span> <span class="st-pill rare">${count('Jarang Digunakan')} Jarang</span> <span class="st-pill no">${count('Tidak Digunakan')} Tidak Digunakan</span> <span class="st-pill up">${count('Butuh Update')} Butuh Update</span>${count(INACTIVE) ? ` <span class="st-pill off">${count(INACTIVE)} Dinonaktifkan</span>` : ''}</small></div>
      <div class="ah-pct">${pf(st.pctBefore)}%${st.changed ? ` → <b>${pf(st.pctAfter)}%</b> <em class="${d > 0 ? 'up' : d < 0 ? 'down' : ''}">${sg(d)}</em>` : ''}</div>`;
    $('#newmod-div').textContent = divName(currentDiv);
    const menus = [...new Set(mods.map((m) => m.menu))].sort();
    $('#menu-list').innerHTML = menus.map((m) => `<option value="${esc(m)}">`).join('');
  }

  /* ---------- Tabel modul ---------- */
  function visibleModules() {
    const q = $('#audit-search').value.trim().toLowerCase();
    const f = $('#audit-filter').value;
    return modules.filter((m) => String(m.division_id) === String(currentDiv)
      && (!q || (m.menu + ' ' + m.name).toLowerCase().includes(q))
      && (!f || (f === '__changed' ? (changes.has(String(m.id)) || deletes.has(String(m.id))) : f === '__deleted' ? deletes.has(String(m.id)) : statusOf(m) === f)));
  }

  function statusSelect(value, attrs) {
    return `<select ${attrs} class="st-select ${cls[value] || ''}">${(R.statuses || []).map((s) => `<option ${s === value ? 'selected' : ''}>${esc(s)}</option>`).join('')}</select>`;
  }

  function renderRows() {
    const news = newMods.filter((n) => String(n.division_id) === String(currentDiv));
    const rows = visibleModules();
    const newHtml = news.map((n) => `
      <tr class="is-new">
        <td><span class="menu-pill">${esc(n.menu)}</span></td>
        <td class="mod-name">${esc(n.name)}</td>
        <td><span class="st-pill new">Modul baru</span></td>
        <td>${statusSelect(n.status, `data-new="${n.key}" data-field="status"`)}</td>
        <td><input class="note-input" data-new="${n.key}" data-field="notes" value="${esc(n.notes)}" placeholder="Keterangan"></td>
        <td><button type="button" class="icon-x" data-remove-new="${n.key}" title="Batalkan modul baru">✕</button></td>
      </tr>`).join('');
    const modHtml = rows.map((m) => {
      const ch = changes.get(String(m.id));
      const del = deletes.has(String(m.id));
      return `<tr class="${del ? 'is-deleted' : ch ? 'is-changed' : statusOf(m) === INACTIVE ? 'is-off' : ''}" data-id="${m.id}">
        <td><span class="menu-pill">${esc(m.menu)}</span></td>
        <td class="mod-name">${esc(m.name)}</td>
        <td><span class="st-pill ${cls[m.status] || 'no'}">${esc(m.status)}</span></td>
        <td>${del ? '<span class="st-pill del">Akan dihapus</span>' : statusSelect(statusOf(m), `data-mod="${m.id}" data-field="status"`)}</td>
        <td><input class="note-input" data-mod="${m.id}" data-field="notes" value="${esc(ch?.notes || '')}" placeholder="${esc(m.notes || 'Keterangan')}" ${del ? 'disabled' : ''}></td>
        <td class="row-acts">${ch && !del ? `<button type="button" class="icon-x" data-revert="${m.id}" title="Batalkan perubahan status">↺</button>` : ''}${del
          ? `<button type="button" class="icon-x undo" data-undel="${m.id}" title="Batal hapus">↺</button>`
          : `<button type="button" class="icon-x" data-del="${m.id}" title="Hapus modul ini">🗑</button>`}</td>
      </tr>`;
    }).join('');
    $('#audit-rows').innerHTML = newHtml + modHtml || '<tr><td colspan="6" class="rp-empty">Tidak ada modul yang cocok.</td></tr>';
  }

  function setChange(id, field, value) {
    const m = byId.get(String(id));
    const cur = changes.get(String(id)) || { status: m.status, notes: '' };
    cur[field] = value;
    if (cur.status === m.status && !cur.notes.trim()) changes.delete(String(id));
    else changes.set(String(id), cur);
  }

  $('#audit-rows').addEventListener('change', (e) => {
    const el = e.target;
    if (el.dataset.mod) setChange(el.dataset.mod, el.dataset.field, el.value);
    if (el.dataset.new) { const n = newMods.find((x) => String(x.key) === el.dataset.new); if (n) n[el.dataset.field] = el.value; }
    renderAll(el.dataset.field === 'notes');
  });
  $('#audit-rows').addEventListener('click', (e) => {
    const t = e.target.closest('button');
    if (!t) return;
    if (t.dataset.revert) changes.delete(String(t.dataset.revert));
    if (t.dataset.del) deletes.add(String(t.dataset.del));
    if (t.dataset.undel) deletes.delete(String(t.dataset.undel));
    if (t.dataset.removeNew) newMods = newMods.filter((n) => String(n.key) !== t.dataset.removeNew);
    renderAll();
  });
  $('#audit-search').addEventListener('input', () => renderRows());
  $('#audit-filter').addEventListener('change', () => renderRows());
  $('#bulk-apply').addEventListener('click', () => {
    const list = visibleModules().filter((m) => !deletes.has(String(m.id)));
    const st = $('#bulk-status').value;
    if (!list.length) return;
    if (!confirm(`Ubah ${list.length} modul yang tampil menjadi "${st}"?`)) return;
    list.forEach((m) => setChange(m.id, 'status', st));
    renderAll();
  });

  /* ---------- Tambah modul baru ---------- */
  $('#nm-add').addEventListener('click', () => {
    const menu = $('#nm-menu').value.trim();
    const name = $('#nm-name').value.trim();
    if (!menu || !name) { alert('Isi Menu dan Nama Modul terlebih dahulu.'); ($('#nm-menu').value ? $('#nm-name') : $('#nm-menu')).focus(); return; }
    newMods.push({ key: ++newKey, division_id: String(currentDiv), menu, name, status: $('#nm-status').value, notes: $('#nm-notes').value.trim() });
    $('#nm-name').value = ''; $('#nm-notes').value = '';
    $('#nm-name').focus();
    renderAll();
  });
  $('#nm-name').addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); $('#nm-add').click(); } });

  /* ---------- Ringkasan & bar simpan ---------- */
  function renderSummary() {
    const groups = {};
    deletes.forEach((id) => {
      const m = byId.get(id);
      if (!m) return;
      (groups[m.division] = groups[m.division] || []).push(`<li class="is-del"><span class="menu-pill">${esc(m.menu)}</span> <b>${esc(m.name)}</b>
        <span class="st-pill ${cls[m.status] || 'no'}">${esc(m.status)}</span> → <span class="st-pill del">Dihapus</span><button type="button" class="icon-x" data-sum-undel="${id}" title="Batal hapus">✕</button></li>`);
    });
    changes.forEach((ch, id) => {
      if (deletes.has(id)) return;
      const m = byId.get(id);
      (groups[m.division] = groups[m.division] || []).push(`<li><span class="menu-pill">${esc(m.menu)}</span> <b>${esc(m.name)}</b>
        <span class="st-pill ${cls[m.status] || 'no'}">${esc(m.status)}</span> → <span class="st-pill ${cls[ch.status] || 'no'}">${esc(ch.status)}</span>
        ${ch.notes ? `<i>${esc(ch.notes)}</i>` : ''}<button type="button" class="icon-x" data-sum-revert="${id}" title="Batalkan">✕</button></li>`);
    });
    newMods.forEach((n) => {
      const dn = divName(n.division_id);
      (groups[dn] = groups[dn] || []).push(`<li><span class="menu-pill">${esc(n.menu)}</span> <b>${esc(n.name)}</b>
        <span class="st-pill new">Modul baru</span> → <span class="st-pill ${cls[n.status] || 'no'}">${esc(n.status)}</span>
        ${n.notes ? `<i>${esc(n.notes)}</i>` : ''}<button type="button" class="icon-x" data-sum-remove="${n.key}" title="Batalkan">✕</button></li>`);
    });
    const keys = Object.keys(groups);
    $('#change-summary').innerHTML = keys.length
      ? keys.map((k) => `<div class="sum-group"><h4>${esc(k)} <small>(${groups[k].length})</small></h4><ul>${groups[k].join('')}</ul></div>`).join('')
      : '<p class="rp-empty">Belum ada perubahan. Laporan tetap bisa disimpan hanya dengan risalah rapat.</p>';

    const all = stats(null);
    const changedOnly = [...changes.keys()].filter((id) => !deletes.has(id)).length;
    const total = changedOnly + newMods.length + deletes.size;
    const d = all.pctAfter - Number(R.total.pct);
    $('#savebar-info').innerHTML = total
      ? `<b>${changedOnly}</b> status diubah · <b>${newMods.length}</b> modul baru · <b>${deletes.size}</b> dihapus · Persentase ${pf(R.total.pct)}% → <b>${pf(all.pctAfter)}%</b> <em class="${d > 0 ? 'up' : d < 0 ? 'down' : ''}">${sg(d)} poin</em>`
      : 'Belum ada perubahan modul.';
  }
  $('#change-summary').addEventListener('click', (e) => {
    const t = e.target.closest('button');
    if (!t) return;
    if (t.dataset.sumRevert) changes.delete(t.dataset.sumRevert);
    if (t.dataset.sumUndel) deletes.delete(t.dataset.sumUndel);
    if (t.dataset.sumRemove) newMods = newMods.filter((n) => String(n.key) !== t.dataset.sumRemove);
    renderAll();
  });

  function renderAll(keepRows = false) {
    renderDivs();
    renderHead();
    if (!keepRows) renderRows();
    else {
      // perbarui tanda baris tanpa menggambar ulang (agar fokus input tidak hilang)
      $$('#audit-rows tr[data-id]').forEach((tr) => tr.classList.toggle('is-changed', changes.has(tr.dataset.id)));
    }
    renderSummary();
    renderDivNotes();
  }

  /* ---------- Keterangan umum per divisi ---------- */
  const auditOpts = (value) => '<option value="">—</option>' + (R.auditStatuses || []).map((o) => `<option ${o === value ? 'selected' : ''}>${esc(o)}</option>`).join('');
  function noteFor(d) {
    const st = stats(d.id);
    const n = divNotes.get(d.name) || { status: '', note: '', touched: false };
    if (!n.touched) n.status = st.changed ? 'Sudah diaudit' : 'Menunggu jadwal';
    divNotes.set(d.name, n);
    return { n, changed: st.changed };
  }
  function renderDivNotes() {
    const body = $('#divnote-rows');
    if (!body.children.length) {
      body.innerHTML = divisions.map((d) => {
        const { n } = noteFor(d);
        return `<tr data-dn="${esc(d.name)}"><td class="mod-name">${esc(d.name)}</td><td class="dn-count"></td>
          <td><select class="dn-status">${auditOpts(n.status)}</select></td>
          <td><input class="note-input dn-note" value="${esc(n.note)}" placeholder="Mis. menunggu jadwal audit minggu depan"></td></tr>`;
      }).join('');
      body.addEventListener('change', (e) => {
        const tr = e.target.closest('tr');
        const n = divNotes.get(tr.dataset.dn);
        if (e.target.classList.contains('dn-status')) { n.status = e.target.value; n.touched = true; }
        if (e.target.classList.contains('dn-note')) n.note = e.target.value;
        paintDn(tr, n);
      });
    }
    divisions.forEach((d) => {
      const tr = body.querySelector(`tr[data-dn="${CSS.escape(d.name)}"]`);
      const { n, changed } = noteFor(d);
      $('.dn-count', tr).innerHTML = changed ? `<span class="adiv-badge">${changed}</span> perubahan` : '<span class="rp-hint">—</span>';
      $('.dn-status', tr).value = n.status;
      paintDn(tr, n);
    });
  }
  function paintDn(tr, n) {
    tr.className = n.status === 'Sudah diaudit' ? 'dn-done' : (n.status === 'Menunggu jadwal' || n.status === 'Belum dijadwalkan') ? 'dn-wait' : n.status ? 'dn-prog' : '';
  }

  /* ---------- Kirim form ---------- */
  $('#report-form').addEventListener('submit', (e) => {
    const box = $('#hidden-inputs');
    let html = '';
    let i = 0;
    changes.forEach((ch, id) => {
      if (deletes.has(id)) return;
      html += `<input type="hidden" name="updates[${i}][module_id]" value="${esc(id)}">`
        + `<input type="hidden" name="updates[${i}][status]" value="${esc(ch.status)}">`
        + `<input type="hidden" name="updates[${i}][notes]" value="${esc(ch.notes)}">`;
      i++;
    });
    [...deletes].forEach((id, k) => { html += `<input type="hidden" name="deletes[${k}]" value="${esc(id)}">`; });
    divisions.forEach((d, k) => {
      const n = divNotes.get(d.name) || {};
      html += `<input type="hidden" name="division_notes[${k}][name]" value="${esc(d.name)}">`
        + `<input type="hidden" name="division_notes[${k}][status]" value="${esc(n.status || '')}">`
        + `<input type="hidden" name="division_notes[${k}][note]" value="${esc(n.note || '')}">`;
    });
    newMods.forEach((n, j) => {
      ['division_id', 'menu', 'name', 'status', 'notes'].forEach((f) => { html += `<input type="hidden" name="new_modules[${j}][${f}]" value="${esc(n[f])}">`; });
    });
    box.innerHTML = html;
    const total = changes.size + newMods.length + deletes.size;
    if (deletes.size && !confirm(`${deletes.size} modul akan DIHAPUS permanen dari daftar modul. Lanjutkan?`)) { e.preventDefault(); return; }
    if (!total && !$('#minutes').value && !confirm('Belum ada perubahan modul maupun file risalah. Tetap simpan laporan?')) {
      e.preventDefault();
    }
  });

  // Divisi awal: yang punya perubahan lama, atau divisi pertama
  const firstChanged = [...changes.keys()].map((id) => byId.get(id)?.division_id)[0] ?? newMods[0]?.division_id;
  currentDiv = String(firstChanged ?? divisions[0]?.id ?? '');
  renderAll();

  /* ================= Riwayat perubahan (tab 3) ================= */
  function filterLogs() {
    const dv = $('#log-div')?.value || '';
    const q = ($('#log-search')?.value || '').trim().toLowerCase();
    $$('#log-table tbody tr').forEach((tr) => { tr.hidden = (dv && tr.dataset.div !== dv) || (q && !tr.dataset.q.includes(q)); });
  }
  $('#log-div')?.addEventListener('change', filterLogs);
  $('#log-search')?.addEventListener('input', filterLogs);

  /* ================= Modal edit laporan ================= */
  const modal = $('#modal-edit-report');
  const open = () => { modal.hidden = false; document.body.style.overflow = 'hidden'; };
  const close = () => { modal.hidden = true; document.body.style.overflow = ''; };
  $$('[data-close-modal]').forEach((b) => b.addEventListener('click', close));
  modal?.addEventListener('click', (e) => { if (e.target === modal) close(); });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !modal.hidden) close(); });
  $$('[data-edit-report]').forEach((btn) => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      const report = (R.reports || []).find((r) => String(r.id) === btn.dataset.editReport);
      if (!report) return;
      $('#form-edit-report').action = `${R.updateBaseUrl}/${report.id}`;
      $('#edit-report-date').value = report.date;
      $('#edit-report-title').value = report.title;
      $('#edit-report-summary').value = report.summary || '';
      $('#edit-report-minutes').value = '';
      const notesBy = Object.fromEntries((report.division_notes || []).map((n) => [n.name, n]));
      $('#edit-divnote-rows').innerHTML = divisions.map((d, k) => {
        const n = notesBy[d.name] || {};
        return `<tr><td class="mod-name">${esc(d.name)}<input type="hidden" name="division_notes[${k}][name]" value="${esc(d.name)}"></td>
          <td><select name="division_notes[${k}][status]" class="st-select">${auditOpts(n.status || '')}</select></td>
          <td><input class="note-input" name="division_notes[${k}][note]" value="${esc(n.note || '')}" placeholder="Keterangan"></td></tr>`;
      }).join('');
      const removeWrap = $('#edit-remove-wrap');
      removeWrap.hidden = !report.has_minutes;
      $('input', removeWrap).checked = false;
      open();
    });
  });
})();
