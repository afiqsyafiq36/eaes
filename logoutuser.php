<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/sambung.php';
if (!empty($_SESSION['id']) && ($_SESSION['role'] ?? '') !== 'admin') {
    mysqli_query($hubung, "UPDATE user SET status = '2' WHERE id = " . (int) $_SESSION['id']);
}
$_SESSION = [];
$p = session_get_cookie_params();
setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
session_destroy();
header('Location: userlogin.php');
exit;
