// BEACON — Analytics charts (plain SVG/HTML, no chart library)
(() => {
  const DATA = JSON.parse(document.getElementById('bcnChartData').textContent);
  const SERIES = '#C8102E';   // one series → brand red
  const GRID = '#EEE7E1';     // hairline, one step off the white card
  const INK = '#6B6B6B';      // axis text (text/secondary)
  const NS = 'http://www.w3.org/2000/svg';

  // ---------- tooltip ----------
  const tip = document.getElementById('bcnTip');
  function showTip(target, title, value) {
    tip.querySelector('strong').textContent = value;
    tip.querySelector('span').textContent = title;
    tip.hidden = false;
    const r = target.getBoundingClientRect();
    const t = tip.getBoundingClientRect();
    let left = r.left + r.width / 2 - t.width / 2;
    left = Math.max(8, Math.min(left, innerWidth - t.width - 8));
    let top = r.top - t.height - 8;
    if (top < 8) top = r.bottom + 8;
    tip.style.left = left + 'px';
    tip.style.top = top + 'px';
  }
  const hideTip = () => { tip.hidden = true; };
  function bindTip(el, title, value) {
    el.addEventListener('pointerenter', () => showTip(el, title, value));
    el.addEventListener('pointerleave', hideTip);
    el.addEventListener('focus', () => showTip(el, title, value));
    el.addEventListener('blur', hideTip);
  }
  document.querySelectorAll('[data-tip]').forEach(el => bindTip(el, el.dataset.tip, el.dataset.tipValue));

  // ---------- helpers ----------
  const svgEl = (tag, attrs) => {
    const n = document.createElementNS(NS, tag);
    for (const k in attrs) n.setAttribute(k, attrs[k]);
    return n;
  };
  function niceMax(v) {
    if (v <= 4) return 4;
    const step = Math.pow(10, Math.floor(Math.log10(v)));
    for (const m of [1, 2, 2.5, 5, 10]) if (m * step >= v) return m * step;
    return 10 * step;
  }
  const plural = (n, unit) => `${n} ${n === 1 ? unit.replace(/s$/, '') : unit}`;

  function table(rows, unit) {
    const t = document.createElement('table');
    t.className = 'bcn-an-table';
    t.dataset.viewPane = 'table';
    t.hidden = true;
    const head = t.createTHead().insertRow();
    for (const [txt, cls] of [['Label', ''], [unit[0].toUpperCase() + unit.slice(1), 'text-end']]) {
      const th = document.createElement('th'); th.textContent = txt; if (cls) th.className = cls; head.appendChild(th);
    }
    const body = t.createTBody();
    rows.forEach(r => {
      const tr = body.insertRow();
      tr.insertCell().textContent = r.full || r.label;
      const c = tr.insertCell(); c.textContent = r.value; c.className = 'text-end';
    });
    return t;
  }

  // ---------- column chart (SVG) ----------
  function columns(host, rows, unit) {
    const W = Math.max(240, host.clientWidth);
    const H = Math.max(140, host.clientHeight || 200);
    const pad = { t: 18, r: 8, b: 26, l: 30 };
    const pw = W - pad.l - pad.r, ph = H - pad.t - pad.b;
    const max = niceMax(Math.max(0, ...rows.map(r => r.value)));
    const svg = svgEl('svg', { width: W, height: H, viewBox: `0 0 ${W} ${H}`, role: 'img', class: 'bcn-an-svg' });
    svg.setAttribute('aria-label', rows.map(r => `${r.label}: ${r.value}`).join(', '));

    // grid + y ticks
    const ticks = 4;
    for (let i = 0; i <= ticks; i++) {
      const v = max / ticks * i, y = pad.t + ph - (v / max) * ph;
      svg.appendChild(svgEl('line', { x1: pad.l, x2: W - pad.r, y1: y, y2: y, stroke: GRID, 'stroke-width': 1 }));
      const tx = svgEl('text', { x: pad.l - 8, y: y + 4, 'text-anchor': 'end', class: 'bcn-an-tick' });
      tx.textContent = Number.isInteger(v) ? v : v.toFixed(1);
      svg.appendChild(tx);
    }

    const band = pw / rows.length;
    const bw = Math.min(24, band * 0.62);
    const every = Math.ceil(rows.length / Math.max(1, Math.floor(pw / 46))); // x-label thinning
    const peak = rows.reduce((a, r, i) => (r.value > rows[a].value ? i : a), 0);
    const marks = [];

    rows.forEach((r, i) => {
      const cx = pad.l + band * i + band / 2;
      const h = (r.value / max) * ph;
      const x = cx - bw / 2, y = pad.t + ph - h;
      if (h > 0) {
        const rad = Math.min(4, h, bw / 2);
        // rounded data-end, square at the baseline
        const d = `M${x},${pad.t + ph} V${y + rad} Q${x},${y} ${x + rad},${y} H${x + bw - rad} Q${x + bw},${y} ${x + bw},${y + rad} V${pad.t + ph} Z`;
        marks[i] = svgEl('path', { d, fill: SERIES, class: 'bcn-an-mark' });
        svg.appendChild(marks[i]);
      }
      if (i % every === 0) {
        const lx = svgEl('text', { x: cx, y: H - 8, 'text-anchor': 'middle', class: 'bcn-an-tick' });
        lx.textContent = r.label;
        svg.appendChild(lx);
      }
      if (i === peak && r.value > 0) { // label the peak only
        const v = svgEl('text', { x: cx, y: y - 6, 'text-anchor': 'middle', class: 'bcn-an-peak' });
        v.textContent = r.value;
        svg.appendChild(v);
      }
      // hit target: the whole band
      const hit = svgEl('rect', { x: pad.l + band * i, y: pad.t, width: band, height: ph, fill: 'transparent', tabindex: 0, class: 'bcn-an-hit' });
      svg.appendChild(hit);
      hit.addEventListener('pointerenter', () => marks[i]?.classList.add('is-hover'));
      hit.addEventListener('pointerleave', () => marks[i]?.classList.remove('is-hover'));
      bindTip(hit, r.full || r.label, plural(r.value, unit));
    });
    // baseline
    svg.appendChild(svgEl('line', { x1: pad.l, x2: W - pad.r, y1: pad.t + ph + .5, y2: pad.t + ph + .5, stroke: '#DCD3CC', 'stroke-width': 1 }));
    return svg;
  }

  // ---------- horizontal bars (HTML) ----------
  function hbars(rows, unit) {
    const max = Math.max(1, ...rows.map(r => r.value));
    const ul = document.createElement('ul');
    ul.className = 'bcn-hbars';
    ul.dataset.viewPane = 'chart';
    rows.forEach(r => {
      const li = document.createElement('li');
      li.tabIndex = 0;
      const label = document.createElement('span'); label.className = 'bcn-hbar-label'; label.textContent = r.label;
      const track = document.createElement('span'); track.className = 'bcn-hbar-track';
      const fill = document.createElement('span'); fill.className = 'bcn-hbar-fill';
      fill.style.width = (r.value / max * 100) + '%'; fill.style.background = SERIES;
      track.appendChild(fill);
      const val = document.createElement('span'); val.className = 'bcn-hbar-value'; val.textContent = r.value;
      li.append(label, track, val);
      bindTip(li, r.label, plural(r.value, unit));
      ul.appendChild(li);
    });
    return ul;
  }

  // ---------- render cards ----------
  const cards = Array.from(document.querySelectorAll('.bcn-an-card[data-chart]'));
  function render(card) {
    const rows = DATA[card.dataset.chart] || [];
    const unit = card.dataset.unit || 'incidents';
    const body = card.querySelector('.bcn-an-body');
    const showTable = card.querySelector('[data-view="table"]')?.classList.contains('active');
    body.textContent = '';
    if (card.dataset.kind === 'columns') {
      const wrap = document.createElement('div'); wrap.className = 'bcn-an-plot'; wrap.dataset.viewPane = 'chart';
      body.appendChild(wrap);
      wrap.appendChild(columns(wrap, rows, unit));
    } else {
      body.appendChild(hbars(rows, unit));
    }
    body.appendChild(table(rows, unit));
    setView(card, showTable ? 'table' : 'chart');
  }
  function setView(card, view) {
    card.querySelectorAll('[data-view]').forEach(b => b.classList.toggle('active', b.dataset.view === view));
    card.querySelectorAll('[data-view-pane]').forEach(p => { p.hidden = p.dataset.viewPane !== view; });
  }
  document.querySelectorAll('.bcn-an-card').forEach(card => {
    card.querySelectorAll('[data-view]').forEach(b => b.addEventListener('click', () => setView(card, b.dataset.view)));
  });
  cards.forEach(render);
  let raf;
  addEventListener('resize', () => { cancelAnimationFrame(raf); raf = requestAnimationFrame(() => cards.filter(c => c.dataset.kind === 'columns').forEach(render)); });

  // ---------- filters submit on change; hold the old render while reloading ----------
  const form = document.getElementById('bcnFilters');
  form.querySelectorAll('select').forEach(s => s.addEventListener('change', () => {
    document.querySelector('.bcn-main').classList.add('is-loading');
    form.submit();
  }));
})();
