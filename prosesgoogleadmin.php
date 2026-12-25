<?php
require_once __DIR__ . '/auth.php';
require_post();
csrf_check();
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/login_extras.php';

$claims = google_verify($_POST['credential'] ?? '');
$data = $claims ? google_admin_account($hubung, $claims) : null;
if (!$data) {
    $_SESSION['reset_flash'] = $claims
        ? 'Akaun Google ini belum dihubungkan dengan admin. Log masuk dengan kata laluan, kemudian hubungkan di halaman profil.'
        : 'Log masuk Google gagal. Sila cuba lagi atau guna kata laluan.';
    $_SESSION['reset_flash_type'] = 'error';
    header('Location: adminlogin.php');
    exit;
}

session_regenerate_id(true);
$_SESSION = [];
$_SESSION['role'] = 'admin';
$_SESSION['uname'] = $data['username'];
$_SESSION['email'] = $data['email'];
$_SESSION['id'] = $data['id'];
// pw_at tidak diisi: tindakan sensitif tetap minta kata laluan
require_once __DIR__ . '/presence.php';
record_login($hubung, 'admin', $data['id']);
audit_write($hubung, 'Log masuk', 'Google');
if (!empty($_POST['remember'])) {
    remember_issue($hubung, 'admin', $data['id']);
} else {
    remember_forget($hubung);
}
header('Location: dashboardadmin.php');
exit;
