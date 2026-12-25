<?php
// Access Control: semua pengguna, akses setiap orang mengikut modul dan site, serta templat position
require_once __DIR__ . '/auth.php';
eaes_require('admin');
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/rbac_layout.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    admin_confirm_password($hubung);
}
site_setup($hubung);

$positions = [];
foreach (rbac_query($hubung, 'SELECT * FROM positions ORDER BY id') as $row) {
    $positions[$row['id']] = $row;
}
$me = (int) $_SESSION['id'];
$sites = site_names($hubung);
$mySites = site_allowed($hubung);
$mySiteNames = $mySites === null ? $sites : array_intersect_key($sites, array_flip($mySites));
$mine = rbac_permissions($hubung);
$message = '';
$type = 'success';
$action = (string) ($_POST['action'] ?? '');
$roles = ['1' => 'pelajar', '2' => 'pensyarah'];
$uid = (int) ($_GET['uid'] ?? 0);
$user = $uid && eaes_can('user.view') ? (rbac_query($hubung, 'SELECT id, username, fullname, email, level, site_id FROM (SELECT * FROM akaun WHERE level IN (1,2)) user WHERE id = ?', 'i', $uid)[0] ?? null) : null;
if ($user && (!isset($roles[$user['level']]) || ($mySites !== null && !in_array((int) $user['site_id'], $mySites, true)))) {
    $user = null;
}
$id = (int) ($_GET['id'] ?? ($_POST['id'] ?? 0));
$chosen = $positions[(int) ($_POST['position'] ?? 0)] ?? null;
$wanted = array_values(array_intersect(array_keys(EAES_PERMISSIONS), (array) ($_POST['perm'] ?? [])));
$wantedSites = array_values(array_intersect(array_keys($mySiteNames), array_map('intval', (array) ($_POST['site'] ?? []))));

// Boleh urus seseorang hanya jika akses dan sitenya tidak melebihi akses sendiri
$manageable = function ($adminId) use ($hubung, $mySites, $mine) {
    if (array_diff(rbac_admin_permissions($hubung, $adminId), $mine)) {
        return false;
    }
    if ($mySites === null) {
        return true;
    }
    $theirs = site_of_admin($hubung, $adminId);
    return $theirs && !array_diff($theirs, $mySites);
};
$target = $id ? (rbac_query($hubung, 'SELECT id, username, email FROM (SELECT * FROM akaun WHERE level = 3) admin WHERE id = ?', 'i', $id)[0] ?? null) : null;

