<?php
require_once __DIR__ . '/auth.php';
eaes_require('admin');
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/rbac_layout.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    admin_confirm_password($hubung);
}

$positions = [];
foreach (rbac_query($hubung, 'SELECT * FROM positions ORDER BY id') as $row) {
    $positions[$row['id']] = $row;
}
$me = (int) $_SESSION['id'];
$message = '';
$type = 'success';
$action = (string) ($_POST['action'] ?? '');
$id = (int) ($_POST['id'] ?? 0);
$chosen = $positions[(int) ($_POST['position'] ?? 0)] ?? null;
$target = $id ? (rbac_query($hubung, 'SELECT id, username FROM admin WHERE id = ?', 'i', $id)[0] ?? null) : null;
$mySites = site_allowed($hubung);
$outside = false;
if ($target && $mySites !== null) {
    $theirs = site_of_admin($hubung, $id);
    $outside = !$theirs || array_diff($theirs, $mySites);
}
$denied = $outside || ($target && !rbac_covers($hubung, rbac_position($hubung, $id))) || ($chosen && !rbac_covers($hubung, $chosen));

if ($action !== '' && $denied) {
    $message = 'Anda tidak boleh urus position yang lebih tinggi daripada anda.';
    $type = 'danger';
} elseif ($action === 'create') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username) || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$chosen) {
        $message = 'Isi username (3-50 huruf/nombor), email yang sah dan position.';
        $type = 'danger';
    } elseif (rbac_query($hubung, 'SELECT 1 FROM admin WHERE username = ?', 's', $username)) {
        $message = 'Username sudah digunakan.';
        $type = 'danger';
    } else {
        $temp = temp_password(12);
        rbac_query($hubung, "INSERT INTO admin (username, password, email, notel) VALUES (?, ?, ?, '')", 'sss', $username, password_hash($temp, PASSWORD_DEFAULT), $email);
        rbac_query($hubung, 'REPLACE INTO admin_positions (admin_id, position_id) VALUES (?, ?)', 'ii', mysqli_insert_id($hubung), (int) $chosen['id']);
        $newId = (int) rbac_query($hubung, 'SELECT id FROM admin WHERE username = ?', 's', $username)[0]['id'];
        foreach ($mySites ?? [] as $site) {
            rbac_query($hubung, 'INSERT IGNORE INTO admin_sites (admin_id, site_id) VALUES (?, ?)', 'ii', $newId, $site);
        }
        audit_write($hubung, 'Cipta admin', "$username ({$chosen['name']})");
        $message = "Akaun $username dicipta. Kata laluan sementara: $temp (salin sekarang, dipaparkan sekali sahaja)";
    }
} elseif ($target && $id !== $me) {
    if ($action === 'position' && $chosen) {
        rbac_query($hubung, 'REPLACE INTO admin_positions (admin_id, position_id) VALUES (?, ?)', 'ii', $id, (int) $chosen['id']);
        audit_write($hubung, 'Tukar position', "{$target['username']} -> {$chosen['name']}");
        $message = 'Position dikemaskini.';
    } elseif ($action === 'reset') {
        $temp = temp_password(12);
        rbac_query($hubung, 'UPDATE admin SET password = ? WHERE id = ?', 'si', password_hash($temp, PASSWORD_DEFAULT), $id);
        audit_write($hubung, 'Reset kata laluan admin', $target['username']);
        $message = "Kata laluan sementara {$target['username']}: $temp (dipaparkan sekali sahaja)";
    } elseif ($action === 'delete') {
        rbac_query($hubung, 'DELETE FROM admin WHERE id = ?', 'i', $id);
        rbac_query($hubung, 'DELETE FROM admin_positions WHERE admin_id = ?', 'i', $id);
        audit_write($hubung, 'Padam admin', $target['username']);
        $message = 'Akaun dipadam.';
    }
}

$allowed = array_filter($positions, function ($position) use ($hubung) {
    return rbac_covers($hubung, $position);
});
$options = function ($selected) use ($allowed) {
    foreach ($allowed as $position) {
        echo '<option value="' . (int) $position['id'] . '"' . ($position['id'] == $selected ? ' selected' : '') . '>' . eh($position['name']) . '</option>';
    }
};

rbac_start('Akaun Admin', $message, $type);
foreach (rbac_query($hubung, 'SELECT id, username, email FROM admin ORDER BY id') as $admin) {
    $position = rbac_position($hubung, $admin['id']);
    echo '<div class="panel panel-default"><div class="panel-body"><strong>' . eh($admin['username']) . '</strong> <span class="label label-primary">' . eh($position['name']) . '</span><br><span class="text-muted">' . eh($admin['email']) . '</span>';
    if ((int) $admin['id'] !== $me && rbac_covers($hubung, $position)) {
        echo '<form method="post" class="form-inline" style="margin-top:10px">' . csrf_field() . '<input type="hidden" name="id" value="' . (int) $admin['id'] . '">';
        echo '<select name="position" class="form-control input-sm">';
        $options($position['id']);
        echo '</select> <button class="btn btn-sm btn-primary" name="action" value="position">Simpan</button> ';
        echo '<button class="btn btn-sm btn-warning" name="action" value="reset" onclick="return confirm(\'Reset kata laluan akaun ini?\')">Reset</button> ';
        echo '<button class="btn btn-sm btn-danger" name="action" value="delete" onclick="return confirm(\'Padam akaun ini?\')">Padam</button></form>';
    } elseif ((int) $admin['id'] === $me) {
        echo '<br><small>Akaun anda (urus melalui halaman profil)</small>';
    }
    echo '</div></div>';
}
echo '<div class="panel panel-info"><div class="panel-heading">Tambah admin</div><div class="panel-body"><form method="post">' . csrf_field();
echo '<div class="form-group"><input class="form-control" name="username" placeholder="Username" required autocomplete="off"></div>';
echo '<div class="form-group"><input class="form-control" type="email" name="email" placeholder="Email" required></div>';
echo '<div class="form-group"><select class="form-control" name="position">';
// Lalai kepada akses paling rendah
$options((int) (rbac_query($hubung, "SELECT id FROM positions WHERE code = 'viewer'")[0]['id'] ?? 0));
echo '</select></div><button class="btn btn-primary" name="action" value="create">Cipta akaun</button></form></div></div>';
rbac_end();
