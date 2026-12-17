(function () {
  function init() {
    var idxBtn = document.getElementById('dolphy-index-toggle');
    var idxOverlay = document.getElementById('dolphy-index-overlay');
    if (!idxBtn || !idxOverlay) { return; }
    if (!idxOverlay) return;

    var idxPanel = idxOverlay.querySelector('.dolphy-index-panel');
    var dividerStars = document.querySelectorAll('.dolphy-divider-star');
    var repelTimer = null;
    var lastTrigger = null;

    function isOpen() {
      return idxOverlay.classList.contains('is-open');
    }

    /* opts.focusTarget: element to focus after closing (defaults to the opening trigger) */
    function setOpen(open, opts) {
      var focusAfter = opts && opts.focusTarget ? opts.focusTarget : null;
      var active = document.activeElement;
      var focusWasInside = !!active && (idxOverlay.contains(active) || active === document.body);

      if (open) {
        var midY = (window.scrollY || 0) + (window.innerHeight / 2);
        document.documentElement.style.setProperty('--dolphy-origin-y', Math.round(midY) + 'px');
      }
      idxOverlay.classList.toggle('is-open', open);
      idxOverlay.setAttribute('aria-hidden', open ? 'false' : 'true');
      if (idxBtn) {
        idxBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      }
      for (var s = 0; s < dividerStars.length; s++) {
        dividerStars[s].setAttribute('aria-expanded', open ? 'true' : 'false');
      }
      document.body.classList.toggle('dolphy-menu-open', open);
      document.body.style.overflow = open ? 'hidden' : '';

      if (open) {
        if (idxPanel) {
          idxPanel.focus({ preventScroll: true });
          if (!idxOverlay.contains(document.activeElement)) {
            // The visibility transition can make the panel unfocusable until the next paint.
            window.requestAnimationFrame(function () {
              window.requestAnimationFrame(function () {
                if (isOpen() && !idxOverlay.contains(document.activeElement)) {
                  idxPanel.focus({ preventScroll: true });
                }
              });
            });
          }
        }
      } else if (focusWasInside || focusAfter) {
        /* never leave focus inside the hidden overlay: restore to target or opening trigger */
        var returnTo = focusAfter || lastTrigger || idxBtn;
        if (returnTo && document.body.contains(returnTo) && returnTo.focus) {
          returnTo.focus({ preventScroll: true });
        } else if (active && idxOverlay.contains(active) && active.blur) {
          active.blur();
        }
      }

      window.Dolphy.emit('menu:toggle', { open: open });
    }

    if (idxBtn) {
      idxBtn.addEventListener('click', function () {
        lastTrigger = idxBtn;
        setOpen(!isOpen());
      });
    }

    for (var i = 0; i < dividerStars.length; i++) {
      (function (star) {
        if (star.closest && star.closest('.dolphy-end-star')) return;
        var parentDivider = star.closest ? star.closest('.dolphy-divider') : star.parentNode;
        if (parentDivider && parentDivider.removeAttribute) {
          parentDivider.removeAttribute('aria-hidden');
        }
        star.setAttribute('role', 'button');
        star.setAttribute('tabindex', '0');
        star.setAttribute('aria-label', 'recent essays');
        star.setAttribute('title', 'recent essays');
        star.setAttribute('aria-controls', 'dolphy-index-overlay');
        star.setAttribute('aria-expanded', 'false');

        star.addEventListener('click', function () {
          if (star.blur) star.blur();
          lastTrigger = star;
          setOpen(!isOpen());
        });
        star.addEventListener('keydown', function (e) {
          if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            lastTrigger = star;
            setOpen(!isOpen());
          }
        });
      })(dividerStars[i]);
    }

    idxOverlay.addEventListener('click', function (e) {
      if (e.target === idxOverlay) {
        setOpen(false);
      }
    });

    /* Modal focus cycle: Tab / Shift+Tab stay inside the open index, wrapping between its links */
    function focusableInPanel() {
      if (!idxPanel) return [];
      var nodes = idxPanel.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), [tabindex]:not([tabindex="-1"])');
      var list = [];
      for (var f = 0; f < nodes.length; f++) {
        if (nodes[f].offsetParent !== null || nodes[f].getClientRects().length) list.push(nodes[f]);
      }
      return list;
    }

    document.addEventListener('keydown', function (e) {
      if (!isOpen()) return;
      if (e.key === 'Escape') {
        setOpen(false);
        return;
      }
      if (e.key !== 'Tab') return;
      var items = focusableInPanel();
      if (!items.length) {
        e.preventDefault();
        if (idxPanel) idxPanel.focus({ preventScroll: true });
        return;
      }
      var first = items[0];
      var last = items[items.length - 1];
      var current = document.activeElement;
      var inside = !!current && (current === idxPanel || idxOverlay.contains(current));
      if (!inside) {
        e.preventDefault();
        (e.shiftKey ? last : first).focus({ preventScroll: true });
      } else if (e.shiftKey && (current === first || current === idxPanel)) {
        e.preventDefault();
        last.focus({ preventScroll: true });
      } else if (!e.shiftKey && current === last) {
        e.preventDefault();
        first.focus({ preventScroll: true });
      }
    });

    if (idxBtn) {
      window.Dolphy.on('star:repel', function (detail) {
        var dir = detail && detail.dir;
        idxBtn.classList.remove('is-repel-up', 'is-repel-down');
        void idxBtn.offsetWidth;
        idxBtn.classList.add(dir === 'up' ? 'is-repel-up' : 'is-repel-down');
        clearTimeout(repelTimer);
        repelTimer = setTimeout(function () {
          idxBtn.classList.remove('is-repel-up', 'is-repel-down');
        }, 480);
      });
    }

    /* Unmodified clicks on an essay already on this page scroll in place (scroll jump within the current page); everything else follows the home URL with the #post-<ID> hash */
    idxOverlay.querySelectorAll('a[data-post-id]').forEach(function (link) {
      link.addEventListener('click', function (e) {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        var postId = link.getAttribute('data-post-id');
        if (!/^\d+$/.test(postId || '')) return;
        var target = document.querySelector('.wp-block-post.post-' + postId);
        if (!target) return;

        e.preventDefault();
        window.Dolphy.suppressScroll(900);
        document.body.style.overflow = '';
        var topY = Math.max(0, target.offsetTop - 32);
        window.scrollTo({ top: topY, behavior: 'instant' });
        document.documentElement.style.setProperty('--dolphy-origin-y', Math.round(topY + (window.innerHeight / 2)) + 'px');

        if (!target.hasAttribute('tabindex')) {
          target.setAttribute('tabindex', '-1');
        }
        window.requestAnimationFrame(function () {
          setOpen(false, { focusTarget: target });
        });
      });
    });

    /* If arriving with #post-<ID> on a page that contains that essay, jump immediately to it */
    if (window.location.hash && window.location.hash.indexOf('#post-') === 0) {
      var initialId = window.location.hash.slice(6);
      var initialTarget = /^\d+$/.test(initialId) ? document.querySelector('.wp-block-post.post-' + initialId) : null;
      if (initialTarget) {
        window.Dolphy.suppressScroll(900);
        var initY = Math.max(0, initialTarget.offsetTop - 32);
        window.scrollTo({ top: initY, behavior: 'instant' });
        if (history.replaceState) { history.replaceState(null, '', window.location.pathname + window.location.search); }
      }
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
