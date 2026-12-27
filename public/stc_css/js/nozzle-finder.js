/**
 * ShaarCo High-Pressure Nozzle Finder — client-side engineering calculator.
 * Zero page reload; updates WhatsApp CTA + optional product match fetch.
 */
(function () {
  'use strict';

  var BAR_TO_PSI = 14.5038;
  var LPM_PER_GPM = 3.78541;
  var STANDARD_SIZES = [
    2.0, 2.5, 3.0, 3.5, 4.0, 4.5, 5.0, 5.5, 6.0, 6.5,
    7.0, 7.5, 8.0, 8.5, 9.0, 10.0, 11.0, 12.0, 15.0, 20.0
  ];

  var root = document.getElementById('nozzleFinder');
  if (!root) {
    return;
  }

  var cfg = window.ShaarcoNozzleFinder || {};
  var locale = cfg.locale === 'en' ? 'en' : 'ar';
  var storeWhatsapp = String(cfg.storeWhatsapp || '970592340012');
  var productsUrl = String(cfg.productsUrl || '');
  var labels = cfg.labels || {};
  var angles = cfg.angles || {};

  var pressureInput = root.querySelector('[data-nf="pressure"]');
  var flowInput = root.querySelector('[data-nf="flow"]');
  var pressureUnitBtns = root.querySelectorAll('[data-nf-pressure-unit]');
  var flowUnitBtns = root.querySelectorAll('[data-nf-flow-unit]');
  var presetBtns = root.querySelectorAll('[data-nf-preset]');
  var angleBtns = root.querySelectorAll('[data-nf-angle]');
  var waBtn = root.querySelector('[data-nf="whatsapp"]');
  var productGrid = document.getElementById('nfProductGrid');
  var productEmpty = document.getElementById('nfProductEmpty');

  var state = {
    pressureUnit: 'bar',
    flowUnit: 'lpm',
    angle: 25,
    pressure: 200,
    flow: 15
  };

  var fetchTimer = null;
  var lastFetchKey = '';
  var abortCtrl = null;

  function toNumber(value, fallback) {
    var n = parseFloat(value);
    return isFinite(n) && n > 0 ? n : fallback;
  }

  function barValue() {
    var v = toNumber(pressureInput && pressureInput.value, state.pressure);
    return state.pressureUnit === 'psi' ? v / BAR_TO_PSI : v;
  }

  function lpmValue() {
    var v = toNumber(flowInput && flowInput.value, state.flow);
    return state.flowUnit === 'gpm' ? v * LPM_PER_GPM : v;
  }

  function psiValue() {
    return barValue() * BAR_TO_PSI;
  }

  function gpmValue() {
    return lpmValue() / LPM_PER_GPM;
  }

  function formatStamp(rawSize) {
    var stamped = Math.round(rawSize * 10);
    if (stamped >= 100) {
      return String(stamped);
    }
    return String(stamped).padStart(3, '0');
  }

  function formatSizeLabel(size) {
    return '#' + formatStamp(size);
  }

  function industryCode(angle, size) {
    var anglePart = String(Math.round(angle)).padStart(2, '0');
    return anglePart + formatStamp(size);
  }

  function findNeighbors(rawSize) {
    var recommended = STANDARD_SIZES[0];
    var bestDiff = Math.abs(STANDARD_SIZES[0] - rawSize);
    var i;
    for (i = 1; i < STANDARD_SIZES.length; i += 1) {
      var diff = Math.abs(STANDARD_SIZES[i] - rawSize);
      if (diff < bestDiff) {
        bestDiff = diff;
        recommended = STANDARD_SIZES[i];
      }
    }

    var idx = STANDARD_SIZES.indexOf(recommended);
    var tighter = idx > 0 ? STANDARD_SIZES[idx - 1] : null;
    var looser = idx < STANDARD_SIZES.length - 1 ? STANDARD_SIZES[idx + 1] : null;

    // Ensure "tighter" means smaller orifice (higher pressure).
    if (tighter !== null && tighter > recommended) {
      tighter = null;
    }
    if (looser !== null && looser < recommended) {
      looser = null;
    }

    // If raw is between two sizes, also expose the immediate below/above by value.
    var below = null;
    var above = null;
    for (i = 0; i < STANDARD_SIZES.length; i += 1) {
      if (STANDARD_SIZES[i] < rawSize) {
        below = STANDARD_SIZES[i];
      }
      if (STANDARD_SIZES[i] > rawSize && above === null) {
        above = STANDARD_SIZES[i];
      }
    }

    tighter = below;
    looser = above;

    // If raw lands exactly on a standard, still show neighbors.
    if (below === recommended) {
      var recIdx = STANDARD_SIZES.indexOf(recommended);
      tighter = recIdx > 0 ? STANDARD_SIZES[recIdx - 1] : null;
      looser = recIdx < STANDARD_SIZES.length - 1 ? STANDARD_SIZES[recIdx + 1] : null;
    }

    return {
      recommended: recommended,
      tighter: tighter,
      looser: looser
    };
  }

  function actualPsi(gpm, stdSize) {
    if (!stdSize || stdSize <= 0 || gpm <= 0) {
      return 0;
    }
    return 4000 * Math.pow(gpm / stdSize, 2);
  }

  function formatPressurePair(psi) {
    var bar = psi / BAR_TO_PSI;
    return formatNum(bar, 1) + ' Bar · ' + formatNum(psi, 0) + ' PSI';
  }

  function formatNum(n, digits) {
    if (!isFinite(n)) {
      return '—';
    }
    var fixed = Number(n).toFixed(digits);
    if (digits > 0) {
      fixed = fixed.replace(/\.?0+$/, '');
    }
    return fixed;
  }

  function angleMeta(angle) {
    var key = String(angle);
    return angles[key] || {
      name: key + '°',
      color: '',
      desc: ''
    };
  }

  function buildWhatsappText(calc) {
    var angle = angleMeta(state.angle);
    var pressureText = formatNum(calc.bar, 1) + ' Bar / ' + formatNum(calc.lpm, 1) + ' L/min';
    if (locale === 'ar') {
      return (
        'مرحباً شركة شعار، أحتاج فونية ' +
        state.angle +
        '° ' +
        (angle.name || '') +
        ' مقاس ' +
        calc.stampLabel +
        ' (كود ' +
        calc.industryCode +
        ') لمضختي ' +
        pressureText +
        '.'
      );
    }
    return (
      'Hi ShaarCo, I need a ' +
      state.angle +
      '° ' +
      (angle.color || angle.name || '') +
      ' nozzle ' +
      calc.stampLabel +
      ' (code ' +
      calc.industryCode +
      ') for my ' +
      pressureText +
      ' pump.'
    );
  }

  function setText(sel, text) {
    var el = root.querySelector(sel);
    if (el) {
      el.textContent = text;
    }
  }

  function setHtml(sel, html) {
    var el = root.querySelector(sel);
    if (el) {
      el.innerHTML = html;
    }
  }

  function renderCompareRow(kind, size, calc) {
    var el = root.querySelector('[data-nf-compare="' + kind + '"]');
    if (!el) {
      return;
    }
    if (size === null || size === undefined) {
      el.hidden = true;
      return;
    }
    el.hidden = false;
    var psi = actualPsi(calc.gpm, size);
    var over = kind === 'tighter' && psi > calc.psi * 1.02;
    el.classList.toggle('is-over', over);

    var titleEl = el.querySelector('[data-nf-compare-title]');
    var subEl = el.querySelector('[data-nf-compare-sub]');
    var pressureEl = el.querySelector('[data-nf-compare-pressure]');
    var badgeEl = el.querySelector('[data-nf-compare-badge]');

    if (titleEl) {
      titleEl.textContent =
        (kind === 'tighter' ? (labels.tighter || 'Tighter') : (labels.looser || 'Looser')) +
        ' · ' +
        formatSizeLabel(size);
    }
    if (subEl) {
      subEl.textContent =
        (labels.orifice || 'Orifice') + ' ' + formatNum(size, 1);
    }
    if (pressureEl) {
      pressureEl.textContent = formatPressurePair(psi);
    }
    if (badgeEl) {
      if (over) {
        badgeEl.hidden = false;
        badgeEl.textContent = labels.overPressure || 'May overload pump';
      } else {
        badgeEl.hidden = true;
      }
    }
  }

  function calculate() {
    var bar = barValue();
    var lpm = lpmValue();
    var psi = psiValue();
    var gpm = gpmValue();

    if (psi <= 0 || gpm <= 0) {
      return null;
    }

    var rawSize = gpm * Math.sqrt(4000 / psi);
    var neighbors = findNeighbors(rawSize);
    var recommended = neighbors.recommended;
    var stamp = formatStamp(recommended);
    var stampLabel = '#' + stamp;
    var code = industryCode(state.angle, recommended);
    var kw = (bar * lpm) / 510;
    var hp = kw * 1.341;

    return {
      bar: bar,
      lpm: lpm,
      psi: psi,
      gpm: gpm,
      rawSize: rawSize,
      recommended: recommended,
      tighter: neighbors.tighter,
      looser: neighbors.looser,
      stamp: stamp,
      stampLabel: stampLabel,
      industryCode: code,
      kw: kw,
      hp: hp
    };
  }

  function updateUi() {
    var calc = calculate();
    if (!calc) {
      return;
    }

    var angle = angleMeta(state.angle);

    setText('[data-nf-out="industryCode"]', calc.industryCode);
    setHtml(
      '[data-nf-out="heroMeta"]',
      '<strong>' +
        state.angle +
        '°</strong> ' +
        (angle.name || '') +
        ' · <strong>' +
        calc.stampLabel +
        '</strong> · ' +
        (labels.exact || 'Exact') +
        ' ' +
        formatNum(calc.rawSize, 2)
    );

    setText('[data-nf-out="orifice"]', calc.stampLabel + ' (' + formatNum(calc.recommended, 1) + ')');
    setText('[data-nf-out="exact"]', formatNum(calc.rawSize, 2));
    setText(
      '[data-nf-out="converted"]',
      formatNum(calc.psi, 0) + ' PSI · ' + formatNum(calc.gpm, 2) + ' GPM'
    );

    renderCompareRow('tighter', calc.tighter, calc);
    renderCompareRow('looser', calc.looser, calc);

    setText(
      '[data-nf-out="power"]',
      formatNum(calc.kw, 2) + ' kW · ' + formatNum(calc.hp, 2) + ' HP'
    );

    var hintEl = root.querySelector('[data-nf-out="powerHint"]');
    if (hintEl) {
      if (calc.kw <= 3) {
        hintEl.textContent = labels.powerSingle || '≤ 3 kW: 220V single-phase OK';
      } else {
        hintEl.textContent = labels.powerThree || '> 3 kW: 380V 3-phase recommended';
      }
    }

    if (waBtn) {
      var text = buildWhatsappText(calc);
      waBtn.setAttribute(
        'href',
        'https://wa.me/' + storeWhatsapp + '?text=' + encodeURIComponent(text)
      );
    }

    scheduleProductFetch(calc.stamp, calc.industryCode);
  }

  function scheduleProductFetch(size, code) {
    if (!productsUrl || !productGrid) {
      return;
    }
    var key = size + '|' + code;
    if (key === lastFetchKey) {
      return;
    }
    clearTimeout(fetchTimer);
    fetchTimer = setTimeout(function () {
      fetchProducts(size, code, key);
    }, 280);
  }

  function fetchProducts(size, code, key) {
    if (abortCtrl && abortCtrl.abort) {
      abortCtrl.abort();
    }
    abortCtrl = typeof AbortController !== 'undefined' ? new AbortController() : null;

    productGrid.classList.add('nf-loading');

    var url =
      productsUrl +
      (productsUrl.indexOf('?') === -1 ? '?' : '&') +
      'size=' +
      encodeURIComponent(size) +
      '&code=' +
      encodeURIComponent(code);

    var opts = { credentials: 'same-origin', headers: { Accept: 'application/json' } };
    if (abortCtrl) {
      opts.signal = abortCtrl.signal;
    }

    fetch(url, opts)
      .then(function (res) {
        if (!res.ok) {
          throw new Error('bad status');
        }
        return res.json();
      })
      .then(function (data) {
        lastFetchKey = key;
        renderProducts((data && data.items) || []);
      })
      .catch(function (err) {
        if (err && err.name === 'AbortError') {
          return;
        }
      })
      .finally(function () {
        productGrid.classList.remove('nf-loading');
      });
  }

  function escapeHtml(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function renderProducts(items) {
    if (!productGrid) {
      return;
    }
    if (!items.length) {
      productGrid.innerHTML = '';
      if (productEmpty) {
        productEmpty.hidden = false;
      }
      return;
    }
    if (productEmpty) {
      productEmpty.hidden = true;
    }

    var html = '';
    var i;
    for (i = 0; i < items.length; i += 1) {
      var item = items[i];
      var img = item.image
        ? '<img src="' + escapeHtml(item.image) + '" alt="" loading="lazy">'
        : '<span class="nf-product-placeholder">' + escapeHtml(labels.noImage || 'No image') + '</span>';
      var price =
        item.price_display != null && item.price_display !== ''
          ? '<div class="nf-product-price">' + escapeHtml(String(item.price_display)) + '</div>'
          : '';
      var code =
        item.code != null && item.code !== ''
          ? '<p class="nf-product-code">' + escapeHtml(String(item.code)) + '</p>'
          : '';
      var wa =
        item.whatsapp_url
          ? '<div class="nf-product-wa"><a class="btn-whatsapp" href="' +
            escapeHtml(item.whatsapp_url) +
            '" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp" aria-hidden="true"></i><span>' +
            escapeHtml(labels.whatsappAsk || 'WhatsApp') +
            '</span></a></div>'
          : '';

      html +=
        '<div class="nf-product-card">' +
        '<a class="nf-product-link" href="' +
        escapeHtml(item.url || '#') +
        '">' +
        '<div class="nf-product-img">' +
        img +
        '</div>' +
        '<div class="nf-product-body">' +
        '<h3 class="nf-product-name">' +
        escapeHtml(item.name || '') +
        '</h3>' +
        code +
        price +
        '</div></a>' +
        wa +
        '</div>';
    }
    productGrid.innerHTML = html;
  }

  function setPressureUnit(unit) {
    if (unit !== 'bar' && unit !== 'psi') {
      return;
    }
    if (unit === state.pressureUnit) {
      return;
    }
    var current = toNumber(pressureInput.value, state.pressure);
    if (unit === 'psi') {
      pressureInput.value = formatNum(current * BAR_TO_PSI, 1);
    } else {
      pressureInput.value = formatNum(current / BAR_TO_PSI, 1);
    }
    state.pressureUnit = unit;
    pressureUnitBtns.forEach(function (btn) {
      btn.classList.toggle('is-active', btn.getAttribute('data-nf-pressure-unit') === unit);
    });
    updateUi();
  }

  function setFlowUnit(unit) {
    if (unit !== 'lpm' && unit !== 'gpm') {
      return;
    }
    if (unit === state.flowUnit) {
      return;
    }
    var current = toNumber(flowInput.value, state.flow);
    if (unit === 'gpm') {
      flowInput.value = formatNum(current / LPM_PER_GPM, 2);
    } else {
      flowInput.value = formatNum(current * LPM_PER_GPM, 1);
    }
    state.flowUnit = unit;
    flowUnitBtns.forEach(function (btn) {
      btn.classList.toggle('is-active', btn.getAttribute('data-nf-flow-unit') === unit);
    });
    updateUi();
  }

  function applyPreset(bar, lpm, btn) {
    state.pressureUnit = 'bar';
    state.flowUnit = 'lpm';
    pressureInput.value = String(bar);
    flowInput.value = String(lpm);
    pressureUnitBtns.forEach(function (b) {
      b.classList.toggle('is-active', b.getAttribute('data-nf-pressure-unit') === 'bar');
    });
    flowUnitBtns.forEach(function (b) {
      b.classList.toggle('is-active', b.getAttribute('data-nf-flow-unit') === 'lpm');
    });
    presetBtns.forEach(function (b) {
      b.classList.toggle('is-active', b === btn);
    });
    updateUi();
  }

  function setAngle(angle, btn) {
    state.angle = parseInt(angle, 10) || 25;
    angleBtns.forEach(function (b) {
      b.classList.toggle('is-active', b === btn);
    });
    updateUi();
  }

  pressureUnitBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      setPressureUnit(btn.getAttribute('data-nf-pressure-unit'));
    });
  });

  flowUnitBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      setFlowUnit(btn.getAttribute('data-nf-flow-unit'));
    });
  });

  presetBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      applyPreset(
        parseFloat(btn.getAttribute('data-bar')),
        parseFloat(btn.getAttribute('data-lpm')),
        btn
      );
    });
  });

  angleBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      setAngle(btn.getAttribute('data-nf-angle'), btn);
    });
  });

  if (pressureInput) {
    pressureInput.addEventListener('input', function () {
      presetBtns.forEach(function (b) {
        b.classList.remove('is-active');
      });
      updateUi();
    });
  }
  if (flowInput) {
    flowInput.addEventListener('input', function () {
      presetBtns.forEach(function (b) {
        b.classList.remove('is-active');
      });
      updateUi();
    });
  }

  // Initial paint for default 200 Bar / 15 L/min · 25°.
  updateUi();
})();
