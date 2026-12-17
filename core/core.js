(function () {
  var listeners = {};
  var suppressUntil = 0;

  window.Dolphy = {
    config: function (section) {
      var cfg = window.DOLPHY_CONFIG || {};
      return section ? (cfg[section] || {}) : cfg;
    },
    on: function (event, fn) {
      if (!listeners[event]) {
        listeners[event] = [];
      }
      listeners[event].push(fn);
    },
    emit: function (event, detail) {
      var list = listeners[event];
      if (!list) return;
      for (var i = 0; i < list.length; i++) {
        try {
          list[i](detail);
        } catch (err) {
          if (window.console && console.error) {
            console.error('[Dolphy]', event, err);
          }
        }
      }
    },
    suppressScroll: function (ms) {
      var target = performance.now() + (ms || 900);
      if (target > suppressUntil) {
        suppressUntil = target;
      }
    },
    isScrollSuppressed: function () {
      return performance.now() < suppressUntil;
    },
    prefersReducedMotion: function () {
      return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    }
  };
})();
