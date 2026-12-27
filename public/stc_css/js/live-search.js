(function () {
  'use strict';

  var DEBOUNCE_MS = 250;
  var SELECTORS = ['#search', '#searchBox1'];

  function cfg() {
    return window.ShaarcoLiveSearch || {};
  }

  function locale() {
    return (cfg().locale || document.documentElement.lang || 'ar').toLowerCase();
  }

  function normalizeQuery(value) {
    return String(value || '').replace(/\s+/g, ' ').trim();
  }

  function cacheKey(query) {
    return locale() + '|' + normalizeQuery(query).toLowerCase();
  }

  function escapeHtml(text) {
    return String(text)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function escapeRegExp(text) {
    return String(text).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
  }

  function highlightMatch(text, query) {
    var safe = escapeHtml(text || '');
    var q = normalizeQuery(query);
    if (!q) {
      return safe;
    }
    try {
      var re = new RegExp('(' + escapeRegExp(q) + ')', 'ig');
      return safe.replace(re, '<mark>$1</mark>');
    } catch (e) {
      return safe;
    }
  }

  function labelViewAll(query) {
    var template = (cfg().labels && cfg().labels.viewAll) || "View all results for ':query'";
    return template.replace(':query', query);
  }

  function labelNoResults() {
    return (cfg().labels && cfg().labels.noResults) || 'No products found';
  }

  function labelOutOfStock() {
    return (cfg().labels && cfg().labels.outOfStock) || 'Out of Stock';
  }

  function resultsUrlFor(query) {
    var base = cfg().resultsUrl || '/product-list';
    var q = normalizeQuery(query);
    if (!q) {
      return base;
    }
    return base + (base.indexOf('?') >= 0 ? '&' : '?') + 'query=' + encodeURIComponent(q);
  }

  function submitFullSearch(query) {
    var q = normalizeQuery(query);
    if (!q) {
      return;
    }
    // Keep identical fallback behavior to the existing header search.
    window.location.href = resultsUrlFor(q);
  }

  function thumbHtml(item) {
    if (item && item.image) {
      return (
        '<span class="shaarco-live-search__thumb">' +
        '<img src="' +
        escapeHtml(item.image) +
        '" alt="" width="44" height="44" loading="lazy" decoding="async">' +
        '</span>'
      );
    }
    return (
      '<span class="shaarco-live-search__thumb">' +
      '<span class="shaarco-live-search__thumb-fallback" aria-hidden="true">' +
      '<i class="fas fa-box"></i>' +
      '</span></span>'
    );
  }

  function itemHtml(item, query, index) {
    var code = item.code
      ? '<span class="shaarco-live-search__code">' + escapeHtml(item.code) + '</span>'
      : '';
    var price =
      item.price_display != null && item.price_display !== ''
        ? '<span class="shaarco-live-search__price">' + escapeHtml(String(item.price_display)) + '</span>'
        : '';
    var oos = !item.in_stock
      ? '<span class="shaarco-live-search__oos">' + escapeHtml(labelOutOfStock()) + '</span>'
      : '';

    return (
      '<li role="option" id="shaarco-ls-opt-' +
      index +
      '">' +
      '<a class="shaarco-live-search__item" href="' +
      escapeHtml(item.url) +
      '" data-index="' +
      index +
      '" role="option">' +
      thumbHtml(item) +
      '<span class="shaarco-live-search__body">' +
      '<span class="shaarco-live-search__name">' +
      highlightMatch(item.name, query) +
      '</span>' +
      '<span class="shaarco-live-search__meta">' +
      code +
      '</span>' +
      '</span>' +
      '<span class="shaarco-live-search__side">' +
      price +
      oos +
      '</span>' +
      '</a></li>'
    );
  }

  function LiveSearch(input) {
    this.input = input;
    this.root = null;
    this.listEl = null;
    this.footerEl = null;
    this.emptyEl = null;
    this.open = false;
    this.activeIndex = -1;
    this.items = [];
    this.lastQuery = '';
    this.seq = 0;
    this.controller = null;
    this.timer = null;
    this.cache = LiveSearch.sharedCache;

    this.mount();
    this.bind();
  }

  LiveSearch.sharedCache = new Map();
  LiveSearch.instances = [];

  LiveSearch.prototype.mount = function () {
    var host = this.input.closest('.input_search') ||
      this.input.closest('.search-custom_btn') ||
      this.input.closest('.search-bar') ||
      this.input.parentElement;

    if (!host) {
      host = this.input.parentElement;
    }

    if (window.getComputedStyle(host).position === 'static') {
      host.style.position = 'relative';
    }

    var root = document.createElement('div');
    root.className = 'shaarco-live-search';
    root.id = 'shaarco-live-search-' + (this.input.id || Math.random().toString(36).slice(2));
    root.setAttribute('role', 'listbox');
    root.setAttribute('hidden', '');
    root.innerHTML =
      '<ul class="shaarco-live-search__list"></ul>' +
      '<div class="shaarco-live-search__empty" hidden></div>' +
      '<div class="shaarco-live-search__footer" hidden>' +
      '<button type="button" class="shaarco-live-search__footer-btn"></button>' +
      '</div>';

    host.appendChild(root);
    this.root = root;
    this.listEl = root.querySelector('.shaarco-live-search__list');
    this.emptyEl = root.querySelector('.shaarco-live-search__empty');
    this.footerEl = root.querySelector('.shaarco-live-search__footer');
    this.footerBtn = root.querySelector('.shaarco-live-search__footer-btn');

    this.input.setAttribute('autocomplete', 'off');
    this.input.setAttribute('aria-autocomplete', 'list');
    this.input.setAttribute('aria-controls', root.id);
    this.input.setAttribute('aria-expanded', 'false');
  };

  LiveSearch.prototype.bind = function () {
    var self = this;

    this.input.addEventListener('input', function () {
      self.onInput();
    });

    this.input.addEventListener('focus', function () {
      if (self.items.length || (self.lastQuery && self.open)) {
        self.show();
      } else if (normalizeQuery(self.input.value).length >= 2) {
        self.onInput();
      }
    });

    // Capture phase so Arrow/Enter/Escape win over the legacy jQuery search handler.
    this.input.addEventListener(
      'keydown',
      function (e) {
        self.onKeydown(e);
      },
      true
    );

    this.root.addEventListener('mousedown', function (e) {
      // Keep focus in the input while clicking rows / footer.
      e.preventDefault();
    });

    this.root.addEventListener('click', function (e) {
      var footer = e.target.closest('.shaarco-live-search__footer-btn');
      if (footer) {
        e.preventDefault();
        submitFullSearch(self.input.value);
        return;
      }
      var link = e.target.closest('a.shaarco-live-search__item');
      if (link && link.href) {
        window.location.href = link.href;
      }
    });
  };

  LiveSearch.prototype.onInput = function () {
    var self = this;
    var query = normalizeQuery(this.input.value);
    this.lastQuery = query;

    if (this.timer) {
      clearTimeout(this.timer);
      this.timer = null;
    }

    if (query.length < 2) {
      this.abort();
      this.render([], query);
      this.hide();
      return;
    }

    var key = cacheKey(query);
    if (this.cache.has(key)) {
      this.render(this.cache.get(key), query);
      this.show();
      return;
    }

    this.timer = setTimeout(function () {
      self.fetchSuggestions(query);
    }, DEBOUNCE_MS);
  };

  LiveSearch.prototype.abort = function () {
    if (this.controller) {
      try {
        this.controller.abort();
      } catch (e) {}
      this.controller = null;
    }
  };

  LiveSearch.prototype.fetchSuggestions = function (query) {
    var self = this;
    var endpoint = cfg().endpoint || '/search/suggest';
    var seq = ++this.seq;
    var key = cacheKey(query);

    this.abort();
    this.controller = typeof AbortController !== 'undefined' ? new AbortController() : null;

    var url = endpoint + (endpoint.indexOf('?') >= 0 ? '&' : '?') + 'q=' + encodeURIComponent(query);
    var opts = { credentials: 'same-origin', headers: { Accept: 'application/json' } };
    if (this.controller) {
      opts.signal = this.controller.signal;
    }

    fetch(url, opts)
      .then(function (res) {
        if (!res.ok) {
          throw new Error('suggest failed');
        }
        return res.json();
      })
      .then(function (data) {
        if (seq !== self.seq) {
          return;
        }
        var items = (data && data.items) || [];
        self.cache.set(key, items);
        // Drop stale cache growth on long sessions.
        if (self.cache.size > 40) {
          self.cache.delete(self.cache.keys().next().value);
        }
        self.render(items, query);
        self.show();
      })
      .catch(function (err) {
        if (err && err.name === 'AbortError') {
          return;
        }
        if (seq !== self.seq) {
          return;
        }
        // Soft-fail: keep typing / Enter fallback working.
        self.render([], query);
        self.show();
      });
  };

  LiveSearch.prototype.render = function (items, query) {
    this.items = Array.isArray(items) ? items : [];
    this.activeIndex = -1;
    this.listEl.innerHTML = '';

    if (!query || query.length < 2) {
      this.emptyEl.hidden = true;
      this.footerEl.hidden = true;
      return;
    }

    if (!this.items.length) {
      this.emptyEl.hidden = false;
      this.emptyEl.textContent = labelNoResults();
      this.footerEl.hidden = false;
      this.footerBtn.textContent = labelViewAll(query);
      this.footerBtn.classList.remove('is-active');
      return;
    }

    this.emptyEl.hidden = true;
    var html = '';
    for (var i = 0; i < this.items.length; i++) {
      html += itemHtml(this.items[i], query, i);
    }
    this.listEl.innerHTML = html;
    this.footerEl.hidden = false;
    this.footerBtn.innerHTML = escapeHtml(labelViewAll(query)).replace(
      escapeHtml(query),
      '<mark>' + escapeHtml(query) + '</mark>'
    );
    this.footerBtn.classList.remove('is-active');
  };

  LiveSearch.prototype.show = function () {
    if (!this.root) {
      return;
    }
    this.root.removeAttribute('hidden');
    this.open = true;
    this.input.setAttribute('aria-expanded', 'true');
  };

  LiveSearch.prototype.hide = function () {
    if (!this.root) {
      return;
    }
    this.root.setAttribute('hidden', '');
    this.open = false;
    this.activeIndex = -1;
    this.clearActive();
    this.input.setAttribute('aria-expanded', 'false');
    this.input.removeAttribute('aria-activedescendant');
  };

  LiveSearch.prototype.optionNodes = function () {
    return this.root.querySelectorAll('.shaarco-live-search__item');
  };

  LiveSearch.prototype.clearActive = function () {
    var nodes = this.optionNodes();
    for (var i = 0; i < nodes.length; i++) {
      nodes[i].classList.remove('is-active');
    }
    if (this.footerBtn) {
      this.footerBtn.classList.remove('is-active');
    }
  };

  LiveSearch.prototype.setActive = function (index) {
    var nodes = this.optionNodes();
    var max = nodes.length + (this.footerEl && !this.footerEl.hidden ? 1 : 0) - 1;
    if (max < 0) {
      this.activeIndex = -1;
      return;
    }
    if (index < -1) {
      index = max;
    }
    if (index > max) {
      index = -1;
    }
    this.activeIndex = index;
    this.clearActive();

    if (index < 0) {
      this.input.removeAttribute('aria-activedescendant');
      return;
    }

    if (index < nodes.length) {
      nodes[index].classList.add('is-active');
      nodes[index].scrollIntoView({ block: 'nearest' });
      this.input.setAttribute('aria-activedescendant', 'shaarco-ls-opt-' + index);
      return;
    }

    this.footerBtn.classList.add('is-active');
    this.footerBtn.scrollIntoView({ block: 'nearest' });
    this.input.setAttribute('aria-activedescendant', '');
  };

  LiveSearch.prototype.onKeydown = function (e) {
    var key = e.key;

    if (key === 'Escape') {
      if (this.open) {
        e.preventDefault();
        e.stopPropagation();
        this.hide();
      }
      return;
    }

    if (key === 'ArrowDown') {
      if (!this.open && normalizeQuery(this.input.value).length >= 2) {
        this.show();
      }
      if (this.open) {
        e.preventDefault();
        e.stopPropagation();
        this.setActive(this.activeIndex + 1);
      }
      return;
    }

    if (key === 'ArrowUp') {
      if (this.open) {
        e.preventDefault();
        e.stopPropagation();
        this.setActive(this.activeIndex - 1);
      }
      return;
    }

    if (key === 'Enter') {
      if (this.open && this.activeIndex >= 0) {
        var nodes = this.optionNodes();
        if (this.activeIndex < nodes.length) {
          e.preventDefault();
          e.stopPropagation();
          e.stopImmediatePropagation();
          window.location.href = nodes[this.activeIndex].href;
          return;
        }
        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();
        submitFullSearch(this.input.value);
        return;
      }
      // No dropdown row selected: do NOT steal Enter — existing search submit stays intact.
      // Still close the panel so it does not linger over the next page paint.
      this.hide();
    }
  };

  function closeAllOutside(event) {
    for (var i = 0; i < LiveSearch.instances.length; i++) {
      var inst = LiveSearch.instances[i];
      if (!inst.open) {
        continue;
      }
      if (inst.root.contains(event.target) || inst.input === event.target) {
        continue;
      }
      inst.hide();
    }
  }

  function init() {
    for (var s = 0; s < SELECTORS.length; s++) {
      var nodes = document.querySelectorAll(SELECTORS[s]);
      for (var i = 0; i < nodes.length; i++) {
        var input = nodes[i];
        if (input.dataset.liveSearchBound === '1') {
          continue;
        }
        input.dataset.liveSearchBound = '1';
        LiveSearch.instances.push(new LiveSearch(input));
      }
    }
  }

  document.addEventListener('click', closeAllOutside);
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      for (var i = 0; i < LiveSearch.instances.length; i++) {
        LiveSearch.instances[i].hide();
      }
    }
  });

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }

  window.ShaarcoLiveSearchInit = init;
})();
