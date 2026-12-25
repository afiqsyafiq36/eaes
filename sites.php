<?php
require_once __DIR__ . '/auth.php';
eaes_require('admin');
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/rbac_layout.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    admin_confirm_password($hubung);
}
site_setup($hubung);

$message = '';
$type = 'success';
$action = (string) ($_POST['action'] ?? '');
$names = site_names($hubung);
$name = trim((string) ($_POST['name'] ?? ''));
$id = (int) ($_POST['id'] ?? 0);

if ($action === 'create' || $action === 'rename') {
    if ($name === '' || mb_strlen($name) > 80 || in_array(mb_strtolower($name), array_map('mb_strtolower', $names), true)) {
        $message = 'Isi nama site yang belum digunakan.';
        $type = 'danger';
    } elseif ($action === 'create') {
        rbac_query($hubung, 'INSERT INTO sites (name) VALUES (?)', 's', $name);
        audit_write($hubung, 'Tambah site', $name);
        $message = 'Site ditambah.';
    } elseif (isset($names[$id])) {
        rbac_query($hubung, 'UPDATE sites SET name = ? WHERE id = ?', 'si', $name, $id);
        audit_write($hubung, 'Tukar nama site', "{$names[$id]} -> $name");
        $message = 'Nama site dikemaskini.';
    }
} elseif ($action === 'delete' && $id !== 1 && isset($names[$id])) {
    $used = 0;
    foreach (['user', 'entrance', 'ext', 'admin_sites', 'kursus'] as $table) {
        $used += (int) rbac_query($hubung, "SELECT COUNT(*) AS n FROM $table WHERE site_id = ?", 'i', $id)[0]['n'];
    }
    if ($used) {
        $message = 'Site ini masih digunakan.';
        $type = 'danger';
    } else {
        rbac_query($hubung, 'DELETE FROM sites WHERE id = ?', 'i', $id);
        audit_write($hubung, 'Padam site', $names[$id]);
        $message = 'Site dipadam.';
    }
} elseif ($action === 'admins') {
    foreach (rbac_query($hubung, 'SELECT id FROM admin') as $admin) {
        rbac_query($hubung, 'DELETE FROM admin_sites WHERE admin_id = ?', 'i', (int) $admin['id']);
        foreach (array_keys($names) as $site) {
            if (!empty($_POST["a_{$admin['id']}_$site"])) {
                rbac_query($hubung, 'INSERT INTO admin_sites (admin_id, site_id) VALUES (?, ?)', 'ii', (int) $admin['id'], $site);
            }
        }
    }
    audit_write($hubung, 'Ubah site admin');
    $message = 'Akses site admin disimpan.';
} elseif ($action === 'users') {
    $moved = 0;
    foreach (rbac_query($hubung, 'SELECT id, fullname, site_id FROM user') as $user) {
        $site = (int) ($_POST['u_' . $user['id']] ?? 0);
        if (isset($names[$site]) && $site !== (int) $user['site_id']) {
            rbac_query($hubung, 'UPDATE user SET site_id = ? WHERE id = ?', 'ii', $site, (int) $user['id']);
            // Rekod survey (dikaitkan ikut nama) turut berpindah
            rbac_query($hubung, 'UPDATE entrance SET site_id = ? WHERE fullname = ?', 'is', $site, $user['fullname']);
            rbac_query($hubung, 'UPDATE ext SET site_id = ? WHERE fullname = ?', 'is', $site, $user['fullname']);
            $moved++;
        }
    }
    audit_write($hubung, 'Pindah site pengguna', "$moved pengguna");
    $message = "$moved pengguna dipindahkan.";
}
if ($action === 'courses') {
    foreach (rbac_query($hubung, 'SELECT idkursus FROM kursus') as $course) {
        $site = (int) ($_POST['k_' . $course['idkursus']] ?? -1);
        if ($site === 0 || isset($names[$site])) {
            rbac_query($hubung, 'UPDATE kursus SET site_id = ? WHERE idkursus = ?', 'ii', $site, (int) $course['idkursus']);
        }
    }
    audit_write($hubung, 'Ubah site kursus');
    $message = 'Site kursus disimpan.';
}
$names = site_names($hubung);

