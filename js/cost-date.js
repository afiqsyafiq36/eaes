// Medan tarikh hari/bulan/tahun. Input date asal ikut bahasa browser (selalunya bulan dulu), jadi guna datepicker.
(function ($) {
  $('input[data-date]').each(function () {
    var modal = $(this).closest('.modal');
    $(this).datepicker({
      format: 'dd/mm/yyyy', autoclose: true, todayHighlight: true, weekStart: 1, forceParse: false,
      clearBtn: !this.required, orientation: 'auto', container: modal.length ? modal : 'body'
    });
  });
})(window.jQuery);
