<?php
require_once __DIR__ . '/auth.php';
eaes_require('admin');
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/rbac_layout.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    admin_confirm_password($hubung);
}

$message = '';
$type = 'success';
$action = (string) ($_POST['action'] ?? '');
$position = rbac_query($hubung, "SELECT * FROM positions WHERE id = ? AND code <> 'engineer'", 'i', (int) ($_POST['id'] ?? 0))[0] ?? null;
// Borang pengesahan kata laluan membawa permission sebagai satu rentetan
$selected = array_intersect(explode(',', (string) ($_POST['permissions'] ?? '')), array_keys(EAES_PERMISSIONS));

if ($action === 'create') {
    $name = trim((string) ($_POST['name'] ?? ''));
    if ($name === '' || mb_strlen($name) > 80) {
        $message = 'Isi nama position.';
        $type = 'danger';
    } else {
        rbac_query($hubung, 'INSERT INTO positions (code, name) VALUES (?, ?)', 'ss', 'custom_' . bin2hex(random_bytes(6)), $name);
        audit_write($hubung, 'Cipta position', $name);
        $message = 'Position dicipta. Tick akses di bawah kemudian Simpan.';
    }
} elseif ($position && $action === 'save') {
    rbac_query($hubung, 'DELETE FROM position_permissions WHERE position_id = ?', 'i', (int) $position['id']);
    foreach ($selected as $permission) {
        rbac_query($hubung, 'INSERT INTO position_permissions (position_id, permission) VALUES (?, ?)', 'is', (int) $position['id'], $permission);
    }
    audit_write($hubung, 'Ubah akses position', $position['name'] . ': ' . implode(',', $selected));
    $message = 'Akses ' . $position['name'] . ' disimpan.';
} elseif ($position && $action === 'delete' && strpos($position['code'], 'custom_') === 0) {
    if (rbac_query($hubung, 'SELECT 1 FROM admin_positions WHERE position_id = ?', 'i', (int) $position['id'])) {
        $message = 'Masih ada admin guna position ini.';
        $type = 'danger';
    } else {
        rbac_query($hubung, 'DELETE FROM position_permissions WHERE position_id = ?', 'i', (int) $position['id']);
        rbac_query($hubung, 'DELETE FROM positions WHERE id = ?', 'i', (int) $position['id']);
        audit_write($hubung, 'Padam position', $position['name']);
        $message = 'Position dipadam.';
    }
}

rbac_start('Position & Akses', $message, $type);
echo '<p class="text-muted">EAES System Engineer sentiasa ada semua akses, termasuk page ini dan status sistem.</p>';
foreach (rbac_query($hubung, "SELECT * FROM positions WHERE code <> 'engineer' ORDER BY id") as $row) {
    $current = rbac_position_permissions($hubung, $row);
    echo '<div class="panel panel-default"><div class="panel-heading"><strong>' . eh($row['name']) . '</strong></div><div class="panel-body">';
    echo '<form method="post" onsubmit="this.permissions.value=[...this.querySelectorAll(\'[data-permission]:checked\')].map(i=>i.dataset.permission).join()">' . csrf_field();
    echo '<input type="hidden" name="id" value="' . (int) $row['id'] . '"><input type="hidden" name="permissions" value="' . eh(implode(',', $current)) . '">';
    foreach (EAES_PERMISSIONS as $key => $label) {
        echo '<div class="checkbox"><label><input type="checkbox" data-permission="' . eh($key) . '"' . (in_array($key, $current, true) ? ' checked' : '') . '> ' . eh($label) . '</label></div>';
    }
    echo '<button class="btn btn-primary btn-sm" name="action" value="save">Simpan</button> ';
    if (strpos($row['code'], 'custom_') === 0) {
        echo '<button class="btn btn-danger btn-sm" name="action" value="delete" onclick="return confirm(\'Padam position ini?\')">Padam</button>';
    }
    echo '</form></div></div>';
}
echo '<form method="post" class="form-inline">' . csrf_field() . '<input class="form-control" name="name" placeholder="Nama position baharu" required> <button class="btn btn-default" name="action" value="create">Tambah position</button></form>';
rbac_end();