if (in_array($action, ['uaccess', 'ureset'], true)) {
    if (!$user || !eaes_can($action === 'ureset' ? 'user.reset' : 'user.manage')) {
        $message = 'Anda tidak boleh urus akaun ini.';
        $type = 'danger';
    } elseif ($action === 'uaccess') {
        $all = rbac_role_permissions($roles[$user['level']]);
        $granted = array_values(array_intersect($all, (array) ($_POST['perm'] ?? [])));
        $site = (int) ($_POST['usite'] ?? 0);
        $site = isset($mySiteNames[$site]) ? $site : (int) $user['site_id'];
        rbac_query($hubung, 'DELETE FROM user_access WHERE user_id = ?', 'i', $uid);
        if (count($granted) < count($all)) {
            rbac_query($hubung, 'INSERT INTO user_access (user_id, permissions) VALUES (?, ?)', 'is', $uid, implode(',', $granted));
        }
        rbac_query($hubung, 'UPDATE akaun SET site_id = ? WHERE level IN (1,2) AND id = ?', 'ii', $site, $uid);
        $user['site_id'] = $site;
        audit_write($hubung, 'Ubah akses pengguna', $user['username'] . ': ' . implode(',', $granted));
        $message = 'Akses ' . $user['username'] . ' disimpan.';
    } else {
        $temp = temp_password(12);
        rbac_query($hubung, 'UPDATE akaun SET password = ? WHERE level IN (1,2) AND id = ?', 'si', password_hash($temp, PASSWORD_DEFAULT), $uid);
        audit_write($hubung, 'Reset kata laluan pengguna', $user['username']);
        $message = "Kata laluan sementara {$user['username']}: $temp (dipaparkan sekali sahaja)";
    }
} elseif ($action === 'create') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username) || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$chosen || !rbac_covers($hubung, $chosen)) {
        $message = 'Isi username (3-50 huruf/nombor), email yang sah dan position.';
        $type = 'danger';
    } elseif (rbac_query($hubung, 'SELECT 1 FROM (SELECT * FROM akaun WHERE level = 3) admin WHERE username = ?', 's', $username)) {
        $message = 'Username sudah digunakan.';
        $type = 'danger';
    } else {
        $temp = temp_password(12);
        rbac_query($hubung, "INSERT INTO akaun (username, password, email, notel, level) VALUES (?, ?, ?, '', '3')", 'sss', $username, password_hash($temp, PASSWORD_DEFAULT), $email);
        $id = (int) rbac_query($hubung, 'SELECT id FROM (SELECT * FROM akaun WHERE level = 3) admin WHERE username = ?', 's', $username)[0]['id'];
        rbac_query($hubung, 'REPLACE INTO admin_positions (admin_id, position_id) VALUES (?, ?)', 'ii', $id, (int) $chosen['id']);
        foreach ($mySites ?? [] as $site) {
            rbac_query($hubung, 'INSERT IGNORE INTO admin_sites (admin_id, site_id) VALUES (?, ?)', 'ii', $id, $site);
        }
        audit_write($hubung, 'Cipta admin', "$username ({$chosen['name']})");
        $message = "Akaun $username dicipta. Kata laluan sementara: $temp (salin sekarang, dipaparkan sekali sahaja)";
        $target = ['id' => $id, 'username' => $username, 'email' => $email];
    }
} elseif (in_array($action, ['access', 'reset', 'delete'], true) && $target) {
    if ($id === $me || !$manageable($id)) {
        $message = 'Anda tidak boleh urus akaun ini.';
        $type = 'danger';
    } elseif ($action === 'access') {
        $engineer = $chosen && $chosen['code'] === 'engineer';
        if (!$chosen || !rbac_covers($hubung, $chosen) || (!$engineer && array_diff($wanted, $mine))) {
            $message = 'Anda tidak boleh beri akses yang anda sendiri tiada.';
            $type = 'danger';
        } else {
            rbac_query($hubung, 'REPLACE INTO admin_positions (admin_id, position_id) VALUES (?, ?)', 'ii', $id, (int) $chosen['id']);
            rbac_query($hubung, 'DELETE FROM admin_access WHERE admin_id = ?', 'i', $id);
            $default = rbac_position_permissions($hubung, $chosen);
            if (!$engineer && (array_diff($wanted, $default) || array_diff($default, $wanted))) {
                rbac_query($hubung, 'INSERT INTO admin_access (admin_id, permissions) VALUES (?, ?)', 'is', $id, implode(',', $wanted));
            }
            // Admin terhad tidak boleh memberi "semua site"
            $save = $wantedSites ?: ($mySites ?? []);
            rbac_query($hubung, 'DELETE FROM admin_sites WHERE admin_id = ?', 'i', $id);
            foreach ($save as $site) {
                rbac_query($hubung, 'INSERT INTO admin_sites (admin_id, site_id) VALUES (?, ?)', 'ii', $id, (int) $site);
            }
            audit_write($hubung, 'Ubah akses admin', $target['username'] . ' -> ' . $chosen['name'] . ': ' . implode(',', $wanted));
            $message = 'Akses ' . $target['username'] . ' disimpan.';
        }
    } elseif ($action === 'reset') {
        $temp = temp_password(12);
        rbac_query($hubung, 'UPDATE akaun SET password = ? WHERE level = 3 AND id = ?', 'si', password_hash($temp, PASSWORD_DEFAULT), $id);
        audit_write($hubung, 'Reset kata laluan admin', $target['username']);
        $message = "Kata laluan sementara {$target['username']}: $temp (dipaparkan sekali sahaja)";
    } else {
        foreach (['akaun' => 'id', 'admin_positions' => 'admin_id', 'admin_access' => 'admin_id', 'admin_sites' => 'admin_id'] as $table => $column) {
            rbac_query($hubung, "DELETE FROM $table WHERE $column = ?", 'i', $id);
        }
        audit_write($hubung, 'Padam admin', $target['username']);
        $message = 'Akaun dipadam.';
        $target = null;
    }
} elseif (in_array($action, ['tpl_create', 'tpl_save', 'tpl_delete'], true)) {
    // Templat position: System Engineer sahaja
    $template = $positions[(int) ($_POST['template'] ?? 0)] ?? null;
    $name = trim((string) ($_POST['name'] ?? ''));
    if (!eaes_can('role.manage') || ($template && $template['code'] === 'engineer')) {
        $message = 'Anda tidak boleh ubah templat position.';
        $type = 'danger';
    } elseif ($action === 'tpl_create' && $name !== '' && mb_strlen($name) <= 80) {
        rbac_query($hubung, 'INSERT INTO positions (code, name) VALUES (?, ?)', 'ss', 'custom_' . bin2hex(random_bytes(6)), $name);
        audit_write($hubung, 'Cipta position', $name);
        $message = 'Position dicipta. Tetapkan aksesnya di bawah.';
    } elseif ($action === 'tpl_save' && $template) {
        rbac_query($hubung, 'DELETE FROM position_permissions WHERE position_id = ?', 'i', (int) $template['id']);
        foreach ($wanted as $permission) {
            rbac_query($hubung, 'INSERT INTO position_permissions (position_id, permission) VALUES (?, ?)', 'is', (int) $template['id'], $permission);
        }
        audit_write($hubung, 'Ubah akses position', $template['name'] . ': ' . implode(',', $wanted));
        $message = 'Templat ' . $template['name'] . ' disimpan.';
    } elseif ($action === 'tpl_delete' && $template && strpos($template['code'], 'custom_') === 0) {
        if (rbac_query($hubung, 'SELECT 1 FROM admin_positions WHERE position_id = ?', 'i', (int) $template['id'])) {
            $message = 'Masih ada admin guna position ini.';
            $type = 'danger';
        } else {
            rbac_query($hubung, 'DELETE FROM position_permissions WHERE position_id = ?', 'i', (int) $template['id']);
            rbac_query($hubung, 'DELETE FROM positions WHERE id = ?', 'i', (int) $template['id']);
            audit_write($hubung, 'Padam position', $template['name']);
            $message = 'Position dipadam.';
        }
    }
    $positions = [];
    foreach (rbac_query($hubung, 'SELECT * FROM positions ORDER BY id') as $row) {
        $positions[$row['id']] = $row;
    }
}

