<?php
/**
 * Shared helpers for forgot / reset password.
 * Why: keep token creation, DB table setup, and email sending in one place
 * so forgot + reset pages stay small and consistent.
 */

/**
 * Create password_resets table if it does not exist yet.
 * Safe to call on every request (CREATE TABLE IF NOT EXISTS).
 */
function ensure_password_resets_table($hubung)
{
	// VARCHAR(191): utf8mb4 index max is 767 bytes on older MySQL (191*4=764).
	// VARCHAR(255) would be 1020 bytes and triggers "Index column size too large".
	$sql = "CREATE TABLE IF NOT EXISTS password_resets (
		id INT AUTO_INCREMENT PRIMARY KEY,
		email VARCHAR(191) NOT NULL,
		account_type VARCHAR(20) NOT NULL,
		user_id INT NOT NULL,
		token_hash VARCHAR(64) NOT NULL,
		expires_at DATETIME NOT NULL,
		used_at DATETIME NULL DEFAULT NULL,
		created_at DATETIME NOT NULL,
		INDEX idx_token_hash (token_hash),
		INDEX idx_email (email)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

	return mysqli_query($hubung, $sql);
}

/**
 * Find account by email in admin or user table.
 * Returns array with id, username, email, account_type — or null if not found.
 */
function find_account_by_email($hubung, $email, $account_type)
{
	$email = trim($email);
	$account_type = ($account_type === 'admin') ? 'admin' : 'user';

	if ($account_type === 'admin') {
		$stmt = mysqli_prepare($hubung, "SELECT id, username, email FROM (SELECT * FROM akaun WHERE level = 3) admin WHERE email = ? LIMIT 1");
	} else {
		$stmt = mysqli_prepare($hubung, "SELECT id, username, email FROM (SELECT * FROM akaun WHERE level IN (1,2)) user WHERE email = ? LIMIT 1");
	}

	if (!$stmt) {
		return null;
	}

	mysqli_stmt_bind_param($stmt, "s", $email);
	mysqli_stmt_execute($stmt);
	$result = mysqli_stmt_get_result($stmt);
	$row = mysqli_fetch_assoc($result);
	mysqli_stmt_close($stmt);

	if (!$row) {
		return null;
	}

	$row['account_type'] = $account_type;
	return $row;
}

/**
 * Build absolute base URL for reset links (works on HTTPS hosting).
 */
function get_app_base_url()
{
	$https_on = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
	$forwarded_proto = isset($_SERVER['HTTP_X_FORWARDED_PROTO']) ? $_SERVER['HTTP_X_FORWARDED_PROTO'] : '';
	$is_https = $https_on || ($forwarded_proto === 'https');

	$protocol = $is_https ? 'https' : 'http';
	$host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
	// Jangan percaya header Host sebarangan semasa membina pautan reset
	if (!preg_match('/^(eaes\.free\.je|localhost(:\d+)?)$/i', $host)) {
		$host = 'eaes.free.je';
	}
	$script_dir = str_replace('\\', '/', dirname(isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : ''));
	$script_dir = rtrim($script_dir, '/');

	return $protocol . '://' . $host . $script_dir;
}

/**
 * Load Gmail SMTP settings from smtp_config.php (never commit real secrets).
 */
function load_smtp_config()
{
	$config_path = __DIR__ . DIRECTORY_SEPARATOR . 'smtp_config.php';
	if (!is_file($config_path)) {
		return null;
	}

	$config = include $config_path;
	if (!is_array($config)) {
		return null;
	}

	return $config;
}

/**
 * Last SMTP / mail error for debugging (shown only in flash when send fails).
 */
function get_last_mail_error()
{
	return isset($GLOBALS['eaes_last_mail_error']) ? $GLOBALS['eaes_last_mail_error'] : '';
}

/**
 * Send HTML reset email via Gmail SMTP (PHPMailer).
 * Returns true on success.
 */
