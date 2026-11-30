/* Apply the saved theme before CSS paints to avoid a flash of the wrong mode. */
(function () {
  'use strict';
  try {
    var saved = localStorage.getItem('tailor-theme');
    if (saved !== 'light' && saved !== 'dark') {
      saved = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    }
    document.documentElement.setAttribute('data-theme', saved);
  } catch (e) {
    document.documentElement.setAttribute('data-theme', 'light');
  }
})();