$grantable = array_filter($positions, function ($position) use ($hubung) {
    return rbac_covers($hubung, $position);
});

// Satu kad bagi setiap modul
$modules = function ($granted, $locked) use ($mine) {
    echo '<div class="modules">';
    foreach (EAES_MODULES as [$title, $icon, $permissions]) {
        echo '<div class="card module"><h2><i class="fa ' . $icon . '"></i> ' . eh($title) . '</h2>';
        foreach ($permissions as $permission) {
            $off = $locked || !in_array($permission, $mine, true);
            echo '<label class="switch"><span>' . eh(EAES_PERMISSIONS[$permission]) . '</span><input type="checkbox" name="perm[]" value="' . eh($permission) . '"' . (in_array($permission, $mine, true) ? ' data-mine="1"' : '') . (in_array($permission, $granted, true) ? ' checked' : '') . ($off ? ' disabled' : '') . '></label>';
        }
        echo '</div>';
    }
    echo '</div>';
};
$siteLabel = function ($adminId, $code) use ($hubung, $sites) {
    $own = site_of_admin($hubung, $adminId);
    return $code === 'engineer' || !$own ? 'Semua site' : implode(', ', array_intersect_key($sites, array_flip($own)));
};

rbac_start('Access Control', $message, $type);

if ($user) {
    // Akses seorang pensyarah atau pelajar
    $role = $roles[$user['level']];
    $edit = eaes_can('user.manage');
    $granted = rbac_user_permissions($hubung, $uid, $role);
    echo '<a class="back" href="admins.php"><i class="fa fa-arrow-left"></i> Semua pengguna</a>';
    echo '<div class="card person"><span class="dot">' . eh(mb_substr($user['fullname'] ?: $user['username'], 0, 1)) . '</span><div class="who"><strong>' . eh($user['fullname'] ?: $user['username']) . '</strong><small>' . eh($user['username'] . ' · ' . $user['email']) . '</small><span class="chip">' . ucfirst($role) . '</span></div></div>';
    echo '<form method="post" action="admins.php?uid=' . $uid . '">' . csrf_field();
    echo '<div class="card"><div class="form-group" style="margin:0"><label>System Site access</label><select class="form-control" name="usite"' . ($edit ? '' : ' disabled') . '>';
    foreach ($mySiteNames as $site => $label) {
        echo '<option value="' . (int) $site . '"' . ((int) $site === (int) $user['site_id'] ? ' selected' : '') . '>' . eh($label) . '</option>';
    }
    echo '</select><span class="help-block">Pensyarah dan pelajar berada di satu site.</span></div></div><div class="modules">';
    foreach (EAES_USER_MODULES[$role] as [$title, $icon, $permissions]) {
        echo '<div class="card module"><h2><i class="fa ' . $icon . '"></i> ' . eh($title) . '</h2>';
        foreach ($permissions as $permission) {
            echo '<label class="switch"><span>' . eh(EAES_USER_PERMISSIONS[$permission]) . '</span><input type="checkbox" name="perm[]" value="' . eh($permission) . '"' . (in_array($permission, $granted, true) ? ' checked' : '') . ($edit ? '' : ' disabled') . '></label>';
        }
        echo '</div>';
    }
    echo '</div>';
    if ($edit) {
        echo '<button class="btn btn-primary btn-block btn-block-xs" name="action" value="uaccess">Simpan akses</button>';
    }
    if (eaes_can('user.reset')) {
        echo '<div class="actions" style="margin-bottom:16px"><button class="btn btn-default" name="action" value="ureset" data-confirm="Reset kata laluan akaun ini?"><i class="fa fa-key"></i> Reset kata laluan</button></div>';
    }
    echo '</form>';
    rbac_end();
    exit;
}

