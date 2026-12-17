(function () {
  const D = window.ASRI, $ = (s) => document.querySelector(s);
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const slides = [...document.querySelectorAll('.slide')], dots = $('#dots');
  const cls = { 'Sering Digunakan': 'ok', 'Digunakan': 'ok', 'Jarang Digunakan': 'rare', 'Tidak Digunakan': 'no', 'Butuh Update': 'up', 'Dinonaktifkan': 'off', 'Dihapus': 'del' };
  const statuses = ['Sering Digunakan', 'Jarang Digunakan', 'Tidak Digunakan', 'Butuh Update', 'Dinonaktifkan'];
  const isUsed = s => s === 'Sering Digunakan' || s === 'Jarang Digunakan' || s === 'Digunakan';
  const esc = s => String(s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const pf = n => Number(n).toLocaleString('id-ID', { maximumFractionDigits: 1 });

  let currentDivName = null;
  let editorState = null; // { mode: 'add' } or { mode: 'edit', item: {...} }
  let hasMutated = false;
  let toastTimer = null;

  function showToast(msg, isError = false) {
    const t = $('#toast');
    if (!t) return;
    t.textContent = msg;
    t.classList.toggle('err', isError);
    t.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => t.classList.remove('show'), 2500);
  }

  slides.forEach(s => {
    const b = document.createElement('button');
    b.title = s.dataset.title; b.onclick = () => s.scrollIntoView({ behavior: 'smooth' });
    dots.appendChild(b);
  });
  const io = new IntersectionObserver(es => es.forEach(e => {
    if (e.isIntersecting) [...dots.children].forEach((d, i) => d.classList.toggle('on', slides[i] === e.target));
  }), { threshold: .55 });
  slides.forEach(s => io.observe(s));

  const cur = () => slides.findIndex(s => Math.abs(s.getBoundingClientRect().top) < innerHeight / 2);

  function renderEditor(d, menus) {
    if (!D.auth || !editorState) return '';
    const isEdit = editorState.mode === 'edit';
    const item = isEdit ? editorState.item : { menu: menus[0]?.menu || '', name: '', status: 'Sering Digunakan', notes: '' };
    const menuOptions = menus.map(m => `<option value="${esc(m.menu)}">`).join('');

    return `
      <form class="inline-editor" id="inline-mod-form">
        <h4>${isEdit ? `Edit Modul: ${esc(item.name)}` : `Tambah Modul Baru — ${esc(d.name)}`}</h4>
        <div class="ie-grid">
          <div class="ie-field">
            <label for="ie-menu">Menu / Sistem Utama</label>
            <input id="ie-menu" name="menu" list="ie-menu-list" value="${esc(item.menu)}" placeholder="Contoh: Master, Transaksi" required>
            <datalist id="ie-menu-list">${menuOptions}</datalist>
          </div>
          <div class="ie-field">
            <label for="ie-status">Status</label>
            <select id="ie-status" name="status" required>
              ${statuses.map(st => `<option value="${esc(st)}" ${item.status === st ? 'selected' : ''}>${esc(st)}</option>`).join('')}
            </select>
          </div>
          <div class="ie-field">
            <label for="ie-name">Nama Modul</label>
            <input id="ie-name" name="name" value="${esc(item.name)}" placeholder="Masukkan nama modul" required>
          </div>
          <div class="ie-field">
            <label for="ie-notes">Keterangan (opsional)</label>
            <input id="ie-notes" name="notes" value="${esc(item.notes || '')}" placeholder="Contoh: Digantikan SIPAS, WMS">
          </div>
        </div>
        <div class="ie-actions">
          <button type="submit" class="btn sm">${isEdit ? 'Simpan Perubahan' : 'Tambah Modul'}</button>
          <button type="button" class="btn sm ghost" id="ie-cancel">Batal</button>
          ${isEdit ? `<button type="button" class="btn sm danger" id="ie-delete" style="margin-left:auto">Hapus Modul</button>` : ''}
        </div>
      </form>
    `;
  }

  function renderModal(name) {
    currentDivName = name;
    const d = D.divisi.find(x => x.name === name);
    if (!d) return;
    const menus = D.modules[name] || [];

    const actionsHtml = `
      <div class="mactions">
        <a class="btn sm" target="_blank" href="${D.report}?divisi=${encodeURIComponent(name)}&lengkap=1">⎙ Cetak divisi ini</a>
        ${D.auth ? `
          <button type="button" class="btn sm alt" id="btn-modal-add">+ Tambah Modul</button>
          <a class="btn sm ghost" href="${D.kelola}?divisi=${encodeURIComponent(d.id)}">Kelola Lengkap ↗</a>
        ` : ''}
      </div>
      ${D.auth ? `<div class="edit-hint">Mode Edit Aktif — Klik modul mana saja di bawah untuk mengubah status atau detailnya.</div>` : ''}
      ${renderEditor(d, menus)}
    `;

    const menusHtml = menus.length ? menus.map(m => {
      const counted = m.items.filter(i => i.status !== 'Dinonaktifkan');
      const u = counted.filter(i => isUsed(i.status)).length;
      const p = counted.length > 0 ? (u / counted.length) * 100 : 0;
      return `<div class="menu"><div class="mh"><b>${esc(m.menu)}</b><span>${u}/${counted.length} digunakan</span></div>
        <div class="mini"><i style="width:${p}%"></i></div>
        <div class="chips">${m.items.map(i => {
          const content = `${esc(i.name)}${i.notes ? `<small>${esc(i.notes)}</small>` : ''}`;
          if (D.auth) {
            return `<button type="button" class="chip editable ${cls[i.status] || 'no'}" data-mod-id="${i.id}" title="Klik untuk edit (${esc(i.status)})">${content}</button>`;
          }
          return `<span class="chip ${cls[i.status] || 'no'}" title="${esc(i.status)}">${content}</span>`;
        }).join('')}</div></div>`;
    }).join('') : `<p class="sub" style="margin-top:12px">Belum ada modul pada divisi ini.</p>`;

    $('#mbody').innerHTML = `<p class="eyebrow">Detail Divisi</p><h2>${esc(name)}</h2>
      <p class="sub">${d.total} modul · <b class="g">${d.used} digunakan</b> (${d.often || 0} sering · ${d.rarely || 0} jarang) · <b class="r">${d.unused} tidak digunakan</b>${d.update ? ` · <b class="a">${d.update} butuh update</b>` : ''}${d.inactive ? ` · <span class="muted">${d.inactive} dinonaktifkan (tidak dihitung)</span>` : ''} · ${pf(d.pct)}%</p>
      ${actionsHtml}
      <div class="menus">${menusHtml}</div>`;

    if (D.auth) bindModalEditor(d, menus);
  }

  function bindModalEditor(d, menus) {
    const addBtn = $('#btn-modal-add');
    if (addBtn) {
      addBtn.onclick = () => {
        editorState = { mode: 'add' };
        renderModal(d.name);
        $('#mbody').scrollTop = 0;
      };
    }

    const flatItems = menus.flatMap(m => m.items);
    $('#mbody').querySelectorAll('[data-mod-id]').forEach(chip => {
      chip.onclick = () => {
        const id = Number(chip.dataset.modId);
        const found = flatItems.find(x => x.id === id);
        if (!found) return;
        editorState = { mode: 'edit', item: found };
        renderModal(d.name);
        $('#mbody').scrollTop = 0;
      };
    });

    const cancelBtn = $('#ie-cancel');
    if (cancelBtn) {
      cancelBtn.onclick = () => {
        editorState = null;
        renderModal(d.name);
      };
    }

    const form = $('#inline-mod-form');
    if (form) {
      form.onsubmit = async (e) => {
        e.preventDefault();
        const fd = new FormData(form);
        const body = {
          division_id: d.id,
          menu: String(fd.get('menu') || '').trim(),
          name: String(fd.get('name') || '').trim(),
          status: String(fd.get('status') || 'Sering Digunakan'),
          notes: String(fd.get('notes') || '').trim(),
        };

        const isEdit = editorState && editorState.mode === 'edit';
        const url = isEdit
          ? `${D.endpoints.moduleBase}/${editorState.item.id}`
          : D.endpoints.storeModule;
        const method = isEdit ? 'PUT' : 'POST';

        try {
          const res = await fetch(url, {
            method,
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-TOKEN': csrf,
            },
            body: JSON.stringify(body),
          });
          const payload = await res.json();
          if (!res.ok) {
            throw new Error(payload.message || 'Gagal menyimpan data modul.');
          }
          D.divisi = payload.dashboard.divisi;
          D.modules = payload.dashboard.modules;
          hasMutated = true;
          editorState = null;
          renderModal(d.name);
          showToast(payload.message || 'Berhasil disimpan.');
        } catch (err) {
          showToast(err.message || 'Terjadi kesalahan saat menyimpan.', true);
        }
      };
    }

    const delBtn = $('#ie-delete');
    if (delBtn && editorState && editorState.mode === 'edit') {
      delBtn.onclick = async () => {
        const target = editorState.item;
        if (!confirm(`Hapus modul "${target.name}"?`)) return;
        try {
          const res = await fetch(`${D.endpoints.moduleBase}/${target.id}`, {
            method: 'DELETE',
            headers: {
              'Accept': 'application/json',
              'X-CSRF-TOKEN': csrf,
            },
          });
          const payload = await res.json();
          if (!res.ok) throw new Error(payload.message || 'Gagal menghapus modul.');
          D.divisi = payload.dashboard.divisi;
          D.modules = payload.dashboard.modules;
          hasMutated = true;
          editorState = null;
          renderModal(d.name);
          showToast(payload.message || 'Modul dihapus.');
        } catch (err) {
          showToast(err.message || 'Gagal menghapus modul.', true);
        }
      };
    }
  }

  function open(name) {
    editorState = null;
    renderModal(name);
    $('#modal').hidden = false;
    $('#mbody').scrollTop = 0;
    document.body.style.overflow = 'hidden';
  }

  const close = () => {
    $('#modal').hidden = true;
    document.body.style.overflow = '';
    editorState = null;
    if (hasMutated) {
      hasMutated = false;
      window.location.reload();
    }
  };

  // ===== Detail laporan mingguan =====
  function openReport(id) {
    const r = (D.reports || {})[id];
    if (!r) return;
    const sg = n => (n > 0 ? '+' : '') + pf(n);
    const items = r.items || [];
    const divs = r.divisions || [];
    const itemsHtml = items.length ? `
      <h4 class="rh">Modul yang diupdate (${items.length})</h4>
      <div class="rtable"><table>
        <thead><tr><th>Divisi</th><th>Menu</th><th>Modul</th><th>Perubahan</th><th>Keterangan</th></tr></thead>
        <tbody>${items.map(i => `<tr><td>${esc(i.division)}</td><td>${esc(i.menu)}</td><td><b>${esc(i.module)}</b></td>
          <td>${i.old === 'Baru' ? '<span class="chip new">Modul baru</span>' : `<span class="chip ${cls[i.old] || 'no'}">${esc(i.old)}</span>`} → <span class="chip ${cls[i.new] || 'no'}">${esc(i.new)}</span></td>
          <td>${esc(i.notes)}</td></tr>`).join('')}</tbody>
      </table></div>` : (r.is_baseline ? '' : '<p class="sub" style="margin-top:8px">Tidak ada modul yang diupdate pada laporan ini.</p>');
    const divHtml = divs.length ? `
      <h4 class="rh">Perubahan per divisi dibanding laporan sebelumnya</h4>
      <div class="rdiv">${divs.map(d => `<span><b>${esc(d.name)}</b> ${pf(d.base)}% → ${pf(d.now)}% <em class="${d.delta > 0 ? 'g' : d.delta < 0 ? 'r' : ''}">${sg(d.delta)}</em></span>`).join('')}</div>` : '';

    const dn = r.division_notes || [];
    const slug = t => String(t || 'lain').toLowerCase().replace(/[^a-z0-9]+/g, '-');
    const notesHtml = dn.length ? `
      <h4 class="rh">Keterangan per divisi</h4>
      <div class="rnotes">${dn.map(n => `<div><b>${esc(n.name)}</b><span class="aud-pill ${slug(n.status)}">${esc(n.status || 'Catatan')}</span>${n.note ? `<small>${esc(n.note)}</small>` : ''}</div>`).join('')}</div>` : '';
    $('#mbody').innerHTML = `<p class="eyebrow">${esc(r.label)} · ${esc(r.date_label)}</p><h2>${esc(r.title)}</h2>
      <p class="sub">${pf(r.pct)}% digunakan (${r.used}/${r.total} modul)${r.is_baseline ? '' : ` · <b class="${r.delta > 0 ? 'g' : r.delta < 0 ? 'r' : ''}">${sg(r.delta)} poin</b> dari minggu sebelumnya`}</p>
      ${r.minutes_url ? `<div class="mactions"><a class="btn sm" href="${esc(r.minutes_url)}" target="_blank">📄 Buka Risalah Rapat</a><span class="sub" style="margin:0">${esc(r.minutes_name || '')}</span></div>` : ''}
      ${r.summary ? `<div class="rsum">${esc(r.summary).replace(/\n/g, '<br>')}</div>` : ''}
      ${notesHtml}${itemsHtml}${divHtml}`;
    $('#modal').hidden = false;
    $('#mbody').scrollTop = 0;
    document.body.style.overflow = 'hidden';
  }
  document.querySelectorAll('[data-report], [data-report-id]').forEach(el => {
    el.style.cursor = 'pointer';
    el.addEventListener('click', () => openReport(el.dataset.report || el.dataset.reportId));
  });

  document.querySelectorAll('[data-div]').forEach(el => el.onclick = () => open(el.dataset.div));
  $('#close').onclick = close; $('#modal').onclick = e => { if (e.target.id === 'modal') close(); };

  addEventListener('keydown', e => {
    if (e.key === 'Escape') return close();
    if (!$('#modal').hidden) return;
    const i = cur();
    if (['ArrowRight', 'ArrowDown', 'PageDown'].includes(e.key) && slides[i + 1]) { e.preventDefault(); slides[i + 1].scrollIntoView({ behavior: 'smooth' }); }
    if (['ArrowLeft', 'ArrowUp', 'PageUp'].includes(e.key) && slides[i - 1]) { e.preventDefault(); slides[i - 1].scrollIntoView({ behavior: 'smooth' }); }
  });

  // ===== Animasi =====
  const sel = '.wrap > *, .kpi, .row, .card, .insights article, .steps li';
  slides.forEach(s => s.querySelectorAll(sel).forEach((el, i) => { el.classList.add('rv'); el.style.setProperty('--d', Math.min(i * .06, .9) + 's'); }));
  const count = (el, to, dec, suf, ms = 1400) => {
    const t0 = performance.now(), tick = t => { const k = Math.min((t - t0) / ms, 1), v = to * (1 - Math.pow(1 - k, 3));
      el.textContent = v.toLocaleString('id-ID', { minimumFractionDigits: dec, maximumFractionDigits: dec }) + suf; if (k < 1) requestAnimationFrame(tick); };
    requestAnimationFrame(tick);
  };
  const reveal = new IntersectionObserver(es => es.forEach(e => {
    if (!e.isIntersecting) return;
    e.target.querySelectorAll('.rv').forEach(x => x.classList.add('in'));
    if (e.target.classList.contains('hero') && !e.target.dataset.done) {
      e.target.dataset.done = 1;
      e.target.querySelectorAll('.kpi b, .gauge b').forEach(b => {
        const raw = b.textContent, v = parseFloat(raw.replace(/\./g, '').replace(',', '.')), dec = (raw.split(',')[1] || '').replace('%', '').length;
        count(b, v, dec, raw.includes('%') ? '%' : '');
      });
      const g = e.target.querySelector('.gauge'), p = parseFloat(g.style.getPropertyValue('--p')), t0 = performance.now();
      const f = t => { const k = Math.min((t - t0) / 1600, 1); g.style.setProperty('--p', p * (1 - Math.pow(1 - k, 3))); if (k < 1) requestAnimationFrame(f); };
      g.style.setProperty('--p', 0); requestAnimationFrame(f);
    }
  }), { threshold: .3 });
  slides.forEach(s => reveal.observe(s));
})();
