<?php
// Hubungkan atau putuskan akaun Google untuk admin yang sedang log masuk
require_once __DIR__ . '/auth.php';
eaes_require('admin');
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/login_extras.php';
admin_confirm_password($hubung);
google_admin_table($hubung);
$admin_id = (int) $_SESSION['id'];
$message = '';
$type = 'success';

if (isset($_POST['unlink'])) {
    remember_query($hubung, 'DELETE FROM google_admin_links WHERE admin_id = ?', 'i', $admin_id);
    $message = 'Hubungan akaun Google telah diputuskan.';
} elseif (!empty($_POST['credential'])) {
    $claims = google_verify($_POST['credential']);
    if ($claims) {
        google_admin_link($hubung, $admin_id, $claims);
        $message = 'Akaun Google berjaya dihubungkan.';
    } else {
        $message = 'Pengesahan Google gagal. Sila cuba lagi.';
        $type = 'error';
    }
}

$link = remember_query($hubung, 'SELECT * FROM google_admin_links WHERE admin_id = ?', 'i', $admin_id);
if ($link && !google_admin_account($hubung, ['sub' => $link['google_sub']])) {
    $link = null;
}

require_once __DIR__ . '/auth_layout.php';
auth_start('Akaun Google', 'Akaun Google admin', 'Hubungkan akaun Google supaya boleh log masuk tanpa menaip kata laluan.', 'Administrator');
auth_flash($message, $type);
if ($link) {
    echo '<p>Dihubungkan dengan <strong>' . eh($link['email']) . '</strong></p>';
    echo '<form method="post">' . csrf_field() . '<button type="submit" class="btn" name="unlink" value="1">Putuskan hubungan</button></form>';
} elseif (google_on()) {
    echo '<p>Pilih akaun Google yang dilindungi 2-Step Verification.</p>';
    google_button('google_admin.php', false);
} else {
    echo '<p>Log masuk Google belum dikonfigurasi (auth_config.php).</p>';
}
echo '<div class="links"><a href="editprofileadmin.php">← Kembali ke profil</a></div>';
auth_end();
