<?php
// Daftar akaun baharu
require_once __DIR__ . '/auth.php';
if (in_array($_SESSION['role'] ?? '', ['admin', 'pelajar', 'pensyarah'], true)) {
    header('Location: dashboard.php');
    exit;
}
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/login_extras.php';
require_once __DIR__ . '/auth_layout.php';
require_once __DIR__ . '/register_lib.php';
register_setup($hubung);
$sites = site_names($hubung);

$message = (string) ($_SESSION['reset_flash'] ?? '');
$type = (string) ($_SESSION['reset_flash_type'] ?? 'info');
unset($_SESSION['reset_flash'], $_SESSION['reset_flash_type']);
$field = function ($name) {
    return trim((string) ($_POST[$name] ?? ''));
};
$done = false;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $level = $field('role') === 'pensyarah' ? 2 : 1;
    [$username, $email, $name, $matric, $sesi] = [$field('username'), $field('email'), preg_replace('/\s+/', ' ', $field('fullname')), $field('matrik'), $level === 1 ? $field('sesi') : ''];
    $password = (string) ($_POST['pass'] ?? '');
    $site = isset($sites[(int) $field('site')]) ? (int) $field('site') : (int) array_key_first($sites);
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    $type = 'error';
    if (!turnstile_passed()) {
        $message = 'Sila lengkapkan semakan keselamatan dan cuba lagi.';
    } elseif (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username) || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100 || $name === '' || mb_strlen($name) > 100 || mb_strlen($matric) > 30 || mb_strlen($sesi) > 20) {
        $message = 'Semak semula: username 3-50 huruf/nombor, email yang sah dan nama penuh.';
    } elseif (strlen($password) < 8 || $password !== (string) ($_POST['confirm'] ?? '')) {
        $message = 'Kata laluan mesti sekurang-kurangnya 8 aksara dan sama di kedua-dua ruang.';
    } elseif (rbac_query($hubung, 'SELECT COUNT(*) AS n FROM akaun_mohon WHERE ip = ? AND requested_at > ?', 'si', $ip, time() - 86400)[0]['n'] >= 5) {
        $message = 'Terlalu banyak permohonan dari rangkaian ini. Cuba lagi esok.';
    } elseif (rbac_query($hubung, 'SELECT 1 FROM akaun_mohon WHERE username = ? OR email = ? OR fullname = ?', 'sss', $username, $email, $name)) {
        $message = 'Permohonan dengan maklumat ini sedang menunggu kelulusan admin.';
    } elseif ($error = register_conflict($hubung, $username, $email, $name)) {
        $message = $error;
    } else {
        rbac_query($hubung, 'INSERT INTO akaun_mohon (level, username, password, fullname, nomatrik, sesi, email, site_id, requested_at, ip) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', 'sssssssiis', (string) $level, $username, password_hash($password, PASSWORD_DEFAULT), $name, $matric, $sesi, $email, $site, time(), $ip);
        $done = true;
        $type = 'success';
        $message = 'Permohonan dihantar. Anda boleh log masuk selepas admin meluluskannya.';
    }
}

$input = function ($label, $name, $kind = 'text', $extra = 'required') use ($field) {
    echo '<label for="' . $name . '">' . $label . '</label><input id="' . $name . '" type="' . $kind . '" name="' . $name . '" value="' . eh($field($name)) . '" ' . $extra . '>';
};

auth_start('Daftar', 'Daftar akaun', 'Guna Google untuk terus aktif, atau isi borang dan tunggu kelulusan admin.', 'Akaun EAES');
auth_flash($message, $type);
if (!$done) {
    if (google_on()) {
        echo '<p class="choice-label">Pelajar: daftar terus, tanpa kelulusan</p>';
        google_button('register_google.php', false, 'signup_with');
        echo '<div class="or"><span>atau isi borang (perlu kelulusan)</span></div>';
    }
    echo '<form method="post" autocomplete="on">' . csrf_field();
    echo '<span class="choice-label">Saya seorang</span><div class="choices">';
    foreach (['pelajar' => 'Pelajar', 'pensyarah' => 'Pensyarah'] as $value => $label) {
        $checked = ($field('role') ?: 'pelajar') === $value ? ' checked' : '';
        echo '<label><input type="radio" name="role" value="' . $value . '"' . $checked . '><span>' . $label . '</span></label>';
    }
    echo '</div>';
    $input('Nama penuh', 'fullname', 'text', 'required maxlength="100" autocomplete="name"');
    $input('Nombor matrik / staf', 'matrik', 'text', 'maxlength="30"');
    $input('Sesi (pelajar sahaja)', 'sesi', 'text', 'maxlength="20"');
    $input('Email', 'email', 'email', 'required maxlength="100" autocomplete="email"');
    $input('Username', 'username', 'text', 'required minlength="3" maxlength="50" pattern="[A-Za-z0-9_.\-]+" autocomplete="username"');
    if (count($sites) > 1) {
        echo '<label for="site">Site</label><select id="site" name="site">';
        foreach ($sites as $id => $label) {
            echo '<option value="' . $id . '"' . ((int) $field('site') === $id ? ' selected' : '') . '>' . eh($label) . '</option>';
        }
        echo '</select>';
    }
    auth_password('pass', 'pass', 'Kata laluan (minimum 8)', 'new-password', 'minlength="8"');
    auth_password('confirm', 'confirm', 'Sahkan kata laluan', 'new-password', 'minlength="8"');
    turnstile_widget();
    echo '<button type="submit" class="btn">Hantar permohonan</button></form>';
}
echo '<div class="links"><a href="userlogin.php">← Sudah ada akaun? Log masuk</a></div>';
auth_end();
