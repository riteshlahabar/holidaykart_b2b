(function () {
  var loader = document.getElementById('hk-page-loader');
  var bar = document.getElementById('hk-page-loader-bar');
  if (!loader || !bar) {
    document.body.classList.remove('hk-is-loading');
    return;
  }

  var progress = 0;
  var done = false;
  var tickTimer = null;

  function setProgress(value) {
    progress = Math.min(100, Math.max(0, value));
    bar.style.width = progress + '%';
  }

  function finish() {
    if (done) {
      return;
    }
    done = true;
    if (tickTimer) {
      window.clearInterval(tickTimer);
      tickTimer = null;
    }
    setProgress(100);
    window.setTimeout(function () {
      loader.classList.add('is-hidden');
      loader.setAttribute('aria-busy', 'false');
      document.body.classList.remove('hk-is-loading');
      window.setTimeout(function () {
        if (loader.parentNode) {
          loader.parentNode.removeChild(loader);
        }
      }, 500);
    }, 280);
  }

  setProgress(8);

  tickTimer = window.setInterval(function () {
    if (done) {
      return;
    }
    var cap = document.readyState === 'complete' ? 96 : 88;
    if (progress < cap) {
      var step = progress < 40 ? 4 + Math.random() * 6 : 1 + Math.random() * 3;
      setProgress(progress + step);
    }
  }, 120);

  if (document.readyState === 'complete') {
    finish();
  } else {
    window.addEventListener('load', finish, { once: true });
    window.setTimeout(finish, 8000);
  }
})();
