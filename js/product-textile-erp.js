/* =========================================================
   Textile ERP product page (textile-erp.php only)
   - Production lifecycle stepper: auto-advances, click / arrow keys to jump,
     pauses on hover/focus, pause button, respects reduced motion
   - Smooth scroll for "See the Production Flow"
   - Reveal-on-scroll for bento cards, segments and the why list
   ========================================================= */
(function () {
  'use strict';

  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var STEP_MS = 6000;

  function refreshScroll() {
    if (window.ScrollTrigger) {
      window.requestAnimationFrame(function () { window.ScrollTrigger.refresh(); });
    }
  }

  // ---- Production stepper -------------------------------------------------------------
  document.querySelectorAll('[data-tex-stepper]').forEach(function (root) {
    var steps = Array.prototype.slice.call(root.querySelectorAll('[role="tab"]'));
    var progress = root.querySelector('[data-tex-progress]');
    var pauseBtn = root.querySelector('[data-tex-pause]');
    var current = 0;
    var timer = null;
    var pausedByUser = reduceMotion;
    var hovering = false;
    var inView = false;

    function show(index, focus) {
      current = (index + steps.length) % steps.length;
      steps.forEach(function (step, i) {
        var stage = document.getElementById(step.getAttribute('aria-controls'));
        var active = i === current;
        step.classList.toggle('is-active', active);
        step.classList.toggle('is-done', i < current);
        step.setAttribute('aria-selected', active ? 'true' : 'false');
        step.setAttribute('tabindex', active ? '0' : '-1');
        if (stage) {
          stage.hidden = !active;
          stage.classList.toggle('is-active', active);
        }
      });
      if (progress) progress.style.width = ((current + 1) / steps.length * 100) + '%';
      if (focus) steps[current].focus();
      refreshScroll();
    }

    function stop() {
      if (timer) { clearInterval(timer); timer = null; }
    }

    function start() {
      stop();
      if (pausedByUser || hovering || !inView) return;
      timer = setInterval(function () { show(current + 1, false); }, STEP_MS);
    }

    function setPaused(paused) {
      pausedByUser = paused;
      if (pauseBtn) {
        pauseBtn.setAttribute('aria-pressed', paused ? 'true' : 'false');
        pauseBtn.innerHTML = paused
          ? '<i class="fa-solid fa-play"></i> <span>Play</span>'
          : '<i class="fa-solid fa-pause"></i> <span>Pause</span>';
      }
      start();
    }

    steps.forEach(function (step, index) {
      step.addEventListener('click', function () { show(index, false); start(); });
      step.addEventListener('keydown', function (e) {
        var target = null;
        if (e.key === 'ArrowRight' || e.key === 'ArrowDown') target = index + 1;
        else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') target = index - 1;
        else if (e.key === 'Home') target = 0;
        else if (e.key === 'End') target = steps.length - 1;
        if (target !== null) {
          e.preventDefault();
          show(target, true);
          start();
        }
      });
    });

    root.addEventListener('mouseenter', function () { hovering = true; stop(); });
    root.addEventListener('mouseleave', function () { hovering = false; start(); });
    root.addEventListener('focusin', function () { hovering = true; stop(); });
    root.addEventListener('focusout', function () { hovering = false; start(); });
    if (pauseBtn) pauseBtn.addEventListener('click', function () { setPaused(!pausedByUser); });
    if (reduceMotion) setPaused(true);

    // Only auto-advance while the stepper is on screen
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (entries) {
        inView = entries[0].isIntersecting;
        start();
      }, { threshold: 0.3 }).observe(root);
    } else {
      inView = true;
      start();
    }

    show(0, false);
  });

  // ---- Smooth scroll ---------------------------------------------------------------------
  document.querySelectorAll('[data-tex-scroll]').forEach(function (link) {
    link.addEventListener('click', function (e) {
      var target = document.querySelector(link.getAttribute('href'));
      if (!target) return;
      e.preventDefault();
      var smoother = window.ScrollSmoother && window.ScrollSmoother.get();
      if (smoother) smoother.scrollTo(target, true, 'top 90px');
      else target.scrollIntoView({ behavior: 'smooth' });
    });
  });

  // ---- Reveal on scroll ------------------------------------------------------------------
  var items = document.querySelectorAll('[data-tex-reveal]');
  if ('IntersectionObserver' in window && items.length && !reduceMotion) {
    document.documentElement.classList.add('tex-js');
    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          var siblings = Array.prototype.indexOf.call(entry.target.parentElement.children, entry.target);
          entry.target.style.transitionDelay = (siblings % 4) * 80 + 'ms';
          entry.target.classList.add('is-visible');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.15 });
    items.forEach(function (item) { observer.observe(item); });
  }
})();
