(function () {
  function init() {
    if (window.Dolphy.prefersReducedMotion()) return;

    var posts = document.querySelectorAll('.wp-block-post-template > .wp-block-post');
    if (posts.length <= 1) return;

    var cfg = window.Dolphy.config('starRepulsion');
    var BAND = Number(cfg.bandPx) || 16;
    var duration = Number(cfg.jumpDurationMs) || 560;
    var aggressivePostMode = !!cfg.aggressivePostMode;

    var starLastY = window.scrollY || 0;
    var starTicking = false;
    var isJumping = false;
    var jumpRaf = null;

    /* Divider nodes are located lazily and cached per post index. Only found nodes are cached,
       so a divider added later is still picked up. Visibility (offsetParent) is re-checked every frame. */
    var dividerCache = [];
    function getDivider(i) {
      var cached = dividerCache[i];
      if (cached && cached.isConnected) return cached;
      var found = posts[i].querySelector('.dolphy-divider');
      dividerCache[i] = found || null;
      return found;
    }

    function getMidY() {
      var idxBtn = document.getElementById('dolphy-index-toggle');
      if (idxBtn && window.innerWidth > 640) {
        var r = idxBtn.getBoundingClientRect();
        return r.top + r.height / 2;
      }
      return window.innerHeight / 2;
    }

    function smoothJumpTo(targetY, dir, targetIdx) {
      isJumping = true;
      if (typeof targetIdx === 'number') {
        window.Dolphy.emit('scroll:active-post', { index: targetIdx });
      }
      if (jumpRaf) cancelAnimationFrame(jumpRaf);
      window.Dolphy.emit('star:repel', { dir: dir });

      var startY = window.scrollY || 0;
      var dist = targetY - startY;
      if (Math.abs(dist) < 4) {
        isJumping = false;
        return;
      }
      var t0 = performance.now();

      function step(now) {
        var p = Math.min(1, (now - t0) / duration);
        var ease = 1 - Math.pow(1 - p, 3);
        window.scrollTo(0, Math.round(startY + dist * ease));
        if (p < 1) {
          jumpRaf = requestAnimationFrame(step);
        } else {
          jumpRaf = null;
          setTimeout(function () {
            starLastY = window.scrollY || 0;
            isJumping = false;
          }, 140);
        }
      }
      jumpRaf = requestAnimationFrame(step);
    }

    window.addEventListener('wheel', function (e) {
      if (isJumping) {
        e.preventDefault();
      }
    }, { passive: false });

    window.addEventListener('scroll', function () {
      if (starTicking) return;
      starTicking = true;
      window.requestAnimationFrame(function () {
        starTicking = false;
        var curY = window.scrollY || 0;
        var dy = curY - starLastY;
        starLastY = curY;

        if (isJumping || dy === 0) return;
        if (document.body.classList.contains('dolphy-menu-open')) return;

        var canJump = !window.Dolphy.isScrollSuppressed() && Math.abs(dy) <= window.innerHeight * 0.65;
        if (!canJump) return;

        var midY = getMidY();
        for (var i = 0; i < posts.length - 1; i++) {
          var divider = getDivider(i);
          if (!divider || divider.offsetParent === null) continue;
          var r = divider.getBoundingClientRect();
          var starY = r.top + r.height / 2;
          var prevStarY = starY + dy;

          if (dy > 0 && prevStarY > midY - BAND && starY <= midY + BAND && starY >= midY - 120) {
            var nextY = Math.max(0, Math.round(posts[i + 1].getBoundingClientRect().top + curY - 24));
            smoothJumpTo(nextY, 'up', i + 1);
            return;
          }

          if (dy < 0 && prevStarY < midY + BAND && starY >= midY - BAND && starY <= midY + 120) {
            var prevArticle = posts[i].querySelector('.dolphy-article') || posts[i];
            var postTop = Math.round(posts[i].getBoundingClientRect().top + curY);
            var prevTop = postTop - 24;
            var prevEnd = postTop + prevArticle.offsetHeight - window.innerHeight + 84;
            var prevY = aggressivePostMode ? Math.max(0, prevTop) : Math.max(0, Math.max(prevTop, prevEnd));
            smoothJumpTo(prevY, 'down', i);
            return;
          }
        }
      });
    }, { passive: true });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
