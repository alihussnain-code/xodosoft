/* =========================================================
   Retail POS ERP product page (retail-pos-erp.php only)
   - Accessible feature tabs (click, arrow keys, Home/End)
   - Smooth scroll for "Explore Features" (works with the site's ScrollSmoother)
   - Reveal-on-scroll for the benefits grid
   ========================================================= */
(function () {
  'use strict';

  function refreshScroll() {
    // Panel heights differ, so let the smooth-scroll library re-measure the page
    if (window.ScrollTrigger) {
      window.requestAnimationFrame(function () { window.ScrollTrigger.refresh(); });
    }
  }

  // ---- Feature tabs ---------------------------------------------------------------
  document.querySelectorAll('[data-rpos-tabs]').forEach(function (root) {
    var tabs = Array.prototype.slice.call(root.querySelectorAll('[role="tab"]'));

    function activate(tab, focus) {
      tabs.forEach(function (t) {
        var selected = t === tab;
        var panel = document.getElementById(t.getAttribute('aria-controls'));
        t.classList.toggle('is-active', selected);
        t.setAttribute('aria-selected', selected ? 'true' : 'false');
        t.setAttribute('tabindex', selected ? '0' : '-1');
        if (panel) {
          panel.hidden = !selected;
          panel.classList.toggle('is-active', selected);
        }
      });
      if (focus) tab.focus();
      refreshScroll();
    }

    tabs.forEach(function (tab, index) {
      tab.addEventListener('click', function () { activate(tab, false); });
      tab.addEventListener('keydown', function (e) {
        var next = null;
        if (e.key === 'ArrowRight' || e.key === 'ArrowDown') next = tabs[(index + 1) % tabs.length];
        else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') next = tabs[(index - 1 + tabs.length) % tabs.length];
        else if (e.key === 'Home') next = tabs[0];
        else if (e.key === 'End') next = tabs[tabs.length - 1];
        if (next) {
          e.preventDefault();
          activate(next, true);
        }
      });
    });
  });

  // ---- "Explore Features" smooth scroll -----------------------------------------------
  document.querySelectorAll('[data-rpos-scroll]').forEach(function (link) {
    link.addEventListener('click', function (e) {
      var target = document.querySelector(link.getAttribute('href'));
      if (!target) return;
      e.preventDefault();
      var smoother = window.ScrollSmoother && window.ScrollSmoother.get();
      if (smoother) smoother.scrollTo(target, true, 'top 90px');
      else target.scrollIntoView({ behavior: 'smooth' });
    });
  });

  // ---- Reveal benefits on scroll -------------------------------------------------------
  var items = document.querySelectorAll('[data-rpos-reveal]');
  if ('IntersectionObserver' in window && items.length) {
    document.documentElement.classList.add('rpos-js');
    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          var index = Array.prototype.indexOf.call(items, entry.target);
          entry.target.style.transitionDelay = (index % 5) * 70 + 'ms';
          entry.target.classList.add('is-visible');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.15 });
    items.forEach(function (item) { observer.observe(item); });
  }
})();
