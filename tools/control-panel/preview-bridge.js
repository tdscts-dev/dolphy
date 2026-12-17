(function () {
  function paletteVarsBlock(p) {
    if (!p) return '';
    var bg = p.bg || '#121417';
    var text = p.text || '#c8cbd2';
    var heading = p.heading || '#e8eaee';
    var title = p.title || '#f5f2d0';
    var link = p.link || '#ffffe0';
    var muted = p.muted || '#969ba3';
    return [
      '  --dolphy-bg-color: ' + bg + ';',
      '  --dolphy-text: ' + text + ';',
      '  --dolphy-heading: ' + heading + ';',
      '  --dolphy-title: ' + title + ';',
      '  --dolphy-muted: ' + muted + ';',
      '  --dolphy-link: ' + link + ';',
      '  --dolphy-link-underline: color-mix(in srgb, ' + link + ' 38%, transparent);',
      '  --dolphy-quote-border: color-mix(in srgb, ' + link + ' 40%, transparent);',
      '  --dolphy-border: color-mix(in srgb, ' + heading + ' 14%, transparent);',
      '  --dolphy-panel-bg: color-mix(in srgb, ' + bg + ' var(--dolphy-panel-opacity, 0%), transparent);',
      '  --dolphy-code-bg: color-mix(in srgb, ' + heading + ' 6%, ' + bg + ');'
    ].join('\n');
  }

  function applyPalettesStyle(palettes, switcherEnabled) {
    if (!palettes) return;
    var styleEl = document.getElementById('dolphy-preview-colors');
    if (!styleEl) {
      styleEl = document.createElement('style');
      styleEl.id = 'dolphy-preview-colors';
      document.head.appendChild(styleEl);
    }
    var css = ':root {\n' + paletteVarsBlock(palettes.dark || {}) + '\n}\n';
    if (switcherEnabled !== false) {
      ['darkest', 'dark', 'light', 'lightest'].forEach(function (m) {
        if (palettes[m]) {
          css += 'html[data-theme="' + m + '"] {\n' + paletteVarsBlock(palettes[m]) + '\n}\n';
        }
      });
    }
    styleEl.textContent = css;
  }

  if (window.Dolphy && window.Dolphy.on) {
    window.Dolphy.on('theme:change', function (detail) {
      if (detail && detail.to && window.parent && window.parent !== window) {
        window.parent.postMessage({ type: 'dolphy-iframe-theme', theme: detail.to }, window.location.origin);
      }
    });
  }

  window.addEventListener('message', function (e) {
    if (window.parent === window || e.source !== window.parent || e.origin !== window.location.origin) return;
    if (!e.data || !e.data.type) return;

    var rootStyle = document.documentElement.style;

    if (e.data.type === 'dolphy-preview-vars' && e.data.vars) {
      var vars = e.data.vars;
      Object.keys(vars).forEach(function (prop) {
        if (prop.indexOf('--dolphy-') === 0) {
          rootStyle.setProperty(prop, String(vars[prop]));
        }
      });
    } else if (e.data.type === 'dolphy-preview-theme' && e.data.theme) {
      // Preview-only: never persist the mode to visitor localStorage.
      document.documentElement.setAttribute('data-theme', String(e.data.theme));
    } else if (e.data.type === 'dolphy-preview-palettes' && e.data.palettes) {
      applyPalettesStyle(e.data.palettes, e.data.switcherEnabled);
    } else if (e.data.type === 'dolphy-preview-link-underline') {
      var mode = e.data.mode || 'always';
      rootStyle.setProperty('--dolphy-t-link-decoration', mode === 'always' ? 'underline' : 'none');
      rootStyle.setProperty('--dolphy-t-link-hover-decoration', mode === 'none' ? 'none' : 'underline');
    } else if (e.data.type === 'dolphy-preview-bg') {
      if (e.data.darkUrl !== undefined) {
        rootStyle.setProperty('--dolphy-bg-dark-image', e.data.darkUrl ? 'url("' + e.data.darkUrl + '")' : 'none');
      }
      if (e.data.lightUrl !== undefined) {
        rootStyle.setProperty('--dolphy-bg-light-image', e.data.lightUrl ? 'url("' + e.data.lightUrl + '")' : 'none');
      }
      if (e.data.corridorEnabled !== undefined) {
        var corr = document.querySelector('.dolphy-bg-corridor');
        if (corr) {
          corr.style.display = e.data.corridorEnabled ? '' : 'none';
        }
      }
    }
  });
})();
