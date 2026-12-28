/**
 * ShaarCo store badges + mobile install banner.
 * Hides [data-hide-in-app] inside the Android app WebView;
 * shows the slim install banner on mobile browsers when a store URL is live.
 * Syncs --shaarco-install-banner-h so the fixed hamburger menu clears the top bar.
 */
(function () {
  'use strict';

  var DISMISS_KEY_DEFAULT = 'shaarco_install_banner_dismissed_until';
  var DISMISS_DAYS_DEFAULT = 14;
  var BANNER_H_VAR = '--shaarco-install-banner-h';

  function isShaarCoAndroidApp() {
    if (window.ShaarCoApp || window.ShaarCoAndroid) {
      return true;
    }

    try {
      if (document.documentElement.classList.contains('shaarco-android-app')) {
        return true;
      }
      if (document.body && document.body.classList.contains('shaarco-android-app')) {
        return true;
      }
    } catch (e) {
      /* ignore */
    }

    var ua = navigator.userAgent || '';
    if (/ShaarCo/i.test(ua) || /ps\.shaar\.app/i.test(ua)) {
      return true;
    }

    return false;
  }

  function setBannerHeightVar(px) {
    try {
      document.documentElement.style.setProperty(BANNER_H_VAR, (px || 0) + 'px');
    } catch (e) {
      /* ignore */
    }
  }

  function clearBannerHeightVar() {
    setBannerHeightVar(0);
  }

  function syncBannerHeightVar(banner) {
    if (!banner) {
      clearBannerHeightVar();
      return;
    }

    if (
      banner.hasAttribute('hidden') ||
      !banner.classList.contains('is-visible') ||
      (window.matchMedia && window.matchMedia('(min-width: 768px)').matches)
    ) {
      clearBannerHeightVar();
      return;
    }

    setBannerHeightVar(banner.offsetHeight || 0);
  }

  function markInApp() {
    try {
      document.documentElement.classList.add('shaarco-android-app');
      if (document.body) {
        document.body.classList.add('shaarco-android-app');
      }
    } catch (e) {
      /* ignore */
    }

    var nodes = document.querySelectorAll('[data-hide-in-app="true"]');
    for (var i = 0; i < nodes.length; i++) {
      nodes[i].setAttribute('hidden', 'hidden');
      nodes[i].style.display = 'none';
      nodes[i].classList.remove('is-visible');
    }

    clearBannerHeightVar();
  }

  function isIos() {
    var ua = navigator.userAgent || '';
    return /iPhone|iPad|iPod/i.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  }

  function isAndroid() {
    return /Android/i.test(navigator.userAgent || '');
  }

  function readDismissUntil(key) {
    try {
      var raw = localStorage.getItem(key);
      if (!raw) {
        return 0;
      }
      var n = parseInt(raw, 10);
      return isNaN(n) ? 0 : n;
    } catch (e) {
      return 0;
    }
  }

  function writeDismissUntil(key, days) {
    var until = Date.now() + days * 24 * 60 * 60 * 1000;
    try {
      localStorage.setItem(key, String(until));
    } catch (e) {
      /* ignore quota / private mode */
    }
  }

  function initInstallBanner() {
    var banner = document.getElementById('shaarcoInstallBanner');
    if (!banner) {
      clearBannerHeightVar();
      return;
    }

    if (isShaarCoAndroidApp()) {
      banner.setAttribute('hidden', 'hidden');
      banner.classList.remove('is-visible');
      clearBannerHeightVar();
      return;
    }

    var playUrl = (banner.getAttribute('data-play-url') || '').trim();
    var appStoreUrl = (banner.getAttribute('data-app-store-url') || '').trim();
    var storeUrl = '';

    if (isIos()) {
      storeUrl = appStoreUrl;
    } else if (isAndroid()) {
      storeUrl = playUrl;
    } else {
      // Desktop / unknown — CSS already hides; keep markup quiet.
      clearBannerHeightVar();
      return;
    }

    if (!storeUrl) {
      clearBannerHeightVar();
      return;
    }

    var storageKey = banner.getAttribute('data-storage-key') || DISMISS_KEY_DEFAULT;
    var dismissDays = parseInt(banner.getAttribute('data-dismiss-days') || String(DISMISS_DAYS_DEFAULT), 10);
    if (isNaN(dismissDays) || dismissDays < 1) {
      dismissDays = DISMISS_DAYS_DEFAULT;
    }

    if (readDismissUntil(storageKey) > Date.now()) {
      clearBannerHeightVar();
      return;
    }

    var cta = banner.querySelector('[data-shaarco-install-cta]');
    if (cta) {
      cta.setAttribute('href', storeUrl);
    }

    banner.removeAttribute('hidden');
    banner.classList.add('is-visible');

    // Measure after layout so offsetHeight reflects the visible top bar.
    if (window.requestAnimationFrame) {
      window.requestAnimationFrame(function () {
        syncBannerHeightVar(banner);
      });
    } else {
      syncBannerHeightVar(banner);
    }

    window.addEventListener('resize', function () {
      syncBannerHeightVar(banner);
    });

    var dismissBtn = banner.querySelector('[data-shaarco-install-dismiss]');
    if (dismissBtn) {
      dismissBtn.addEventListener('click', function () {
        writeDismissUntil(storageKey, dismissDays);
        banner.classList.remove('is-visible');
        banner.setAttribute('hidden', 'hidden');
        clearBannerHeightVar();
      });
    }
  }

  function boot() {
    if (isShaarCoAndroidApp()) {
      markInApp();
      return;
    }
    initInstallBanner();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }

  window.ShaarCoStoreBadges = {
    isShaarCoAndroidApp: isShaarCoAndroidApp,
    markInApp: markInApp,
    syncBannerHeightVar: syncBannerHeightVar,
    clearBannerHeightVar: clearBannerHeightVar
  };
})();
