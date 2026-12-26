<?php
// Access Control: semua pengguna; setiap akaun ada role, position, system site dan akses modul
require_once __DIR__ . '/auth.php';
eaes_require('admin');
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/access_lib.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    admin_confirm_password($hubung);
}
site_setup($hubung);

$positions = all_positions($hubung);
$me = (int) $_SESSION['id'];
$sites = site_names($hubung);
$mySites = site_allowed($hubung);
$mySiteNames = $mySites === null ? $sites : array_intersect_key($sites, array_flip($mySites));
$grantablePerms = rbac_grantable($hubung);
$roles = [3 => 'admin', 2 => 'pensyarah', 1 => 'pelajar'];
$message = '';
$type = 'success';
$action = (string) ($_POST['action'] ?? '');
$find = function ($id) use ($hubung) {
    return rbac_query($hubung, 'SELECT id, username, fullname, nomatrik, email, level, site_id, image FROM akaun WHERE id = ? AND level IN (1,2,3)', 'i', (int) $id)[0] ?? null;
};

$id = (int) ($_GET['id'] ?? ($_GET['uid'] ?? ($_POST['id'] ?? 0)));
$target = $id ? $find($id) : null;
$chosen = $positions[(int) ($_POST['position'] ?? 0)] ?? null;
$wanted = array_values(array_intersect(array_keys(EAES_ALL_PERMISSIONS), (array) ($_POST['perm'] ?? [])));
$wantedSites = array_values(array_intersect(array_keys($mySiteNames), array_map('intval', (array) ($_POST['site'] ?? []))));

// Semak pilihan position, modul dan site; pulangkan mesej ralat atau null
$invalid = function ($level) use (&$chosen, &$wanted, &$wantedSites, $hubung, $grantablePerms, $mySites) {
    $engineer = $chosen && $chosen['code'] === 'engineer';
    if (!$chosen || !rbac_covers($hubung, $chosen) || ($engineer && $level !== 3) || (!$engineer && array_diff($wanted, $grantablePerms))) {
        return 'Position atau akses ini tidak boleh diberikan.';
    }
    if ($level !== 3 && !$wantedSites && $mySites === null) {
        return 'Pilih sekurang-kurangnya satu system site.';
    }
    return null;
};
// Simpan position, akses khusus dan site sesuatu akaun
$apply = function ($account) use (&$chosen, &$wanted, &$wantedSites, $hubung, $mySites) {
    $id = (int) $account['id'];
    rbac_query($hubung, 'REPLACE INTO admin_positions (admin_id, position_id) VALUES (?, ?)', 'ii', $id, (int) $chosen['id']);
    rbac_query($hubung, 'DELETE FROM admin_access WHERE admin_id = ?', 'i', $id);
    $default = rbac_position_permissions($hubung, $chosen);
    if ($chosen['code'] !== 'engineer' && (array_diff($wanted, $default) || array_diff($default, $wanted))) {
        rbac_query($hubung, 'INSERT INTO admin_access (admin_id, permissions) VALUES (?, ?)', 'is', $id, implode(',', $wanted));
    }
    // Pengguna terhad tidak boleh memberi "semua site"
    $save = $wantedSites ?: ($mySites ?? []);
    rbac_query($hubung, 'DELETE FROM admin_sites WHERE admin_id = ?', 'i', $id);
    foreach ($save as $site) {
        rbac_query($hubung, 'INSERT INTO admin_sites (admin_id, site_id) VALUES (?, ?)', 'ii', $id, (int) $site);
    }
    // Site utama pelajar/pensyarah; rekod survey ikut berpindah jika site utama dibuang
    $old = (int) $account['site_id'];
    if ((int) $account['level'] !== 3 && $save && !in_array($old, $save, true)) {
        $new = (int) $save[0];
        rbac_query($hubung, 'UPDATE akaun SET site_id = ? WHERE id = ?', 'ii', $new, $id);
        foreach (['entrance', 'ext'] as $table) {
            rbac_query($hubung, "UPDATE $table SET site_id = ? WHERE fullname = ? AND site_id = ?", 'isi', $new, $account['fullname'], $old);
        }
    }
};