if ($target) {
    // Akses seorang admin
    $position = rbac_position($hubung, $target['id']);
    $engineer = $position['code'] === 'engineer';
    $editable = (int) $target['id'] !== $me && $manageable((int) $target['id']);
    echo '<a class="back" href="admins.php"><i class="fa fa-arrow-left"></i> Semua pengguna</a>';
    echo '<div class="card person"><span class="dot">' . eh(mb_substr($target['username'], 0, 1)) . '</span><div class="who"><strong>' . eh($target['username']) . '</strong><small>' . eh($target['email']) . '</small><span class="chip">' . eh($position['name']) . '</span>' . (rbac_admin_override($hubung, $target['id']) !== null ? ' <span class="chip">Disesuaikan</span>' : '') . '</div></div>';
    if (!$editable) {
        echo '<p class="hint">' . ((int) $target['id'] === $me ? 'Ini akaun anda. Akses sendiri tidak boleh diubah.' : 'Anda tidak boleh ubah akaun ini.') . '</p>';
    }
    echo '<form method="post" action="admins.php?id=' . (int) $target['id'] . '">' . csrf_field();
    echo '<div class="card"><div class="form-group"><label>Position</label><select class="form-control" name="position" onchange="eaesPreset(this)"' . ($editable ? '' : ' disabled') . '>';
    foreach ($editable ? $grantable : [$position['id'] => $position] as $option) {
        echo '<option value="' . (int) $option['id'] . '" data-perms="' . eh(implode(',', rbac_position_permissions($hubung, $option))) . '"' . ($option['id'] == $position['id'] ? ' selected' : '') . '>' . eh($option['name']) . '</option>';
    }
    echo '</select><span class="help-block">Pilih position untuk isi akses lalai, kemudian laraskan jika perlu.</span></div>';
    $own = site_of_admin($hubung, $target['id']);
    echo '<div class="form-group" style="margin:0"><label>System Site access</label><select class="form-control" name="site[]" multiple data-placeholder="' . ($mySites === null ? 'Semua site' : 'Semua site saya') . '"' . ($editable && !$engineer ? '' : ' disabled') . '>';
    foreach ($mySiteNames as $site => $label) {
        echo '<option value="' . (int) $site . '"' . (in_array($site, $own, true) ? ' selected' : '') . '>' . eh($label) . '</option>';
    }
    echo '</select><span class="help-block">Boleh pilih lebih dari satu. Kosong bermaksud ' . ($mySites === null ? 'semua site.' : 'semua site anda.') . '</span></div></div>';
    $modules(rbac_admin_permissions($hubung, $target['id']), !$editable || $engineer);
    if ($editable) {
        echo '<button class="btn btn-primary btn-block btn-block-xs" name="action" value="access">Simpan akses</button>';
        echo '<div class="actions" style="margin-bottom:16px"><button class="btn btn-default" name="action" value="reset" data-confirm="Reset kata laluan akaun ini?"><i class="fa fa-key"></i> Reset kata laluan</button><button class="btn btn-danger" name="action" value="delete" data-confirm="Padam akaun ini?"><i class="fa fa-trash"></i> Padam akaun</button></div>';
    }
    echo '</form>';
    echo <<<'JS'
<script>
function eaesPreset(select) {
  var list = (select.options[select.selectedIndex].dataset.perms || '').split(',');
  var engineer = list.indexOf('role.manage') > -1;
  document.querySelectorAll('.module input').forEach(function (box) {
    box.checked = list.indexOf(box.value) > -1;
    box.disabled = engineer || !box.dataset.mine;
  });
  var sites = document.querySelector('select[name="site[]"]');
  sites.disabled = engineer;
}
</script>
JS;
    rbac_end();
    exit;
}

