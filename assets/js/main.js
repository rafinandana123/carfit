(() => {
  'use strict';

  /* ================= Helper ================= */
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];

  const rp = n => 'Rp' + Math.round(Number(n) || 0).toLocaleString('id-ID');
  const pct = n =>
    (Number(n) || 0).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + '%';

  const esc = v => String(v ?? '').replace(/[&<>"']/g, ch => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
  }[ch]));

  const debounce = (fn, ms = 300) => {
    let t;
    return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); };
  };

  const fmtDate = iso => {
    const d = new Date(iso);
    return isNaN(d) ? '-' : d.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
  };
  const fmtDateTime = iso => {
    const d = new Date(iso);
    return isNaN(d) ? '-' : d.toLocaleString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
  };

  /* ================= Data dari server & klien API ================= */
  const DATA = (() => {
    try { return JSON.parse(document.getElementById('carfit-data').textContent) || {}; }
    catch { return {}; }
  })();
  const BASE = DATA.base || '';
  const USER = DATA.user || null;
  let CSRF = DATA.csrf || '';
  const href = p => BASE + '/' + p;

  async function api(path, { method = 'GET', body, form } = {}) {
    const headers = { Accept: 'application/json' };
    let payload;

    if (form) {
      payload = form;
    } else if (body !== undefined) {
      headers['Content-Type'] = 'application/json';
      payload = JSON.stringify(body);
    }
    if (method !== 'GET') headers['X-CSRF-Token'] = CSRF;

    let res;
    try {
      res = await fetch(`${BASE}/api/${path}`, { method, headers, body: payload, credentials: 'same-origin' });
    } catch {
      const err = new Error('Tidak dapat terhubung ke server. Periksa koneksi dan pastikan Apache berjalan.');
      err.network = true;
      throw err;
    }

    let json = null;
    try { json = await res.json(); } catch { /* respons bukan JSON */ }

    if (res.status === 401 && !path.startsWith('auth.php')) {
      location.replace(href('auth.php'));
      throw new Error('Sesi berakhir. Silakan masuk kembali.');
    }
    if (!res.ok || !json || json.ok === false) {
      const err = new Error((json && json.error) || 'Terjadi kesalahan pada server.');
      err.status = res.status;
      err.fields = json && json.fields;
      throw err;
    }
    return json.data;
  }

  /* ================= Status & komponen kecil ================= */
  const PURPOSE = { kerja: 'Kerja', keluarga: 'Keluarga', hobi: 'Hobi' };
  const purposeLabel = v => PURPOSE[v] || '-';

  const cls = s =>
    s === 'SESUAI' ? 'success' : s === 'PERLU PERTIMBANGAN' ? 'warning' : 'danger';
  const label = s =>
    s === 'SESUAI' ? 'Sesuai' : s === 'PERLU PERTIMBANGAN' ? 'Perlu Pertimbangan' : 'Belum Sesuai';
  const badge = s => `<span class="status status-${cls(s)}">${label(s)}</span>`;

  const unitOf = car => car.energy === 'Listrik' ? 'kWh' : 'liter';
  const kmUnit = car => car.energy === 'Listrik' ? 'km/kWh' : 'km/L';

  const SILHOUETTE =
    '<svg class="car-silhouette" viewBox="0 0 400 160" aria-hidden="true"><use href="#car"/></svg>';

  const carImage = (car, alt = true) => {
    const text = alt ? esc(car.brand + ' ' + car.name) : '';
    return car.image_url
      ? `<img src="${esc(car.image_url)}" data-car-img alt="${text}" loading="lazy">`
      : SILHOUETTE;
  };

  // Foto gagal dimuat -> ganti dengan siluet (tanpa atribut onerror inline, aman untuk CSP).
  document.addEventListener('error', e => {
    const img = e.target;
    if (!(img instanceof HTMLImageElement) || !img.hasAttribute('data-car-img')) return;
    if (img.hasAttribute('data-soft')) img.remove();
    else img.outerHTML = SILHOUETTE;
  }, true);

  const loadingHTML = (text = 'Memuat data…') =>
    `<div class="state state-loading" role="status"><span class="spinner" aria-hidden="true"></span>${esc(text)}</div>`;

  function showError(box, message, retry) {
    box.innerHTML = `<div class="state state-error" role="alert"><p>${esc(message)}</p>${retry ? '<button type="button" class="btn btn-secondary" data-retry>Coba lagi</button>' : ''}</div>`;
    const b = $('[data-retry]', box);
    if (b && retry) b.addEventListener('click', retry);
  }

  function busy(btn, on, text) {
    if (!btn) return;
    if (on) {
      btn.dataset.label = btn.textContent;
      btn.disabled = true;
      btn.textContent = text || 'Memproses…';
    } else {
      btn.disabled = false;
      if (btn.dataset.label) btn.textContent = btn.dataset.label;
    }
  }

  /** Pesan formulir inline + tandai kolom yang salah. */
  function formMessage(form, text, type = 'error') {
    let m = $('.form-message', form);
    if (!m) {
      m = document.createElement('p');
      m.className = 'form-message';
      m.setAttribute('role', 'alert');
      const anchor = $('.profile-actions, .analysis-actions, .admin-form-actions, .auth-submit', form);
      if (anchor) anchor.before(m); else form.append(m);
    }
    m.textContent = text || '';
    m.dataset.type = type;
    m.hidden = !text;
  }

  function markFields(form, fields, map = {}) {
    $$('[aria-invalid="true"]', form).forEach(el => el.removeAttribute('aria-invalid'));
    let first = null;
    Object.keys(fields || {}).forEach(k => {
      const el = form.elements.namedItem(map[k] || k);
      if (el && el.setAttribute) {
        el.setAttribute('aria-invalid', 'true');
        if (!first) first = el;
      }
    });
    if (first && first.focus) first.focus();
  }

  function gaugeHTML(B, limitPct, size = '') {
    const SCALE = 60;
    const frac = Math.min(1, Math.max(0, B / SCALE));
    const over = B > limitPct * 100 + 1e-6;
    const a = Math.PI * (1 - Math.min(1, (limitPct * 100) / SCALE));
    const pt = r => `${(100 + r * Math.cos(a)).toFixed(1)}`;
    const py = r => `${(100 - r * Math.sin(a)).toFixed(1)}`;
    const arc = 'M20 100 A80 80 0 0 1 180 100';

    return `
      <div class="gauge ${size} ${over ? 'over' : ''}" role="img"
           aria-label="Beban ${pct(B)}, batas ${Math.round(limitPct * 100)}%">
        <div class="g-dial">
          <svg viewBox="0 0 200 112" aria-hidden="true">
            <path class="g-track" d="${arc}" pathLength="100"/>
            <path class="g-fill" d="${arc}" pathLength="100" style="--v:${(frac * 100).toFixed(1)}"/>
            <line class="g-limit-outline" x1="${pt(66)}" y1="${py(66)}" x2="${pt(94)}" y2="${py(94)}"/>
            <line class="g-limit" x1="${pt(66)}" y1="${py(66)}" x2="${pt(94)}" y2="${py(94)}"/>
          </svg>
          <div class="g-read">
            <strong data-count="${B.toFixed(1)}" data-decimals="1" data-suffix="%">${pct(B)}</strong>
            <span>beban kendaraan</span>
          </div>
        </div>
        <div class="g-scale"><span>0%</span><span>batas ${Math.round(limitPct * 100)}%</span><span>60%+</span></div>
      </div>
    `;
  }

  function barHTML(B, limitPct) {
    const SCALE = 60;
    const w = Math.min(100, Math.max(0, (B / SCALE) * 100));
    const m = Math.min(100, ((limitPct * 100) / SCALE) * 100);

    return `
      <div class="bar" data-reveal role="img"
           aria-label="Beban ${pct(B)}, batas ${Math.round(limitPct * 100)}%">
        <div class="bar-fill ${B > limitPct * 100 + 1e-6 ? 'over' : ''}" style="--w:${w.toFixed(1)}%"></div>
        <span class="bar-limit" style="left:${m.toFixed(1)}%"></span>
      </div>`;
  }

  function toast(message) {
    let region = $('.toast-region');

    if (!region) {
      region = document.createElement('div');
      region.className = 'toast-region';
      region.setAttribute('role', 'status');
      region.setAttribute('aria-live', 'polite');
      document.body.append(region);
    }

    const el = document.createElement('div');
    el.className = 'toast';
    el.textContent = message;
    region.append(el);

    setTimeout(() => {
      el.classList.add('out');
      setTimeout(() => el.remove(), 320);
    }, 2600);
  }

  /** Pagination: tombol sebelumnya/berikutnya + nomor halaman. */
  function pagerHTML(page, pages) {
    if (pages <= 1) return '';
    const nums = new Set([1, pages, page - 1, page, page + 1]);
    const list = [...nums].filter(n => n >= 1 && n <= pages).sort((a, b) => a - b);
    let out = `<button type="button" class="pager-btn" data-page="${page - 1}" ${page <= 1 ? 'disabled' : ''} aria-label="Halaman sebelumnya">‹</button>`;
    let prev = 0;
    list.forEach(n => {
      if (n - prev > 1) out += '<span class="pager-gap" aria-hidden="true">…</span>';
      out += `<button type="button" class="pager-btn ${n === page ? 'active' : ''}" data-page="${n}" ${n === page ? 'aria-current="page"' : ''}>${n}</button>`;
      prev = n;
    });
    out += `<button type="button" class="pager-btn" data-page="${page + 1}" ${page >= pages ? 'disabled' : ''} aria-label="Halaman berikutnya">›</button>`;
    return out;
  }

  function bindPager(nav, onPage) {
    nav.addEventListener('click', e => {
      const b = e.target.closest('[data-page]');
      if (!b || b.disabled) return;
      onPage(Number(b.dataset.page));
    });
  }

  /* ================= Efek visual ================= */
  const SPRITE = `
    <svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
      <symbol id="car" viewBox="0 0 400 160">
        <g fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke">
          <path vector-effect="non-scaling-stroke" d="M16 124V108c0-10 8-15 22-18l50-12c12-12 30-24 54-29 24-5 54-6 84-5 26 1 44 8 60 20l32 22 42 7c16 3 26 10 26 21v10h-44a36 36 0 0 0-72 0H132a36 36 0 0 0-72 0z"/>
          <path vector-effect="non-scaling-stroke" d="M98 78c10-12 24-20 42-24l56-2v26zM208 52l44 1c12 3 22 9 32 17l12 8H208zM204 52v60"/>
          <circle vector-effect="non-scaling-stroke" cx="96" cy="124" r="27"/>
          <circle vector-effect="non-scaling-stroke" cx="96" cy="124" r="13"/>
          <circle vector-effect="non-scaling-stroke" cx="306" cy="124" r="27"/>
          <circle vector-effect="non-scaling-stroke" cx="306" cy="124" r="13"/>
          <path vector-effect="non-scaling-stroke" d="M372 100l14 3M20 110h14"/>
        </g>
      </symbol>
    </svg>`;

  const fx = (() => {
    const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
    let io = null;

    const fmt = (el, v) => {
      const d = Number(el.dataset.decimals) || 0;
      const text = el.dataset.format === 'rp'
        ? rp(v)
        : v.toLocaleString('id-ID', { minimumFractionDigits: d, maximumFractionDigits: d });

      return text + (el.dataset.suffix || '');
    };

    const countUp = el => {
      const to = Number(el.dataset.count) || 0;

      if (reduce) { el.textContent = fmt(el, to); return; }

      const t0 = performance.now();
      const tick = now => {
        const k = Math.min(1, (now - t0) / 1000);
        el.textContent = fmt(el, to * (1 - Math.pow(1 - k, 3)));
        if (k < 1) requestAnimationFrame(tick);
      };

      requestAnimationFrame(tick);
    };

    const show = el => {
      if (el.hasAttribute('data-reveal')) el.classList.add('seen');
      if (el.classList.contains('gauge')) el.classList.add('in');
      if (el.hasAttribute('data-count')) countUp(el);
    };

    const scan = (root = document) => {
      $$('[data-reveal], .gauge, [data-count]', root).forEach(el => {
        if (el.dataset.fx) return;
        el.dataset.fx = '1';
        if (io) io.observe(el); else show(el);
      });
    };

    const parallax = () => {
      const layers = $$('[data-depth]');
      if (reduce || !layers.length) return;

      let queued = false;

      addEventListener('scroll', () => {
        if (queued || innerWidth < 900) return;
        queued = true;

        requestAnimationFrame(() => {
          layers.forEach(l => {
            l.style.transform = `translate3d(0, ${(scrollY * Number(l.dataset.depth)).toFixed(1)}px, 0)`;
          });
          queued = false;
        });
      }, { passive: true });
    };

    const init = () => {
      document.body.insertAdjacentHTML('afterbegin', SPRITE);

      if (!reduce && 'IntersectionObserver' in window) {
        document.documentElement.classList.add('fx');

        io = new IntersectionObserver(entries => {
          entries.forEach(e => {
            if (!e.isIntersecting) return;
            show(e.target);
            io.unobserve(e.target);
          });
        }, { threshold: 0.15 });
      }

      parallax();

      const nav = $('.navbar');
      const onScroll = () => nav && nav.classList.toggle('scrolled', scrollY > 8);
      addEventListener('scroll', onScroll, { passive: true });
      onScroll();

      document.addEventListener('click', e => {
        const a = e.target.closest('a[href]');
        if (!a || e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0) return;
        if (a.target && a.target !== '_self') return;
        if (a.origin !== location.origin || !a.pathname.endsWith('.php') || a.pathname.includes('/api/')) return;
        if (a.pathname === location.pathname && a.hash) return; // lompat anchor di halaman yang sama

        e.preventDefault();
        document.body.classList.add('leaving');
        setTimeout(() => { location.href = a.href; }, 180);
      });

      addEventListener('pageshow', () => document.body.classList.remove('leaving'));
    };

    return { init, scan };
  })();

  /* ================= Navbar & sesi ================= */
  function initNav() {
    const header = $('.navbar');
    const menu = $('.nav-menu');
    const action = $('#navAction');
    const user = USER;

    if (!header || !menu || !action) return;

    if (user) {
      menu.insertAdjacentHTML(
        'beforeend',
        user.role === 'admin'
          ? `<a href="${href('admin/index.php')}">Panel Admin</a>`
          : `<a href="${href('dashboard.php')}">Dashboard</a>`
      );
    }

    $$('a', menu).forEach(a => {
      if (a.pathname === location.pathname && !a.hash) a.classList.add('active');
    });

    if (!user) {
      action.innerHTML = `<a href="${href('auth.php')}" class="btn btn-primary">Masuk</a>`;
    } else {
      const name = esc(user.name || 'Pengguna');
      const initial = esc((user.name || 'P').charAt(0).toUpperCase());
      const roleText = user.role === 'admin' ? 'Administrator' : 'Pengguna';

      const links = user.role === 'admin'
        ? `<a href="${href('admin/index.php')}">Ringkasan Admin</a><a href="${href('admin/cars.php')}">Kelola Data Mobil</a><a href="${href('admin/users.php')}">Kelola Pengguna</a><a href="${href('catalog.php')}">Lihat Katalog</a>`
        : `<a href="${href('dashboard.php')}">Dashboard</a><a href="${href('profile.php')}">Profil Finansial</a>`;

      action.innerHTML = `
        <div class="user-menu">
          <button type="button" class="user-menu-button" id="userMenuButton"
                  aria-expanded="false" aria-controls="userDropdown">
            <span class="user-avatar">${initial}</span>
            <span class="user-info">
              <span class="user-name">${name}</span>
              <span class="user-role">${roleText}</span>
            </span>
          </button>
          <div class="user-dropdown" id="userDropdown">
            <div class="user-dropdown-header">
              <strong>${name}</strong>
              <span>${esc(user.email || '')}</span>
            </div>
            ${links}
            <a href="${href('auth.php')}" id="logoutLink" class="logout-link">Keluar</a>
          </div>
        </div>
      `;

      const btn = $('#userMenuButton');
      const dd = $('#userDropdown');

      const close = () => {
        dd.classList.remove('open');
        btn.setAttribute('aria-expanded', 'false');
      };

      btn.addEventListener('click', e => {
        e.stopPropagation();
        const open = dd.classList.toggle('open');
        btn.setAttribute('aria-expanded', open);
      });

      document.addEventListener('click', e => {
        if (!dd.contains(e.target)) close();
      });

      document.addEventListener('keydown', e => {
        if (e.key === 'Escape') close();
      });

      $('#logoutLink').addEventListener('click', async e => {
        e.preventDefault();
        try {
          const d = await api('auth.php', { method: 'POST', body: { action: 'logout' } });
          location.href = d.redirect || href('auth.php');
        } catch (err) {
          toast(err.message);
        }
      });
    }

    const toggle = $('#navToggle');

    if (toggle) {
      toggle.addEventListener('click', () => {
        const open = header.classList.toggle('nav-open');
        toggle.setAttribute('aria-expanded', open);
      });
    }
  }

  /* ================= Beranda ================= */
  async function initHome() {
    const fan = $('#heroFan');
    if (!fan) return;

    try {
      const d = await api('cars.php?per_page=4');
      const list = d.items;
      const mid = (list.length - 1) / 2;

      fan.innerHTML = list.map((c, i) => {
        const k = i - mid;

        return `
          <a class="fan-card" href="detail.php?car=${encodeURIComponent(c.slug)}"
             style="--a:${(k * 7).toFixed(1)}deg;--x:${(k * 96).toFixed(0)}px;--y:${(Math.abs(k) * 18).toFixed(0)}px;--z:${10 - Math.round(Math.abs(k) * 2)}">
            <span class="fan-img">
              <svg viewBox="0 0 400 160" aria-hidden="true"><use href="#car"/></svg>
              ${c.image_url ? `<img src="${esc(c.image_url)}" data-car-img data-soft alt="${esc(c.brand + ' ' + c.name)}">` : ''}
            </span>
            <span class="fan-cap">
              <small>${esc(c.brand)} • ${c.year}</small>
              <strong>${esc(c.name)}</strong>
              <em>${rp(c.price)}</em>
            </span>
          </a>`;
      }).join('');

      setTimeout(() => fan.classList.add('open'), 120);
    } catch { /* hero tetap tampil tanpa kartu */ }

    try {
      const demo = await api('demo.php');
      if (!demo) return;
      const r = demo.result;

      $('#heroMeter').innerHTML =
        gaugeHTML(r.B, r.limitPct, 'gauge-sm') +
        `<small>Contoh ${esc(r.car.brand)} ${esc(r.car.name)}: penghasilan Rp8 juta, kredit ${demo.tenor} bulan, 1.000 km/bulan, tujuan kerja.</small>`;
      $('#heroChip').innerHTML = `Cicilan ${demo.tenor} bulan<strong>${rp(r.M)}</strong>`;
      fx.scan($('#heroMeter'));
    } catch { /* contoh gauge opsional */ }
  }

  /* ================= Katalog ================= */
  function initCatalog() {
    const grid = $('#catalogGrid');
    if (!grid) return;

    const f = {
      q: $('#searchCars'),
      brand: $('#brand'),
      body: $('#bodyType'),
      cond: $('#condition'),
      price: $('#price'),
      sort: $('#sortCars')
    };
    const pager = $('#pagination');
    let page = 1;
    let facets = false;
    let seq = 0;

    const card = (c, i) => `
      <article class="car-card" data-reveal style="--d:${Math.min(i, 5) * 60}ms">
        <a class="car-image" href="detail.php?car=${encodeURIComponent(c.slug)}"
          aria-label="Lihat detail ${esc(c.brand)} ${esc(c.name)}">
          ${carImage(c)}
          <span class="car-year">${c.year}</span>
        </a>
        <div class="car-card-content">
          <span class="car-brand">${esc(c.brand)}</span>
          <h3>${esc(c.name)}</h3>
          <p class="car-meta">${c.year} • ${esc(c.body_type)} • ${esc(c.cond)} • ${esc(c.energy)}</p>
          <div class="car-price">${rp(c.price)}</div>
          <div class="car-info">
            <span>Konsumsi</span>
            <strong>${c.kmpl} ${kmUnit(c)}</strong>
          </div>
          <a href="detail.php?car=${encodeURIComponent(c.slug)}"
            class="btn btn-secondary car-button">Lihat Detail</a>
        </div>
      </article>
    `;

    const fillFacets = d => {
      const keep = { brand: f.brand.value, body: f.body.value };
      f.brand.innerHTML = '<option value="">Semua Merek</option>' +
        d.brands.map(b => `<option value="${esc(b)}">${esc(b)}</option>`).join('');
      f.body.innerHTML = '<option value="">Semua Kategori</option>' +
        d.body_types.map(b => `<option value="${esc(b)}">${esc(b)}</option>`).join('');
      f.brand.value = keep.brand;
      f.body.value = keep.body;
      facets = true;
    };

    const load = async () => {
      const my = ++seq;
      const qs = new URLSearchParams({ page, per_page: 9 });
      if (f.q.value.trim()) qs.set('q', f.q.value.trim());
      if (f.brand.value) qs.set('brand', f.brand.value);
      if (f.body.value) qs.set('body_type', f.body.value);
      if (f.cond.value) qs.set('cond', f.cond.value);
      if (f.price.value) qs.set('max_price', f.price.value);
      if (f.sort.value) qs.set('sort', f.sort.value);

      grid.setAttribute('aria-busy', 'true');
      grid.innerHTML = loadingHTML('Memuat mobil…');
      $('#emptyCatalog').hidden = true;

      try {
        const d = await api('cars.php?' + qs);
        if (my !== seq) return;
        if (!facets) fillFacets(d);
        page = d.page;

        grid.innerHTML = d.items.map(card).join('');
        $('#catalogCount').textContent = `${d.total} kendaraan tersedia untuk dianalisis.`;
        $('#emptyCatalog').hidden = d.items.length > 0;

        pager.innerHTML = pagerHTML(d.page, d.pages);
        pager.hidden = d.pages <= 1;

        const n = d.items.length;
        const cards = $$('.car-card', grid);
        const last = cards[cards.length - 1];

        if (last && n > 1) {
          const rest = (n - 2) % 3;
          if (n >= 3 && rest === 1) last.classList.add('fill-3');
          if (n >= 3 && rest === 2) last.classList.add('fill-2');
          if ((n - 1) % 2 === 1) last.classList.add('fill-t');
        }

        if (n === 1) cards[0].classList.add('fill-3');
        fx.scan(grid);
      } catch (err) {
        if (my !== seq) return;
        showError(grid, err.message, load);
        $('#catalogCount').textContent = '';
      } finally {
        if (my === seq) grid.removeAttribute('aria-busy');
      }
    };

    const reload = () => { page = 1; load(); };

    $('#applyFilters').addEventListener('click', reload);
    [f.brand, f.body, f.cond, f.price, f.sort].forEach(el => el.addEventListener('change', reload));
    f.q.addEventListener('input', debounce(reload, 350));
    f.q.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); reload(); } });

    $('#resetFilters').addEventListener('click', () => {
      Object.values(f).forEach(el => { el.value = ''; });
      reload();
    });

    bindPager(pager, p => {
      page = p;
      load();
      $('.catalog-top').scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    load();
  }

  /* ================= Detail ================= */
  async function initDetail() {
    const info = $('.detail-info');
    if (!info || !$('.specification-grid')) return;

    const slug = new URLSearchParams(location.search).get('car');
    if (!slug) { location.replace('catalog.php'); return; }

    let car;
    try {
      car = await api('cars.php?slug=' + encodeURIComponent(slug));
    } catch (err) {
      if (err.status === 404) { location.replace('catalog.php'); return; }
      showError($('.detail-layout'), err.message, () => location.reload());
      return;
    }

    document.title = `${car.brand} ${car.name} | CarFit`;

    $('#breadcrumbCar').textContent = car.name;
    $('#detailImage').innerHTML = carImage(car);
    $('.detail-brand').textContent = car.brand;
    $('h1', info).textContent = car.name;
    $('.detail-meta').textContent = `${car.year} • ${car.body_type} • ${car.cond} • ${car.energy}`;
    $('.detail-price').textContent = rp(car.price);

    $('.detail-description').textContent =
      `${car.brand} ${car.name} ${car.year} dianalisis berdasarkan harga, biaya operasional, dan kondisi finansial Anda.`;

    $$('a[href^="analysis.php"]').forEach(a => {
      a.href = `analysis.php?car=${encodeURIComponent(car.slug)}`;
    });

    const spec = [
      ['Harga mobil', rp(car.price)],
      ['Tahun', car.year],
      ['Kategori', car.body_type],
      ['Kondisi', car.cond],
      ['Jenis energi', car.energy],
      ['Konsumsi energi', `${car.kmpl} ${kmUnit(car)}`],
      ['Harga energi', `${rp(car.energy_price)} / ${unitOf(car)}`],
      ['Pajak tahunan', rp(car.tax)],
      ['Servis tahunan', rp(car.service)],
      ['Cadangan perbaikan / tahun', rp(car.reserve)],
      ['Biaya awal lain', rp(car.initial)]
    ];

    $('.specification-grid').innerHTML = spec
      .map(([k, v]) => `
        <div class="specification-card">
          <span>${k}</span>
          <strong>${esc(v)}</strong>
        </div>
      `).join('');
  }

  /* ================= Profil finansial ================= */
  async function initProfile() {
    const form = $('#profileForm');
    if (!form) return;

    const FIELD_MAP = { dp: 'down_payment', method: 'purchase_method' };
    let p = null;

    try {
      p = await api('profile.php');
    } catch (err) {
      formMessage(form, err.message);
    }

    form.income.value = p ? p.income : '';
    form.expenses.value = p ? p.expenses : '';
    form.installments.value = p ? p.installments : 0;
    form.savings.value = p ? p.savings : '';
    form.dependents.value = p ? p.dependents : 0;
    form.distance.value = p ? p.distance : 1000;
    form.down_payment.value = p ? p.dp : 30000000;
    form.tenor.value = p ? p.tenor : 48;

    const check = (name, value) => {
      const input = $(`input[name="${name}"][value="${value}"]`, form);
      if (input) input.checked = true;
    };

    check('purpose', p ? p.purpose : 'kerja');
    check('purchase_method', p ? p.method : 'credit');

    const creditOptions = $('#creditOptions');

    const toggleCredit = () => {
      const isCredit =
        $('input[name="purchase_method"]:checked', form)?.value === 'credit';

      creditOptions.hidden = !isCredit;
      form.down_payment.disabled = !isCredit;
      form.tenor.disabled = !isCredit;
      form.down_payment.required = isCredit;
      form.tenor.required = isCredit;
    };

    $$('input[name="purchase_method"]', form)
      .forEach(i => i.addEventListener('change', toggleCredit));

    toggleCredit();

    form.addEventListener('submit', async e => {
      e.preventDefault();
      formMessage(form, '');

      const body = {
        income: form.income.value,
        expenses: form.expenses.value,
        installments: form.installments.value || 0,
        savings: form.savings.value,
        dependents: form.dependents.value || 0,
        distance: form.distance.value,
        purpose: $('input[name="purpose"]:checked', form)?.value || '',
        method: $('input[name="purchase_method"]:checked', form)?.value || '',
        dp: form.down_payment.value || 0,
        tenor: form.tenor.value
      };

      const btn = $('#saveProfileButton');
      busy(btn, true, 'Menyimpan…');

      try {
        await api('profile.php', { method: 'POST', body });
        toast('Profil finansial tersimpan');
        setTimeout(() => { location.href = 'dashboard.php'; }, 800);
      } catch (err) {
        busy(btn, false);
        formMessage(form, err.message);
        markFields(form, err.fields, FIELD_MAP);
      }
    });
  }

  /* ================= Dashboard ================= */
  function historyItemHTML(item) {
    const car = item.car || {};
    const r = item.result || {};
    const o = item.options || {};

    return `
      <article class="history-item">
        <div class="history-main">
          <p class="history-date">${fmtDate(item.date)}</p>
          <h3>${esc(car.brand)} ${esc(car.name)} ${esc(car.year)}</h3>
          <p>${o.method === 'credit' ? 'Kredit' : 'Tunai'} • ${esc(purposeLabel(o.purpose))}
            • Beban ${rp(r.V)} / bulan (${pct(r.B)})</p>
        </div>
        ${badge(r.status)}
        <div class="history-actions">
          <a href="result.php?id=${item.id}" class="btn btn-secondary">Lihat Hasil</a>
          <a href="analysis.php?car=${encodeURIComponent(car.slug || '')}"
            class="btn btn-secondary">Analisis Ulang</a>
          <button type="button" class="btn btn-danger" data-history-delete="${item.id}"
            aria-label="Hapus riwayat ${esc(car.brand)} ${esc(car.name)}">Hapus</button>
        </div>
      </article>
    `;
  }

  async function initDashboard() {
    const sum = $('.finance-summary');
    if (!sum) return;

    const note = $('.dashboard-note');
    const recoSections = $$('[data-needs-profile]');
    const mainBox = $('#mainRecommendation');
    const altBox = $('#alternativeRecommendations');
    const historyBox = $('#analysisHistory');

    const setSummary = vals => {
      $$('.finance-card strong', sum).forEach((el, i) => {
        el.textContent = rp(vals[i]);
        el.dataset.count = vals[i];
        el.dataset.format = 'rp';
      });
    };

    /* --- Riwayat --- */
    const renderHistory = async () => {
      historyBox.innerHTML = loadingHTML('Memuat riwayat…');
      try {
        const history = await api('history.php');
        historyBox.innerHTML = history.length
          ? `<div class="history-list">${history.map(historyItemHTML).join('')}</div>`
          : '<p class="empty-note">Belum ada riwayat analisis.</p>';
      } catch (err) {
        showError(historyBox, err.message, renderHistory);
      }
    };

    /* --- Profil + rekomendasi --- */
    const loadReco = async () => {
      mainBox.innerHTML = loadingHTML('Menghitung rekomendasi…');
      altBox.innerHTML = '';

      try {
        const d = await api('recommendations.php');
        const ranked = d.ranked;

        if (!ranked.length) {
          mainBox.innerHTML = '<p class="empty-note">Belum ada data mobil yang dipublikasikan.</p>';
          return;
        }

        const r = ranked[0];
        const avail = Number(profile.income) - Number(profile.expenses) - Number(profile.installments);
        const id = encodeURIComponent(r.car.slug);

        mainBox.innerHTML = `
          <div class="recommendation-image">
            ${carImage(r.car)}
            ${gaugeHTML(r.B, r.limitPct, 'gauge-xs')}
          </div>
          <div class="recommendation-content">
            <div class="recommendation-top">
              <div>
                <span class="car-brand">${esc(r.car.brand)}</span>
                <h3>${esc(r.car.name)}</h3>
                <p>${r.car.year} • ${esc(r.car.cond)}</p>
              </div>
              ${badge(r.status)}
            </div>

            <dl class="recommendation-figures">
              <div><dt>Harga mobil</dt><dd>${rp(r.car.price)}</dd></div>
              <div><dt>Total beban kendaraan</dt><dd>${rp(r.V)} <small>/ bulan</small></dd></div>
              <div><dt>Pendapatan tersedia</dt><dd>${rp(avail)} <small>/ bulan</small></dd></div>
              <div><dt>Rasio beban</dt><dd>${pct(r.B)}</dd></div>
            </dl>

            <p class="recommendation-reason">${r.reasons.map(esc).join(' ')}</p>

            <div class="recommendation-actions">
              <a href="detail.php?car=${id}" class="btn btn-primary">Lihat Detail Mobil</a>
              <a href="analysis.php?car=${id}" class="btn btn-secondary">Analisis Lebih Lanjut</a>
            </div>
          </div>
        `;

        const alts = ranked.slice(1, 4);

        altBox.innerHTML = alts.length
          ? alts.map(a => `
              <article class="recommendation-mini" data-reveal>
                <div class="mini-image">${carImage(a.car)}</div>
                <div class="mini-content">
                  <div class="mini-header">
                    <span class="car-brand">${esc(a.car.brand)}</span>
                    <h3>${esc(a.car.name)}</h3>
                    <p>${a.car.year} • ${esc(a.car.cond)}</p>
                  </div>
                  <div class="mini-info">
                    <div><span>Harga</span><strong>${rp(a.car.price)}</strong></div>
                    <div><span>Beban / bulan</span><strong>${rp(a.V)} (${pct(a.B)})</strong></div>
                    ${barHTML(a.B, a.limitPct)}
                  </div>
                  <div class="mini-side">
                    ${badge(a.status)}
                    <a class="text-link" href="detail.php?car=${encodeURIComponent(a.car.slug)}">Lihat detail</a>
                  </div>
                </div>
              </article>
            `).join('')
          : '<p class="empty-note">Belum ada mobil alternatif.</p>';

        fx.scan();
      } catch (err) {
        showError(mainBox, err.message, loadReco);
      }
    };

    let profile = null;
    try {
      profile = await api('profile.php');
    } catch (err) {
      note.textContent = err.message;
    }

    if (profile) {
      setSummary([profile.income, profile.expenses, profile.installments,
        profile.income - profile.expenses - profile.installments]);
      note.textContent = 'Data di atas berasal dari profil finansial yang Anda simpan.';
      loadReco();
    } else {
      setSummary([0, 0, 0, 0]);
      if (!note.textContent) {
        note.innerHTML =
          'Profil finansial belum diisi. <a class="text-link" href="profile.php">Isi profil</a> ' +
          'untuk melihat rekomendasi mobil.';
      }
      recoSections.forEach(s => { s.hidden = true; });
    }

    await renderHistory();
    fx.scan();

    historyBox.addEventListener('click', async e => {
      const del = e.target.closest('[data-history-delete]');
      if (!del) return;
      if (!confirm('Hapus riwayat analisis ini?')) return;
      try {
        await api('history.php', { method: 'POST', body: { action: 'delete', id: Number(del.dataset.historyDelete) } });
        toast('Riwayat dihapus');
        renderHistory();
      } catch (err) {
        toast(err.message);
      }
    });

    $('#clearHistory').addEventListener('click', async () => {
      if (!$('.history-item', historyBox)) {
        alert('Riwayat analisis masih kosong.');
        return;
      }

      if (confirm('Yakin ingin menghapus semua riwayat analisis?')) {
        try {
          await api('history.php', { method: 'POST', body: { action: 'clear' } });
          renderHistory();
          toast('Riwayat analisis dihapus');
        } catch (err) {
          toast(err.message);
        }
      }
    });
  }

  /* ================= Analisis ================= */
  async function initAnalysis() {
    const form = $('#analysisForm');
    if (!form) return;

    const carBox = $('.selected-car-card');
    carBox.innerHTML = loadingHTML('Memuat data mobil…');

    let cars = [];
    let p = null;

    try {
      [cars, p] = await Promise.all([
        api('cars.php?mode=all').then(d => d.items),
        api('profile.php')
      ]);
    } catch (err) {
      showError(carBox, err.message, () => location.reload());
      return;
    }

    if (!cars.length) {
      carBox.innerHTML = '<p class="empty-note">Belum ada mobil yang dipublikasikan. Hubungi admin.</p>';
      $('#analyzeButton').disabled = true;
      return;
    }

    const wanted = new URLSearchParams(location.search).get('car');
    let car = cars.find(c => c.slug === wanted) || cars[0];

    const out = document.createElement('section');
    out.id = 'analysisResult';
    out.className = 'container result-wrap';
    out.hidden = true;
    $('.analysis-section').after(out);

    const renderCar = () => {
      carBox.innerHTML = `
        <div class="selected-car-image">${carImage(car)}</div>
        <div class="selected-car-content">
          <label for="carSelect">Pilih mobil</label>
          <select id="carSelect">
            ${cars.map(c => `
              <option value="${esc(c.slug)}" ${c.slug === car.slug ? 'selected' : ''}>
                ${esc(c.brand)} ${esc(c.name)} (${c.year})
              </option>`).join('')}
          </select>

          <span class="car-brand">${esc(car.brand)}</span>
          <h2>${esc(car.name)}</h2>
          <p class="selected-car-year">${car.year} • ${esc(car.cond)}</p>
          <strong class="selected-car-price">${rp(car.price)}</strong>

          <div class="selected-car-spec">
            <div><span>Konsumsi energi</span><strong>${car.kmpl} ${kmUnit(car)}</strong></div>
            <div><span>Pajak tahunan</span><strong>${rp(car.tax)}</strong></div>
            <div><span>Servis tahunan</span><strong>${rp(car.service)}</strong></div>
          </div>
        </div>
      `;

      $('#carSelect').addEventListener('change', e => {
        car = cars.find(c => c.slug === e.target.value) || car;
        renderCar();
        out.hidden = true;
      });
    };

    renderCar();

    const fin = p || { income: 0, expenses: 0, installments: 0 };
    $('#analysisIncome').textContent = rp(fin.income) + ' / bulan';
    $('#analysisExpenses').textContent = rp(fin.expenses) + ' / bulan';
    $('#analysisInstallments').textContent = rp(fin.installments) + ' / bulan';
    $('#analysisAvailable').textContent =
      rp(fin.income - fin.expenses - fin.installments) + ' / bulan';

    if (!p) {
      $('#profileWarning').hidden = false;
      const first = $('.stepper li');
      if (first) { first.classList.remove('done'); first.classList.add('active'); }
    }

    form.dp.value = p ? p.dp : 30000000;
    form.tenor.value = p ? p.tenor : 48;
    form.monthly_distance.value = p ? p.distance : 1000;
    form.purpose.value = p && PURPOSE[p.purpose] ? p.purpose : 'kerja';

    $$('input[name="method"]').forEach(r => { r.checked = r.value === (p ? p.method : 'credit'); });

    const toggle = () => {
      const isCredit =
        $('input[name="method"]:checked', form)?.value === 'credit';

      $('#creditFields').hidden = !isCredit;
      form.dp.disabled = !isCredit;
      form.tenor.disabled = !isCredit;
      form.dp.required = isCredit;
      form.tenor.required = isCredit;
    };

    $$('input[name="method"]', form).forEach(r => r.addEventListener('change', toggle));
    toggle();

    form.addEventListener('submit', async e => {
      e.preventDefault();
      formMessage(form, '');

      if (!p) {
        alert('Isi dan simpan Profil Finansial terlebih dahulu.');
        location.href = 'profile.php';
        return;
      }

      const body = {
        car: car.slug,
        method: $('input[name="method"]:checked', form)?.value || 'credit',
        dp: form.dp.value || 0,
        tenor: form.tenor.value,
        distance: form.monthly_distance.value,
        purpose: form.purpose.value
      };

      const btn = $('#analyzeButton');
      busy(btn, true, 'Menghitung…');

      try {
        const d = await api('analyze.php', { method: 'POST', body });
        renderResult(out, d.result, d.alternatives, d.options, d.profile, d.id);
        $$('.stepper li').forEach(li => { li.classList.remove('active'); li.classList.add('done'); });

        out.hidden = false;
        out.scrollIntoView({ behavior: 'smooth', block: 'start' });
        toast('Analisis selesai dan disimpan ke riwayat');
      } catch (err) {
        formMessage(form, err.message);
        markFields(form, err.fields, { distance: 'monthly_distance' });
      } finally {
        busy(btn, false);
      }
    });
  }

  /* ================= Tampilan hasil ================= */
  function renderResult(el, r, alts, o, p, historyId) {
    const k = cls(r.status);
    const row = (n, v, c = '') =>
      `<div class="cost-row ${c}"><span>${n}</span><strong>${v}</strong></div>`;

    const parts = [
      ['Cicilan', r.M, 's1'], ['Energi', r.E, 's2'], ['Pajak', r.T, 's3'],
      ['Servis', r.S, 's4'], ['Cadangan', r.R, 's5']
    ].filter(x => x[1] > 0);
    const totalParts = parts.reduce((t, x) => t + x[1], 0) || 1;

    el.innerHTML = `
      <div class="result-status is-${k}">
        <div>
          <h2>${label(r.status)}</h2>
          <p class="result-car">${esc(r.car.brand)} ${esc(r.car.name)} ${r.car.year}</p>
          <ul class="result-reasons">${r.reasons.map(t => `<li>${esc(t)}</li>`).join('')}</ul>
        </div>
        <div class="gauge-box">${gaugeHTML(r.B, r.limitPct)}</div>
      </div>

      <div class="result-grid">
        <section class="result-block">
          <h2>Dana awal</h2>
          ${row('Tabungan tersedia', rp(p.savings))}
          ${row('Dana awal dibutuhkan', rp(r.upfront), r.fundsOk ? '' : 'is-bad')}
          <small>${o.method === 'credit'
            ? 'Kredit: DP + biaya awal lain.'
            : 'Tunai: harga mobil + biaya awal lain.'}</small>
        </section>

        <section class="result-block">
          <h2>Biaya mobil per bulan</h2>
          ${o.method === 'credit'
            ? row(`Cicilan (${o.tenor} bulan, bunga 8%/tahun)`, rp(r.M))
            : ''}
          ${row('Biaya energi', rp(r.E))}
          ${row('Pajak bulanan', rp(r.T))}
          ${row('Servis dan perawatan', rp(r.S))}
          ${row('Dana cadangan perbaikan', rp(r.R))}
          ${row('Total beban kendaraan', rp(r.V), 'cost-total')}
          ${o.method === 'credit'
            ? `<small>Pokok ${rp(r.principal)} + bunga ${rp(r.interest)}. Simulasi, bukan penawaran leasing.</small>`
            : ''}
        </section>
      </div>

      <section class="result-block">
        <h2>Komposisi biaya bulanan</h2>
        <div class="stack" role="img" aria-label="Komposisi biaya bulanan kendaraan">
          ${parts.map(x => `<span class="stack-seg ${x[2]}" style="--w:${(x[1] / totalParts * 100).toFixed(1)}%" title="${x[0]}: ${rp(x[1])}"></span>`).join('')}
        </div>
        <ul class="stack-legend">
          ${parts.map(x => `<li><i class="stack-dot ${x[2]}"></i>${x[0]} <strong>${rp(x[1])}</strong> <small>(${(x[1] / totalParts * 100).toFixed(0)}%)</small></li>`).join('')}
        </ul>
      </section>

      <section class="result-block">
        <h2>Rasio beban kendaraan</h2>
        <div class="limit-row">
          <span>Rasio beban kendaraan</span><strong>${pct(r.B)}</strong>
        </div>
        <div class="limit-row">
          <span>Batas tujuan ${esc(purposeLabel(o.purpose))}</span>
          <strong>${Math.round(r.limitPct * 100)}% = ${rp(r.L)}</strong>
        </div>
        <div class="limit-row">
          <span>Penilaian</span>
          <strong class="${r.loadOk ? 'is-good' : 'is-bad'}">${r.loadOk ? 'Memenuhi batas' : 'Melampaui batas'}</strong>
        </div>
        <small>Rasio = (total beban kendaraan bulanan ÷ penghasilan bersih) × 100%.
        Batas ${Math.round(r.limitPct * 100)}% adalah parameter kebijakan internal CarFit,
        bukan standar OJK/BI dan bukan DSR.</small>
      </section>

      <section class="result-block">
        <h2>Sisa uang bulanan</h2>
        ${row('Penghasilan − pengeluaran − cicilan aktif − beban kendaraan',
              rp(r.left), r.cashOk ? 'is-good' : 'is-bad')}
      </section>

      ${alts.length ? `
        <section class="result-block">
          <h2>Mobil alternatif (aturan yang sama)</h2>
          <div class="alt-list">
            ${alts.map(a => `
              <div class="alt-item">
                <div>
                  <strong>${esc(a.car.brand)} ${esc(a.car.name)}</strong>
                  <small>${rp(a.car.price)} • Beban ${rp(a.V)}/bulan (${pct(a.B)})</small>
                </div>
                ${badge(a.status)}
                <a class="text-link" href="detail.php?car=${encodeURIComponent(a.car.slug)}">Detail</a>
              </div>`).join('')}
          </div>
        </section>` : ''}

      <p class="sim-note" role="note">
        Hasil ini adalah <strong>simulasi</strong> berdasarkan data yang Anda masukkan dan aturan internal CarFit.
        Bukan penawaran resmi atau keputusan lembaga pembiayaan.
      </p>

      <div class="result-actions no-print">
        <button type="button" class="btn btn-secondary" data-print>Cetak / Simpan PDF</button>
        ${historyId ? `<a href="result.php?id=${historyId}" class="btn btn-secondary">Buka halaman hasil</a>` : ''}
      </div>
    `;

    $$('.result-block', el).forEach((b, i) => {
      b.dataset.reveal = '';
      b.style.setProperty('--d', `${i * 70}ms`);
    });

    const pb = $('[data-print]', el);
    if (pb) pb.addEventListener('click', () => window.print());

    fx.scan(el);
  }

  /* ================= Halaman hasil (dari riwayat) ================= */
  async function initResult() {
    const box = $('#resultView');
    if (!box) return;

    const id = Number(new URLSearchParams(location.search).get('id'));
    const notFound = () => {
      box.innerHTML = `
        <div class="empty-state">
          <h2>Hasil tidak ditemukan</h2>
          <p>Riwayat analisis ini sudah dihapus atau bukan milik akun Anda.</p>
          <a href="analysis.php" class="btn btn-primary">Mulai analisis baru</a>
        </div>`;
    };

    if (!id) { notFound(); return; }

    const load = async () => {
      box.innerHTML = loadingHTML('Memuat hasil analisis…');
      try {
        const d = await api('history.php?id=' + id);

        renderResult(box, d.result, d.alternatives, d.options, d.profile, 0);

        box.insertAdjacentHTML('beforeend', `
          <p class="history-note">
            Dianalisis pada ${fmtDateTime(d.date)}.
            Mobil alternatif dihitung dari data mobil terbaru.
          </p>
          <div class="result-actions no-print">
            <a href="analysis.php?car=${encodeURIComponent(d.result.car.slug || '')}" class="btn btn-primary">Analisis ulang</a>
            <a href="dashboard.php" class="btn btn-secondary">Kembali ke dashboard</a>
          </div>
        `);
      } catch (err) {
        if (err.status === 404) notFound();
        else showError(box, err.message, load);
      }
    };

    load();
  }

  /* ================= Login & daftar ================= */
  function initAuth() {
    const loginForm = $('#loginForm');
    const registerForm = $('#registerForm');
    if (!loginForm || !registerForm) return;

    const title = $('#authTitle');
    const subtitle = $('#authSubtitle');

    const show = isLogin => {
      loginForm.hidden = !isLogin;
      registerForm.hidden = isLogin;
      title.textContent = isLogin ? 'Masuk ke akun' : 'Buat akun CarFit';
      subtitle.textContent = isLogin
        ? 'Masukkan email dan kata sandi untuk melanjutkan.'
        : 'Daftar untuk menyimpan profil dan riwayat analisis.';
      $('#loginMessage').textContent = '';
      $('#registerMessage').textContent = '';
    };

    $('#showRegister').addEventListener('click', () => show(false));
    $('#showLogin').addEventListener('click', () => show(true));

    registerForm.addEventListener('submit', async e => {
      e.preventDefault();

      const msg = $('#registerMessage');
      msg.dataset.type = 'error';
      const email = $('#registerEmail').value.trim().toLowerCase();

      if ($('#registerPassword').value !== $('#confirmPassword').value) {
        msg.textContent = 'Konfirmasi kata sandi tidak sama.';
        return;
      }

      const btn = $('button[type="submit"]', registerForm);
      busy(btn, true, 'Membuat akun…');

      try {
        await api('auth.php', {
          method: 'POST',
          body: {
            action: 'register',
            name: $('#registerName').value,
            email,
            password: $('#registerPassword').value,
            confirm: $('#confirmPassword').value
          }
        });

        msg.dataset.type = 'success';
        msg.textContent = 'Pendaftaran berhasil. Silakan masuk.';
        registerForm.reset();

        setTimeout(() => {
          show(true);
          $('#loginEmail').value = email;
          $('#loginPassword').focus();
        }, 700);
      } catch (err) {
        msg.textContent = err.message;
      } finally {
        busy(btn, false);
      }
    });

    loginForm.addEventListener('submit', async e => {
      e.preventDefault();

      const msg = $('#loginMessage');
      msg.dataset.type = 'error';
      msg.textContent = '';

      const btn = $('button[type="submit"]', loginForm);
      busy(btn, true, 'Memeriksa…');

      try {
        const d = await api('auth.php', {
          method: 'POST',
          body: { action: 'login', email: $('#loginEmail').value, password: $('#loginPassword').value }
        });
        location.href = d.redirect;
      } catch (err) {
        msg.textContent = err.message;
        busy(btn, false);
      }
    });
  }

  /* ================= Ekspor untuk admin.js ================= */
  window.CF = {
    $, $$, rp, pct, esc, api, toast, badge, label, cls, debounce, fmtDate, fmtDateTime,
    loadingHTML, showError, busy, formMessage, markFields, pagerHTML, bindPager,
    unitOf, kmUnit, carImage, BASE, USER, href, fx
  };

  /* ================= Init ================= */
  document.addEventListener('DOMContentLoaded', () => {
    fx.init();

    [
      initNav, initHome, initCatalog, initDetail, initProfile,
      initDashboard, initAnalysis, initResult, initAuth
    ].forEach(fn => {
      try { fn(); } catch (err) { console.error(err); }
    });

    fx.scan();
  });
})();
