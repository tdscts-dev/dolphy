(function () {
  var data = window.DOLPHY_CONTROL || {};
  var schema = data.schema || {};
  var typoSchema = data.typographySchema || {};
  var colorsSchema = data.colorsSchema || {};
  var defaults = data.defaults || {};
  var MAX_IMPORT_BYTES = 256 * 1024;

  function isPlainObject(v) {
    return v !== null && typeof v === 'object' && !Array.isArray(v);
  }

  function clone(v) {
    return v === undefined ? undefined : JSON.parse(JSON.stringify(v));
  }

  // Stable (key-sorted) serialisation used for dirty detection and draft diffing.
  function canon(v) {
    if (v === undefined) return 'undefined';
    if (Array.isArray(v)) return '[' + v.map(canon).join(',') + ']';
    if (isPlainObject(v)) {
      return '{' + Object.keys(v).sort().map(function (k) {
        return JSON.stringify(k) + ':' + canon(v[k]);
      }).join(',') + '}';
    }
    return JSON.stringify(v);
  }

  function getPath(obj, path) {
    var cur = obj;
    for (var i = 0; i < path.length; i++) {
      if (cur === null || typeof cur !== 'object') return undefined;
      cur = cur[path[i]];
    }
    return cur;
  }

  function setPath(obj, path, value) {
    var cur = obj;
    for (var i = 0; i < path.length - 1; i++) {
      if (!isPlainObject(cur[path[i]])) cur[path[i]] = {};
      cur = cur[path[i]];
    }
    cur[path[path.length - 1]] = clone(value);
  }

  // Returns obj[key], creating an empty object first when missing.
  function sub(obj, key) {
    if (!isPlainObject(obj[key])) obj[key] = {};
    return obj[key];
  }

  // Copies every leaf of `draft` that differs from `base` onto `target`.
  // Used to keep unsaved edits alive when a server response is adopted.
  function overlayDrafts(target, draft, base) {
    Object.keys(draft).forEach(function (k) {
      var d = draft[k];
      var b = isPlainObject(base) ? base[k] : undefined;
      if (canon(d) === canon(b)) return;
      if (isPlainObject(d) && isPlainObject(b)) {
        if (!isPlainObject(target[k])) target[k] = {};
        overlayDrafts(target[k], d, b);
      } else {
        target[k] = clone(d);
      }
    });
  }

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text !== undefined) n.textContent = text;
    return n;
  }

  var uidCounter = 0;
  function nextId(prefix) {
    uidCounter += 1;
    return prefix + '-' + uidCounter;
  }

  var state = clone(data.config || {});
  var saved = clone(data.config || {});
  var mediaUrls = clone(data.mediaUrls || {});

  var rootEl = document.getElementById('dc-controls-root');
  var frame = document.getElementById('dc-preview-frame');
  var badge = document.getElementById('dc-status-badge');
  var saveBtn = document.getElementById('dc-save-btn');
  var resetBtn = document.getElementById('dc-reset-btn');
  var exportBtn = document.getElementById('dc-export-btn');
  var importBtn = document.getElementById('dc-import-btn');
  var importFileInput = document.getElementById('dc-import-file');
  var reloadBtn = document.getElementById('dc-reload-btn');

  var currentPageUrl = data.homeUrl;
  var expandedCards = {};

  // Request queue: every save/reset/import runs strictly in order.
  var queue = Promise.resolve();
  var busyCount = 0;
  var exclusiveCount = 0;

  var FONT_STACK_CSS = {
    'system-sans': '"Trebuchet MS", "Tahoma", system-ui, -apple-system, sans-serif',
    'geometric': '"Inter", "Segoe UI", system-ui, -apple-system, sans-serif',
    'google-sans': '"Google Sans", system-ui, -apple-system, sans-serif',
    'alegreya-sans': '"Alegreya Sans", system-ui, -apple-system, sans-serif'
  };

  function defaultThemeMode() {
    var ts = defaults.settings && defaults.settings['theme-switcher'];
    return (ts && ts.default_theme) || 'dark';
  }

  function startingMode() {
    var ts = state.settings && state.settings['theme-switcher'];
    return (ts && ts.default_theme) || defaultThemeMode();
  }

  var activeColorMode = startingMode();

  function setStatus(text, ok) {
    badge.textContent = text;
    badge.className = 'dc-badge ' + (ok ? 'is-ok' : 'is-warn');
  }

  function errorText(res, fallback) {
    var msg = res && res.data && typeof res.data.message === 'string' ? res.data.message : '';
    msg = msg.replace(/\s+/g, ' ').trim().slice(0, 160);
    return msg ? fallback + ': ' + msg : fallback;
  }

  function isDirty() {
    return canon(state) !== canon(saved);
  }

  function refreshStatus() {
    if (busyCount > 0) return;
    var dirty = isDirty();
    setStatus(dirty ? 'Unsaved changes' : 'Saved to WP DB', !dirty);
  }

  function syncBusy() {
    var busy = busyCount > 0;
    saveBtn.disabled = busy;
    resetBtn.disabled = busy;
    exportBtn.disabled = busy;
    if (importBtn) importBtn.disabled = busy;
    rootEl.inert = exclusiveCount > 0;
    rootEl.setAttribute('aria-busy', busy ? 'true' : 'false');
  }

  function enqueue(task, exclusive) {
    busyCount += 1;
    if (exclusive) exclusiveCount += 1;
    syncBusy();
    var run = queue.then(task);
    queue = run.then(function () {}, function () {}).then(function () {
      busyCount -= 1;
      if (exclusive) exclusiveCount -= 1;
      syncBusy();
    });
    return run;
  }

  function postToPreview(msg) {
    if (!frame || !frame.contentWindow) return;
    frame.contentWindow.postMessage(msg, window.location.origin);
  }

  function collectLiveCssVars() {
    var vars = {};
    if (schema.core && schema.core.settings) {
      Object.keys(schema.core.settings).forEach(function (k) {
        var meta = schema.core.settings[k];
        if (meta.css_var) {
          vars[meta.css_var] = String(state.settings.core[k]) + (meta.unit || '');
        }
      });
    }
    ['components', 'effects'].forEach(function (group) {
      var mods = schema[group] || {};
      Object.keys(mods).forEach(function (mod) {
        var settings = mods[mod].settings || {};
        Object.keys(settings).forEach(function (k) {
          var meta = settings[k];
          if (meta.css_var) {
            var v = (state.settings[mod] && state.settings[mod][k] !== undefined)
              ? state.settings[mod][k]
              : meta.default;
            vars[meta.css_var] = String(v) + (meta.unit || '');
          }
        });
      });
    });

    var veilSet = state.settings['dawn-dusk-veil'] || {};
    vars['--dolphy-mode-switch-bg-scale'] = String((veilSet.bg_pct !== undefined ? Number(veilSet.bg_pct) : 60) / 100);
    vars['--dolphy-mode-switch-font-scale'] = String((veilSet.font_pct !== undefined ? Number(veilSet.font_pct) : 40) / 100);

    // Typography CSS variables
    var typo = state.settings.typography || {};
    if (typo.font_stack && FONT_STACK_CSS[typo.font_stack]) {
      vars['--dolphy-font'] = FONT_STACK_CSS[typo.font_stack];
    }
    if (typo.light_size_offset !== undefined) {
      vars['--dolphy-light-size-offset'] = String(typo.light_size_offset) + 'px';
    }
    var els = typo.elements || {};
    var elSchema = typoSchema.elements || {};
    Object.keys(elSchema).forEach(function (elKey) {
      var fields = elSchema[elKey].fields || {};
      Object.keys(fields).forEach(function (fk) {
        var fmeta = fields[fk];
        if (fmeta.css_var) {
          var fv = (els[elKey] && els[elKey][fk] !== undefined) ? els[elKey][fk] : fmeta.default;
          vars[fmeta.css_var] = String(fv) + (fmeta.unit || '');
        }
      });
    });

    return vars;
  }

  function pushVarsToPreview() {
    postToPreview({ type: 'dolphy-preview-vars', vars: collectLiveCssVars() });
  }

  function pushPaletteToPreview() {
    var palettes = (state.settings.colors && state.settings.colors.palettes) || {};
    var switcherEnabled = !!(state.components && state.components['theme-switcher']);
    postToPreview({
      type: 'dolphy-preview-palettes',
      palettes: palettes,
      switcherEnabled: switcherEnabled
    });
  }

  function pushBackgroundToPreview() {
    var bg = state.settings.background || {};
    var darkMeta = mediaUrls.dark_image_id || {};
    var lightMeta = mediaUrls.light_image_id || {};
    postToPreview({
      type: 'dolphy-preview-bg',
      darkUrl: bg.dark_image_id ? (darkMeta.full || '') : '',
      lightUrl: bg.light_image_id ? (lightMeta.full || '') : '',
      corridorEnabled: bg.corridor_enabled !== false
    });
  }

  function openMediaModal(onSelect, opener) {
    var uid = nextId('dc-media');
    var closed = false;
    var page = 0;
    var query = '';
    var seq = 0;
    var searchTimer = null;

    var backdrop = el('div', 'dc-modal-backdrop');
    var modal = el('div', 'dc-modal');
    modal.setAttribute('role', 'dialog');
    modal.setAttribute('aria-modal', 'true');
    modal.setAttribute('aria-labelledby', uid + '-title');

    var head = el('div', 'dc-modal-head');
    var title = el('span', 'dc-modal-title', 'Select Image from WordPress Media Library');
    title.id = uid + '-title';
    var actions = el('div', 'dc-toolbar-group');
    if (data.mediaLibraryUrl) {
      var uploadLink = el('a', 'dc-btn dc-btn-sm', 'Open WP Media');
      uploadLink.href = data.mediaLibraryUrl;
      uploadLink.target = '_blank';
      uploadLink.rel = 'noopener';
      actions.appendChild(uploadLink);
    }
    var closeBtn = el('button', 'dc-btn dc-btn-sm', 'Close');
    closeBtn.type = 'button';
    actions.appendChild(closeBtn);
    head.appendChild(title);
    head.appendChild(actions);

    var tools = el('div', 'dc-modal-tools');
    var searchInput = el('input', 'dc-text');
    searchInput.type = 'search';
    searchInput.placeholder = 'Search images';
    searchInput.setAttribute('aria-label', 'Search images');
    tools.appendChild(searchInput);

    var body = el('div', 'dc-modal-body');
    var statusLine = el('div', 'dc-media-status');
    statusLine.setAttribute('role', 'status');
    statusLine.setAttribute('aria-live', 'polite');
    var grid = el('div', 'dc-media-grid');
    var moreWrap = el('div', 'dc-media-more');
    var moreBtn = el('button', 'dc-btn dc-btn-sm', 'Load more');
    moreBtn.type = 'button';
    moreBtn.hidden = true;
    moreWrap.appendChild(moreBtn);
    body.appendChild(statusLine);
    body.appendChild(grid);
    body.appendChild(moreWrap);

    modal.appendChild(head);
    modal.appendChild(tools);
    modal.appendChild(body);
    backdrop.appendChild(modal);

    function close() {
      if (closed) return;
      closed = true;
      clearTimeout(searchTimer);
      if (backdrop.parentNode) backdrop.parentNode.removeChild(backdrop);
      if (opener && typeof opener.focus === 'function') opener.focus();
    }

    function buildItem(item) {
      var label = item.title || ('#' + item.id);
      var btn = el('button', 'dc-media-item');
      btn.type = 'button';
      btn.setAttribute('aria-label', label);
      var img = el('img');
      img.src = item.thumb || item.full || '';
      img.alt = '';
      img.loading = 'lazy';
      var lbl = el('div', 'dc-media-item-title', label);
      btn.appendChild(img);
      btn.appendChild(lbl);
      btn.addEventListener('click', function () {
        close();
        onSelect(item);
      });
      return btn;
    }

    function load(append) {
      var mySeq = ++seq;
      var nextPage = append ? page + 1 : 1;
      moreBtn.disabled = true;
      statusLine.textContent = 'Loading…';
      postAjax('dolphy_control_media', { page: String(nextPage), search: query }).then(function (res) {
        if (closed || mySeq !== seq) return;
        moreBtn.disabled = false;
        if (!res || !res.success || !res.data) {
          statusLine.textContent = errorText(res, 'Failed to load Media Library');
          return;
        }
        var items = Array.isArray(res.data.items) ? res.data.items : [];
        var hadMoreFocus = document.activeElement === moreBtn;
        if (!append) grid.innerHTML = '';
        var firstNew = null;
        items.forEach(function (item) {
          var node = buildItem(item);
          if (!firstNew) firstNew = node;
          grid.appendChild(node);
        });
        page = nextPage;
        moreBtn.hidden = !res.data.hasMore;
        if (hadMoreFocus && moreBtn.hidden && firstNew) firstNew.focus();
        if (!grid.children.length) {
          statusLine.textContent = query
            ? 'No images match "' + query + '".'
            : 'No images found in WordPress Media Library yet.';
        } else {
          statusLine.textContent = '';
        }
      }).catch(function () {
        if (closed || mySeq !== seq) return;
        moreBtn.disabled = false;
        statusLine.textContent = 'Network error loading Media Library.';
      });
    }

    closeBtn.addEventListener('click', close);
    moreBtn.addEventListener('click', function () { load(true); });
    searchInput.addEventListener('input', function () {
      clearTimeout(searchTimer);
      searchTimer = setTimeout(function () {
        var q = searchInput.value.trim();
        if (q === query) return;
        query = q;
        page = 0;
        load(false);
      }, 300);
    });

    backdrop.addEventListener('click', function (e) {
      if (e.target === backdrop) close();
    });
    backdrop.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        e.preventDefault();
        close();
        return;
      }
      if (e.key !== 'Tab') return;
      var focusables = Array.prototype.filter.call(
        modal.querySelectorAll('button, a[href], input'),
        function (n) { return !n.disabled && n.offsetParent !== null; }
      );
      if (!focusables.length) return;
      var first = focusables[0];
      var last = focusables[focusables.length - 1];
      var inside = modal.contains(document.activeElement);
      if (e.shiftKey && (!inside || document.activeElement === first)) {
        e.preventDefault();
        last.focus();
      } else if (!e.shiftKey && (!inside || document.activeElement === last)) {
        e.preventDefault();
        first.focus();
      }
    });

    document.body.appendChild(backdrop);
    searchInput.focus();
    load(false);
  }

  function reloadPreview() {
    if (!frame) return;
    var sep = currentPageUrl.indexOf('?') !== -1 ? '&' : '?';
    frame.src = currentPageUrl + sep + '_cb=' + Date.now();
  }

  function postAjax(action, extra) {
    var body = new URLSearchParams();
    body.set('action', action);
    body.set('nonce', data.nonce);
    if (extra) {
      Object.keys(extra).forEach(function (k) {
        body.set(k, extra[k]);
      });
    }
    return fetch(data.ajaxUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body: body.toString()
    }).then(function (r) {
      return r.json();
    });
  }

  var BG_MEDIA_KEYS = ['dark_image_id', 'light_image_id'];

  // Adopts a server config. Unsaved edits (state vs. the payload that was sent)
  // are overlaid on the server config when keepDrafts is true.
  // mediaUrls is replaced by the server map; a local pick is kept only when it
  // still matches the adopted id, so the thumbnail never lags the stored value.
  function adoptServer(resData, sent, keepDrafts) {
    var localMedia = mediaUrls;
    var merged = clone(resData.config);
    if (keepDrafts && sent) overlayDrafts(merged, state, sent);
    state = merged;
    saved = clone(resData.config);

    var serverMedia = isPlainObject(resData.mediaUrls) ? resData.mediaUrls : {};
    var next = {};
    BG_MEDIA_KEYS.forEach(function (key) {
      var want = Number((state.settings && state.settings.background && state.settings.background[key]) || 0);
      var local = localMedia[key];
      var srv = serverMedia[key];
      if (local && Number(local.id) === want) {
        next[key] = clone(local);
      } else if (srv) {
        next[key] = clone(srv);
      } else if (!want) {
        next[key] = { id: 0, title: '', thumb: '', full: '' };
      }
    });
    mediaUrls = next;
  }

  // Explicit save (full=true) or structural autosave (full=false, only `paths`
  // are taken from the draft; every other unsaved edit stays a draft).
  function persist(paths, full) {
    return enqueue(function () {
      var sent = full ? clone(state) : clone(saved);
      if (!full) {
        (paths || []).forEach(function (p) {
          setPath(sent, p, getPath(state, p));
        });
      }
      setStatus('Saving...', true);
      return postAjax('dolphy_control_save', { config: JSON.stringify(sent) }).then(function (res) {
        if (!res || !res.success || !res.data || !isPlainObject(res.data.config)) {
          setStatus(errorText(res, 'Save failed'), false);
          return;
        }
        adoptServer(res.data, sent, true);
        reloadPreview();
        var dirty = isDirty();
        setStatus(dirty ? 'Unsaved changes' : 'Saved to WP DB', !dirty);
      }).catch(function () {
        setStatus('Network error', false);
      });
    }, false);
  }

  function commit(paths) {
    return persist(paths, false);
  }

  function saveAll() {
    return persist([], true);
  }

  function buildControlInput(meta, val, onChange, fieldKey) {
    var wrap = el('div', 'dc-field');

    if (meta.type === 'media') {
      wrap.appendChild(el('div', 'dc-field-label', meta.label));

      var mInfo = mediaUrls[fieldKey] || { id: 0, title: '', thumb: '', full: '' };
      var mRow = el('div', 'dc-media-row');

      var thumb = el('div', 'dc-media-thumb');
      if (val && mInfo.thumb) {
        thumb.style.backgroundImage = 'url("' + mInfo.thumb + '")';
      } else {
        thumb.textContent = 'None';
      }

      var mText = el('div', 'dc-media-meta', val ? (mInfo.title || ('Media #' + val)) : 'Solid color (none)');

      var chooseBtn = el('button', 'dc-btn dc-btn-sm', 'Choose');
      chooseBtn.type = 'button';
      chooseBtn.setAttribute('aria-label', 'Choose image for ' + meta.label);
      chooseBtn.addEventListener('click', function () {
        openMediaModal(function (item) {
          mediaUrls[fieldKey] = clone(item);
          thumb.style.backgroundImage = 'url("' + (item.thumb || item.full) + '")';
          thumb.textContent = '';
          mText.textContent = item.title || ('Media #' + item.id);
          onChange(item.id);
        }, chooseBtn);
      });

      var clearBtn = el('button', 'dc-btn dc-btn-sm', 'Clear');
      clearBtn.type = 'button';
      clearBtn.setAttribute('aria-label', 'Clear image for ' + meta.label);
      clearBtn.addEventListener('click', function () {
        mediaUrls[fieldKey] = { id: 0, title: '', thumb: '', full: '' };
        thumb.style.backgroundImage = '';
        thumb.textContent = 'None';
        mText.textContent = 'Solid color (none)';
        onChange(0);
      });

      mRow.appendChild(thumb);
      mRow.appendChild(mText);
      mRow.appendChild(chooseBtn);
      mRow.appendChild(clearBtn);
      wrap.appendChild(mRow);
      return wrap;
    }

    if (meta.type === 'toggle') {
      var toggleRow = el('div', 'dc-field-toggle');
      var tLabel = el('span', 'dc-field-toggle-label', meta.label);

      var sw = el('label', 'dc-switch');
      var chk = el('input');
      chk.type = 'checkbox';
      chk.checked = !!val;
      chk.setAttribute('aria-label', meta.label);
      chk.addEventListener('change', function () {
        onChange(chk.checked);
      });
      var pill = el('span', 'dc-slider-pill');
      sw.appendChild(chk);
      sw.appendChild(pill);

      toggleRow.appendChild(tLabel);
      toggleRow.appendChild(sw);
      wrap.appendChild(toggleRow);
      return wrap;
    }

    var labelRow = el('div', 'dc-field-label');
    var nameSpan = el('span', null, meta.label);
    var valSpan = el('span', 'dc-field-val', meta.type === 'range' ? (String(val) + (meta.unit || '')) : '');
    labelRow.appendChild(nameSpan);
    labelRow.appendChild(valSpan);
    wrap.appendChild(labelRow);

    if (meta.type === 'range') {
      var input = el('input');
      input.type = 'range';
      input.className = 'dc-range';
      input.min = meta.min;
      input.max = meta.max;
      input.step = meta.step;
      input.value = val;
      input.setAttribute('aria-label', meta.label);
      input.addEventListener('input', function () {
        var num = Number(input.value);
        valSpan.textContent = String(num) + (meta.unit || '');
        onChange(num);
      });
      wrap.appendChild(input);
    } else if (meta.type === 'select') {
      var sel = el('select', 'dc-select');
      sel.setAttribute('aria-label', meta.label);
      Object.keys(meta.options || {}).forEach(function (optVal) {
        var opt = el('option', null, meta.options[optVal]);
        opt.value = optVal;
        if (String(val) === optVal) opt.selected = true;
        sel.appendChild(opt);
      });
      sel.addEventListener('change', function () {
        onChange(sel.value);
      });
      wrap.appendChild(sel);
    } else {
      var txt = el('input', 'dc-text');
      txt.type = 'text';
      txt.value = String(val);
      txt.setAttribute('aria-label', meta.label);
      txt.addEventListener('input', function () {
        onChange(txt.value);
      });
      wrap.appendChild(txt);
    }

    return wrap;
  }

  // Card title: static heading, or heading wrapping a real button when expandable.
  function buildHeading(label, expandable, expandKey, bodyId) {
    var heading = el('h3', 'dc-card-title');
    if (!expandable) {
      heading.textContent = label;
      return { heading: heading, button: null };
    }
    var btn = el('button', 'dc-card-title-btn');
    btn.type = 'button';
    btn.setAttribute('aria-controls', bodyId);
    btn.setAttribute('aria-expanded', expandedCards[expandKey] ? 'true' : 'false');
    var chev = el('span', 'dc-chevron', '▸');
    chev.setAttribute('aria-hidden', 'true');
    btn.appendChild(chev);
    btn.appendChild(document.createTextNode(' ' + label));
    heading.appendChild(btn);
    return { heading: heading, button: btn };
  }

  function renderCard(group, id, meta, extraChildren, opts) {
    opts = opts || {};
    var expandKey = opts.expandKey || id;
    var settingToggleKey = opts.settingToggleKey || '';
    var hasToggle = opts.noToggle ? false : (settingToggleKey ? true : (group !== 'core' && group !== 'group'));
    var enabled = settingToggleKey
      ? !!((state.settings[id] && state.settings[id][settingToggleKey] !== undefined) ? state.settings[id][settingToggleKey] : (meta.settings && meta.settings[settingToggleKey] && meta.settings[settingToggleKey].default))
      : (hasToggle ? !!state[group][id] : true);
    var settings = opts.hideOwnSettings ? {} : (opts.settings || meta.settings || {});
    var settingKeys = Object.keys(settings);
    var hasChildren = Array.isArray(extraChildren) && extraChildren.length > 0;
    var isExpandable = settingKeys.length > 0 || hasChildren;
    var displayLabel = opts.label || meta.label;
    var bodyId = nextId('dc-body');

    var card = el('div', 'dc-card' + (enabled ? '' : ' is-disabled') + (expandedCards[expandKey] ? ' is-expanded' : ''));

    var head = el('div', 'dc-card-head');
    var info = el('div', 'dc-card-meta');
    var parts = buildHeading(displayLabel, isExpandable, expandKey, bodyId);
    info.appendChild(parts.heading);
    var descText = opts.description !== undefined ? opts.description : (isExpandable ? '' : (meta.description || ''));
    if (descText) {
      info.appendChild(el('div', 'dc-card-desc', descText));
    }
    head.appendChild(info);

    function setExpanded(open) {
      expandedCards[expandKey] = open;
      card.classList.toggle('is-expanded', open);
      if (parts.button) parts.button.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    if (hasToggle) {
      var sw = el('label', 'dc-switch');
      sw.addEventListener('click', function (e) { e.stopPropagation(); });
      var chk = el('input');
      chk.type = 'checkbox';
      chk.checked = enabled;
      chk.setAttribute('aria-label', displayLabel + ' enabled');
      chk.setAttribute('data-fk', 'toggle:' + expandKey + ':' + group);
      chk.addEventListener('change', function () {
        var val = chk.checked;
        var path;
        if (settingToggleKey) {
          if (!state.settings[id]) state.settings[id] = {};
          state.settings[id][settingToggleKey] = val;
          if (id === 'background') pushBackgroundToPreview();
          path = ['settings', id, settingToggleKey];
        } else {
          state[group][id] = val;
          path = [group, id];
        }
        card.classList.toggle('is-disabled', !val);
        commit([path]);
        if (typeof opts.onToggle === 'function') opts.onToggle(val);
      });
      var pill = el('span', 'dc-slider-pill');
      sw.appendChild(chk);
      sw.appendChild(pill);
      head.appendChild(sw);
    }

    if (isExpandable) {
      head.addEventListener('click', function () {
        setExpanded(!expandedCards[expandKey]);
      });
    }

    card.appendChild(head);

    if (isExpandable) {
      var body = el('div', 'dc-card-body');
      body.id = bodyId;

      var tree = el('div', 'dc-tree');

      if (settingKeys.length) {
        var settingsItem = el('div', 'dc-tree-item');
        var settingsBox = el('div', 'dc-settings-leaf');

        settingKeys.forEach(function (k) {
          var fmeta = settings[k];
          var val = (state.settings[id] && state.settings[id][k] !== undefined) ? state.settings[id][k] : fmeta.default;
          settingsBox.appendChild(buildControlInput(fmeta, val, function (newVal) {
            if (!state.settings[id]) state.settings[id] = {};
            state.settings[id][k] = newVal;
            var path = ['settings', id, k];
            if (fmeta.type === 'media') {
              pushBackgroundToPreview();
              commit([path]);
            } else if (fmeta.type === 'toggle') {
              if (id === 'background') pushBackgroundToPreview();
              commit([path]);
            } else {
              refreshStatus();
              if (fmeta.css_var || id === 'dawn-dusk-veil') pushVarsToPreview();
            }
          }, k));
        });

        var foot = el('div', 'dc-card-foot');
        var resetCardBtn = el('button', 'dc-btn dc-btn-sm', 'Reset Card');
        resetCardBtn.type = 'button';
        resetCardBtn.setAttribute('aria-label', 'Reset Card (' + displayLabel + ')');
        resetCardBtn.setAttribute('data-fk', 'reset:' + expandKey);
        resetCardBtn.addEventListener('click', function () {
          var defSettings = defaults.settings && defaults.settings[id];
          if (!defSettings) return;
          var paths = [];
          if (opts.settings || settingToggleKey) {
            if (!state.settings[id]) state.settings[id] = {};
            settingKeys.forEach(function (sk) {
              if (defSettings[sk] !== undefined) {
                state.settings[id][sk] = clone(defSettings[sk]);
                paths.push(['settings', id, sk]);
              }
            });
            if (settingToggleKey && defSettings[settingToggleKey] !== undefined) {
              state.settings[id][settingToggleKey] = clone(defSettings[settingToggleKey]);
              paths.push(['settings', id, settingToggleKey]);
            }
            if (id === 'background') pushBackgroundToPreview();
          } else {
            state.settings[id] = clone(defSettings);
            paths.push(['settings', id]);
          }
          pushVarsToPreview();
          commit(paths);
          renderTab();
        });
        foot.appendChild(resetCardBtn);
        settingsBox.appendChild(foot);
        settingsItem.appendChild(settingsBox);
        tree.appendChild(settingsItem);
      }

      if (hasChildren) {
        extraChildren.forEach(function (childEl) {
          var item = el('div', 'dc-tree-item');
          item.appendChild(childEl);
          tree.appendChild(item);
        });
      }

      body.appendChild(tree);
      card.appendChild(body);
    }

    return card;
  }

  function renderTreeNode(opts) {
    var expandKey = opts.expandKey;
    var extraChildren = opts.extraChildren || [];
    var bodyId = nextId('dc-body');
    var card = el('div', 'dc-card' + (expandedCards[expandKey] ? ' is-expanded' : ''));

    var head = el('div', 'dc-card-head');
    var info = el('div', 'dc-card-meta');
    var parts = buildHeading(opts.label, true, expandKey, bodyId);
    info.appendChild(parts.heading);
    head.appendChild(info);

    function setExpanded(open) {
      expandedCards[expandKey] = open;
      card.classList.toggle('is-expanded', open);
      if (parts.button) parts.button.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    head.addEventListener('click', function () {
      setExpanded(!expandedCards[expandKey]);
      if (expandedCards[expandKey] && typeof opts.onExpand === 'function') {
        opts.onExpand();
      }
    });
    card.appendChild(head);

    var body = el('div', 'dc-card-body');
    body.id = bodyId;
    var tree = el('div', 'dc-tree');

    if (typeof opts.buildBody === 'function') {
      var settingsItem = el('div', 'dc-tree-item');
      var settingsBox = el('div', 'dc-settings-leaf');
      opts.buildBody(settingsBox);
      settingsItem.appendChild(settingsBox);
      tree.appendChild(settingsItem);
    }

    extraChildren.forEach(function (childEl) {
      var item = el('div', 'dc-tree-item');
      item.appendChild(childEl);
      tree.appendChild(item);
    });

    body.appendChild(tree);
    card.appendChild(body);
    return card;
  }

  function buildTypoElementNode(elKey, elMeta, labelOverride, extraChildren) {
    var label = labelOverride || elMeta.label;
    return renderTreeNode({
      expandKey: 'typo-el-' + elKey,
      label: label,
      extraChildren: extraChildren || [],
      buildBody: function (box) {
        var elState = ((state.settings.typography || {}).elements || {})[elKey] || {};
        var fields = elMeta.fields || {};
        Object.keys(fields).forEach(function (fk) {
          var fmeta = fields[fk];
          var val = elState[fk] !== undefined ? elState[fk] : fmeta.default;
          box.appendChild(buildControlInput(fmeta, val, function (newVal) {
            var target = sub(sub(state.settings, 'typography'), 'elements');
            if (!target[elKey]) target[elKey] = {};
            target[elKey][fk] = newVal;
            if (elKey === 'link' && fk === 'underline') {
              postToPreview({ type: 'dolphy-preview-link-underline', mode: newVal });
            } else if (fmeta.css_var) {
              pushVarsToPreview();
            }
            refreshStatus();
          }));
        });

        var foot = el('div', 'dc-card-foot');
        var resetElBtn = el('button', 'dc-btn dc-btn-sm', 'Reset');
        resetElBtn.type = 'button';
        resetElBtn.setAttribute('aria-label', 'Reset ' + label);
        resetElBtn.setAttribute('data-fk', 'reset:typo-el-' + elKey);
        resetElBtn.addEventListener('click', function () {
          var defEl = defaults.settings && defaults.settings.typography && defaults.settings.typography.elements && defaults.settings.typography.elements[elKey];
          if (defEl) {
            sub(sub(state.settings, 'typography'), 'elements')[elKey] = clone(defEl);
            pushVarsToPreview();
            if (elKey === 'link') {
              postToPreview({ type: 'dolphy-preview-link-underline', mode: defEl.underline || 'always' });
            }
            commit([['settings', 'typography', 'elements', elKey]]);
            renderTab();
          }
        });
        foot.appendChild(resetElBtn);
        box.appendChild(foot);
      }
    });
  }

  function buildTypographyTree(effs) {
    var nodes = [];
    var typoState = state.settings.typography || {};
    var offsetMeta = typoSchema.light_size_offset || {};
    var offsetFieldMeta = {};
    Object.keys(offsetMeta).forEach(function (k) { offsetFieldMeta[k] = offsetMeta[k]; });
    offsetFieldMeta.label = 'Light Mode Offset';
    var widthMeta = (schema.core && schema.core.settings && schema.core.settings.reading_width) || null;

    nodes.push(renderTreeNode({
      expandKey: 'typo-font',
      label: 'Font',
      buildBody: function (box) {
        box.appendChild(buildControlInput({
          label: 'Select Font',
          type: 'select',
          options: typoSchema.font_stacks || {},
          default: 'system-sans'
        }, typoState.font_stack || 'system-sans', function (val) {
          state.settings.typography.font_stack = val;
          pushVarsToPreview();
          refreshStatus();
        }));

        box.appendChild(buildControlInput(offsetFieldMeta, typoState.light_size_offset !== undefined ? typoState.light_size_offset : 2, function (val) {
          state.settings.typography.light_size_offset = val;
          pushVarsToPreview();
          refreshStatus();
        }));

        if (widthMeta) {
          var coreState = state.settings.core || {};
          box.appendChild(buildControlInput(widthMeta, coreState.reading_width !== undefined ? coreState.reading_width : 670, function (val) {
            sub(state.settings, 'core').reading_width = val;
            pushVarsToPreview();
            refreshStatus();
          }));
        }

        var foot = el('div', 'dc-card-foot');
        var resetFontBtn = el('button', 'dc-btn dc-btn-sm', 'Reset');
        resetFontBtn.type = 'button';
        resetFontBtn.setAttribute('aria-label', 'Reset Font settings');
        resetFontBtn.setAttribute('data-fk', 'reset:typo-font');
        resetFontBtn.addEventListener('click', function () {
          var defTypo = (defaults.settings && defaults.settings.typography) || {};
          var defCore = (defaults.settings && defaults.settings.core) || {};
          sub(state.settings, 'typography').font_stack = defTypo.font_stack || 'system-sans';
          state.settings.typography.light_size_offset = defTypo.light_size_offset !== undefined ? defTypo.light_size_offset : 2;
          sub(state.settings, 'core').reading_width = defCore.reading_width !== undefined ? defCore.reading_width : 670;
          pushVarsToPreview();
          commit([
            ['settings', 'typography', 'font_stack'],
            ['settings', 'typography', 'light_size_offset'],
            ['settings', 'core', 'reading_width']
          ]);
          renderTab();
        });
        foot.appendChild(resetFontBtn);
        box.appendChild(foot);
      }
    }));

    var elements = typoSchema.elements || {};
    var ornaments = effs['prose-ornaments'];
    var ornamentSettings = (ornaments && ornaments.settings) || {};

    function makeOrnamentChild(settingKey, expandKey, label) {
      if (!ornaments || !ornamentSettings[settingKey]) return [];
      var sObj = {};
      sObj[settingKey] = ornamentSettings[settingKey];
      return [renderCard('effects', 'prose-ornaments', ornaments, null, {
        expandKey: expandKey,
        label: label,
        settings: sObj,
        onToggle: function () { renderTab(); }
      })];
    }

    function buildGroupNodes(items) {
      var list = [];
      items.forEach(function (spec) {
        var elMeta = elements[spec.key];
        if (!elMeta) return;
        var extra = spec.ornament
          ? makeOrnamentChild(spec.ornament.key, spec.ornament.expandKey, spec.ornament.label)
          : [];
        list.push(buildTypoElementNode(spec.key, elMeta, spec.label, extra));
      });
      return list;
    }

    var typesetGroups = [];
    var pNodes = buildGroupNodes([
      { key: 'p', label: 'Paragraphs (p)' },
      { key: 'list', ornament: { key: 'bullet_size_px', expandKey: 'prose-ornaments-bullet', label: 'Sphere Bullet' } },
      { key: 'quote', ornament: { key: 'quote_spindle_px', expandKey: 'prose-ornaments-spindle', label: 'Quote Spindle' } },
      { key: 'footnote' }
    ]);
    if (pNodes.length) {
      typesetGroups.push(renderCard('group', 'typo-group-p', { label: 'Text Block', description: '' }, pNodes));
    }

    var hNodes = buildGroupNodes([
      { key: 'h1' }, { key: 'h2' }, { key: 'h3' },
      { key: 'h4' }, { key: 'h5' }, { key: 'h6' }
    ]);
    if (hNodes.length) {
      typesetGroups.push(renderCard('group', 'typo-group-h', { label: 'Headings (h)', description: '' }, hNodes));
    }

    var supNodes = buildGroupNodes([
      { key: 'link' },
      { key: 'code' },
      { key: 'q' },
      { key: 'cite', label: 'Citation' },
      { key: 'caption' },
      { key: 'meta' }
    ]);
    if (supNodes.length) {
      typesetGroups.push(renderCard('group', 'typo-group-supporting', { label: 'Supporting', description: '' }, supNodes));
    }

    if (typesetGroups.length) {
      nodes.push(renderCard('group', 'typo-typesets', { label: 'Typesets', description: '' }, typesetGroups));
    }

    return nodes;
  }

  // Read-only view; writers must go through ensurePalettes() so rendering never dirties state.
  function currentPalettes() {
    return (state.settings.colors && state.settings.colors.palettes) || {};
  }

  function ensurePalettes() {
    return sub(sub(state.settings, 'colors'), 'palettes');
  }

  function buildColorsTree() {
    var nodes = [];
    var modes = colorsSchema.modes || {};
    var roles = colorsSchema.roles || {};
    var roleLabels = {
      text: 'Paragraph',
      title: 'Title',
      muted: 'Supporting'
    };

    nodes.push(renderTreeNode({
      expandKey: 'colors-props',
      label: 'Landing Mode',
      buildBody: function (box) {
        var tsState = state.settings['theme-switcher'] || {};
        box.appendChild(buildControlInput({
          label: 'Default Starting Mode',
          type: 'select',
          options: modes,
          default: 'dark'
        }, tsState.default_theme || 'dark', function (val) {
          sub(state.settings, 'theme-switcher').default_theme = val;
          activeColorMode = val;
          postToPreview({ type: 'dolphy-preview-theme', theme: val });
          pushPaletteToPreview();
          refreshStatus();
        }));

        var foot = el('div', 'dc-card-foot');
        var resetAllBtn = el('button', 'dc-btn dc-btn-sm', 'Reset All');
        resetAllBtn.type = 'button';
        resetAllBtn.setAttribute('data-fk', 'reset:colors-props');
        resetAllBtn.addEventListener('click', function () {
          if (!window.confirm('Reset all 4 color palettes and starting mode to defaults?')) return;
          var mode = defaultThemeMode();
          state.settings.colors = clone((defaults.settings && defaults.settings.colors) || {});
          sub(state.settings, 'theme-switcher').default_theme = mode;
          activeColorMode = mode;
          postToPreview({ type: 'dolphy-preview-theme', theme: mode });
          pushPaletteToPreview();
          commit([
            ['settings', 'colors'],
            ['settings', 'theme-switcher', 'default_theme']
          ]);
          renderTab();
        });
        foot.appendChild(resetAllBtn);
        box.appendChild(foot);
      }
    }));

    Object.keys(modes).forEach(function (modeKey) {
      nodes.push(renderTreeNode({
        expandKey: 'colors-mode-' + modeKey,
        label: modes[modeKey] || modeKey,
        onExpand: function () {
          activeColorMode = modeKey;
          postToPreview({ type: 'dolphy-preview-theme', theme: modeKey });
          pushPaletteToPreview();
        },
        buildBody: function (box) {
          var palette = currentPalettes()[modeKey] || {};

          Object.keys(roles).forEach(function (roleKey) {
            var row = el('div', 'dc-color-row');
            var lbl = el('span', 'dc-color-label', roleLabels[roleKey] || roles[roleKey].label);

            var ctrls = el('div', 'dc-color-controls');
            var curHex = palette[roleKey] || '#000000';

            var picker = el('input', 'dc-color-picker');
            picker.type = 'color';
            picker.value = curHex;
            picker.setAttribute('aria-label', (roleLabels[roleKey] || roles[roleKey].label) + ' color, ' + (modes[modeKey] || modeKey));

            var hexInput = el('input', 'dc-color-hex');
            hexInput.type = 'text';
            hexInput.value = curHex;
            hexInput.maxLength = 7;
            hexInput.setAttribute('aria-label', (roleLabels[roleKey] || roles[roleKey].label) + ' hex value, ' + (modes[modeKey] || modeKey));

            function updateColor(hex) {
              if (!/^#[0-9a-fA-F]{6}$/.test(hex)) return;
              var cleanHex = hex.toLowerCase();
              var pals = ensurePalettes();
              if (!pals[modeKey]) pals[modeKey] = {};
              pals[modeKey][roleKey] = cleanHex;
              picker.value = cleanHex;
              hexInput.value = cleanHex;
              activeColorMode = modeKey;
              postToPreview({ type: 'dolphy-preview-theme', theme: modeKey });
              pushPaletteToPreview();
              refreshStatus();
            }

            picker.addEventListener('input', function () { updateColor(picker.value); });
            hexInput.addEventListener('input', function () { updateColor(hexInput.value); });

            ctrls.appendChild(picker);
            ctrls.appendChild(hexInput);
            row.appendChild(lbl);
            row.appendChild(ctrls);
            box.appendChild(row);
          });

          var foot = el('div', 'dc-card-foot');
          var resetModeBtn = el('button', 'dc-btn dc-btn-sm', 'Reset');
          resetModeBtn.type = 'button';
          resetModeBtn.setAttribute('aria-label', 'Reset ' + (modes[modeKey] || modeKey) + ' palette');
          resetModeBtn.setAttribute('data-fk', 'reset:colors-mode-' + modeKey);
          resetModeBtn.addEventListener('click', function () {
            var defPal = defaults.settings && defaults.settings.colors && defaults.settings.colors.palettes && defaults.settings.colors.palettes[modeKey];
            if (defPal) {
              ensurePalettes()[modeKey] = clone(defPal);
              activeColorMode = modeKey;
              postToPreview({ type: 'dolphy-preview-theme', theme: modeKey });
              pushPaletteToPreview();
              commit([['settings', 'colors', 'palettes', modeKey]]);
              renderTab();
            }
          });
          foot.appendChild(resetModeBtn);
          box.appendChild(foot);
        }
      }));
    });

    return nodes;
  }

  function renderModulesTab() {
    var comps = schema.components || {};
    var effs = schema.effects || {};

    // Root 1: Sidebar (Rail Properties + Menu Recession, Mode Button + Dawn-Dusk Veil, Index Button, About Button)
    if (comps.sidebar) {
      var sidebarChildren = [];

      var railPropsChildren = effs['menu-recession']
        ? [renderCard('effects', 'menu-recession', effs['menu-recession'])]
        : [];
      sidebarChildren.push(renderCard('components', 'sidebar', comps.sidebar, railPropsChildren, {
        expandKey: 'rail-props',
        noToggle: true,
        label: 'Properties',
        description: '',
        countLabel: Object.keys(comps.sidebar.settings || {}).length
      }));

      if (comps['theme-switcher']) {
        var modeChildren = [];
        modeChildren.push(renderCard('components', 'theme-switcher', comps['theme-switcher'], null, {
          expandKey: 'mode-button-props',
          noToggle: true,
          label: 'Button',
          description: '',
          settings: (function () {
            var s = {};
            Object.keys(comps['theme-switcher'].settings || {}).forEach(function (k) {
              var orig = comps['theme-switcher'].settings[k];
              if (k === 'icon_width') {
                var copy = {};
                Object.keys(orig).forEach(function (pk) { copy[pk] = orig[pk]; });
                copy.label = 'Size';
                s[k] = copy;
              } else {
                s[k] = orig;
              }
            });
            return s;
          })()
        }));
        if (effs['dawn-dusk-veil']) {
          modeChildren.push(renderCard('effects', 'dawn-dusk-veil', effs['dawn-dusk-veil']));
        }
        sidebarChildren.push(renderCard('components', 'theme-switcher', comps['theme-switcher'], modeChildren, {
          hideOwnSettings: true,
          label: 'Mode Button',
          description: ''
        }));
      }

      if (comps['index-overlay']) {
        sidebarChildren.push(renderCard('components', 'index-overlay', comps['index-overlay'], null, {
          label: 'Index Button',
          description: ''
        }));
      }

      if (comps['about-link']) {
        sidebarChildren.push(renderCard('components', 'about-link', comps['about-link'], null, {
          label: 'About Button',
          description: ''
        }));
      }

      rootEl.appendChild(renderCard('components', 'sidebar', comps.sidebar, sidebarChildren, {
        hideOwnSettings: true,
        label: 'Sidebar',
        description: ''
      }));
    }

    // Root 2: Style (Typography + Prose Ornaments, Home Page [Post Divider, Post Repulsion, Scroll Depth, Corridor], Background)
    var styleChildren = [];

    if (comps.typography) {
      styleChildren.push(renderCard('components', 'typography', comps.typography, buildTypographyTree(effs), {
        description: 'Overrides Wordpress Typography'
      }));
    }

    styleChildren.push(renderCard('group', 'colors-group', {
      label: 'Colors',
      description: 'Color Settings per Mode'
    }, buildColorsTree()));

    var homePageChildren = [];
    if (comps['essay-divider']) {
      homePageChildren.push(renderCard('components', 'essay-divider', comps['essay-divider'], null, {
        label: 'Post Divider'
      }));
    }
    if (effs['star-repulsion']) {
      homePageChildren.push(renderCard('effects', 'star-repulsion', effs['star-repulsion'], null, {
        label: 'Post Repulsion'
      }));
    }
    if (effs['scroll-depth']) {
      homePageChildren.push(renderCard('effects', 'scroll-depth', effs['scroll-depth']));
    }
    if (comps.background && comps.background.settings) {
      var bgSettings = comps.background.settings;
      var corridorSettings = {};
      if (bgSettings.corridor_opacity) {
        corridorSettings.corridor_opacity = bgSettings.corridor_opacity;
      }
      homePageChildren.push(renderCard('components', 'background', comps.background, null, {
        expandKey: 'corridor',
        label: 'Corridor',
        settingToggleKey: 'corridor_enabled',
        settings: corridorSettings
      }));
    }
    if (homePageChildren.length) {
      styleChildren.push(renderCard('group', 'home-page-group', {
        label: 'Home Page',
        description: ''
      }, homePageChildren));
    }

    if (comps.background) {
      var bgImageSettings = {};
      ['dark_image_id', 'light_image_id', 'dark_opacity', 'light_opacity', 'position_x'].forEach(function (k) {
        if (comps.background.settings && comps.background.settings[k]) {
          bgImageSettings[k] = comps.background.settings[k];
        }
      });
      styleChildren.push(renderCard('components', 'background', comps.background, null, {
        label: 'Background',
        settings: bgImageSettings
      }));
    }

    if (styleChildren.length) {
      rootEl.appendChild(renderCard('group', 'style-group', {
        label: 'Style',
        description: ''
      }, styleChildren));
    }
  }

  // Re-renders the controls. Keeps scroll position and restores keyboard focus
  // to the control with the same data-fk key.
  function renderTab() {
    var prevScroll = rootEl.scrollTop;
    var active = document.activeElement;
    var fk = active && active.getAttribute ? active.getAttribute('data-fk') : null;
    rootEl.innerHTML = '';
    renderModulesTab();
    rootEl.scrollTop = prevScroll;
    if (fk) {
      var next = rootEl.querySelector('[data-fk="' + (window.CSS && CSS.escape ? CSS.escape(fk) : fk) + '"]');
      if (next) next.focus({ preventScroll: true });
    }
  }

  saveBtn.addEventListener('click', function () {
    saveAll();
  });

  resetBtn.addEventListener('click', function () {
    if (!window.confirm('Reset all Dolphy modules, typography, and colors to defaults?')) return;
    enqueue(function () {
      setStatus('Resetting…', false);
      return postAjax('dolphy_control_reset').then(function (res) {
        if (!res || !res.success || !res.data || !isPlainObject(res.data.config)) {
          setStatus(errorText(res, 'Reset failed'), false);
          return;
        }
        adoptServer(res.data, null, false);
        activeColorMode = startingMode();
        postToPreview({ type: 'dolphy-preview-theme', theme: activeColorMode });
        renderTab();
        reloadPreview();
        setStatus('Defaults restored', true);
      }).catch(function () {
        setStatus('Network error', false);
      });
    }, true);
  });

  exportBtn.addEventListener('click', function () {
    exportBtn.disabled = true;
    postAjax('dolphy_control_export', { config: JSON.stringify(state) })
      .then(function (res) {
        if (!res || !res.success || !res.data || typeof res.data.content !== 'string') {
          setStatus(errorText(res, 'Export failed'), false);
          return;
        }
        var blob = new Blob([res.data.content], { type: 'application/json;charset=utf-8' });
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url;
        a.download = res.data.filename || 'dolphy-settings.json';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
        setStatus('Exported settings (.json)', true);
      })
      .catch(function () {
        setStatus('Network error', false);
      })
      .finally(function () {
        exportBtn.disabled = busyCount > 0;
      });
  });

  if (importBtn && importFileInput) {
    importBtn.addEventListener('click', function () {
      importFileInput.value = '';
      importFileInput.click();
    });

    importFileInput.addEventListener('change', function () {
      var file = importFileInput.files && importFileInput.files[0];
      if (!file) return;
      if (file.size > MAX_IMPORT_BYTES) {
        setStatus('Import failed: file is larger than 256 KiB', false);
        importFileInput.value = '';
        return;
      }

      var reader = new FileReader();
      reader.onerror = function () {
        setStatus('Import failed: could not read file', false);
      };
      reader.onload = function () {
        var parsed;
        try {
          parsed = JSON.parse(String(reader.result || ''));
        } catch (err) {
          setStatus('Import failed: invalid JSON', false);
          return;
        }
        if (!isPlainObject(parsed)) {
          setStatus('Import failed: invalid settings format', false);
          return;
        }

        enqueue(function () {
          setStatus('Importing settings…', false);
          return postAjax('dolphy_control_import', { config: JSON.stringify(parsed) }).then(function (res) {
            if (!res || !res.success || !res.data || !isPlainObject(res.data.config)) {
              setStatus(errorText(res, 'Import failed'), false);
              return;
            }
            adoptServer(res.data, null, false);
            activeColorMode = startingMode();
            postToPreview({ type: 'dolphy-preview-theme', theme: activeColorMode });
            renderTab();
            reloadPreview();
            setStatus('Imported & saved settings', true);
          }).catch(function () {
            setStatus('Import failed: network error', false);
          });
        }, true);
      };
      reader.readAsText(file);
    });
  }

  reloadBtn.addEventListener('click', reloadPreview);

  document.querySelectorAll('.dc-vp-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.querySelectorAll('.dc-vp-btn').forEach(function (b) { b.classList.remove('is-active'); });
      btn.classList.add('is-active');
      frame.style.width = btn.getAttribute('data-width') || '100%';
    });
  });

  document.querySelectorAll('.dc-page-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.querySelectorAll('.dc-page-btn').forEach(function (b) { b.classList.remove('is-active'); });
      btn.classList.add('is-active');
      currentPageUrl = btn.getAttribute('data-page') === 'about' ? data.aboutUrl : data.homeUrl;
      reloadPreview();
    });
  });

  if (frame) {
    frame.addEventListener('load', function () {
      pushVarsToPreview();
      pushPaletteToPreview();
      pushBackgroundToPreview();
      var linkUnderline = ((state.settings.typography || {}).elements || {}).link || {};
      postToPreview({ type: 'dolphy-preview-link-underline', mode: linkUnderline.underline || 'always' });
      // Parent is the source of truth for the selected mode inside the preview.
      postToPreview({ type: 'dolphy-preview-theme', theme: activeColorMode });
    });
  }

  window.addEventListener('message', function (e) {
    if (!frame || e.source !== frame.contentWindow || e.origin !== window.location.origin) return;
    if (e.data && e.data.type === 'dolphy-iframe-theme' && e.data.theme) {
      activeColorMode = String(e.data.theme);
    }
  });

  window.addEventListener('beforeunload', function (e) {
    if (busyCount > 0 || isDirty()) {
      e.preventDefault();
      e.returnValue = '';
    }
  });

  badge.setAttribute('role', 'status');
  badge.setAttribute('aria-live', 'polite');
  syncBusy();
  renderTab();
})();