// Senarai admin
echo '<details class="card" id="addAdmin"><summary><span><i class="fa fa-user-plus"></i> Tambah admin</span></summary><div class="inside"><form method="post" action="admins.php">' . csrf_field();
echo '<div class="form-group"><label>Username</label><input class="form-control" name="username" required autocomplete="off"></div>';
echo '<div class="form-group"><label>Email</label><input class="form-control" type="email" name="email" required></div>';
echo '<div class="form-group"><label>Position</label><select class="form-control" name="position">';
// Lalai kepada akses paling rendah
$viewer = (int) (rbac_query($hubung, "SELECT id FROM positions WHERE code = 'viewer'")[0]['id'] ?? 0);
foreach ($grantable as $option) {
    echo '<option value="' . (int) $option['id'] . '"' . ($option['id'] == $viewer ? ' selected' : '') . '>' . eh($option['name']) . '</option>';
}
echo '</select></div><p class="hint">Kata laluan sementara dipaparkan sekali selepas akaun dicipta.</p><button class="btn btn-primary btn-block btn-block-xs" name="action" value="create">Cipta akaun</button></form></div></details>';

if (eaes_can('user.manage')) {
    echo '<div class="actions" style="margin-bottom:12px"><a class="btn btn-default" href="addPensyarah.php"><i class="fa fa-user-plus"></i> Tambah pensyarah</a><a class="btn btn-default" href="addPelajar.php"><i class="fa fa-user-plus"></i> Tambah pelajar</a></div>';
}
$users = eaes_can('user.view') ? rbac_query($hubung, "SELECT id, username, fullname, email, level, site_id FROM (SELECT * FROM akaun WHERE level IN (1,2)) user WHERE level IN ('1','2') ORDER BY level DESC, fullname") : [];
if ($mySites !== null) {
    $users = array_filter($users, function ($row) use ($mySites) {
        return in_array((int) $row['site_id'], $mySites, true);
    });
}
echo '<div class="form-group"><input class="form-control" type="search" data-filter=".person-row" placeholder="Cari pengguna..." aria-label="Cari pengguna"></div>';
if ($users) {
    echo '<div class="filters">';
    foreach (['' => 'Semua', 'admin' => 'Admin', 'pensyarah' => 'Pensyarah', 'pelajar' => 'Pelajar'] as $key => $label) {
        echo '<button type="button" class="chip' . ($key === '' ? ' active' : '') . '" data-role="' . $key . '" onclick="document.getElementById(\'people\').dataset.show=this.dataset.role;this.parentNode.querySelectorAll(\'.active\').forEach(function(b){b.classList.remove(\'active\')});this.classList.add(\'active\')">' . $label . '</button>';
    }
    echo '</div>';
}
echo '<div id="people" data-show="">';
foreach (rbac_query($hubung, 'SELECT id, username, email FROM (SELECT * FROM akaun WHERE level = 3) admin ORDER BY id') as $admin) {
    $position = rbac_position($hubung, $admin['id']);
    echo '<a class="card person person-row admin-card" data-r="admin" href="admins.php?id=' . (int) $admin['id'] . '"><span class="dot">' . eh(mb_substr($admin['username'], 0, 1)) . '</span><span class="who"><strong>' . eh($admin['username']) . '</strong>' . ((int) $admin['id'] === $me ? ' (anda)' : '') . '<small>' . eh($admin['email']) . '</small><span class="chip">' . eh($position['name']) . '</span> <span class="chip"><i class="fa fa-map-marker"></i> ' . eh($siteLabel($admin['id'], $position['code'])) . '</span></span><i class="fa fa-angle-right"></i></a>';
}

