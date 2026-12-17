(function () {
  function init() {
    if (window.Dolphy.prefersReducedMotion()) return;

    var posts = document.querySelectorAll('.wp-block-post-template > .wp-block-post');
    if (posts.length <= 1) return;

    var activeIdx = -1;
    var ticking = false;

    function getMidY() {
      var idxBtn = document.getElementById('dolphy-index-toggle');
      if (idxBtn && window.innerWidth > 640) {
        var r = idxBtn.getBoundingClientRect();
        return r.top + r.height / 2;
      }
      return window.innerHeight / 2;
    }

    function findActiveIndex() {
      var midY = getMidY();
      var count = 0;
      for (var j = 0; j < posts.length - 1; j++) {
        var div = posts[j].querySelector('.dolphy-divider');
        if (div && div.offsetParent !== null) {
          var dr = div.getBoundingClientRect();
          if ((dr.top + dr.height / 2) < midY) {
            count = j + 1;
          }
        } else {
          var pr = posts[j].getBoundingClientRect();
          if (pr.bottom < midY) {
            count = j + 1;
          }
        }
      }
      return count;
    }

    function setActivePost(idx) {
      if (idx < 0) idx = 0;
      if (idx >= posts.length) idx = posts.length - 1;
      if (idx === activeIdx) return;
      var originClass = (activeIdx !== -1 && idx < activeIdx) ? 'is-origin-bottom' : 'is-origin-top';
      activeIdx = idx;
      for (var j = 0; j < posts.length; j++) {
        var p = posts[j];
        p.classList.remove('is-above', 'is-below', 'is-active', 'is-origin-top', 'is-origin-bottom');
        if (j < idx) {
          p.classList.add('is-above');
        } else if (j > idx) {
          p.classList.add('is-below');
        } else {
          p.classList.add('is-active', originClass);
        }
      }
    }

    setActivePost(findActiveIndex());
    window.requestAnimationFrame(function () {
      document.body.classList.add('dolphy-depth-ready');
    });

    window.Dolphy.on('scroll:active-post', function (detail) {
      if (detail && typeof detail.index === 'number') {
        setActivePost(detail.index);
      }
    });

    window.addEventListener('scroll', function () {
      if (ticking) return;
      ticking = true;
      window.requestAnimationFrame(function () {
        ticking = false;
        if (document.body.classList.contains('dolphy-menu-open')) return;
        setActivePost(findActiveIndex());
      });
    }, { passive: true });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
