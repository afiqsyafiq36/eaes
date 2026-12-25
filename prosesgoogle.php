<?php
require_once __DIR__ . '/auth.php';
require_post();
csrf_check();
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/login_extras.php';
require_once __DIR__ . '/login_guard.php';

$claims = google_verify($_POST['credential'] ?? '');
$data = $claims ? google_account($hubung, $claims) : null;
$roles = ['1' => 'pelajar', '2' => 'pensyarah'];
if (!$data || !isset($roles[$data['level']])) {
    $_SESSION['reset_flash'] = $claims
        ? 'Akaun Google ini tidak sepadan dengan mana-mana akaun EAES. Sila log masuk dengan username atau hubungi admin.'
        : 'Log masuk Google gagal. Sila cuba lagi atau guna username.';
    $_SESSION['reset_flash_type'] = 'error';
    header('Location: userlogin.php');
    exit;
}

session_regenerate_id(true);
$_SESSION = [];
$_SESSION['role'] = $roles[$data['level']];
$_SESSION['uname'] = $data['username'];
foreach (['id', 'fullname', 'nomatrik', 'email', 'sesi', 'level'] as $field) {
    $_SESSION[$field] = $data[$field];
}
require_once __DIR__ . '/presence.php';
record_login($hubung, $_SESSION['role'], $data['id']);
include 'countVisitor.php';
visitor($data['level'] == '1' ? 'Dashboard Pelajar' : 'Dashboard Pensyarah');
if (!empty($_POST['remember'])) {
    remember_issue($hubung, $_SESSION['role'], $data['id']);
} else {
    remember_forget($hubung);
}
header('Location: dashboard' . $_SESSION['role'] . '.php');
exit;
