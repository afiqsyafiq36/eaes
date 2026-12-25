<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/presence.php';
if (!empty($_SESSION['role'])) {
    presence_leave($hubung, $_SESSION['role'], (int) $_SESSION['id']);
}
remember_forget($hubung);
$_SESSION = [];
$p = session_get_cookie_params();
setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
session_destroy();
header('Location: adminlogin.php');
exit;
