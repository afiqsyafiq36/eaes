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
} elseif ($action === 'users') {
    $moved = 0;
    foreach (rbac_query($hubung, 'SELECT id, fullname, site_id FROM (SELECT * FROM akaun WHERE level IN (1,2)) user') as $user) {
        $site = (int) ($_POST['u_' . $user['id']] ?? 0);
        if (isset($names[$site]) && $site !== (int) $user['site_id']) {
            rbac_query($hubung, 'UPDATE akaun SET site_id = ? WHERE level IN (1,2) AND id = ?', 'ii', $site, (int) $user['id']);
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
$section = function ($title, $count, $open) {
    echo '<details class="card"' . ($open ? ' open' : '') . '><summary><span>' . $title . '</span><span class="chip" style="margin-left:auto">' . $count . '</span></summary><div class="inside">';
};
$picker = function ($name, $choices, $selected) {
    echo '<select class="form-control input-sm" name="' . $name . '">';
    foreach ($choices as $value => $label) {
        echo '<option value="' . $value . '"' . ($value === $selected ? ' selected' : '') . '>' . eh($label) . '</option>';
    }
    echo '</select>';
};

$section('<i class="fa fa-map-marker"></i> Senarai site', count($names), in_array($action, ['', 'create', 'rename', 'delete'], true));
foreach ($names as $site => $label) {
    echo '<form method="post" class="row-line">' . csrf_field() . '<input type="hidden" name="id" value="' . $site . '"><input class="form-control input-sm grow" name="name" value="' . eh($label) . '" required aria-label="Nama site">';
    echo '<button class="btn btn-sm btn-default" name="action" value="rename">Simpan</button>';
    if ($site !== 1) {
        echo '<button class="btn btn-sm btn-danger" name="action" value="delete" aria-label="Padam" data-confirm="Padam site ini?"><i class="fa fa-trash"></i></button>';
    }
    echo '</form>';
}
echo '<form method="post" class="actions">' . csrf_field() . '<input class="form-control" style="flex:1 1 180px;width:auto" name="name" placeholder="Nama site baharu" required><button class="btn btn-primary" name="action" value="create">Tambah site</button></form></div></details>';

$courses = rbac_query($hubung, 'SELECT idkursus, kodkursus, namakursus, site_id FROM kursus ORDER BY kodkursus');
$section('<i class="fa fa-book"></i> Site kursus', count($courses), $action === 'courses');
echo '<input class="form-control" type="search" data-filter=".course-row" placeholder="Cari kursus..." aria-label="Cari kursus"><form method="post">' . csrf_field();
foreach ($courses as $course) {
    echo '<div class="row-line course-row"><div class="grow">' . eh($course['kodkursus']) . '<small>' . eh($course['namakursus']) . '</small></div>';
    $picker('k_' . (int) $course['idkursus'], [0 => 'Semua site'] + $names, (int) $course['site_id']);
    echo '</div>';
}
echo '<div class="actions"><button class="btn btn-primary" name="action" value="courses">Simpan site kursus</button></div></form></div></details>';

$users = rbac_query($hubung, 'SELECT id, fullname, level, site_id FROM (SELECT * FROM akaun WHERE level IN (1,2)) user ORDER BY fullname');
$section('<i class="fa fa-users"></i> Site pengguna', count($users), $action === 'users');
echo '<input class="form-control" type="search" data-filter=".user-row" placeholder="Cari nama..." aria-label="Cari pengguna"><form method="post">' . csrf_field();
foreach ($users as $user) {
    echo '<div class="row-line user-row"><div class="grow">' . eh($user['fullname']) . '<small>' . ($user['level'] == '1' ? 'Pelajar' : 'Pensyarah') . '</small></div>';
    $picker('u_' . (int) $user['id'], $names, (int) $user['site_id']);
    echo '</div>';
}
echo '<div class="actions"><button class="btn btn-primary" name="action" value="users">Simpan site pengguna</button></div></form></div></details>';
rbac_end();
