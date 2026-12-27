// Seragamkan paparan: popup guna SweetAlert, dropdown guna Select2
(function () {
  var base = './adminlte/bower_components/select2/dist/';

  function load(src, done) {
    var s = document.createElement('script');
    s.src = src;
    s.onload = done;
    document.head.appendChild(s);
  }

  function ready(fn) {
    if (document.readyState === 'complete') fn();
    else window.addEventListener('load', fn);
  }

  // Ganti confirm() browser: mana-mana butang dengan data-confirm
  document.addEventListener('click', function (event) {
    var el = event.target.closest && event.target.closest('[data-confirm]');
    if (!el || el.matches('a[href^="delete"], a[href^="resetVisitor"]') || !window.swal) return;
    if (el.dataset.confirmed) { delete el.dataset.confirmed; return; }
    event.preventDefault();
    event.stopImmediatePropagation();
    window.swal({ title: el.dataset.confirm, icon: 'warning', buttons: ['Batal', 'Ya, teruskan'], dangerMode: true })
      .then(function (yes) {
        if (!yes) return;
        el.dataset.confirmed = '1';
        el.click();
      });
  }, true);

  ready(function () {
    if (!window.swal) load('./js/sweetalert.min.js');
    var $ = window.jQuery;
    if (!$ || !document.querySelector('select')) return;
    var css = document.createElement('link');
    css.rel = 'stylesheet';
    css.href = base + 'css/select2.min.css';
    // Sebelum tema, supaya warna tema mengatasi gaya asal
    var theme = document.querySelector('link[href*="admin-theme.css"]');
    document.head.insertBefore(css, theme);
    css.onload = function () {
      load(base + 'js/select2.min.js', function () {
        $('select').each(function () {
          // Dalam modal, dropdown diletak dalam form-group supaya kedudukannya betul walaupun modal discroll
          var modal = $(this).closest('.modal'), group = $(this).closest('.form-group');
          var tags = this.dataset.tags === '1';
          $(this).select2({
            width: this.closest('.row-line') ? '170px' : '100%',
            tags: tags,
            minimumResultsForSearch: tags ? 0 : 8,
            dropdownParent: modal.length ? (group.length ? group : modal) : $(document.body)
          });
          // Select2 mengunci scroll semua elemen induk semasa dropdown terbuka, jadi modal nampak
          // tersekat di telefon. Lepaskan kunci itu; dropdown ada dalam form-group dan ikut scroll sekali.
          if (modal.length) {
            $(this).on('select2:open', function () {
              var select = this;
              setTimeout(function () { $(select).next('.select2').parents().off('scroll.select2'); }, 0);
            });
          }
        });
      });
    };
  });
})();
