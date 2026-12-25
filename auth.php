<?php
/**
 * Session dan kawalan akses. Mesti di-require sebelum sebarang output.
 * Peranan: 'admin', 'pelajar', 'pensyarah' (ditetapkan semasa log masuk).
 */
if (session_status() === PHP_SESSION_NONE) {
	ini_set('session.cookie_httponly', '1');
	ini_set('session.cookie_samesite', 'Lax');
	session_start();
}

require_once __DIR__ . '/helpers.php';

if (!function_exists('eaes_require')) {
	function eaes_require(...$roles)
	{
		$role = isset($_SESSION['role']) ? $_SESSION['role'] : '';
		if (!in_array($role, $roles, true)) {
			$login = in_array('admin', $roles, true) ? 'adminlogin.php' : 'userlogin.php';
			header('Location: ' . $login);
			exit;
		}
		csrf_check();
	}
}
