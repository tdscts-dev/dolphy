(function () {
  function init() {
    var btn = document.getElementById('dolphy-theme-toggle');
    if (!btn) return;

    var cfg = window.Dolphy.config('themeSwitcher');
    var modes = ['darkest', 'dark', 'light', 'lightest'];
    var defaultTheme = modes.indexOf(cfg.defaultTheme) !== -1 ? cfg.defaultTheme : 'dark';
    var labels = cfg.labels || {
      darkest: 'not everything is dark',
      dark: 'could be brighter',
      light: 'hit the lights',
      lightest: 'do you have a light'
    };

    function getMode() {
      var cur = document.documentElement.getAttribute('data-theme');
      return modes.indexOf(cur) !== -1 ? cur : defaultTheme;
    }

    function syncState() {
      var cur = getMode();
      btn.setAttribute('data-mode', cur);
      btn.setAttribute('title', labels[cur] || cur);
      btn.setAttribute('aria-label', labels[cur] || cur);
    }

    syncState();

    btn.addEventListener('click', function () {
      var cur = getMode();
      var next = modes[(modes.indexOf(cur) + 1) % modes.length];
      var isDusk = modes.indexOf(next) < modes.indexOf(cur);
      var isCrossing = (cur === 'dark' && next === 'light') || (cur === 'lightest' && next === 'darkest');

      var anchorEl = null;
      var anchorTop = 0;
      if (isCrossing) {
        window.Dolphy.suppressScroll(900);
        var blocks = document.querySelectorAll('.wp-block-post-title, .wp-block-post-content > p, .wp-block-post-content > h2, .wp-block-post-content > h3, .wp-block-post-content > ul, .wp-block-post-content > ol, .wp-block-post-content > blockquote');
        for (var b = 0; b < blocks.length; b++) {
          var br = blocks[b].getBoundingClientRect();
          if (br.bottom > 80 && br.top < window.innerHeight) {
            anchorEl = blocks[b];
            anchorTop = br.top;
            break;
          }
        }
      }

      window.Dolphy.emit('theme:before-change', {
        from: cur,
        to: next,
        isDusk: isDusk,
        isCrossing: isCrossing
      });

      document.documentElement.setAttribute('data-theme', next);

      if (anchorEl) {
        var delta = anchorEl.getBoundingClientRect().top - anchorTop;
        if (Math.abs(delta) >= 1) {
          window.scrollBy(0, delta);
        }
      }

      /* Control preview: do not persist the preview's theme into the public visitor's storage. */
      if (!cfg.controlPreview) {
        try {
          localStorage.setItem('dolphy-theme', next);
        } catch (e) {}
      }

      syncState();

      window.Dolphy.emit('theme:change', {
        from: cur,
        to: next,
        isDusk: isDusk,
        isCrossing: isCrossing
      });
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