foreach ($users as $row) {
    $role = $roles[$row['level']];
    $name = $row['fullname'] ?: $row['username'];
    echo '<a class="card person person-row" data-r="' . $role . '" href="admins.php?uid=' . (int) $row['id'] . '"><span class="dot">' . eh(mb_substr($name, 0, 1)) . '</span><span class="who"><strong>' . eh($name) . '</strong><small>' . eh($row['username'] . ' · ' . $row['email']) . '</small><span class="chip">' . ucfirst($role) . '</span> <span class="chip"><i class="fa fa-map-marker"></i> ' . eh($sites[(int) $row['site_id']] ?? '-') . '</span></span><i class="fa fa-angle-right"></i></a>';
}
echo '</div>';

if (eaes_can('role.manage')) {
    echo '<h2 class="section-title">Templat position</h2><p class="hint">Akses lalai bagi setiap position. Admin yang sudah disesuaikan tidak berubah.</p>';
    foreach ($positions as $row) {
        if ($row['code'] === 'engineer') {
            continue;
        }
        $current = rbac_position_permissions($hubung, $row);
        echo '<details class="card template"' . ((int) ($_POST['template'] ?? 0) === (int) $row['id'] ? ' open' : '') . '><summary><span>' . eh($row['name']) . '</span><span class="chip" style="margin-left:auto">' . count(array_intersect($current, array_keys(EAES_PERMISSIONS))) . '/' . count(EAES_PERMISSIONS) . ' akses</span></summary><div class="inside"><form method="post" action="admins.php">' . csrf_field() . '<input type="hidden" name="template" value="' . (int) $row['id'] . '">';
        $modules($current, false);
        echo '<div class="actions"><button class="btn btn-primary" name="action" value="tpl_save">Simpan templat</button>';
        if (strpos($row['code'], 'custom_') === 0) {
            echo '<button class="btn btn-danger" name="action" value="tpl_delete" data-confirm="Padam position ini?">Padam</button>';
        }
        echo '</div></form></div></details>';
    }
    echo '<form method="post" action="admins.php" class="card"><div class="actions" style="margin:0">' . csrf_field() . '<input class="form-control" style="flex:1 1 180px;width:auto" name="name" placeholder="Nama position baharu" required><button class="btn btn-default" name="action" value="tpl_create">Tambah position</button></div></form>';
}
rbac_end();
