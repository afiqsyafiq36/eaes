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
echo '<p class="hint">Pengguna yang tidak disesuaikan terus ikut position. Butang Sync menetapkan semula pengguna yang disesuaikan.</p>';
foreach ($positions as $row) {
    if ($row['code'] === 'engineer') {
        continue;
    }
    $current = rbac_position_permissions($hubung, $row);
    $stats = rbac_query($hubung, 'SELECT COUNT(*) AS n, COUNT(x.admin_id) AS custom FROM admin_positions p JOIN akaun a ON a.id = p.admin_id LEFT JOIN admin_access x ON x.admin_id = p.admin_id WHERE p.position_id = ?', 'i', (int) $row['id'])[0];
    echo '<details class="card template"' . ((int) ($_POST['template'] ?? 0) === (int) $row['id'] ? ' open' : '') . '><summary><span>' . eh($row['name']) . '</span><span class="chip" style="margin-left:auto">' . (int) $stats['n'] . ' pengguna</span></summary><div class="inside"><form method="post" action="positions.php">' . csrf_field() . '<input type="hidden" name="template" value="' . (int) $row['id'] . '">';
    echo '<p class="hint">' . count($current) . '/' . count(EAES_ALL_PERMISSIONS) . ' akses · ' . (int) $stats['custom'] . ' pengguna disesuaikan</p>';
    module_cards($hubung, $current, false);
    echo '<div class="actions"><button class="btn btn-primary" name="action" value="save">Simpan</button>';
    echo '<button class="btn btn-default" name="action" value="save_sync" data-confirm="Simpan dan sync semua ' . (int) $stats['n'] . ' pengguna position ini? Akses yang disesuaikan akan dibuang."><i class="fa fa-refresh"></i> Simpan &amp; sync semua</button>';
    if (strpos($row['code'], 'custom_') === 0) {
        echo '<button class="btn btn-danger" name="action" value="delete" data-confirm="Padam position ini?">Padam</button>';
    }
    echo '</div></form></div></details>';
}
echo '<form method="post" action="positions.php" class="card"><div class="actions" style="margin:0">' . csrf_field() . '<input class="form-control" style="flex:1 1 180px;width:auto" name="name" placeholder="Nama position baharu" required><button class="btn btn-default" name="action" value="create">Tambah position</button></div></form>';
rbac_end();
