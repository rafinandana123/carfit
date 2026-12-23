(() => {
  'use strict';

  document.addEventListener('DOMContentLoaded', () => {
    if (!window.CF) return;
    const { $, $$, rp, pct, esc, api, toast, badge, debounce, fmtDateTime,
            loadingHTML, showError, busy, formMessage, markFields, pagerHTML, bindPager, unitOf, kmUnit } = window.CF;

    const KIND = { published: ['success', 'Dipublikasikan'], draft: ['warning', 'Draf'] };
    const statusPill = s => `<span class="status status-${KIND[s][0]}">${KIND[s][1]}</span>`;

    const ACTION_LABEL = {
      'car.create': 'Menambah mobil', 'car.update': 'Mengubah mobil', 'car.delete': 'Menghapus mobil', 'car.status': 'Mengubah status mobil',
      'brand.create': 'Menambah merek', 'brand.update': 'Mengubah merek', 'brand.delete': 'Menghapus merek',
      'user.register': 'Pendaftaran akun', 'user.login': 'Login', 'user.logout': 'Logout', 'user.status': 'Mengubah status akun',
      'user.role': 'Mengubah peran akun', 'user.reset': 'Reset kata sandi', 'user.delete': 'Menghapus akun', 'profile.save': 'Menyimpan profil'
    };

    /* ============================ Ringkasan ============================ */
    if ($('#adminDashboard')) {
      let stats = null;
      let range = 'daily';

      const cards = t => `
        <div class="finance-card"><span class="finance-label">Total mobil</span><strong>${t.cars}</strong><small>${t.published} dipublikasikan • ${t.draft} draf</small></div>
        <div class="finance-card"><span class="finance-label">Pengguna</span><strong>${t.users}</strong><small>${t.users_active} akun aktif</small></div>
        <div class="finance-card"><span class="finance-label">Total analisis</span><strong>${t.analyses}</strong><small>${t.analyses_7d} dalam 7 hari terakhir</small></div>
        <div class="finance-card finance-highlight"><span class="finance-label">Rata-rata harga</span><strong>${rp(t.avg_price)}</strong><small>${t.brands} merek • mobil dipublikasikan</small></div>`;

      const columns = rows => {
        const max = Math.max(1, ...rows.map(r => r.count));
        if (!rows.some(r => r.count)) {
          return '<p class="empty-note">Belum ada analisis pada rentang ini.</p>';
        }
        return `<div class="col-chart" role="img" aria-label="Grafik jumlah analisis">${rows.map(r => `
          <div class="col">
            <span class="col-val">${r.count || ''}</span>
            <span class="col-bar" style="--h:${(r.count / max * 100).toFixed(1)}%" title="${esc(r.label)}: ${r.count} analisis"></span>
            <span class="col-label">${esc(r.label)}</span>
          </div>`).join('')}</div>`;
      };

      const hbars = (rows, fmt) => {
        if (!rows.length) return '<p class="empty-note">Belum ada data.</p>';
        const max = Math.max(1, ...rows.map(r => r.value));
        return `<div class="hbars">${rows.map(r => `
          <div class="hbar-row">
            <span class="hbar-name">${esc(r.name)}</span>
            <span class="hbar-track"><span class="hbar-fill ${r.cls || ''}" style="--w:${(r.value / max * 100).toFixed(1)}%"></span></span>
            <strong class="hbar-val">${fmt ? fmt(r) : r.value}</strong>
          </div>`).join('')}</div>`;
      };

      const draw = () => {
        $('#statCards').innerHTML = cards(stats.totals);
        $('#activityChart').innerHTML = columns(stats[range]);

        $('#brandChart').innerHTML = hbars(
          stats.brands.map(b => ({ name: b.name, value: b.count, avg: b.avg_price })),
          r => `${r.value} mobil • rata-rata ${rp(r.avg)}`
        );

        const v = stats.verdicts;
        $('#verdictChart').innerHTML = hbars([
          { name: 'Sesuai', value: v['SESUAI'], cls: 'ok' },
          { name: 'Perlu Pertimbangan', value: v['PERLU PERTIMBANGAN'], cls: 'warn' },
          { name: 'Belum Sesuai', value: v['BELUM SESUAI'], cls: 'bad' }
        ]);

        $('#bodyChart').innerHTML = hbars(stats.body_types.map(b => ({ name: b.name, value: b.count })));

        $('#recentRows').innerHTML = stats.recent.length
          ? stats.recent.map(r => `
              <tr>
                <td>${fmtDateTime(r.date)}</td>
                <td>${esc(r.user)}</td>
                <td><strong>${esc(r.car)}</strong><br><small>${rp(r.price)}</small></td>
                <td>${rp(r.monthly_load)}</td>
                <td>${pct(r.ratio)}</td>
                <td>${badge(r.status)}</td>
              </tr>`).join('')
          : '<tr><td colspan="6">Belum ada analisis.</td></tr>';

        $('#activityList').innerHTML = stats.activity.length
          ? stats.activity.map(a => `
              <li><strong>${esc(ACTION_LABEL[a.action] || a.action)}</strong>
                ${a.detail ? `<span>${esc(a.detail)}</span>` : ''}
                <small>${esc(a.user)} • ${fmtDateTime(a.date)}</small></li>`).join('')
          : '<li>Belum ada aktivitas.</li>';
      };

      const load = async () => {
        $('#statCards').innerHTML = loadingHTML('Memuat statistik…');
        try {
          stats = await api('admin/stats.php');
          draw();
        } catch (err) {
          showError($('#statCards'), err.message, load);
        }
      };

      $$('.seg-btn').forEach(b => b.addEventListener('click', () => {
        range = b.dataset.range;
        $$('.seg-btn').forEach(x => x.classList.toggle('active', x === b));
        if (stats) $('#activityChart').innerHTML = columns(stats[range]);
      }));

      load();
    }

    /* ============================ Data mobil ============================ */
    if ($('#carsAdmin')) {
      const rows = $('#carRows');
      const pager = $('#carPager');
      const dlg = $('#carDialog');
      const form = $('#carForm');
      let page = 1;
      let list = [];
      let brandsLoaded = false;
      let seq = 0;

      const brandSelectHTML = names =>
        '<option value="">Pilih merek…</option>' +
        names.map(b => `<option value="${esc(b)}">${esc(b)}</option>`).join('') +
        '<option value="__other__">Lainnya… (tambah merek baru)</option>';

      const fillBrandSelects = names => {
        const f = $('#brandFilter');
        const keep = f.value;
        f.innerHTML = '<option value="">Semua merek</option>' + names.map(b => `<option value="${esc(b)}">${esc(b)}</option>`).join('');
        f.value = keep;
        $('#brand').innerHTML = brandSelectHTML(names);
      };

      const rowHTML = c => `
        <tr>
          <td><span class="thumb">${c.image_url ? `<img src="${esc(c.image_url)}" alt="" loading="lazy" data-car-img data-soft>` : '<svg viewBox="0 0 400 160" aria-hidden="true"><use href="#car"/></svg>'}</span></td>
          <td><strong>${esc(c.brand)} ${esc(c.name)}</strong><br><small>${c.year} • ${esc(c.cond)} • ${esc(c.energy)}</small></td>
          <td>${esc(c.body_type)}</td>
          <td>${rp(c.price)}</td>
          <td>${c.kmpl} ${kmUnit(c)}</td>
          <td>${statusPill(c.status)}</td>
          <td class="row-actions">
            <button type="button" class="btn btn-secondary btn-sm" data-edit="${c.id}">Edit</button>
            <button type="button" class="btn btn-secondary btn-sm" data-toggle="${c.id}">${c.status === 'published' ? 'Sembunyikan' : 'Publikasikan'}</button>
            <button type="button" class="btn btn-danger btn-sm" data-del="${c.id}">Hapus</button>
          </td>
        </tr>`;

      const load = async () => {
        const my = ++seq;
        const qs = new URLSearchParams({ page, per_page: 10 });
        const q = $('#carSearch').value.trim();
        if (q) qs.set('q', q);
        if ($('#brandFilter').value) qs.set('brand', $('#brandFilter').value);
        if ($('#statusFilter').value) qs.set('status', $('#statusFilter').value);
        if ($('#sortCars').value) qs.set('sort', $('#sortCars').value);

        rows.innerHTML = '<tr><td colspan="7">Memuat…</td></tr>';
        try {
          const d = await api('admin/cars.php?' + qs);
          if (my !== seq) return;
          if (!brandsLoaded) { fillBrandSelects(d.brands); brandsLoaded = true; }
          list = d.items;
          page = d.page;
          $('#carsTotal').textContent = `(${d.total})`;
          rows.innerHTML = list.length ? list.map(rowHTML).join('') : '<tr><td colspan="7">Tidak ada mobil yang cocok dengan filter.</td></tr>';
          pager.innerHTML = pagerHTML(d.page, d.pages);
          pager.hidden = d.pages <= 1;
        } catch (err) {
          if (my !== seq) return;
          rows.innerHTML = `<tr><td colspan="7"><div class="state state-error" role="alert"><p>${esc(err.message)}</p></div></td></tr>`;
        }
      };

      const reload = () => { page = 1; load(); };
      $('#carSearch').addEventListener('input', debounce(reload, 350));
      ['#brandFilter', '#statusFilter', '#sortCars'].forEach(s => $(s).addEventListener('change', reload));
      bindPager(pager, p => { page = p; load(); });

      /* ---- Dialog tambah/edit ---- */
      const preview = $('#carImagePreview');
      let pendingFile = null;

      const setPreview = url => {
        if (url) { preview.src = url; preview.hidden = false; }
        else { preview.removeAttribute('src'); preview.hidden = true; }
      };

      const toggleOther = () => {
        const other = $('#brand').value === '__other__';
        $('#brandOtherWrap').hidden = !other;
        $('#brandOther').required = other;
      };
      $('#brand').addEventListener('change', toggleOther);

      const openForm = car => {
        form.reset();
        formMessage(form, '');
        $$('[aria-invalid]', form).forEach(el => el.removeAttribute('aria-invalid'));
        pendingFile = null;
        $('#removeImage').checked = false;
        $('#carId').value = car ? car.id : '';
        $('#dialogTitle').textContent = car ? 'Edit mobil' : 'Tambah mobil';

        if (car) {
          if (![...$('#brand').options].some(o => o.value === car.brand)) {
            $('#brand').insertAdjacentHTML('afterbegin', `<option value="${esc(car.brand)}">${esc(car.brand)}</option>`);
          }
          $('#brand').value = car.brand;
          $('#name').value = car.name;
          $('#year').value = car.year;
          $('#body_type').value = car.body_type;
          $('#cond').value = car.cond;
          $('#energy').value = car.energy;
          $('#status').value = car.status;
          $('#kmpl').value = car.kmpl;
          $('#price').value = car.price;
          $('#energy_price').value = car.energy_price;
          $('#tax').value = car.tax;
          $('#service').value = car.service;
          $('#reserve').value = car.reserve;
          $('#initial').value = car.initial;
          setPreview(car.image_url);
          $('#removeImageWrap').hidden = !car.image_url;
        } else {
          $('#year').value = new Date().getFullYear();
          setPreview(null);
          $('#removeImageWrap').hidden = true;
        }
        toggleOther();
        dlg.showModal();
      };

      $('#addCar').addEventListener('click', () => openForm(null));
      $('#cancelDialog').addEventListener('click', () => dlg.close());

      // Perkecil foto di browser sebelum diunggah (server tetap memvalidasi ulang).
      const shrink = file => new Promise(resolve => {
        if (file.size <= 400 * 1024 && /^image\/(jpeg|png|webp)$/.test(file.type)) { resolve(file); return; }
        const url = URL.createObjectURL(file);
        const img = new Image();
        img.onload = () => {
          const k = Math.min(1, 1200 / Math.max(img.width, img.height));
          const c = document.createElement('canvas');
          c.width = Math.round(img.width * k);
          c.height = Math.round(img.height * k);
          c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
          URL.revokeObjectURL(url);
          c.toBlob(b => resolve(b ? new File([b], 'foto.jpg', { type: 'image/jpeg' }) : file), 'image/jpeg', 0.85);
        };
        img.onerror = () => { URL.revokeObjectURL(url); resolve(file); };
        img.src = url;
      });

      $('#carImage').addEventListener('change', async e => {
        const f = e.target.files[0];
        formMessage(form, '');
        if (!f) { pendingFile = null; return; }
        if (!/^image\/(jpeg|png|webp)$/.test(f.type)) {
          formMessage(form, 'Format foto harus JPG, PNG, atau WebP.');
          e.target.value = '';
          pendingFile = null;
          return;
        }
        pendingFile = await shrink(f);
        if (pendingFile.size > 2 * 1024 * 1024) {
          formMessage(form, 'Ukuran foto masih di atas 2 MB. Pilih foto yang lebih kecil.');
          pendingFile = null;
          e.target.value = '';
          return;
        }
        setPreview(URL.createObjectURL(pendingFile));
        $('#removeImage').checked = false;
      });

      form.addEventListener('submit', async e => {
        e.preventDefault();
        formMessage(form, '');

        let brand = $('#brand').value;
        if (brand === '__other__') brand = $('#brandOther').value.trim();
        if (!brand) { formMessage(form, 'Pilih atau isi nama merek.'); $('#brand').focus(); return; }

        const fd = new FormData();
        fd.append('action', 'save');
        if ($('#carId').value) fd.append('id', $('#carId').value);
        fd.append('brand', brand);
        ['name', 'year', 'body_type', 'cond', 'energy', 'status', 'kmpl', 'price', 'energy_price', 'tax', 'service', 'reserve', 'initial']
          .forEach(k => fd.append(k, $('#' + k).value));
        if (pendingFile) fd.append('image', pendingFile, pendingFile.name || 'foto.jpg');
        if ($('#removeImage').checked) fd.append('remove_image', '1');

        const btn = $('#saveCar');
        busy(btn, true, 'Menyimpan…');
        try {
          const saved = await api('admin/cars.php', { method: 'POST', form: fd });
          dlg.close();
          toast(`${saved.brand} ${saved.name} tersimpan`);
          brandsLoaded = false;
          load();
        } catch (err) {
          formMessage(form, err.message);
          markFields(form, err.fields, { image: 'carImage' });
        } finally {
          busy(btn, false);
        }
      });

      rows.addEventListener('click', async e => {
        const edit = e.target.closest('[data-edit]');
        const tog = e.target.closest('[data-toggle]');
        const del = e.target.closest('[data-del]');

        if (edit) {
          const car = list.find(c => c.id === Number(edit.dataset.edit));
          if (car) openForm(car);
        } else if (tog) {
          try {
            const c = await api('admin/cars.php', { method: 'POST', body: { action: 'toggle_status', id: Number(tog.dataset.toggle) } });
            toast(`${c.brand} ${c.name}: ${c.status === 'published' ? 'dipublikasikan' : 'disembunyikan'}`);
            load();
          } catch (err) { toast(err.message); }
        } else if (del) {
          const car = list.find(c => c.id === Number(del.dataset.del));
          if (!car || !confirm(`Hapus ${car.brand} ${car.name}? Riwayat analisis lama tetap tersimpan.`)) return;
          try {
            await api('admin/cars.php', { method: 'POST', body: { action: 'delete', id: car.id } });
            toast('Mobil dihapus');
            brandsLoaded = false;
            load();
          } catch (err) { toast(err.message); }
        }
      });

      load();
    }

    /* ============================ Merek ============================ */
    if ($('#brandsAdmin')) {
      const rows = $('#brandRows');
      const pager = $('#brandPager');
      const PER = 10;
      let all = [];
      let page = 1;

      const filtered = () => {
        const q = $('#brandSearch').value.trim().toLowerCase();
        const src = $('#brandSource').value;
        return all.filter(b =>
          (!q || b.name.toLowerCase().includes(q)) &&
          (!src || (src === 'base' ? b.is_base : !b.is_base)));
      };

      const render = () => {
        const list = filtered();
        const pages = Math.max(1, Math.ceil(list.length / PER));
        page = Math.min(page, pages);
        const slice = list.slice((page - 1) * PER, page * PER);

        $('#brandsTotal').textContent = `(${list.length})`;
        rows.innerHTML = slice.length ? slice.map(b => `
          <tr>
            <td><strong>${esc(b.name)}</strong></td>
            <td>${b.cars}</td>
            <td>${b.is_base ? 'Bawaan' : 'Tambahan admin'}</td>
            <td class="row-actions">
              ${b.is_base ? '<small>—</small>' : `
                <button type="button" class="btn btn-secondary btn-sm" data-brand-rename="${b.id}">Ubah nama</button>
                <button type="button" class="btn btn-danger btn-sm" data-brand-del="${b.id}" ${b.cars ? 'disabled title="Masih dipakai mobil"' : ''}>Hapus</button>`}
            </td>
          </tr>`).join('') : '<tr><td colspan="4">Tidak ada merek yang cocok.</td></tr>';

        pager.innerHTML = pagerHTML(page, pages);
        pager.hidden = pages <= 1;
      };

      const load = async () => {
        try {
          all = await api('admin/brands.php');
          render();
        } catch (err) {
          rows.innerHTML = `<tr><td colspan="4">${esc(err.message)}</td></tr>`;
        }
      };

      $('#brandSearch').addEventListener('input', debounce(() => { page = 1; render(); }, 250));
      $('#brandSource').addEventListener('change', () => { page = 1; render(); });
      bindPager(pager, p => { page = p; render(); });

      $('#addBrandForm').addEventListener('submit', async e => {
        e.preventDefault();
        const input = $('#newBrand');
        try {
          const d = await api('admin/brands.php', { method: 'POST', body: { action: 'add', name: input.value } });
          input.value = '';
          toast(`Merek ${d.name} ditambahkan`);
          load();
        } catch (err) { toast(err.message); }
      });

      rows.addEventListener('click', async e => {
        const ren = e.target.closest('[data-brand-rename]');
        const del = e.target.closest('[data-brand-del]');
        try {
          if (ren) {
            const b = all.find(x => x.id === Number(ren.dataset.brandRename));
            const name = prompt('Nama merek baru:', b.name);
            if (name === null || !name.trim()) return;
            await api('admin/brands.php', { method: 'POST', body: { action: 'rename', id: b.id, name } });
            toast('Nama merek diperbarui');
          } else if (del && !del.disabled) {
            const b = all.find(x => x.id === Number(del.dataset.brandDel));
            if (!confirm(`Hapus merek ${b.name}?`)) return;
            await api('admin/brands.php', { method: 'POST', body: { action: 'delete', id: b.id } });
            toast('Merek dihapus');
          } else return;
          load();
        } catch (err) { toast(err.message); }
      });

      load();
    }

    /* ============================ Pengguna ============================ */
    if ($('#usersAdmin')) {
      const rows = $('#userRows');
      const pager = $('#userPager');
      let page = 1;
      let list = [];
      let seq = 0;

      const rowHTML = u => `
        <tr>
          <td><strong>${esc(u.name)}</strong>${u.is_self ? ' <small>(Anda)</small>' : ''}<br><small>${esc(u.email)}</small></td>
          <td><span class="status status-${u.role === 'admin' ? 'warning' : 'success'}">${u.role === 'admin' ? 'Admin' : 'Pengguna'}</span></td>
          <td><span class="status status-${u.status === 'active' ? 'success' : 'danger'}">${u.status === 'active' ? 'Aktif' : 'Nonaktif'}</span></td>
          <td>${u.has_profile ? 'Terisi' : '<small>Belum</small>'}</td>
          <td>${u.analyses}</td>
          <td>${u.last_login_at ? fmtDateTime(u.last_login_at) : '<small>Belum pernah</small>'}</td>
          <td class="row-actions">
            ${u.is_self ? '<small>—</small>' : `
              <button type="button" class="btn btn-secondary btn-sm" data-status="${u.id}" data-to="${u.status === 'active' ? 'inactive' : 'active'}">${u.status === 'active' ? 'Nonaktifkan' : 'Aktifkan'}</button>
              <button type="button" class="btn btn-secondary btn-sm" data-role="${u.id}" data-to="${u.role === 'admin' ? 'user' : 'admin'}">${u.role === 'admin' ? 'Jadikan pengguna' : 'Jadikan admin'}</button>
              <button type="button" class="btn btn-secondary btn-sm" data-reset="${u.id}">Reset sandi</button>
              <button type="button" class="btn btn-danger btn-sm" data-del="${u.id}">Hapus</button>`}
          </td>
        </tr>`;

      const load = async () => {
        const my = ++seq;
        const qs = new URLSearchParams({ page, per_page: 10 });
        const q = $('#userSearch').value.trim();
        if (q) qs.set('q', q);
        if ($('#roleFilter').value) qs.set('role', $('#roleFilter').value);
        if ($('#userStatusFilter').value) qs.set('status', $('#userStatusFilter').value);
        if ($('#userSort').value) qs.set('sort', $('#userSort').value);

        rows.innerHTML = '<tr><td colspan="7">Memuat…</td></tr>';
        try {
          const d = await api('admin/users.php?' + qs);
          if (my !== seq) return;
          list = d.items;
          page = d.page;
          $('#usersTotal').textContent = `(${d.total})`;
          rows.innerHTML = list.length ? list.map(rowHTML).join('') : '<tr><td colspan="7">Tidak ada pengguna yang cocok.</td></tr>';
          pager.innerHTML = pagerHTML(d.page, d.pages);
          pager.hidden = d.pages <= 1;
        } catch (err) {
          if (my !== seq) return;
          rows.innerHTML = `<tr><td colspan="7"><div class="state state-error" role="alert"><p>${esc(err.message)}</p></div></td></tr>`;
        }
      };

      const reload = () => { page = 1; load(); };
      $('#userSearch').addEventListener('input', debounce(reload, 350));
      ['#roleFilter', '#userStatusFilter', '#userSort'].forEach(s => $(s).addEventListener('change', reload));
      bindPager(pager, p => { page = p; load(); });

      const act = async (body, okMsg) => {
        try {
          const d = await api('admin/users.php', { method: 'POST', body });
          if (okMsg) toast(okMsg);
          load();
          return d;
        } catch (err) { toast(err.message); return null; }
      };

      rows.addEventListener('click', async e => {
        const st = e.target.closest('[data-status]');
        const ro = e.target.closest('[data-role]');
        const rs = e.target.closest('[data-reset]');
        const de = e.target.closest('[data-del]');
        const find = id => list.find(u => u.id === Number(id));

        if (st) {
          const u = find(st.dataset.status);
          if (st.dataset.to === 'inactive' && !confirm(`Nonaktifkan akun ${u.email}? Pengguna tidak bisa masuk.`)) return;
          act({ action: 'set_status', id: u.id, status: st.dataset.to }, 'Status akun diperbarui');
        } else if (ro) {
          const u = find(ro.dataset.role);
          if (!confirm(`Ubah peran ${u.email} menjadi ${ro.dataset.to === 'admin' ? 'Admin' : 'Pengguna'}?`)) return;
          act({ action: 'set_role', id: u.id, role: ro.dataset.to }, 'Peran akun diperbarui');
        } else if (rs) {
          const u = find(rs.dataset.reset);
          if (!confirm(`Reset kata sandi ${u.email}? Kata sandi lama tidak berlaku lagi.`)) return;
          const d = await act({ action: 'reset_password', id: u.id }, '');
          if (d) alert(`Kata sandi sementara untuk ${u.email}:\n\n${d.temp_password}\n\nCatat sekarang. Kata sandi ini tidak akan ditampilkan lagi.`);
        } else if (de) {
          const u = find(de.dataset.del);
          if (!confirm(`Hapus akun ${u.email} beserta profil dan riwayat analisisnya? Tindakan ini tidak bisa dibatalkan.`)) return;
          act({ action: 'delete', id: u.id }, 'Akun dihapus');
        }
      });

      load();
    }
  });
})();
