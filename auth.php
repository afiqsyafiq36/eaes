<?php
/**
 * Session dan kawalan akses. Mesti di-require sebelum sebarang output.
 * Peranan: 'admin', 'pelajar', 'pensyarah' (ditetapkan semasa log masuk).
 */
if (session_status() === PHP_SESSION_NONE) {
	ini_set('session.cookie_httponly', '1');
	ini_set('session.cookie_samesite', 'Lax');
	ini_set('session.use_strict_mode', '1');
	if ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') {
		ini_set('session.cookie_secure', '1');
	}
	session_start();
}

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/remember.php';
require_once __DIR__ . '/rbac.php';
require_once __DIR__ . '/site.php';

// Session hilang tetapi peranti ini diingati: log masuk semula secara automatik.
// sambung.php mesti di-require di luar function supaya $hubung kekal global.
if (empty($_SESSION['role']) && !empty($_COOKIE[EAES_REMEMBER_COOKIE])) {
	require_once __DIR__ . '/sambung.php';
	remember_restore($hubung);
}

// Pengguna log masuk perlukan database untuk semakan akses (di luar function supaya $hubung global)
if (!empty($_SESSION['role'])) {
	require_once __DIR__ . '/sambung.php';
}

if (!function_exists('eaes_require')) {
	function eaes_require(...$roles)
	{
		$role = isset($_SESSION['role']) ? $_SESSION['role'] : '';
		if ($role === '') {
			header('Location: userlogin.php');
			exit;
		}
		// Page yang ada permission ditentukan oleh akses akaun, bukan role
		$script = rbac_script();
		if (!isset(EAES_PAGE_PERMISSION[$script]) && !isset(EAES_USER_PAGES[$script]) && !in_array($role, $roles, true)) {
			$profiles = ['admin' => 'editprofileadmin', 'pelajar' => 'profilepelajar', 'pensyarah' => 'profilepensyarah'];
			header('Location: ' . (in_array($script, $profiles, true) ? $profiles[$role] . '.php' : 'userlogin.php'));
			exit;
		}
		csrf_check();
		rbac_guard($GLOBALS['hubung']);
	}
}
