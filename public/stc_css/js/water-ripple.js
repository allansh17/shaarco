/**
 * ShaarCo storefront water-ripple tap effect.
 * Event-delegated so dynamically rendered buttons work too.
 */
(function () {
  'use strict';

  if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    return;
  }

  var SELECTOR = [
    'button.btn',
    'a.btn',
    '.btn-add-to-cart',
    '.btn-hero',
    '.btn-sho',
    '.btn-login',
    '.btn-contact',
    '.btn-call',
    '.btn-mobal',
    '.btn-cart',
    '.btn-profile-browse',
    '.btn-profile-staff',
    '.btn-profile-logout',
    '.btn-save',
    '.back_button',
    'button.btn-primary',
    'a.btn-primary',
    'button.btn-outline-secondary',
    'a.btn-whatsapp'
  ].join(',');

  var SKIP_SELECTOR = [
    '.owl-dot',
    '.owl-prev',
    '.owl-next',
    '.btn-number',
    '.btn-close',
    '.navbar-toggler',
    '.pressure-wash-replay',
    '[data-no-ripple]'
  ].join(',');

  function isLightButton(el) {
    if (
      el.classList.contains('btn-outline-secondary') ||
      el.classList.contains('btn-outline-primary') ||
      el.classList.contains('btn-light') ||
      el.classList.contains('btn-whatsapp') ||
      el.classList.contains('back_button') ||
      el.classList.contains('btn-profile-browse')
    ) {
      return true;
    }
    try {
      var bg = window.getComputedStyle(el).backgroundColor;
      var m = bg && bg.match(/rgba?\((\d+),\s*(\d+),\s*(\d+)/i);
      if (!m) {
        return false;
      }
      var r = parseInt(m[1], 10);
      var g = parseInt(m[2], 10);
      var b = parseInt(m[3], 10);
      // Perceived luminance — treat pale backgrounds as light
      var luma = (0.299 * r + 0.587 * g + 0.114 * b) / 255;
      return luma > 0.72;
    } catch (err) {
      return false;
    }
  }

  function isTinyIconOnly(el) {
    var rect = el.getBoundingClientRect();
    if (rect.width < 36 || rect.height < 28) {
      return true;
    }
    if (el.classList.contains('btn-icon')) {
      return true;
    }
    var text = (el.textContent || '').replace(/\s+/g, '');
    var hasIcon = !!el.querySelector('i, svg, img');
    return hasIcon && text.length === 0 && rect.width < 48;
  }

  function ensureRelative(el) {
    var style = window.getComputedStyle(el);
    if (style.position === 'static') {
      el.classList.add('shaarco-ripple-host');
    }
  }

  function spawnRipple(el, clientX, clientY) {
    if (!el || el.disabled || el.getAttribute('aria-disabled') === 'true') {
      return;
    }
    if (el.closest(SKIP_SELECTOR)) {
      return;
    }
    if (isTinyIconOnly(el)) {
      return;
    }

    ensureRelative(el);

    var rect = el.getBoundingClientRect();
    var size = Math.max(rect.width, rect.height) * 1.15;
    var x = clientX - rect.left - size / 2;
    var y = clientY - rect.top - size / 2;

    var ripple = document.createElement('span');
    ripple.className =
      'shaarco-water-ripple ' +
      (isLightButton(el) ? 'shaarco-water-ripple--light' : 'shaarco-water-ripple--dark');
    ripple.style.width = size + 'px';
    ripple.style.height = size + 'px';
    ripple.style.left = x + 'px';
    ripple.style.top = y + 'px';

    el.appendChild(ripple);
    window.setTimeout(function () {
      if (ripple.parentNode) {
        ripple.parentNode.removeChild(ripple);
      }
    }, 650);
  }

  function findTarget(node) {
    if (!node || node.nodeType !== 1) {
      return null;
    }
    return node.closest(SELECTOR);
  }

  // pointerdown covers mouse + touch/Android WebView; click as fallback for older WebViews
  document.addEventListener(
    'pointerdown',
    function (e) {
      if (e.pointerType === 'mouse' && e.button !== 0) {
        return;
      }
      var target = findTarget(e.target);
      if (!target) {
        return;
      }
      spawnRipple(target, e.clientX, e.clientY);
    },
    { passive: true }
  );

  document.addEventListener(
    'click',
    function (e) {
      // Fallback only when Pointer Events are unavailable
      if (window.PointerEvent) {
        return;
      }
      var target = findTarget(e.target);
      if (!target) {
        return;
      }
      spawnRipple(target, e.clientX, e.clientY);
    },
    { passive: true }
  );
})();
