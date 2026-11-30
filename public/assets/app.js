/* TailorPro front-end helpers (no dependencies) */
(function () {
  'use strict';

  var root = document.documentElement;

  /* ---- light / dark theme ---- */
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

  /* ---- password visibility toggle ---- */
  document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var box = btn.closest('.input-icon');
      var input = box ? box.querySelector('input') : null;
      if (!input) return;
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
      var icon = btn.querySelector('i');
      if (icon) icon.className = show ? 'fa-solid fa-eye-slash' : 'fa-solid fa-eye';
    });
  });

  /* ---- confirmation dialogs without inline JavaScript ---- */
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
      var message = form.getAttribute('data-confirm');
      if (message && !window.confirm(message)) {
        ev.preventDefault();
      }
    });
  });

  /* ---- live customer filter on the order picker ---- */
  var filterInput = document.querySelector('[data-filter-input]');
  var filterList = document.querySelector('[data-filter-list]');
  if (filterInput && filterList) {
    var applyFilter = function () {
      var q = filterInput.value.trim().toLowerCase();
      filterList.querySelectorAll('li[data-search]').forEach(function (li) {
        var haystack = (li.getAttribute('data-search') || '').toLowerCase();
        li.style.display = haystack.indexOf(q) !== -1 ? '' : 'none';
      });
    };
    filterInput.addEventListener('input', applyFilter);
    applyFilter();
  }

  /* ---- measurement method / unit helpers ---- */
  var measureForm = document.querySelector('[data-measure-form]');
  if (measureForm) {
    var easeBox = document.getElementById('easeBox');
    var unitSelect = document.getElementById('unitSelect');

    var syncMethod = function () {
      var method = measureForm.querySelector('input[name="method"]:checked');
      if (easeBox) easeBox.style.display = (!method || method.value === 'body') ? '' : 'none';
    };
    var syncUnit = function () {
      var label = unitSelect && unitSelect.value === 'cm' ? 'cm' : 'in';
      measureForm.querySelectorAll('.unit-suffix').forEach(function (el) {
        el.textContent = label;
      });
    };

    measureForm.querySelectorAll('input[name="method"]').forEach(function (input) {
      input.addEventListener('change', syncMethod);
    });
    if (unitSelect) unitSelect.addEventListener('change', syncUnit);
    syncMethod();
    syncUnit();
  }

  /* ---- order form: remaining balance ---- */
  var dueOut = document.getElementById('dueAmount');
  var totalInput = document.querySelector('[name=total]');
  var paidInput = document.querySelector('[name=paid]');
  if (dueOut && totalInput && paidInput) {
    var amount = function (el) {
      var v = parseFloat(el.value || '0');
      return isNaN(v) ? 0 : v;
    };
    var updateDue = function () {
      var due = Math.max(0, amount(totalInput) - amount(paidInput));
      var symbol = dueOut.getAttribute('data-currency') || 'Rs.';
      dueOut.textContent = symbol + ' ' + due.toLocaleString();
      dueOut.className = due > 0 ? 'text-danger' : 'text-success';
    };
    totalInput.addEventListener('input', updateDue);
    paidInput.addEventListener('input', updateDue);
    updateDue();
  }

  /* ---- print buttons on slips ---- */
  document.querySelectorAll('[data-print]').forEach(function (btn) {
    btn.addEventListener('click', function () { window.print(); });
  });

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
