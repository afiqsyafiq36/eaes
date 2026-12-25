<?php
require_once __DIR__ . '/auth.php';
require_post();
csrf_check();
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/login_guard.php';
require_once __DIR__ . '/login_extras.php';
require_once __DIR__ . '/login_session.php';

$username = (string) ($_POST['uname'] ?? '');
$password = (string) ($_POST['pass'] ?? '');
if (login_blocked($hubung, $username)) {
    login_reject('Terlalu banyak cubaan. Sila cuba lagi selepas 15 minit.', 'userlogin.php');
}
if (!turnstile_passed()) {
    login_reject('Sila lengkapkan semakan keselamatan dan cuba lagi.', 'userlogin.php');
}

// Username yang sama boleh wujud dalam kedua-dua table; kata laluan menentukan akaun
$type = 'admin';
$account = login_admin_account($hubung, $username);
if (!$account || !password_verify($password, $account['password'])) {
    $type = 'user';
    $account = login_user_account($hubung, $username);
}
if (!$account || !password_verify($password, $account['password'])) {
    login_failed($hubung, $username);
    login_reject('Username atau kata laluan tidak sah.', 'userlogin.php');
}

login_succeeded($hubung, $username);
$remember = !empty($_POST['remember']);
setcookie('user_login', $remember ? $username : '', $remember ? time() + 365 * 86400 : time() - 3600);
login_complete($hubung, $type, $account, $remember, 'kata laluan');