function send_password_reset_email($to_email, $username, $reset_url, $account_label)
{
	$GLOBALS['eaes_last_mail_error'] = '';

	$subject = 'EAES - Pautan Set Semula Kata Laluan';

	$name = htmlspecialchars($username, ENT_QUOTES, 'UTF-8');
	$label = htmlspecialchars($account_label, ENT_QUOTES, 'UTF-8');
	$url = htmlspecialchars($reset_url, ENT_QUOTES, 'UTF-8');
	$font = "font-family:'Plus Jakarta Sans',Segoe UI,Arial,sans-serif;";

	// Jadual dan inline style supaya paparan konsisten dalam Gmail / Outlook.
	$body = '<!DOCTYPE html>
<html lang="ms">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;padding:0;background:#f4f6fb;">
<div style="display:none;max-height:0;overflow:hidden;">Pautan set semula kata laluan EAES, sah selama 1 jam.</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6fb;">
<tr><td align="center" style="padding:32px 16px;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border:1px solid #e3e7f0;border-radius:16px;overflow:hidden;' . $font . '">
    <tr><td style="background:#2446c7;background-image:linear-gradient(125deg,#172a86,#2446c7 55%,#0e8f9e);padding:28px 32px;color:#ffffff;">
      <div style="font-size:22px;font-weight:800;">EAES</div>
      <div style="font-size:13px;">Entrance &amp; Exit Survey</div>
    </td></tr>
    <tr><td style="padding:32px;color:#152036;font-size:15px;line-height:1.6;">
      <h1 style="margin:0 0 16px;font-size:22px;">Set semula kata laluan</h1>
      <p style="margin:0 0 12px;">Assalamualaikum / Salam sejahtera, <strong>' . $name . '</strong>.</p>
      <p style="margin:0 0 24px;">Kami terima permintaan untuk set semula kata laluan akaun <strong>' . $label . '</strong> anda.</p>
      <table role="presentation" cellpadding="0" cellspacing="0" align="center" style="margin:0 auto 24px;">
        <tr><td style="background:#2446c7;border-radius:12px;">
          <a href="' . $url . '" style="display:inline-block;padding:14px 32px;color:#ffffff;font-weight:700;text-decoration:none;">Set kata laluan baharu</a>
        </td></tr>
      </table>
      <p style="margin:0 0 20px;padding:12px 16px;background:#f4f6fb;border-left:4px solid #0e8f9e;border-radius:8px;font-size:13px;">Pautan ini sah selama <strong>1 jam</strong> dan boleh digunakan sekali sahaja.</p>
      <p style="margin:0 0 6px;font-size:13px;color:#5c6780;">Butang tak berfungsi? Salin pautan ini ke pelayar:</p>
      <p style="margin:0 0 20px;font-size:12px;word-break:break-all;"><a href="' . $url . '" style="color:#2446c7;">' . $url . '</a></p>
      <p style="margin:0;font-size:13px;color:#5c6780;">Bukan anda yang minta? Abaikan e-mel ini. Kata laluan anda tidak akan berubah.</p>
    </td></tr>
    <tr><td style="padding:18px 32px;border-top:1px solid #e3e7f0;color:#5c6780;font-size:12px;">Sistem EAES · Kolej Vokasional Datuk Seri Abu Zahar Isnin</td></tr>
  </table>
</td></tr>
</table>
</body>
</html>';

	$alt_body = "Set semula kata laluan EAES.\nBuka pautan ini (sah 1 jam):\n" . $reset_url;

	return eaes_send_mail($to_email, $username, $subject, $body, $alt_body);
}

/**
 * Send one e-mail through the configured SMTP account. Returns true on success.
 */
function eaes_send_mail($to_email, $username, $subject, $body, $alt_body = '', $reply_to = '', $is_html = true)
{
	$GLOBALS['eaes_last_mail_error'] = '';

	$config = load_smtp_config();
	if ($config === null) {
		$GLOBALS['eaes_last_mail_error'] = 'Fail smtp_config.php tidak dijumpai. Salin dari smtp_config.php.example.';
		return false;
	}

	$smtp_user = isset($config['smtp_user']) ? trim($config['smtp_user']) : '';
	$smtp_pass = isset($config['smtp_pass']) ? trim($config['smtp_pass']) : '';
	$from_email = isset($config['from_email']) ? trim($config['from_email']) : $smtp_user;
	$from_name = isset($config['from_name']) ? trim($config['from_name']) : 'EAES System';

	if ($smtp_user === '' || $smtp_user === 'your.email@gmail.com' || $smtp_pass === '' || $smtp_pass === 'xxxx xxxx xxxx xxxx') {
		$GLOBALS['eaes_last_mail_error'] = 'Sila isi Gmail dan App Password dalam smtp_config.php.';
		return false;
	}

	$autoload = __DIR__ . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
	if (!is_file($autoload)) {
		$GLOBALS['eaes_last_mail_error'] = 'PHPMailer belum dipasang (vendor/autoload.php tiada). Jalankan: composer require phpmailer/phpmailer';
		return false;
	}

	require_once $autoload;

	try {
		$mail = new PHPMailer\PHPMailer\PHPMailer(true);

		// SMTP via Gmail
		$mail->isSMTP();
		$mail->Host = isset($config['smtp_host']) ? $config['smtp_host'] : 'smtp.gmail.com';
		$mail->SMTPAuth = true;
		$mail->Username = $smtp_user;
		$mail->Password = $smtp_pass;
		$mail->Port = isset($config['smtp_port']) ? (int) $config['smtp_port'] : 587;

		$secure = isset($config['smtp_secure']) ? strtolower($config['smtp_secure']) : 'tls';
		if ($secure === 'ssl') {
			$mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
		} else {
			$mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
		}

		$mail->CharSet = 'UTF-8';
		$mail->setFrom($from_email, $from_name);
		$mail->addAddress($to_email, $username);
		if ($reply_to !== '') {
			$mail->addReplyTo($reply_to);
		}
		$mail->isHTML($is_html);
		$mail->Subject = $subject;
		$mail->Body = $body;
		$mail->AltBody = $alt_body;

		$mail->send();
		return true;
	} catch (\Throwable $e) {
		$error_info = (isset($mail) && !empty($mail->ErrorInfo)) ? $mail->ErrorInfo : $e->getMessage();
		$GLOBALS['eaes_last_mail_error'] = $error_info;
		return false;
	}
}

/**
 * Login page path for an account type (after successful reset).
 */
function login_page_for_type($account_type)
{
	return 'userlogin.php';
}

/**
 * Human-readable label for emails / UI.
 */
function account_type_label($account_type)
{
	if ($account_type === 'admin') {
		return 'Administrator';
	}
	return 'Pengguna (Pelajar / Pensyarah)';
}