if ($action === 'create') {
    $level = (int) array_search((string) ($_POST['role'] ?? ''), $roles, true);
    $username = trim((string) ($_POST['username'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $fullname = $level === 3 ? null : trim((string) ($_POST['fullname'] ?? ''));
    $allowed = $level && eaes_can($level === 3 ? 'admin.manage' : 'user.manage');
    if (!$allowed) {
        $message = 'Anda tidak boleh cipta akaun jenis ini.';
    } elseif (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username) || !filter_var($email, FILTER_VALIDATE_EMAIL) || $fullname === '') {
        $message = 'Isi username (3-50 huruf/nombor), email yang sah dan nama penuh.';
    } elseif (rbac_query($hubung, 'SELECT 1 FROM akaun WHERE username = ?', 's', $username)) {
        $message = 'Username sudah digunakan.';
    } elseif ($level !== 3 && rbac_query($hubung, 'SELECT 1 FROM akaun WHERE level IN (1,2) AND fullname = ?', 's', $fullname)) {
        $message = 'Nama penuh ini sudah digunakan.';
    } else {
        $message = (string) $invalid($level);
    }
    if ($message !== '') {
        $type = 'danger';
    } else {
        $temp = temp_password(12);
        $hash = password_hash($temp, PASSWORD_DEFAULT);
        $main = (int) ($wantedSites[0] ?? ($mySites[0] ?? 1));
        if ($level === 3) {
            rbac_query($hubung, "INSERT INTO akaun (username, password, email, notel, level, site_id) VALUES (?, ?, ?, '', '3', ?)", 'sssi', $username, $hash, $email, $main);
        } else {
            rbac_query($hubung, "INSERT INTO akaun (username, password, level, fullname, nomatrik, email, sesi, status, site_id) VALUES (?, ?, ?, ?, ?, ?, ?, '2', ?)", 'sssssssi', $username, $hash, (string) $level, $fullname, trim((string) ($_POST['matrik'] ?? '')), $email, trim((string) ($_POST['sesi'] ?? '')), $main);
        }
        $target = $find((int) (rbac_query($hubung, 'SELECT id FROM akaun WHERE username = ?', 's', $username)[0]['id'] ?? 0));
        if ($target) {
            $apply($target);
            $target = $find($target['id']);
            audit_write($hubung, 'Cipta akaun', "$username ({$roles[$level]}, {$chosen['name']})");
            $message = "Akaun $username dicipta. Kata laluan sementara: $temp (salin sekarang, dipaparkan sekali sahaja)";
        } else {
            $message = 'Akaun gagal dicipta.';
            $type = 'danger';
        }
    }
} elseif (in_array($action, ['access', 'reset', 'delete'], true) && $target) {
    $level = (int) $target['level'];
    $needed = ['access' => 'admin.manage', 'reset' => $level === 3 ? 'admin.manage' : 'user.reset', 'delete' => $level === 3 ? 'admin.manage' : 'user.delete'][$action];
    if ($id === $me || !eaes_can($needed) || !rbac_manageable($hubung, $id)) {
        $message = 'Anda tidak boleh urus akaun ini.';
        $type = 'danger';
    } elseif ($action === 'access') {
        if ($error = $invalid($level)) {
            $message = $error;
            $type = 'danger';
        } else {
            $apply($target);
            $target = $find($id);
            audit_write($hubung, 'Ubah akses', $target['username'] . ' -> ' . $chosen['name'] . ': ' . implode(',', $wanted));
            $message = 'Akses ' . $target['username'] . ' disimpan.';
        }
    } elseif ($action === 'reset') {
        $temp = temp_password(12);
        rbac_query($hubung, 'UPDATE akaun SET password = ? WHERE id = ?', 'si', password_hash($temp, PASSWORD_DEFAULT), $id);
        audit_write($hubung, 'Reset kata laluan', $target['username']);
        $message = "Kata laluan sementara {$target['username']}: $temp (dipaparkan sekali sahaja)";
    } else {
        foreach (['akaun' => 'id', 'admin_positions' => 'admin_id', 'admin_access' => 'admin_id', 'admin_sites' => 'admin_id'] as $table => $column) {
            rbac_query($hubung, "DELETE FROM $table WHERE $column = ?", 'i', $id);
        }
        audit_write($hubung, 'Padam akaun', $target['username']);
        $message = 'Akaun dipadam.';
        $target = null;
    }
}

$grantable = array_filter($positions, function ($position) use ($hubung) {
    return rbac_covers($hubung, $position);
});
$positionSelect = function ($options, $selected, $disabled) use ($hubung) {
    echo '<div class="form-group"><label>Position</label><select class="form-control" name="position" onchange="eaesPreset(this)"' . ($disabled ? ' disabled' : '') . '>';
    foreach ($options as $option) {
        echo '<option value="' . (int) $option['id'] . '" data-code="' . eh($option['code']) . '" data-perms="' . eh(implode(',', rbac_position_permissions($hubung, $option))) . '"' . ((int) $option['id'] === $selected ? ' selected' : '') . '>' . eh($option['name']) . '</option>';
    }
    echo '</select><span class="help-block">Pilih position untuk isi akses lalai, kemudian laraskan jika perlu.</span></div>';
};
$siteSelect = function ($selected, $disabled, $help) use ($mySiteNames) {
    echo '<div class="form-group" style="margin:0"><label>System Site access</label><select class="form-control" name="site[]" multiple data-placeholder="Pilih site"' . ($disabled ? ' disabled' : '') . '>';
    foreach ($mySiteNames as $site => $label) {
        echo '<option value="' . (int) $site . '"' . (in_array((int) $site, $selected, true) ? ' selected' : '') . '>' . eh($label) . '</option>';
    }
    echo '</select><span class="help-block">' . $help . ' Tambah site baharu di tab Site.</span></div>';
};
$script = <<<'JS'
<script>
function eaesPreset(select) {
  var form = select.form, option = select.options[select.selectedIndex];
  var list = (option.dataset.perms || '').split(','), engineer = option.dataset.code === 'engineer';
  form.querySelectorAll('.module input').forEach(function (box) {
    box.checked = list.indexOf(box.value) > -1;
    box.disabled = engineer || !box.dataset.mine;
  });
  form.querySelector('select[name="site[]"]').disabled = engineer;
}
function eaesRole(select) {
  var form = select.form, admin = select.value === 'admin';
  form.querySelectorAll('.not-admin').forEach(function (box) { box.hidden = admin; });
  form.fullname.required = !admin;
  var position = form.position, code = { admin: 'viewer', pensyarah: 'lecturer', pelajar: 'student' }[select.value];
  Array.prototype.forEach.call(position.options, function (o) {
    o.disabled = o.dataset.code === 'engineer' && !admin;
    if (o.dataset.code === code) position.value = o.value;
  });
  if (window.jQuery) jQuery(position).trigger('change.select2');
  eaesPreset(position);
}
</script>
JS;

rbac_start('Access Control', $message, $type);

if ($target) {
    $level = (int) $target['level'];
    $position = rbac_position($hubung, $target['id']);
    $engineer = $position['code'] === 'engineer';
    $editable = (int) $target['id'] !== $me && rbac_manageable($hubung, $target['id']);
    $name = $target['fullname'] ?: $target['username'];
    echo '<a class="back" href="admins.php"><i class="fa fa-arrow-left"></i> Semua pengguna</a>';
    echo '<div class="card person">' . person_dot($target['image'], $name) . '<div class="who"><strong>' . eh($name) . '</strong><small>' . eh($target['username'] . ' · ' . $target['email']) . '</small><span class="chip">' . ucfirst($roles[$level]) . '</span> <span class="chip">' . eh($position['name']) . '</span>' . (!$engineer && rbac_admin_override($hubung, $target['id']) !== null ? ' <span class="chip">Disesuaikan</span>' : '') . '</div></div>';
    if (!$editable) {
        echo '<p class="hint">' . ((int) $target['id'] === $me ? 'Ini akaun anda. Akses sendiri tidak boleh diubah.' : 'Anda tidak boleh ubah akaun ini.') . '</p>';
    }
    echo '<form method="post" action="admins.php?id=' . (int) $target['id'] . '">' . csrf_field() . '<div class="card">';
    $options = $editable ? array_filter($grantable, function ($p) use ($level) {
        return $level === 3 || $p['code'] !== 'engineer';
    }) : [$position];
    $positionSelect($options, (int) $position['id'], !$editable);
    $siteSelect(site_of_account($hubung, $target['id']), !$editable || $engineer, $level === 3 ? 'Boleh pilih lebih dari satu. Kosong bermaksud semua site.' : 'Boleh pilih lebih dari satu.');
    echo '</div>';
    module_cards($hubung, rbac_admin_permissions($hubung, $target['id']), !$editable || $engineer);
    if ($editable) {
        echo '<button class="btn btn-primary btn-block btn-block-xs" name="action" value="access">Simpan akses</button><div class="actions" style="margin-bottom:16px">';
        if (eaes_can($level === 3 ? 'admin.manage' : 'user.reset')) {
            echo '<button class="btn btn-default" name="action" value="reset" data-confirm="Reset kata laluan akaun ini?"><i class="fa fa-key"></i> Reset kata laluan</button>';
        }
        if (eaes_can($level === 3 ? 'admin.manage' : 'user.delete')) {
            echo '<button class="btn btn-danger" name="action" value="delete" data-confirm="Padam akaun ini?"><i class="fa fa-trash"></i> Padam akaun</button>';
        }
        echo '</div>';
    }
    echo '</form>' . $script;
    rbac_end();
    exit;
}

if (defined('EAES_ADD_USER')) {
    // Borang tambah pengguna: satu untuk semua role
    $creatable = array_merge(eaes_can('user.manage') ? ['pelajar' => 'Pelajar', 'pensyarah' => 'Pensyarah'] : [], ['admin' => 'Admin']);
    $old = function ($field) {
        return eh((string) ($_POST[$field] ?? ''));
    };
    $first = isset($creatable[$_POST['role'] ?? '']) ? $_POST['role'] : (string) array_key_first($creatable);
    $codes = ['admin' => 'viewer', 'pensyarah' => 'lecturer', 'pelajar' => 'student'];
    $preset = null;
    foreach ($grantable as $option) {
        if ($option['code'] === $codes[$first]) {
            $preset = $option;
        }
    }
    $preset = $preset ?? reset($grantable);
    $failed = $action === 'create';
    if ($failed && $chosen) {
        $preset = $chosen;
    }
    $hidden = $first === 'admin' ? ' hidden' : '';
    echo '<a class="back" href="admins.php"><i class="fa fa-arrow-left"></i> Semua pengguna</a><div class="card" id="addUser"><h2><i class="fa fa-user-plus"></i> Tambah user</h2><form method="post" action="user_add.php">' . csrf_field();
    echo '<div class="form-group"><label>Role</label><select class="form-control" name="role" onchange="eaesRole(this)">';
    foreach ($creatable as $value => $label) {
        echo '<option value="' . $value . '"' . ($value === $first ? ' selected' : '') . '>' . $label . '</option>';
    }
    echo '</select></div><div class="form-group"><label>Username</label><input class="form-control" name="username" value="' . $old('username') . '" required autocomplete="off"></div>';
    echo '<div class="form-group"><label>Email</label><input class="form-control" type="email" name="email" value="' . $old('email') . '" required></div>';
    echo '<div class="not-admin"' . $hidden . '><div class="form-group"><label>Nama penuh</label><input class="form-control" name="fullname" value="' . $old('fullname') . '"' . ($hidden ? '' : ' required') . '></div><div class="form-group"><label>No. matrik / staf</label><input class="form-control" name="matrik" value="' . $old('matrik') . '"></div><div class="form-group"><label>Sesi</label><input class="form-control" name="sesi" value="' . $old('sesi') . '"></div></div>';
    $positionSelect($grantable, (int) $preset['id'], false);
    $siteSelect($failed ? $wantedSites : array_slice(array_keys($mySiteNames), 0, 1), false, 'Boleh pilih lebih dari satu.');
    echo '<h2 class="section-title">Akses modul</h2>';
    module_cards($hubung, $failed ? $wanted : rbac_position_permissions($hubung, $preset), false);
    echo '<p class="hint">Kata laluan sementara dipaparkan sekali selepas akaun dicipta.</p><button class="btn btn-primary btn-block btn-block-xs" name="action" value="create">Cipta akaun</button></form></div>' . $script;
    rbac_end();
    exit;
}

echo '<div class="title-w-btn"><h2>Senarai user</h2><a class="btn btn-primary btn-sm" href="user_add.php"><i class="fa fa-user-plus"></i> Tambah user</a></div>';
$accounts = rbac_query($hubung, 'SELECT id, username, fullname, email, level, site_id, image FROM akaun WHERE level IN (1,2,3) ORDER BY level DESC, fullname, username');
$rows = [];
foreach ($accounts as $row) {
    if ((int) $row['level'] !== 3 && !eaes_can('user.view')) {
        continue;
    }
    $own = site_of_account($hubung, $row['id']);
    if ((int) $row['level'] !== 3 && $mySites !== null && !array_intersect($own, $mySites)) {
        continue;
    }
    $rows[] = $row + ['sites' => $own];
}
echo '<div class="form-group"><input class="form-control" type="search" data-filter=".person-row" placeholder="Cari pengguna..." aria-label="Cari pengguna"></div><div class="filters">';
foreach (['' => 'Semua', 'admin' => 'Admin', 'pensyarah' => 'Pensyarah', 'pelajar' => 'Pelajar'] as $key => $label) {
    echo '<button type="button" class="chip' . ($key === '' ? ' active' : '') . '" data-role="' . $key . '" onclick="document.getElementById(\'people\').dataset.show=this.dataset.role;this.parentNode.querySelectorAll(\'.active\').forEach(function(b){b.classList.remove(\'active\')});this.classList.add(\'active\')">' . $label . '</button>';
}
echo '</div><div id="people" data-show="">';
foreach ($rows as $row) {
    $role = $roles[(int) $row['level']];
    $name = $row['fullname'] ?: $row['username'];
    $position = rbac_position($hubung, $row['id']);
    $where = $position['code'] === 'engineer' || !$row['sites'] ? 'Semua site' : implode(', ', array_intersect_key($sites, array_flip($row['sites'])));
    echo '<a class="card person person-row" data-r="' . $role . '" href="admins.php?id=' . (int) $row['id'] . '">' . person_dot($row['image'], $name) . '<span class="who"><strong>' . eh($name) . '</strong>' . ((int) $row['id'] === $me ? ' (anda)' : '') . '<small>' . eh($row['username'] . ' · ' . $row['email']) . '</small><span class="chip">' . ucfirst($role) . '</span> <span class="chip">' . eh($position['name']) . '</span> <span class="chip"><i class="fa fa-map-marker"></i> ' . eh($where) . '</span></span><i class="fa fa-angle-right"></i></a>';
}
echo '</div>';
rbac_end();
