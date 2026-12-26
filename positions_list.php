<?php
// Position: akses modul bagi setiap position, dan sync kepada semua pengguna position itu
require_once __DIR__ . '/auth.php';
eaes_require('admin');
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/access_lib.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    admin_confirm_password($hubung);
}

$positions = all_positions($hubung);
$message = '';
$type = 'success';
$action = (string) ($_POST['action'] ?? '');
$template = $positions[(int) ($_POST['template'] ?? 0)] ?? null;
$name = trim((string) ($_POST['name'] ?? ''));
$wanted = array_values(array_intersect(array_keys(EAES_ALL_PERMISSIONS), (array) ($_POST['perm'] ?? [])));
$builtin = EAES_DEFAULT_POSITION;

// Buang akses khusus supaya semua pengguna position ini ikut templat
$sync = function ($position) use ($hubung) {
    $count = (int) rbac_query($hubung, 'SELECT COUNT(*) AS n FROM admin_positions p JOIN akaun a ON a.id = p.admin_id WHERE p.position_id = ?', 'i', (int) $position['id'])[0]['n'];
    rbac_query($hubung, 'DELETE FROM admin_access WHERE admin_id IN (SELECT admin_id FROM admin_positions WHERE position_id = ?)', 'i', (int) $position['id']);
    audit_write($hubung, 'Sync position', $position['name'] . " ($count pengguna)");
    return $count;
};

if ($action === 'create') {
    if ($name === '' || mb_strlen($name) > 80) {
        $message = 'Isi nama position.';
        $type = 'danger';
    } else {
        rbac_query($hubung, 'INSERT INTO positions (code, name) VALUES (?, ?)', 'ss', 'custom_' . bin2hex(random_bytes(6)), $name);
        audit_write($hubung, 'Cipta position', $name);
        $message = 'Position dicipta. Tetapkan aksesnya di bawah.';
    }
} elseif ($template && $template['code'] !== 'engineer') {
    if ($action === 'save' || $action === 'save_sync') {
        rbac_query($hubung, 'DELETE FROM position_permissions WHERE position_id = ?', 'i', (int) $template['id']);
        foreach ($wanted as $permission) {
            rbac_query($hubung, 'INSERT INTO position_permissions (position_id, permission) VALUES (?, ?)', 'is', (int) $template['id'], $permission);
        }
        audit_write($hubung, 'Ubah akses position', $template['name'] . ': ' . implode(',', $wanted));
        $message = 'Position ' . $template['name'] . ' disimpan.';
        if ($action === 'save_sync') {
            $message .= ' ' . $sync($template) . ' pengguna disync.';
        }
    } elseif ($action === 'delete' && strpos($template['code'], 'custom_') === 0) {
        if (rbac_query($hubung, 'SELECT 1 FROM admin_positions p JOIN akaun a ON a.id = p.admin_id WHERE p.position_id = ?', 'i', (int) $template['id'])) {
            $message = 'Masih ada pengguna guna position ini.';
            $type = 'danger';
        } else {
            rbac_query($hubung, 'DELETE FROM position_permissions WHERE position_id = ?', 'i', (int) $template['id']);
            rbac_query($hubung, 'DELETE FROM positions WHERE id = ?', 'i', (int) $template['id']);
            audit_write($hubung, 'Padam position', $template['name']);
            $message = 'Position dipadam.';
        }
    }
}
$positions = all_positions($hubung);
// Pastikan setiap akaun sudah ada position supaya kiraan tepat
foreach (rbac_query($hubung, 'SELECT id FROM akaun WHERE level IN (1,2,3)') as $account) {
    rbac_position($hubung, $account['id']);
}

rbac_start('Position', $message, $type);
?>
<div class="card">
  <div class="title-w-btn">
    <h2>Senarai position</h2>
    <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#addPosition"><i class="fa fa-plus"></i> Tambah position</button>
  </div>
  <p class="hint">Tekan nama position untuk tetapkan akses. Khas = user yang aksesnya disesuaikan.</p>
  <div class="table-responsive">
    <table class="table table-bordered table-striped table-condensed table-hover" id="positionTable" width="100%">
      <thead><tr><th>No.</th><th>Position</th><th>Akses</th><th>User</th><th title="Disesuaikan">Khas</th></tr></thead>
      <tbody></tbody>
    </table>
  </div>
</div>

<div class="modal fade" id="addPosition" tabindex="-1" role="dialog"><div class="modal-dialog"><form method="post" action="positions_list.php" class="modal-content">
  <?php echo csrf_field(); ?>
  <div class="modal-header"><button type="button" class="close" data-dismiss="modal">&times;</button><h4 class="modal-title">Tambah position</h4></div>
  <div class="modal-body"><div class="form-group"><label>Nama position</label><input class="form-control" name="name" maxlength="80" required></div></div>
  <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Batal</button><button class="btn btn-primary" name="action" value="create">Tambah</button></div>
</form></div></div>

<div class="modal fade" id="editPosition" tabindex="-1" role="dialog"><div class="modal-dialog"><form method="post" action="positions_list.php" class="modal-content">
  <?php echo csrf_field(); ?><input type="hidden" name="template">
  <div class="modal-header"><button type="button" class="close" data-dismiss="modal">&times;</button><h4 class="modal-title"></h4><small class="text-muted"></small></div>
  <div class="modal-body"><?php module_cards($hubung, [], false); ?></div>
  <div class="modal-footer">
    <button class="btn btn-danger pull-left" name="action" value="delete" data-confirm="Padam position ini?">Padam</button>
    <button class="btn btn-default" name="action" value="save_sync" data-confirm="Simpan dan sync semua user position ini? Akses yang disesuaikan akan dibuang."><i class="fa fa-refresh"></i> Simpan &amp; sync</button>
    <button class="btn btn-primary" name="action" value="save">Simpan</button>
  </div>
</form></div></div>
<?php
ob_start(); ?>
<script src="./adminlte/bower_components/datatables.net/js/jquery.dataTables.min.js"></script>
<script src="./adminlte/bower_components/datatables.net-bs/js/dataTables.bootstrap.min.js"></script>
<script>
$(function () {
  $('#positionTable').DataTable({
    serverSide: true,
    processing: true,
    autoWidth: false,
    pageLength: 15,
    lengthMenu: [15, 25, 50, 100],
    ajax: 'positions_list_datatable.php',
    order: [[0, 'asc']],
    language: {
      lengthMenu: 'Papar _MENU_ rekod', search: 'Cari:', zeroRecords: 'Tiada rekod', processing: 'Memuatkan...',
      info: '_START_ - _END_ daripada _TOTAL_', infoEmpty: '0 rekod', infoFiltered: '(ditapis daripada _MAX_)',
      paginate: { previous: '‹', next: '›' }
    }
  });
  // Klik position: isi modal dengan akses templat semasa
  $('#positionTable').on('click', '.open-position', function (event) {
    event.preventDefault();
    var data = this.dataset, modal = $('#editPosition'), granted = data.perms.split(',');
    modal.find('input[name=template]').val(data.id);
    modal.find('.modal-title').text(data.name);
    modal.find('.modal-header small').text(data.users + ' user · ' + data.custom + ' disesuaikan');
    modal.find('.module input').each(function () { this.checked = granted.indexOf(this.value) > -1; });
    modal.find('button[value=delete]').toggle(data.custom_position === '1');
    modal.modal('show');
  });
});
</script>
<?php
shell_end(ob_get_clean());
