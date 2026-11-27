/* ==========================================================================
   NEXORA — nexora.js  (v2)
   Vanilla ES2020. No framework. Each module is independent and no-ops when
   its markup is absent, so one bundle serves every page.
   ========================================================================== */
(function () {
  'use strict';

  const $  = (sel, root = document) => root.querySelector(sel);
  const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const csrf = () => $('meta[name="csrf-token"]')?.content ?? '';
  const css = (name) => getComputedStyle(document.documentElement).getPropertyValue(name).trim();
  const escapeHtml = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  /** "#3346D3" + .2 → "rgba(51,70,211,.2)" */
  const alpha = (hex, a) => {
    const h = String(hex).replace('#', '');
    if (h.length !== 6) return hex;
    const n = parseInt(h, 16);
    return `rgba(${(n >> 16) & 255},${(n >> 8) & 255},${n & 255},${a})`;
  };

  /* ---------------------------------------------------------------- Toasts */
  const Toast = {
    dock() {
      let dock = $('.toast-dock');
      if (!dock) {
        dock = document.createElement('div');
        dock.className = 'toast-dock';
        dock.setAttribute('role', 'status');
        dock.setAttribute('aria-live', 'polite');
        document.body.appendChild(dock);
      }
      return dock;
    },
    icons: {
      success: '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
      error: '<path d="M12 8v5M12 16.5v.5"/><circle cx="12" cy="12" r="9"/>',
      warning: '<path d="M12 9v4M12 16.5v.5"/><path d="M10.3 3.9L2.4 18a2 2 0 001.7 3h15.8a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z"/>',
      info: '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8v.5"/>',
    },
    show(message, kind = 'info', ms = 5000) {
      const el = document.createElement('div');
      const colour = { success: 'var(--positive)', error: 'var(--signal)', warning: 'var(--caution)' }[kind] || 'var(--brand)';
      el.className = `toast toast-${kind}`;
      el.innerHTML = `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="${colour}" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="flex:none;margin-top:2px">${this.icons[kind] || this.icons.info}</svg>
        <div style="flex:1">${message}</div>
        <button aria-label="Dismiss" style="border:0;background:none;cursor:pointer;padding:0 2px;font-size:1.2rem;line-height:1;color:var(--ink-faint)">&times;</button>`;
      $('button', el).addEventListener('click', () => el.remove());
      this.dock().appendChild(el);
      if (ms) setTimeout(() => { el.style.transition = 'opacity .3s, transform .3s'; el.style.opacity = '0'; el.style.transform = 'translateY(8px)'; setTimeout(() => el.remove(), 300); }, ms);
      return el;
    },
  };
  window.nxToast = (m, k, ms) => Toast.show(m, k, ms);

  function flashFromServer() {
    const body = document.body;
    ['success', 'error', 'warning', 'info'].forEach((kind) => {
      const msg = body.dataset[`flash${kind[0].toUpperCase()}${kind.slice(1)}`];
      if (msg) Toast.show(escapeHtml(msg), kind, kind === 'error' ? 9000 : 5500);
    });
  }

  /* ------------------------------------------------------------ Navigation */
  function navigation() {
    const drawer = $('#drawer');
    const open = $('#drawerOpen');
    const close = $('#drawerClose');

    const setOpen = (state) => {
      if (!drawer) return;
      drawer.classList.toggle('is-open', state);
      drawer.setAttribute('aria-hidden', String(!state));
      open?.setAttribute('aria-expanded', String(state));
      document.body.style.overflow = state ? 'hidden' : '';
      if (state) setTimeout(() => $('.drawer-link', drawer)?.focus(), 60);
    };

    open?.addEventListener('click', () => setOpen(true));
    close?.addEventListener('click', () => setOpen(false));
    $$('.drawer-link').forEach((a) => a.addEventListener('click', () => setOpen(false)));

    // App sidebar on small screens
    const sidebar = $('.sidebar');
    const scrim = $('.side-scrim');
    const setSide = (state) => {
      sidebar?.classList.toggle('is-open', state);
      scrim?.classList.toggle('is-open', state);
    };
    $$('[data-side-toggle]').forEach((b) => b.addEventListener('click', () => setSide(!sidebar?.classList.contains('is-open'))));
    scrim?.addEventListener('click', () => setSide(false));

    document.addEventListener('keydown', (e) => {
      if (e.key !== 'Escape') return;
      if (drawer?.classList.contains('is-open')) setOpen(false);
      setSide(false);
    });

    // Scroll progress line + topbar state
    const line = $('.progress-line');
    const topbar = $('.topbar');
    let ticking = false;
    const update = () => {
      const max = document.documentElement.scrollHeight - window.innerHeight;
      if (line) line.style.width = `${max > 0 ? (window.scrollY / max) * 100 : 0}%`;
      topbar?.classList.toggle('is-scrolled', window.scrollY > 8);
      ticking = false;
    };
    window.addEventListener('scroll', () => { if (!ticking) { requestAnimationFrame(update); ticking = true; } }, { passive: true });
    update();
  }

  /* --------------------------------------------------------------- Reveal */
  // One observer serves the hero entrance, scroll reveals, KPI bars and the
  // step flow. Blocks are only hidden once JS has tagged them, so the page is
  // readable if scripts never run.
  const io = ('IntersectionObserver' in window && !reduceMotion)
    ? new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) markIn(entry.target);
        });
      }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 })
    : null;

  const pending = new Set();
  const markIn = (el) => {
    if (el.classList.contains('is-in')) return;
    el.classList.add('is-in');
    el.dispatchEvent(new CustomEvent('nx:in'));
    pending.delete(el);
    io?.unobserve(el);
  };

  const watch = (el) => {
    if (!io) { markIn(el); return; }
    pending.add(el);
    io.observe(el);
  };

  // Safety net: fast scrolling, the End key or an anchor jump can skip past
  // a block between observer checks. Anything above the fold is shown.
  if (io) {
    let queued = false;
    const sweep = () => {
      queued = false;
      const limit = window.innerHeight * 0.96;
      pending.forEach((el) => { if (el.getBoundingClientRect().top < limit) markIn(el); });
    };
    window.addEventListener('scroll', () => { if (!queued) { queued = true; setTimeout(sweep, 120); } }, { passive: true });
    window.addEventListener('load', sweep);
  }

  function reveal() {
    $$('.enter').forEach(watch);

    // Marketing: every block inside a section rises into place, grid items
    // staggered. Skips the hero, which has its own entrance.
    const blocks = new Set();
    $$('main .section > .shell > *, main .section--tight > .shell > *').forEach((el) => {
      if (el.closest('.hero') || el.classList.contains('enter')) return;
      if (el.matches('.grid, .flow, [data-stagger]')) {
        Array.from(el.children).forEach((child, i) => { child.style.setProperty('--i', i % 6); blocks.add(child); });
      } else {
        blocks.add(el);
      }
    });

    // App: page head, rows of tiles and panels
    $$('.work > *').forEach((el) => {
      if (el.matches('.grid')) {
        Array.from(el.children).forEach((child, i) => { child.style.setProperty('--i', i); blocks.add(child); });
      } else {
        blocks.add(el);
      }
    });

    $$('[data-reveal]').forEach((el) => blocks.add(el));

    blocks.forEach((el) => {
      if (el.matches('script, style, template, .overlay')) return;
      el.classList.add(el.matches('.showcase, .cta-band, [data-reveal="scale"]') ? 'rv-scale' : 'rv');
      watch(el);
    });

    $$('.kpi, .flow').forEach(watch);
  }

  /* ----------------------------------------------------- Counting numerals */
  const formatNumber = (n, decimals) => n.toLocaleString(undefined, { minimumFractionDigits: decimals, maximumFractionDigits: decimals });

  function animateNumber(el, to, { decimals = 0, prefix = '', suffix = '', duration = 1100, from = 0 } = {}) {
    if (reduceMotion) { el.textContent = prefix + formatNumber(to, decimals) + suffix; return; }
    const start = performance.now();
    const step = (now) => {
      const p = Math.min((now - start) / duration, 1);
      const eased = 1 - Math.pow(1 - p, 4);
      el.textContent = prefix + formatNumber(from + (to - from) * eased, decimals) + suffix;
      if (p < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
  }

  /** Animate an already formatted string such as "Rs 1,204.50" or "3.2%". */
  function animateText(el, text, duration = 1100) {
    const match = String(text).match(/-?[\d,]*\.?\d+/);
    if (!match || reduceMotion) { el.textContent = text; return; }
    const raw = match[0];
    const value = parseFloat(raw.replace(/,/g, ''));
    const decimals = (raw.split('.')[1] || '').length;
    const prefix = text.slice(0, match.index);
    const suffix = text.slice(match.index + raw.length);
    animateNumber(el, value, { decimals, prefix, suffix, duration });
  }

  function counters() {
    $$('[data-count-to]').forEach((el) => {
      const run = () => animateNumber(el, parseFloat(el.dataset.countTo), {
        decimals: parseInt(el.dataset.countDecimals || '0', 10),
        prefix: el.dataset.countPrefix || '',
        suffix: el.dataset.countSuffix || '',
      });
      el.addEventListener('nx:in', run, { once: true });
      watch(el);
    });

    // KPI tiles count up from zero the first time they are seen
    $$('.kpi-value').forEach((el) => {
      if (el.closest('[data-count-to]') || el.hasAttribute('data-count-to')) return;
      const text = el.textContent.trim();
      el.addEventListener('nx:in', () => animateText(el, text), { once: true });
      watch(el);
    });
  }

  /* --------------------------------------------------------- Tabs & panels */
  function tabs() {
    $$('[data-tabs]').forEach((group) => {
      const buttons = $$('[role="tab"]', group);
      const panels = $$('[role="tabpanel"]', group.closest('[data-tabs-scope]') || document);

      const select = (id) => {
        buttons.forEach((b) => b.setAttribute('aria-selected', String(b.dataset.tab === id)));
        panels.forEach((p) => { p.hidden = p.dataset.panel !== id; });
        group.dispatchEvent(new CustomEvent('nx:tab', { detail: { id }, bubbles: true }));
      };

      buttons.forEach((b) => b.addEventListener('click', () => select(b.dataset.tab)));

      group.addEventListener('keydown', (e) => {
        const i = buttons.findIndex((b) => b.getAttribute('aria-selected') === 'true');
        if (e.key === 'ArrowRight') { buttons[(i + 1) % buttons.length].focus(); buttons[(i + 1) % buttons.length].click(); }
        if (e.key === 'ArrowLeft')  { buttons[(i - 1 + buttons.length) % buttons.length].focus(); buttons[(i - 1 + buttons.length) % buttons.length].click(); }
      });
    });
  }

  /* ------------------------------------------------------------- Accordion */
  function accordion() {
    $$('.accordion-trigger').forEach((trigger) => {
      const panel = trigger.nextElementSibling;
      if (!panel) return;

      trigger.addEventListener('click', () => {
        const open = trigger.getAttribute('aria-expanded') === 'true';
        const group = trigger.closest('[data-accordion-single]');

        if (group && !open) {
          $$('.accordion-trigger', group).forEach((t) => {
            t.setAttribute('aria-expanded', 'false');
            if (t.nextElementSibling) t.nextElementSibling.style.maxHeight = '0px';
          });
        }

        trigger.setAttribute('aria-expanded', String(!open));
        panel.style.maxHeight = open ? '0px' : `${panel.scrollHeight}px`;
      });
    });
  }

  /* --------------------------------------------------------- Switches etc. */
  function switches() {
    $$('.switch').forEach((sw) => {
      sw.addEventListener('click', () => {
        const on = sw.getAttribute('aria-checked') === 'true';
        sw.setAttribute('aria-checked', String(!on));

        const input = sw.dataset.for ? $(`#${sw.dataset.for}`) : null;
        if (input) input.value = !on ? '1' : '0';

        if (sw.dataset.toggleUrl) {
          fetch(sw.dataset.toggleUrl, {
            method: 'PATCH',
            headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' },
          })
            .then((r) => r.json())
            .then((d) => Toast.show(`${escapeHtml(sw.dataset.label || 'Setting')} ${d.enabled ? 'turned on' : 'turned off'}`, 'success', 3000))
            .catch(() => {
              sw.setAttribute('aria-checked', String(on));
              Toast.show('That change did not save. Try again.', 'error');
            });
        }
      });
    });
  }

  /* ------------------------------------------------------ Modals & confirm */
  function modals() {
    const openModal = (id) => {
      const el = $(`#${id}`);
      if (!el) return;
      el.classList.add('is-open');
      document.body.style.overflow = 'hidden';
      $('input, select, textarea, button', el)?.focus();
    };
    const closeModal = (el) => {
      el.classList.remove('is-open');
      document.body.style.overflow = '';
    };

    $$('[data-modal-open]').forEach((b) => b.addEventListener('click', () => openModal(b.dataset.modalOpen)));
    $$('[data-modal-close]').forEach((b) => b.addEventListener('click', () => closeModal(b.closest('.overlay'))));
    $$('.overlay').forEach((o) => o.addEventListener('click', (e) => { if (e.target === o) closeModal(o); }));
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') $$('.overlay.is-open').forEach(closeModal);
    });

    $$('[data-confirm]').forEach((el) => {
      el.addEventListener('click', (e) => {
        if (!window.confirm(el.dataset.confirm)) e.preventDefault();
      });
    });

    window.nxModal = { open: openModal };
  }

  /* ---------------------------------------------------------- Command bar */
  function commandBar() {
    const bar = $('#commandbar');
    if (!bar) return;

    const input = $('input', bar);
    const list = $('#commandResults');
    const items = JSON.parse(bar.dataset.commands || '[]');
    let active = 0;

    const render = (query) => {
      const q = query.trim().toLowerCase();
      const hits = (q ? items.filter((i) => i.label.toLowerCase().includes(q) || (i.group || '').toLowerCase().includes(q)) : items).slice(0, 8);
      active = 0;
      list.innerHTML = hits.length
        ? hits.map((i, n) => `<a class="command-result${n === 0 ? ' is-active' : ''}" href="${i.url}">
             <span>${escapeHtml(i.label)}</span><span class="faint t-micro">${escapeHtml(i.group || '')}</span></a>`).join('')
        : '<div class="command-result faint">Nothing matches that. Try a page name.</div>';
    };

    const open = () => { bar.closest('.overlay').classList.add('is-open'); input.value = ''; render(''); input.focus(); };
    const close = () => bar.closest('.overlay').classList.remove('is-open');

    document.addEventListener('keydown', (e) => {
      const typing = ['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName);
      if ((e.key === '/' && !typing) || ((e.metaKey || e.ctrlKey) && e.key === 'k')) {
        e.preventDefault(); open();
      }
      if (!bar.closest('.overlay').classList.contains('is-open')) return;
      if (e.key === 'Escape') close();

      const results = $$('.command-result', list);
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault();
        results[active]?.classList.remove('is-active');
        active = e.key === 'ArrowDown'
          ? (active + 1) % results.length
          : (active - 1 + results.length) % results.length;
        results[active]?.classList.add('is-active');
      }
      if (e.key === 'Enter' && results[active]?.href) { e.preventDefault(); window.location = results[active].href; }
    });

    input.addEventListener('input', () => render(input.value));
    $$('[data-command-open]').forEach((b) => b.addEventListener('click', open));
  }

  /* ================================================================ Charts */
  const palette = () => ['--c1', '--c2', '--c3', '--c4', '--c5', '--c6'].map(css);
  const theme = () => ({
    ink: css('--ink'), soft: css('--ink-soft'), faint: css('--ink-faint'),
    rule: css('--rule'), surface: css('--surface'), font: 'Figtree',
  });

  const compact = (v, prefix = '', suffix = '') => {
    const abs = Math.abs(v);
    if (abs >= 1e9) return `${prefix}${(v / 1e9).toFixed(1)}B${suffix}`;
    if (abs >= 1e6) return `${prefix}${(v / 1e6).toFixed(1)}M${suffix}`;
    if (abs >= 1e3) return `${prefix}${(v / 1e3).toFixed(1)}K${suffix}`;
    return `${prefix}${Number(v).toLocaleString()}${suffix}`;
  };

  // A soft vertical guide under the cursor so reading values feels precise.
  const crosshair = {
    id: 'nxCrosshair',
    afterDatasetsDraw(chart) {
      const active = chart.tooltip?.getActiveElements?.() || [];
      if (!active.length || chart.config.type !== 'line') return;
      const { ctx, chartArea } = chart;
      const x = active[0].element.x;
      ctx.save();
      ctx.beginPath();
      ctx.setLineDash([4, 4]);
      ctx.moveTo(x, chartArea.top);
      ctx.lineTo(x, chartArea.bottom);
      ctx.lineWidth = 1;
      ctx.strokeStyle = css('--rule-strong');
      ctx.stroke();
      ctx.restore();
    },
  };

  const gradientFill = (colour, strength = 0.28) => (context) => {
    const { chart } = context;
    const { ctx, chartArea } = chart;
    if (!chartArea) return alpha(colour, strength / 2);
    const g = ctx.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
    g.addColorStop(0, alpha(colour, strength));
    g.addColorStop(1, alpha(colour, 0));
    return g;
  };

  const barGradient = (colour) => (context) => {
    const { chart } = context;
    const { ctx, chartArea } = chart;
    if (!chartArea) return colour;
    const horizontal = chart.options.indexAxis === 'y';
    const g = horizontal
      ? ctx.createLinearGradient(chartArea.left, 0, chartArea.right, 0)
      : ctx.createLinearGradient(0, chartArea.bottom, 0, chartArea.top);
    g.addColorStop(0, alpha(colour, 0.55));
    g.addColorStop(1, colour);
    return g;
  };

  /** Lines draw themselves left to right, point by point. */
  const progressiveLine = (count) => {
    const total = 1400;
    const delay = total / Math.max(count, 1);
    const previousY = (ctx) => (ctx.index === 0
      ? ctx.chart.scales.y.getPixelForValue(ctx.chart.scales.y.min > 0 ? ctx.chart.scales.y.min : 0)
      : ctx.chart.getDatasetMeta(ctx.datasetIndex).data[ctx.index - 1]?.getProps(['y'], true).y);
    return {
      x: {
        type: 'number', easing: 'linear', duration: delay, from: NaN,
        delay(ctx) { if (ctx.type !== 'data' || ctx.xStarted) return 0; ctx.xStarted = true; return ctx.index * delay; },
      },
      y: {
        type: 'number', easing: 'linear', duration: delay, from: previousY,
        delay(ctx) { if (ctx.type !== 'data' || ctx.yStarted) return 0; ctx.yStarted = true; return ctx.index * delay; },
      },
    };
  };

  const registry = new Map();

  function buildChart(canvas) {
    if (typeof Chart === 'undefined') return null;
    if (canvas.dataset.built) return registry.get(canvas.id || canvas.dataset.chartId);
    canvas.dataset.built = '1';

    const cfg = JSON.parse(canvas.dataset.chart || '{}');
    const colors = palette();
    const t = theme();
    const type = cfg.type || 'line';
    const isCircular = type === 'doughnut' || type === 'pie';
    const horizontal = !!cfg.horizontal;
    const prefix = cfg.prefix || '';
    const suffix = cfg.suffix || '';
    const pointCount = (cfg.labels || []).length;

    const datasets = (cfg.datasets || []).map((d, i) => {
      const colour = d.color || colors[i % colors.length];
      const base = {
        label: d.label || '',
        data: d.data || [],
        borderColor: colour,
        borderWidth: type === 'bar' ? 0 : 2.5,
        pointRadius: 0,
        pointHoverRadius: 6,
        pointHoverBackgroundColor: colour,
        pointHoverBorderColor: '#fff',
        pointHoverBorderWidth: 3,
        tension: 0.38,
        cubicInterpolationMode: 'monotone',
        spanGaps: true,
      };

      if (type === 'bar') {
        base.backgroundColor = barGradient(colour);
        base.hoverBackgroundColor = colour;
        base.borderRadius = 8;
        base.borderSkipped = false;
        base.maxBarThickness = horizontal ? 22 : 38;
        base.categoryPercentage = 0.7;
      } else if (isCircular) {
        base.backgroundColor = (d.data || []).map((_, n) => colors[n % colors.length]);
        base.borderColor = t.surface;
        base.borderWidth = 3;
        base.hoverOffset = 10;
        base.borderRadius = 6;
      } else if (d.fillTo) {
        base.fill = d.fillTo;
        base.backgroundColor = alpha(colour.startsWith('#') ? colour : colors[0], 0.1);
      } else if (d.fill) {
        base.backgroundColor = gradientFill(colour);
        base.fill = 'origin';
      }

      if (d.dashed) { base.borderDash = [6, 5]; base.borderWidth = 2; }
      return base;
    });

    const tooltip = {
      backgroundColor: '#fff',
      titleColor: t.ink,
      bodyColor: t.soft,
      borderColor: t.rule,
      borderWidth: 1,
      titleFont: { family: t.font, size: 13, weight: '700' },
      bodyFont: { family: t.font, size: 13 },
      padding: 12,
      cornerRadius: 10,
      caretSize: 6,
      boxWidth: 9, boxHeight: 9, boxPadding: 4,
      usePointStyle: true,
      callbacks: {
        label(ctx) {
          const v = isCircular ? ctx.parsed : (horizontal ? ctx.parsed.x : ctx.parsed.y);
          if (v === null || v === undefined) return null;
          let extra = '';
          if (isCircular) {
            const sum = ctx.dataset.data.reduce((a, b) => a + (Number(b) || 0), 0);
            extra = sum ? `  (${((v / sum) * 100).toFixed(1)}%)` : '';
          }
          const name = isCircular ? ctx.label : ctx.dataset.label;
          return ` ${name ? name + ': ' : ''}${prefix}${Number(v).toLocaleString()}${suffix}${extra}`;
        },
      },
    };

    const tick = { color: t.faint, font: { family: t.font, size: 12 } };

    let animation;
    if (reduceMotion) animation = false;
    else if (type === 'line' && pointCount > 1) animation = progressiveLine(pointCount);
    else if (type === 'bar') animation = { duration: 900, easing: 'easeOutQuart', delay: (ctx) => (ctx.type === 'data' && ctx.mode === 'default' ? ctx.dataIndex * 45 + ctx.datasetIndex * 120 : 0) };
    else animation = { duration: 1100, easing: 'easeOutQuart', animateRotate: true, animateScale: true };

    const valueAxis = {
      beginAtZero: cfg.beginAtZero !== false,
      grid: { color: alpha(css('--ink') || '#152036', 0.06), drawTicks: false },
      border: { display: false },
      ticks: { ...tick, padding: 10, maxTicksLimit: 6, callback: (v) => compact(v, prefix, suffix) },
    };
    const categoryAxis = {
      grid: { display: false },
      border: { display: false },
      ticks: { ...tick, maxRotation: 0, autoSkipPadding: 20, padding: 8 },
    };

    const chart = new Chart(canvas, {
      type,
      data: { labels: cfg.labels || [], datasets },
      plugins: [crosshair],
      options: {
        responsive: true,
        maintainAspectRatio: false,
        indexAxis: horizontal ? 'y' : 'x',
        interaction: isCircular ? { mode: 'nearest', intersect: true } : { mode: 'index', intersect: false },
        animation,
        layout: { padding: { top: 6, right: 6 } },
        cutout: type === 'doughnut' ? '70%' : undefined,
        plugins: {
          legend: isCircular
            ? { position: 'bottom', labels: { color: t.soft, boxWidth: 10, boxHeight: 10, padding: 16, usePointStyle: true, pointStyle: 'circle', font: { family: t.font, size: 13 } } }
            : { display: (cfg.datasets || []).length > 1, align: 'end', labels: { color: t.soft, boxWidth: 8, boxHeight: 8, padding: 14, usePointStyle: true, pointStyle: 'circle', font: { family: t.font, size: 13 } } },
          tooltip,
        },
        scales: isCircular ? {} : (horizontal ? { x: valueAxis, y: categoryAxis } : { x: categoryAxis, y: valueAxis }),
      },
    });

    if (type === 'doughnut') doughnutCenter(canvas, chart, prefix, suffix, cfg.centerLabel);

    registry.set(canvas.id || canvas.dataset.chartId, chart);
    return chart;
  }

  /** Total in the hole of a doughnut, updated whenever the data changes. */
  function doughnutCenter(canvas, chart, prefix, suffix, label) {
    const holder = canvas.parentElement;
    let center = $('.chart-center', holder);
    if (!center) {
      center = document.createElement('div');
      center.className = 'chart-center';
      center.innerHTML = `<strong></strong><span>${escapeHtml(label || 'Total')}</span>`;
      holder.appendChild(center);
    }
    const strong = $('strong', center);
    const refresh = () => {
      const visible = chart.data.datasets[0]?.data.filter((_, i) => chart.getDataVisibility(i)) || [];
      const sum = visible.reduce((a, b) => a + (Number(b) || 0), 0);
      strong.textContent = compact(sum, prefix, suffix);
    };
    refresh();
    chart.options.plugins.legend.onClick = function (e, item, legend) {
      Chart.overrides.doughnut.plugins.legend.onClick.call(this, e, item, legend);
      refresh();
    };
    chart.$nxRefreshCenter = refresh;
  }

  function charts() {
    if (typeof Chart === 'undefined') return;
    Chart.defaults.font.family = 'Figtree, system-ui, sans-serif';

    // Charts build when they scroll into view, so the draw animation is seen.
    $$('canvas[data-chart]').forEach((canvas) => {
      if (canvas.closest('[role="tabpanel"]')?.hidden) return;
      const holder = canvas.closest('.panel') || canvas.parentElement;
      if (!io) { buildChart(canvas); return; }
      const once = new IntersectionObserver((entries) => {
        if (entries.some((e) => e.isIntersecting)) { buildChart(canvas); once.disconnect(); }
      }, { threshold: 0.2 });
      once.observe(holder);
    });

    document.addEventListener('nx:tab', () => {
      requestAnimationFrame(() => {
        $$('canvas[data-chart]').forEach((c) => {
          if (!c.closest('[role="tabpanel"]')?.hidden) buildChart(c);
        });
      });
    });

    // Sparklines: the same data, stripped of chrome
    $$('canvas[data-spark]').forEach((canvas) => {
      const data = JSON.parse(canvas.dataset.spark || '[]');
      const up = canvas.dataset.sparkTrend !== 'down';
      const colour = css(up ? '--positive' : '--signal');
      new Chart(canvas, {
        type: 'line',
        data: { labels: data.map((_, i) => i), datasets: [{ data, borderColor: colour, borderWidth: 2, pointRadius: 0, tension: 0.4, fill: 'origin', backgroundColor: gradientFill(colour, 0.22) }] },
        options: {
          responsive: true, maintainAspectRatio: false,
          animation: reduceMotion ? false : progressiveLine(data.length),
          plugins: { legend: { display: false }, tooltip: { enabled: false } },
          scales: { x: { display: false }, y: { display: false } },
        },
      });
    });
  }

  window.nxCharts = registry;

  /* ------------------------------------------------ Streaming demo chart
     Marketing only: a small chart that keeps receiving points so the hero
     reads as a live product. The dashboard uses real data (see liveRefresh). */
  function streamCharts() {
    if (typeof Chart === 'undefined') return;
    $$('canvas[data-stream]').forEach((canvas) => {
      const cfg = JSON.parse(canvas.dataset.stream || '{}');
      let series = cfg.data || [];
      const colour = css('--c1');
      const dawn = css('--c2');
      const labels = series.map((_, i) => i);

      const chart = new Chart(canvas, {
        type: 'line',
        data: {
          labels,
          datasets: [
            { data: series, borderColor: colour, borderWidth: 2.5, pointRadius: 0, tension: 0.42, fill: 'origin', backgroundColor: gradientFill(colour, 0.24) },
            { data: series.map((v) => v * 0.78), borderColor: dawn, borderWidth: 2, borderDash: [5, 5], pointRadius: 0, tension: 0.42 },
          ],
        },
        options: {
          responsive: true, maintainAspectRatio: false,
          animation: reduceMotion ? false : { duration: 900, easing: 'easeOutCubic' },
          plugins: { legend: { display: false }, tooltip: { enabled: false } },
          scales: { x: { display: false }, y: { display: false, beginAtZero: false } },
        },
      });

      if (reduceMotion) return;
      const valueEl = cfg.target ? $(cfg.target) : null;
      let total = parseFloat(valueEl?.dataset.base || '0');

      setInterval(() => {
        if (document.hidden) return;
        const last = series[series.length - 1];
        const next = Math.max(20, last + (Math.random() - 0.38) * 14);
        series = [...series.slice(1), next];
        chart.data.datasets[0].data = series;
        chart.data.datasets[1].data = series.map((v) => v * 0.78);
        chart.update();
        if (valueEl) {
          const before = total;
          total += Math.round((next - last) * 37 + 180);
          animateNumber(valueEl, total, { prefix: valueEl.dataset.prefix || '', from: before, duration: 800 });
        }
      }, 2200);
    });
  }

  /* --------------------------------------------------------- Range filter */
  async function loadRange(group, range, quiet = false) {
    const url = new URL(group.dataset.rangeGroup, window.location.origin);
    url.searchParams.set('range', range);
    const pill = $('[data-live-pill]');
    group.classList.add('is-loading');
    pill?.classList.add('is-refreshing');

    try {
      const res = await fetch(url, { headers: { Accept: 'application/json' } });
      if (!res.ok) throw new Error(res.statusText);
      const data = await res.json();
      applyKpis(data.kpis || []);
      applySeries(data.series || {});
      applyBreakdown(data.breakdown || []);
      stampUpdated();
      if (!quiet) {
        const shown = new URL(window.location.href);
        shown.searchParams.set('range', range);
        history.replaceState({}, '', shown);
      }
    } catch {
      if (!quiet) Toast.show('Could not load that range. Check your connection.', 'error');
    } finally {
      group.classList.remove('is-loading');
      pill?.classList.remove('is-refreshing');
    }
  }

  function rangeFilter() {
    const group = $('[data-range-group]');
    if (!group) return;

    $$('button[data-range]', group).forEach((button) => {
      button.addEventListener('click', () => {
        $$('button[data-range]', group).forEach((b) => b.setAttribute('aria-pressed', 'false'));
        button.setAttribute('aria-pressed', 'true');
        loadRange(group, button.dataset.range);
      });
    });
  }

  function applyKpis(kpis) {
    kpis.forEach((kpi) => {
      const tile = $(`[data-kpi="${kpi.key}"]`);
      if (!tile) return;
      const value = $('.kpi-value', tile);
      const delta = $('.kpi-delta', tile);
      if (value && value.textContent.trim() !== kpi.formatted) animateText(value, kpi.formatted, 700);
      if (delta) {
        delta.className = `kpi-delta is-${kpi.trend === 'flat' ? 'flat' : (kpi.improving ? 'up' : 'down')}`;
        const label = delta.dataset.suffix || 'vs previous period';
        delta.textContent = `${kpi.change > 0 ? '+' : ''}${kpi.change}% ${label}`;
      }
    });
  }

  function applySeries(series) {
    Object.entries(series).forEach(([key, rows]) => {
      const chart = registry.get(`chart-${key}`);
      if (!chart) return;
      rows = Array.isArray(rows) ? rows : Object.values(rows);
      chart.data.labels = rows.map((r) => r.label);
      chart.data.datasets[0].data = rows.map((r) => r.value);
      chart.options.animation = reduceMotion ? false : { duration: 700, easing: 'easeOutQuart' };
      chart.update();
    });
  }

  function applyBreakdown(rows) {
    const chart = registry.get('chart-channels');
    if (!chart || !rows.length) return;
    rows = Array.isArray(rows) ? rows : Object.values(rows);
    chart.data.labels = rows.map((r) => r.label);
    chart.data.datasets[0].data = rows.map((r) => r.value);
    chart.data.datasets[0].backgroundColor = rows.map((_, n) => palette()[n % 6]);
    chart.update();
    chart.$nxRefreshCenter?.();
  }

  function stampUpdated() {
    $$('[data-updated-at]').forEach((el) => {
      el.dataset.updatedAt = String(Date.now());
      el.textContent = el.dataset.justNow || 'Updated just now';
    });
  }

  /** Real data, re-fetched on an interval while the tab is visible. */
  function liveRefresh() {
    const group = $('[data-range-group][data-live]');
    if (group) {
      const every = parseInt(group.dataset.live || '60', 10) * 1000;
      setInterval(() => {
        if (document.hidden) return;
        const current = $('button[aria-pressed="true"]', group)?.dataset.range || '30d';
        loadRange(group, current, true);
      }, every);
    }

    // "Updated x min ago"
    const stamps = $$('[data-updated-at]');
    if (stamps.length) {
      setInterval(() => {
        stamps.forEach((el) => {
          const mins = Math.floor((Date.now() - Number(el.dataset.updatedAt || Date.now())) / 60000);
          el.textContent = mins < 1 ? (el.dataset.justNow || 'Updated just now') : (el.dataset.minsAgo || 'Updated :n min ago').replace(':n', mins);
        });
      }, 30000);
    }

    // Admin system health
    const health = $('[data-health]');
    if (health) {
      const poll = async () => {
        if (document.hidden) return;
        try {
          const res = await fetch(health.dataset.health, { headers: { Accept: 'application/json' } });
          const data = await res.json();
          Object.entries(data).forEach(([service, entry]) => {
            const row = $(`[data-service="${service}"]`, health);
            if (!row || typeof entry !== 'object') return;
            const metric = $('[data-service-metric]', row);
            if (metric) {
              if (service === 'database') metric.textContent = `${entry.latency_ms}ms`;
              if (service === 'queue') metric.textContent = `${entry.pending} ${metric.dataset.label || ''}`.trim();
              if (service === 'integrations') metric.textContent = `${entry.errored}/${entry.total}`;
            }
            const badge = $('.badge', row);
            if (badge) {
              const ok = entry.status === 'operational';
              badge.className = `badge badge-${ok ? 'positive' : 'caution'}`;
              const words = badge.closest('[data-ok]')?.dataset || {};
              badge.lastChild.textContent = ok ? (words.ok || 'Operational') : (words.warn || 'Degraded');
            }
          });
          stampUpdated();
        } catch { /* stay quiet */ }
      };
      setInterval(poll, 30000);
    }
  }

  /* ------------------------------------------------------------ Assistant */
  function assistant() {
    const root = $('#assistant');
    if (!root) return;

    const thread = $('.assistant-thread', root);
    const form = $('form', root);
    const input = $('input[name="question"]', root);
    const endpoint = root.dataset.endpoint;

    const bubble = (html, who) => {
      const el = document.createElement('div');
      el.className = `bubble bubble-${who}`;
      el.innerHTML = html;
      thread.appendChild(el);
      thread.scrollTop = thread.scrollHeight;
      return el;
    };

    const typeInto = (el, html) => {
      if (reduceMotion) { el.innerHTML = html; return; }
      const text = html.replace(/<[^>]+>/g, '');
      let i = 0;
      el.textContent = '';
      const step = () => {
        i += 3;
        el.textContent = text.slice(0, i);
        thread.scrollTop = thread.scrollHeight;
        if (i < text.length) requestAnimationFrame(step); else el.innerHTML = html;
      };
      requestAnimationFrame(step);
    };

    const ask = async (question) => {
      bubble(escapeHtml(question), 'you');
      const pending = bubble('<span class="typing"><i></i><i></i><i></i></span>', 'nx');

      try {
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' },
          body: JSON.stringify({ question, range: root.dataset.range || '30d' }),
        });
        const data = await res.json();
        const answer = escapeHtml(data.answer || 'No answer available.')
          .replace(/([$€£₹]?[\d,]+(?:\.\d+)?%?)/g, '<b>$1</b>');
        typeInto(pending, answer);

        const chips = $('.assistant-chips', root);
        if (chips && data.followUps) {
          chips.innerHTML = data.followUps.map((q) => `<button class="chip" type="button">${escapeHtml(q)}</button>`).join('');
          bindChips();
        }
      } catch {
        pending.textContent = 'That request did not go through. Try again in a moment.';
      }
    };

    const bindChips = () => {
      $$('.chip', root).forEach((chip) => {
        chip.addEventListener('click', () => { input.value = chip.textContent; form.requestSubmit(); });
      });
    };

    form?.addEventListener('submit', (e) => {
      e.preventDefault();
      const q = input.value.trim();
      if (!q) return;
      input.value = '';
      ask(q);
    });

    bindChips();
  }

  /* ------------------------------------------------------- Forms & tables */
  function forms() {
    $$('form[data-pending]').forEach((form) => {
      form.addEventListener('submit', () => {
        const btn = $('button[type="submit"]', form);
        if (!btn || btn.dataset.busy) return;
        btn.dataset.busy = '1';
        btn.dataset.idle = btn.innerHTML;
        btn.innerHTML = `<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M12 3a9 9 0 109 9"><animateTransform attributeName="transform" type="rotate" from="0 12 12" to="360 12 12" dur=".8s" repeatCount="indefinite"/></path></svg> ${escapeHtml(btn.dataset.pending || 'Working…')}`;
        btn.setAttribute('aria-disabled', 'true');
      });
    });

    $$('[data-counter-for]').forEach((counter) => {
      const field = $(`#${counter.dataset.counterFor}`);
      if (!field) return;
      const max = field.maxLength > 0 ? field.maxLength : null;
      const update = () => { counter.textContent = max ? `${field.value.length} / ${max}` : `${field.value.length}`; };
      field.addEventListener('input', update);
      update();
    });

    $$('input[type="file"][data-preview]').forEach((input) => {
      input.addEventListener('change', () => {
        const target = $(`#${input.dataset.preview}`);
        const file = input.files?.[0];
        if (target && file) target.src = URL.createObjectURL(file);
      });
    });

    $$('[data-select-all]').forEach((master) => {
      const scope = master.closest('form') || document;
      const boxes = () => $$('input[type="checkbox"][name="ids[]"]', scope);
      const bar = $('[data-bulk-bar]', scope);

      const sync = () => {
        const checked = boxes().filter((b) => b.checked).length;
        if (bar) {
          bar.hidden = checked === 0;
          const label = $('[data-bulk-count]', bar);
          if (label) label.textContent = checked;
        }
        master.checked = checked > 0 && checked === boxes().length;
        master.indeterminate = checked > 0 && checked < boxes().length;
      };

      master.addEventListener('change', () => { boxes().forEach((b) => { b.checked = master.checked; }); sync(); });
      boxes().forEach((b) => b.addEventListener('change', sync));
      sync();
    });

    $$('[data-auto-submit]').forEach((el) => {
      el.addEventListener('change', () => el.closest('form')?.requestSubmit());
    });

    $$('input[data-search-submit]').forEach((el) => {
      let timer;
      el.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => el.closest('form')?.requestSubmit(), 450);
      });
    });

    $$('[data-copy]').forEach((btn) => {
      btn.addEventListener('click', async () => {
        const text = btn.dataset.copy || $(`#${btn.dataset.copyFrom}`)?.value || '';
        try {
          await navigator.clipboard.writeText(text);
          Toast.show('Copied to your clipboard.', 'success', 2500);
        } catch {
          Toast.show('Copying is blocked in this browser. Select the text instead.', 'warning');
        }
      });
    });
  }

  /* ---------------------------------------------------- Password helpers */
  function passwords() {
    $$('.pw-toggle').forEach((btn) => {
      btn.addEventListener('click', () => {
        const input = btn.parentElement.querySelector('input');
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.setAttribute('aria-pressed', String(show));
        btn.setAttribute('aria-label', show ? (btn.dataset.hide || 'Hide password') : (btn.dataset.show || 'Show password'));
        input.focus({ preventScroll: true });
      });
    });

    $$('[data-strength-for]').forEach((meter) => {
      const input = $(`#${meter.dataset.strengthFor}`);
      const label = meter.nextElementSibling?.matches('.strength-label') ? meter.nextElementSibling : null;
      const words = (meter.dataset.labels || 'Too short|Weak|Fair|Good|Strong').split('|');
      if (!input) return;
      input.addEventListener('input', () => {
        const v = input.value;
        let score = 0;
        if (v.length >= 10) score++;
        if (/\d/.test(v)) score++;
        if (/[^A-Za-z0-9]/.test(v)) score++;
        if (/[a-z]/.test(v) && /[A-Z]/.test(v) && v.length >= 12) score++;
        if (!v.length) score = 0;
        meter.dataset.score = String(score);
        if (label) label.textContent = v.length ? words[score] : '';
      });
    });
  }

  /* ------------------------------------------------------ Pricing interval */
  function pricing() {
    const toggle = $('[data-pricing-toggle]');
    if (!toggle) return;

    $$('button[data-interval]', toggle).forEach((button) => {
      button.addEventListener('click', () => {
        const interval = button.dataset.interval;
        $$('button[data-interval]', toggle).forEach((b) => b.setAttribute('aria-pressed', String(b === button)));

        $$('[data-price-monthly]').forEach((el) => {
          const value = parseFloat(el.dataset[interval === 'yearly' ? 'priceYearly' : 'priceMonthly']);
          const from = parseFloat(el.textContent.replace(/[^\d.]/g, '')) || 0;
          el.dataset.countTo = value;
          animateNumber(el, value, { prefix: el.dataset.currency || '$', from, duration: 600 });
        });

        $$('[data-interval-label]').forEach((el) => {
          el.textContent = interval === 'yearly' ? el.dataset.labelYearly : el.dataset.labelMonthly;
        });

        $$('[data-save-badge]').forEach((el) => { el.hidden = interval !== 'yearly'; });
        $$('input[name="interval"]').forEach((el) => { el.value = interval; });
      });
    });
  }

  /* --------------------------------------------------- Notification poller */
  function notifications() {
    const bell = $('[data-notifications]');
    if (!bell) return;

    const endpoint = bell.dataset.notifications;
    const count = $('[data-notification-count]', bell);
    const list = $('[data-notification-list]', bell);

    const load = async () => {
      try {
        const res = await fetch(endpoint, { headers: { Accept: 'application/json' } });
        const data = await res.json();

        if (count) {
          count.textContent = data.unread;
          count.hidden = data.unread === 0;
        }
        if (list) {
          list.innerHTML = data.items.length
            ? data.items.map((n) => `<a class="command-result" href="${n.url || '#'}">
                <span><strong>${escapeHtml(n.title)}</strong><br><span class="faint t-micro">${escapeHtml(n.when)}</span></span>
                ${n.read ? '' : '<span class="dot" style="color:var(--dawn)"></span>'}</a>`).join('')
            : '<div class="empty" style="padding:24px">Nothing new right now.</div>';
        }
      } catch { /* offline is not an error worth shouting about */ }
    };

    load();
    setInterval(load, 60000);
  }

  /* ------------------------------------------------------------ OTP inputs */
  function otpInputs() {
    const wrap = $('[data-otp]');
    if (!wrap) return;

    const boxes = $$('input', wrap);
    const hidden = $(`#${wrap.dataset.otp}`);

    const collect = () => {
      if (hidden) hidden.value = boxes.map((b) => b.value).join('');
      boxes.forEach((b) => b.classList.toggle('is-filled', !!b.value));
    };

    boxes.forEach((box, i) => {
      box.addEventListener('input', () => {
        box.value = box.value.replace(/\D/g, '').slice(-1);
        if (box.value && boxes[i + 1]) boxes[i + 1].focus();
        collect();
        if (boxes.every((b) => b.value)) box.closest('form')?.requestSubmit();
      });
      box.addEventListener('keydown', (e) => {
        if (e.key === 'Backspace' && !box.value && boxes[i - 1]) boxes[i - 1].focus();
      });
      box.addEventListener('paste', (e) => {
        e.preventDefault();
        const digits = (e.clipboardData.getData('text') || '').replace(/\D/g, '').split('');
        boxes.forEach((b, n) => { b.value = digits[n] || ''; });
        collect();
        if (digits.length >= boxes.length) box.closest('form')?.requestSubmit();
      });
    });

    boxes[0]?.focus();
  }

  /* ------------------------------------------------------- Signup stepper */
  function stepper() {
    const root = $('[data-stepper]');
    if (!root) return;

    const steps = $$('[data-step]', root);
    // If the server bounced the form with an error on step two, open there.
    let index = Math.max(0, steps.findIndex((s) => $('.error-text', s)));
    if ($('.error-text', steps[0] || document.createElement('div'))) index = 0;

    const show = () => {
      steps.forEach((s, i) => { s.hidden = i !== index; });
      $$('[data-step-pip]', root).forEach((p, i) => {
        p.classList.toggle('is-current', i === index);
        p.classList.toggle('is-done', i < index);
      });
      $('input:not([type=hidden]), select', steps[index])?.focus({ preventScroll: true });
    };

    $$('[data-step-next]', root).forEach((b) => b.addEventListener('click', () => {
      const current = steps[index];
      const invalid = $$('input[required], select[required]', current).find((f) => !f.checkValidity());
      if (invalid) { invalid.reportValidity(); return; }

      const pw = $('input[name="password"]', current);
      const confirm = $('input[name="password_confirmation"]', current);
      if (pw && confirm && pw.value !== confirm.value) {
        confirm.setCustomValidity(confirm.dataset.mismatch || 'Passwords do not match.');
        confirm.reportValidity();
        confirm.addEventListener('input', () => confirm.setCustomValidity(''), { once: true });
        return;
      }

      index = Math.min(index + 1, steps.length - 1);
      show();
    }));

    $$('[data-step-back]', root).forEach((b) => b.addEventListener('click', () => {
      index = Math.max(index - 1, 0);
      show();
    }));

    show();
  }

  /* ------------------------------------------------------ Auth scene life */
  function scene() {
    // Typewriter brief that cycles through a few sentences
    $$('[data-typewriter]').forEach((el) => {
      const lines = JSON.parse(el.dataset.typewriter || '[]');
      if (!lines.length) return;
      if (reduceMotion) { el.textContent = lines[0]; return; }
      const caret = document.createElement('span');
      caret.className = 'caret';
      let line = 0, i = 0, deleting = false;
      const tick = () => {
        const text = lines[line];
        i += deleting ? -2 : 1;
        el.textContent = text.slice(0, Math.max(0, i));
        el.appendChild(caret);
        let wait = deleting ? 18 : 34;
        if (!deleting && i >= text.length) { deleting = true; wait = 2600; }
        else if (deleting && i <= 0) { deleting = false; line = (line + 1) % lines.length; wait = 400; }
        setTimeout(tick, wait);
      };
      tick();
    });

    // Small numbers that drift like a live feed (illustrative only)
    $$('[data-tick]').forEach((el) => {
      if (reduceMotion) return;
      const [base, step, decimals] = el.dataset.tick.split(',').map(Number);
      let value = base;
      const prefix = el.dataset.prefix || '';
      const suffix = el.dataset.suffix || '';
      setInterval(() => {
        if (document.hidden) return;
        const before = value;
        value = Math.max(0, value + (Math.random() - 0.35) * step);
        animateNumber(el, value, { decimals: decimals || 0, prefix, suffix, from: before, duration: 700 });
      }, 2600 + Math.random() * 1400);
    });
  }

  /* ---------------------------------------------------------------- Boot */
  const boot = () => {
    flashFromServer();
    navigation();
    reveal();
    counters();
    tabs();
    accordion();
    switches();
    modals();
    commandBar();
    charts();
    streamCharts();
    rangeFilter();
    liveRefresh();
    assistant();
    forms();
    passwords();
    pricing();
    notifications();
    otpInputs();
    stepper();
    scene();
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