rbac_start('Site', $message, $type);
foreach ($names as $site => $label) {
    echo '<form method="post" class="form-inline" style="margin-bottom:8px">' . csrf_field() . '<input type="hidden" name="id" value="' . $site . '"><input class="form-control input-sm" name="name" value="' . eh($label) . '" required> ';
    echo '<button class="btn btn-sm btn-default" name="action" value="rename">Tukar nama</button> ';
    if ($site !== 1) {
        echo '<button class="btn btn-sm btn-danger" name="action" value="delete" onclick="return confirm(\'Padam site ini?\')">Padam</button>';
    }
    echo '</form>';
}
echo '<form method="post" class="form-inline">' . csrf_field() . '<input class="form-control" name="name" placeholder="Nama site baharu" required> <button class="btn btn-primary" name="action" value="create">Tambah site</button></form>';

echo '<h3>Akses admin</h3><p class="text-muted">Tiada tick bermaksud semua site. System Engineer sentiasa nampak semua.</p><form method="post">' . csrf_field();
foreach (rbac_query($hubung, 'SELECT id, username FROM admin ORDER BY id') as $admin) {
    if (rbac_position($hubung, $admin['id'])['code'] === 'engineer') {
        continue;
    }
    $mine = site_of_admin($hubung, $admin['id']);
    echo '<div class="panel panel-default"><div class="panel-body"><strong>' . eh($admin['username']) . '</strong><br>';
    foreach ($names as $site => $label) {
        echo '<label class="checkbox-inline"><input type="checkbox" value="1" name="a_' . (int) $admin['id'] . '_' . $site . '"' . (in_array($site, $mine, true) ? ' checked' : '') . '> ' . eh($label) . '</label>';
    }
    echo '</div></div>';
}
echo '<button class="btn btn-primary" name="action" value="admins">Simpan akses admin</button></form>';

echo '<h3>Site kursus</h3><form method="post">' . csrf_field() . '<table class="table table-condensed">';
foreach (rbac_query($hubung, 'SELECT idkursus, kodkursus, namakursus, site_id FROM kursus ORDER BY kodkursus') as $course) {
    echo '<tr><td>' . eh($course['kodkursus']) . '<br><small class="text-muted">' . eh($course['namakursus']) . '</small></td><td><select class="form-control input-sm" name="k_' . (int) $course['idkursus'] . '">';
    foreach ([0 => 'Semua site'] + $names as $site => $label) {
        echo '<option value="' . $site . '"' . ($site === (int) $course['site_id'] ? ' selected' : '') . '>' . eh($label) . '</option>';
    }
    echo '</select></td></tr>';
}
echo '</table><button class="btn btn-primary" name="action" value="courses">Simpan site kursus</button></form>';

echo '<h3>Site pengguna</h3><form method="post">' . csrf_field() . '<table class="table table-condensed">';
foreach (rbac_query($hubung, 'SELECT id, fullname, level, site_id FROM user ORDER BY fullname') as $user) {
    echo '<tr><td>' . eh($user['fullname']) . '<br><small class="text-muted">' . ($user['level'] == '1' ? 'Pelajar' : 'Pensyarah') . '</small></td><td><select class="form-control input-sm" name="u_' . (int) $user['id'] . '">';
    foreach ($names as $site => $label) {
        echo '<option value="' . $site . '"' . ($site === (int) $user['site_id'] ? ' selected' : '') . '>' . eh($label) . '</option>';
    }
    echo '</select></td></tr>';
}
echo '</table><button class="btn btn-primary" name="action" value="users">Simpan site pengguna</button></form>';
rbac_end();
