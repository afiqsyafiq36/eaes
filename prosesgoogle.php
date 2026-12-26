<?php
require_once __DIR__ . '/auth.php';
require_post();
csrf_check();
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/login_extras.php';
require_once __DIR__ . '/login_session.php';

$claims = google_verify($_POST['credential'] ?? '');
// Admin mesti dihubungkan dahulu dari profil; pelajar/pensyarah dipadankan ikut email
$type = 'admin';
$account = $claims ? google_admin_account($hubung, $claims) : null;
if ($claims && !$account) {
    $type = 'user';
    $account = google_account($hubung, $claims);
    if ($account && !in_array($account['level'], ['1', '2'])) {
        $account = null;
    }
}
if (!$account) {
    $_SESSION['reset_flash'] = $claims
        ? 'Akaun Google ini belum berdaftar. Daftar di bawah. (Admin: hubungkan Google dari page profil.)'
        : 'Log masuk Google gagal. Sila cuba lagi atau guna username.';
    $_SESSION['reset_flash_type'] = 'error';
    header('Location: ' . ($claims ? 'register.php' : 'userlogin.php'));
    exit;
}
login_complete($hubung, $type, $account, !empty($_POST['remember']), 'Google');
