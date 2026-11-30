/* TailorPro front-end helpers (no dependencies) */
(function () {
  'use strict';

  /* ---- light / dark theme ---- */
  var root = document.documentElement;
  var themeToggle = document.getElementById('themeToggle');

  function currentTheme() {
    return root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
  }

  function paintThemeToggle() {
    if (!themeToggle) return;
    var dark = currentTheme() === 'dark';
    themeToggle.setAttribute('aria-pressed', dark ? 'true' : 'false');
    themeToggle.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
    themeToggle.setAttribute('title', dark ? 'Switch to light mode' : 'Switch to dark mode');
  }

  if (themeToggle) {
    themeToggle.addEventListener('click', function () {
      var next = currentTheme() === 'dark' ? 'light' : 'dark';
      root.setAttribute('data-theme', next);
      try { localStorage.setItem('tailor-theme', next); } catch (e) {}
      paintThemeToggle();
    });
    paintThemeToggle();
  }

  if (window.matchMedia) {
    var scheme = window.matchMedia('(prefers-color-scheme: dark)');
    var onSchemeChange = function (ev) {
      try { if (localStorage.getItem('tailor-theme')) return; } catch (e) {}
      root.setAttribute('data-theme', ev.matches ? 'dark' : 'light');
      paintThemeToggle();
    };
    if (scheme.addEventListener) scheme.addEventListener('change', onSchemeChange);
    else if (scheme.addListener) scheme.addListener(onSchemeChange);
  }

  /* ---- mobile sidebar ---- */
  var toggle = document.getElementById('menuToggle');
  var sidebar = document.getElementById('sidebar');
  if (toggle && sidebar) {
    toggle.addEventListener('click', function (ev) {
      ev.stopPropagation();
      sidebar.classList.toggle('open');
    });
    document.addEventListener('click', function (ev) {
      if (window.innerWidth > 900) return;
      if (!sidebar.contains(ev.target) && ev.target !== toggle) {
        sidebar.classList.remove('open');
      }
    });
  }

  /* ---- order form: remaining balance ---- */
  function num(el) {
    var v = parseFloat(el && el.value ? el.value : '0');
    return isNaN(v) ? 0 : v;
  }
  window.updateDue = function () {
    var out = document.getElementById('dueAmount');
    if (!out) return;
    var total = num(document.querySelector('[name=total]'));
    var paid = num(document.querySelector('[name=paid]'));
    var due = Math.max(0, total - paid);
    out.textContent = 'Rs. ' + due.toLocaleString();
    out.className = due > 0 ? 'text-danger' : 'text-success';
  };
  if (document.querySelector('[name=total]')) updateDue();

  /* ---- alert close buttons ---- */
  document.querySelectorAll('.alert-close').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var a = btn.closest('.alert');
      if (a) a.remove();
    });
  });

  /* ---- auto-dismiss success flash messages ---- */
  document.querySelectorAll('.alert-success').forEach(function (el) {
    setTimeout(function () {
      el.style.transition = 'opacity .4s';
      el.style.opacity = '0';
      setTimeout(function () { el.remove(); }, 420);
    }, 4200);
  });

  /* ---- keyboard shortcut: "/" focuses search box ---- */
  document.addEventListener('keydown', function (ev) {
    var tag = (document.activeElement && document.activeElement.tagName) || '';
    if (ev.key === '/' && !/INPUT|TEXTAREA|SELECT/.test(tag)) {
      var s = document.querySelector('input[type=search]');
      if (s) { ev.preventDefault(); s.focus(); }
    }
  });
})();
