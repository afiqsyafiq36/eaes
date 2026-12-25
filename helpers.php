<?php
/** Fungsi output selamat (XSS) dan token CSRF. */
if (!function_exists('eh')) {
	// Untuk HTML dan atribut
	function eh($value)
	{
		return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
	}

	// Untuk string dalam <script> (tanpa tanda petik luar)
	function ejs($value)
	{
		$flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE;
		return substr(json_encode((string) $value, $flags), 1, -1);
	}

	function csrf_token()
	{
		if (session_status() === PHP_SESSION_NONE) {
			session_start();
		}
		if (empty($_SESSION['csrf'])) {
			$_SESSION['csrf'] = bin2hex(random_bytes(32));
		}
		return $_SESSION['csrf'];
	}

	function csrf_field()
	{
		return '<input type="hidden" name="_csrf" value="' . csrf_token() . '">';
	}

	// Semua POST mesti bawa token yang sah
	function csrf_check()
	{
		if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
			return;
		}
		$sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
		if (!is_string($sent) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $sent)) {
			http_response_code(403);
			exit('Sesi borang telah tamat. Sila kembali, muat semula halaman dan cuba lagi.');
		}
	}

	// Tindakan yang mengubah data hanya dibenarkan melalui POST
	// Kata laluan sementara rawak (tanpa huruf yang mengelirukan seperti 0/O, 1/l).
function temp_password($length = 10)
{
    $chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
    $out = '';
    for ($i = 0; $i < $length; $i++) {
        $out .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $out;
}

function require_post()
	{
		if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
			http_response_code(405);
			exit('Kaedah tidak dibenarkan.');
		}
	}
}
