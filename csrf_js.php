<?php require_once __DIR__ . '/helpers.php'; ?>
<script>
// Hantar tindakan padam/reset sebagai POST bersama token CSRF
function eaesPost(url, data) {
  var form = document.createElement('form');
  form.method = 'post';
  form.action = url;
  data = data || {};
  data._csrf = '<?php echo csrf_token(); ?>';
  Object.keys(data).forEach(function (name) {
    var input = document.createElement('input');
    input.type = 'hidden';
    input.name = name;
    input.value = data[name];
    form.appendChild(input);
  });
  document.body.appendChild(form);
  form.submit();
}
document.addEventListener('click', function (event) {
  var link = event.target.closest && event.target.closest('a[href^="delete"], a[href^="resetVisitor"]');
  if (!link) return;
  event.preventDefault();
  var question = link.getAttribute('data-confirm') || 'Adakah anda pasti?';
  event.stopImmediatePropagation();
  var go = function () {
  var parts = link.getAttribute('href').split('?');
  var data = {};
  new URLSearchParams(parts[1] || '').forEach(function (v, k) { data[k] = v; });
  eaesPost(parts[0], data);
  };
  if (!window.swal) { if (window.confirm(question)) go(); return; }
  window.swal({ title: question, icon: 'warning', buttons: ['Batal', 'Ya, teruskan'], dangerMode: true }).then(function (yes) { if (yes) go(); });
}, true);
</script>
