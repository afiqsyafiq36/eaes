<?php
// IoT > Tools: remote kawalan. Buat masa ini MOD SIMULASI: belum ada peranti yang merakam atau menghantar isyarat.
require_once __DIR__ . '/auth.php';
eaes_require('admin');
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/shell.php';

$hubung->query('CREATE TABLE IF NOT EXISTS iot_remotes (id INT AUTO_INCREMENT PRIMARY KEY, owner_id INT NOT NULL, name VARCHAR(40) NOT NULL, KEY (owner_id)) DEFAULT CHARSET=utf8mb4');
$hubung->query('CREATE TABLE IF NOT EXISTS iot_codes (remote_id INT NOT NULL, button VARCHAR(10) NOT NULL, code VARCHAR(255) NOT NULL, PRIMARY KEY (remote_id, button)) DEFAULT CHARSET=utf8mb4');

// Butang ikut remote kipas siling REZO
const IOT_BUTTONS = ['off' => 'Fan Stop', 'light' => 'Lampu', '1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6',
    '7' => '7', '8' => '8', 'turbo' => 'Turbo', 'time' => 'Timer', 'f' => 'F', 'r' => 'R'];

$owner = (int) $_SESSION['id'];
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    if ($action === 'add') {
        $name = mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 40);
        if ($name !== '') {
            rbac_query($hubung, 'INSERT INTO iot_remotes (owner_id, name) VALUES (?, ?)', 'is', $owner, $name);
            $id = $hubung->insert_id;
        }
    } elseif (rbac_query($hubung, 'SELECT id FROM iot_remotes WHERE id = ? AND owner_id = ?', 'ii', $id, $owner)) {
        $button = (string) ($_POST['button'] ?? '');
        $code = (string) ($_POST['code'] ?? '');
        if ($action === 'learn' && isset(IOT_BUTTONS[$button]) && preg_match('/^SIM-[0-9A-F]{6}$/', $code)) {
            rbac_query($hubung, 'REPLACE INTO iot_codes (remote_id, button, code) VALUES (?, ?, ?)', 'iss', $id, $button, $code);
        } elseif ($action === 'delete') {
            rbac_query($hubung, 'DELETE FROM iot_codes WHERE remote_id = ?', 'i', $id);
            rbac_query($hubung, 'DELETE FROM iot_remotes WHERE id = ?', 'i', $id);
            $id = 0;
        }
    }
    header('Location: iot_tools.php' . ($id ? "?remote=$id" : ''));
    exit;
}

$remotes = rbac_query($hubung, 'SELECT id, name FROM iot_remotes WHERE owner_id = ? ORDER BY name', 'i', $owner);
$current = null;
foreach ($remotes as $remote) {
    if (!$current || (int) $remote['id'] === (int) ($_GET['remote'] ?? 0)) {
        $current = $remote;
    }
}
$learned = [];
if ($current) {
    foreach (rbac_query($hubung, 'SELECT button, code FROM iot_codes WHERE remote_id = ?', 'i', (int) $current['id']) as $row) {
        $learned[$row['button']] = true;
    }
}
$token = '<input type="hidden" name="_csrf" value="' . eh(csrf_token()) . '">';

shell_start('Tools', 'iot_tools.php');
echo '<section class="content-header" style="padding:0 0 12px"><h1>Tools</h1><p class="text-muted">Remote kawalan untuk peranti di rumah.</p></section>';
echo '<div class="alert alert-warning"><b>Mod simulasi.</b> Belum ada peranti disambung, jadi tiada isyarat dirakam atau dihantar ke kipas.</div>';
?>
<div class="card">
  <form method="post" style="display:flex;gap:8px;margin-bottom:12px">
    <?php echo $token; ?><input type="hidden" name="action" value="add">
    <input class="form-control" name="name" maxlength="40" required placeholder="Nama remote, cth: Kipas bilik">
    <button class="btn btn-primary">Tambah</button>
  </form>
  <?php foreach ($remotes as $remote) { ?>
    <a class="btn btn-sm <?php echo $remote['id'] === $current['id'] ? 'btn-primary' : 'btn-default'; ?>" href="iot_tools.php?remote=<?php echo (int) $remote['id']; ?>"><?php echo eh($remote['name']); ?></a>
  <?php } ?>
  <?php if (!$remotes) { ?><p class="text-muted">Belum ada remote.</p><?php } ?>
</div>
<?php if ($current) { ?>
<div class="card iot-remote">
  <h4><?php echo eh($current['name']); ?></h4>
  <label class="iot-mode"><input type="checkbox" id="learnMode"> Mod belajar (rakam butang)</label>
  <p class="text-muted" id="hint">Butang kelabu belum dirakam.</p>
  <div class="iot-pad">
    <?php foreach (IOT_BUTTONS as $key => $label) { ?>
      <button type="button" class="iot-key<?php echo isset($learned[$key]) ? ' on' : ''; ?>" data-key="<?php echo eh($key); ?>"><?php echo eh($label); ?></button>
    <?php } ?>
  </div>
  <form method="post" id="learnForm">
    <?php echo $token; ?><input type="hidden" name="action" value="learn"><input type="hidden" name="id" value="<?php echo (int) $current['id']; ?>">
    <input type="hidden" name="button"><input type="hidden" name="code">
  </form>
  <form method="post" style="margin-top:16px">
    <?php echo $token; ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int) $current['id']; ?>">
    <button class="btn btn-link text-danger" data-confirm="Padam remote ini?">Padam remote</button>
  </form>
</div>
<?php }
shell_end(<<<'HTML'
<script>
(function () {
  var mode = document.getElementById('learnMode');
  if (!mode) return;
  var key = 'iotLearn';
  try { mode.checked = sessionStorage.getItem(key) === '1'; } catch (e) {}
  mode.addEventListener('change', function () {
    try { sessionStorage.setItem(key, mode.checked ? '1' : '0'); } catch (e) {}
  });
  document.querySelectorAll('.iot-key').forEach(function (button) {
    button.addEventListener('click', function () {
      var name = button.textContent;
      if (!mode.checked) {
        if (!button.classList.contains('on')) {
          swal('Belum dirakam', 'Hidupkan "Mod belajar" untuk rakam butang ' + name + '.', 'info');
        } else {
          swal({ title: 'Simulasi: ' + name, text: 'Tiada isyarat dihantar ke kipas.', icon: 'success', timer: 1500, buttons: false });
        }
        return;
      }
      swal({ title: 'Rakam ' + name, text: 'Nanti: tekan butang ' + name + ' pada remote asal. Sekarang isyarat contoh akan dijana.', buttons: ['Batal', 'Rakam'] })
        .then(function (yes) {
          if (!yes) return null;
          return swal({ title: 'Uji ' + name, text: 'Kipas bertindak balas? (simulasi)', buttons: ['Tidak', 'Ya, simpan'] });
        })
        .then(function (ok) {
          if (!ok) return;
          var form = document.getElementById('learnForm');
          form.elements.button.value = button.dataset.key;
          form.elements.code.value = 'SIM-' + Math.floor(Math.random() * 0xFFFFFF).toString(16).toUpperCase().padStart(6, '0');
          form.submit();
        });
    });
  });
})();
</script>
HTML
);
