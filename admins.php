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
$admins = rbac_query($hubung, 'SELECT id, username, email FROM admin ORDER BY id');
$sites = site_names($hubung);

echo '<details class="card" id="addAdmin"><summary><span><i class="fa fa-user-plus"></i> Tambah admin</span></summary><div class="inside"><form method="post">' . csrf_field();
echo '<div class="form-group"><label>Username</label><input class="form-control" name="username" required autocomplete="off"></div>';
echo '<div class="form-group"><label>Email</label><input class="form-control" type="email" name="email" required></div>';
echo '<div class="form-group"><label>Position</label><select class="form-control" name="position">';
// Lalai kepada akses paling rendah
$options((int) (rbac_query($hubung, "SELECT id FROM positions WHERE code = 'viewer'")[0]['id'] ?? 0));
echo '</select></div><p class="hint">Kata laluan sementara akan dipaparkan sekali selepas akaun dicipta.</p><button class="btn btn-primary btn-block btn-block-xs" name="action" value="create">Cipta akaun</button></form></div></details>';

echo '<div class="form-group"><input class="form-control" type="search" data-filter=".admin-card" placeholder="Cari admin..." aria-label="Cari admin"></div>';
foreach ($admins as $admin) {
    $position = rbac_position($hubung, $admin['id']);
    $mine = site_of_admin($hubung, $admin['id']);
    $where = $position['code'] === 'engineer' || !$mine ? 'Semua site' : implode(', ', array_intersect_key($sites, array_flip($mine)));
    echo '<div class="card admin-card"><div class="person"><span class="dot">' . eh(mb_substr($admin['username'], 0, 1)) . '</span><div class="who"><strong>' . eh($admin['username']) . '</strong>' . ((int) $admin['id'] === $me ? ' (anda)' : '') . '<small>' . eh($admin['email']) . '</small><span class="chip">' . eh($position['name']) . '</span> <span class="chip"><i class="fa fa-map-marker"></i> ' . eh($where) . '</span></div></div>';
    if ((int) $admin['id'] !== $me && rbac_covers($hubung, $position)) {
        echo '<form method="post" class="actions">' . csrf_field() . '<input type="hidden" name="id" value="' . (int) $admin['id'] . '"><select name="position" class="form-control input-sm" aria-label="Position">';
        $options($position['id']);
        echo '</select><button class="btn btn-sm btn-primary" name="action" value="position">Simpan</button>';
        echo '<button class="btn btn-sm btn-default" name="action" value="reset" onclick="return confirm(\'Reset kata laluan akaun ini?\')"><i class="fa fa-key"></i> Reset</button>';
        echo '<button class="btn btn-sm btn-danger" name="action" value="delete" aria-label="Padam" onclick="return confirm(\'Padam akaun ini?\')"><i class="fa fa-trash"></i></button></form>';
    } elseif ((int) $admin['id'] === $me) {
        echo '<div class="actions"><a class="btn btn-sm btn-default" href="editprofileadmin.php">Urus profil saya</a></div>';
    }
    echo '</div>';
}
rbac_end();
