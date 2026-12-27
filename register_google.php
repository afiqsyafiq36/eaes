<?php
// Daftar guna Google: email sudah disahkan oleh Google, jadi akaun Pelajar terus aktif
require_once __DIR__ . '/auth.php';
require_post();
csrf_check();
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/login_extras.php';
require_once __DIR__ . '/login_session.php';
require_once __DIR__ . '/register_lib.php';
register_setup($hubung);

$back = function ($message, $page = 'register.php') {
    $_SESSION['reset_flash'] = $message;
    $_SESSION['reset_flash_type'] = 'error';
    header('Location: ' . $page);
    exit;
};
$claims = google_verify($_POST['credential'] ?? '');
$email = trim((string) ($claims['email'] ?? ''));
if (!$claims || $email === '' || strlen($email) > 100 || !filter_var($claims['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
    $back('Pengesahan Google gagal. Sila cuba lagi atau isi borang.');
}

// Sudah ada akaun: log masuk sahaja (admin mesti guna page login)
$account = google_account($hubung, $claims);
if ($account) {
    login_complete($hubung, 'user', $account, false, 'Google');
}
if (rbac_query($hubung, 'SELECT 1 FROM akaun WHERE LOWER(TRIM(email)) = LOWER(?)', 's', $email)) {
    $back('Email ini sudah ada akaun. Sila log masuk.', 'userlogin.php');
}

$name = mb_substr(preg_replace('/\s+/', ' ', trim((string) ($claims['name'] ?? ''))), 0, 100);
if ($name === '') {
    $name = strstr($email, '@', true);
}
// Username daripada email; tambah nombor jika sudah diambil
$base = substr(preg_replace('/[^A-Za-z0-9_.-]/', '', (string) strstr($email, '@', true)), 0, 40);
$base = strlen($base) < 3 ? 'pelajar' : $base;
$username = $base;
for ($i = 2; rbac_query($hubung, 'SELECT 1 FROM akaun WHERE username = ? UNION SELECT 1 FROM akaun_mohon WHERE username = ?', 'ss', $username, $username); $i++) {
    $username = $base . $i;
}
if ($error = register_conflict($hubung, $username, $email, $name)) {
    $back($error);
}
// Kata laluan rawak; pengguna boleh tetapkan sendiri melalui "Lupa kata laluan"
$id = register_create($hubung, 1, $username, password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT), $name, '', '', $email, (int) array_key_first(site_names($hubung)));
if (!$id) {
    $back('Akaun gagal dicipta. Sila cuba lagi.');
}
rbac_query($hubung, 'DELETE FROM akaun_mohon WHERE email = ?', 's', $email);
$account = google_account($hubung, $claims);
if (!$account) {
    $back('Akaun dicipta. Sila log masuk dengan Google.', 'userlogin.php');
}
// Untuk loceng notifikasi admin dan tab Log
audit_write($hubung, 'Daftar Google', $account['username']);
$welcome = 'Akaun dicipta. Username anda: ' . $account['username'] . '. Lengkapkan nombor matrik dan sesi.';
login_complete($hubung, 'user', $account, false, 'Google', 'profilepelajar.php', $welcome);
