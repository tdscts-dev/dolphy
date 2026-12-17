(function () {
  var transitionTimer = null;

  window.Dolphy.on('theme:before-change', function () {
    if (window.Dolphy.prefersReducedMotion()) return;

    var root = document.documentElement;
    var cfg = window.Dolphy.config('dawnDuskVeil');
    var maxSec = parseFloat(getComputedStyle(root).getPropertyValue('--dolphy-mode-switch-time')) || Number(cfg.duration) || 1.0;

    root.classList.remove('dolphy-theme-transitioning');
    void root.offsetWidth;
    root.classList.add('dolphy-theme-transitioning');
    clearTimeout(transitionTimer);
    transitionTimer = setTimeout(function () {
      root.classList.remove('dolphy-theme-transitioning');
    }, Math.round(maxSec * 1000) + 500);
  });
})();
