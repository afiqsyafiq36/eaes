<?php
require_once __DIR__ . '/auth.php';
/**
 * Reset password form — opened from the email link with ?token=...&type=...
 * Validates token before showing the form.
 */
include "sambung.php";
include "password_reset_lib.php";
if (session_status() === PHP_SESSION_NONE) session_start();

$token = isset($_GET['token']) ? trim($_GET['token']) : '';
$account_type = isset($_GET['type']) ? $_GET['type'] : 'user';
if ($account_type !== 'admin' && $account_type !== 'user') {
	$account_type = 'user';
}

$flash_message = isset($_SESSION['reset_flash']) ? $_SESSION['reset_flash'] : '';
$flash_type = isset($_SESSION['reset_flash_type']) ? $_SESSION['reset_flash_type'] : 'info';
unset($_SESSION['reset_flash'], $_SESSION['reset_flash_type']);

$login_back = login_page_for_type($account_type);
$token_valid = false;
$token_error = '';

ensure_password_resets_table($hubung);

if ($token === '' || strlen($token) < 32) {
	$token_error = 'Pautan reset tidak sah. Sila minta pautan baharu.';
} else {
	$token_hash = hash('sha256', $token);
	$stmt = mysqli_prepare(
		$hubung,
		"SELECT id, email, account_type, expires_at, used_at
		 FROM password_resets
		 WHERE token_hash = ? AND account_type = ?
		 LIMIT 1"
	);

	if ($stmt) {
		mysqli_stmt_bind_param($stmt, "ss", $token_hash, $account_type);
		mysqli_stmt_execute($stmt);
		$result = mysqli_stmt_get_result($stmt);
		$row = mysqli_fetch_assoc($result);
		mysqli_stmt_close($stmt);

		if (!$row) {
			$token_error = 'Pautan reset tidak dijumpai atau telah tamat tempoh. Sila minta pautan baharu.';
		} elseif (!empty($row['used_at'])) {
			$token_error = 'Pautan ini telah digunakan. Sila minta pautan baharu jika masih perlu reset.';
		} elseif (strtotime($row['expires_at']) < time()) {
			$token_error = 'Pautan reset telah tamat tempoh (1 jam). Sila minta pautan baharu.';
		} else {
			$token_valid = true;
		}
	} else {
		$token_error = 'Ralat sistem. Sila cuba lagi kemudian.';
	}
}

require_once __DIR__ . '/auth_layout.php';
?>
<?php auth_start('Set Semula Kata Laluan', 'Kata laluan baharu', 'Minimum 6 aksara.', 'Bantuan akaun'); ?>
        <?php auth_flash($flash_message, $flash_type); ?>
        <?php if (!$token_valid) { ?>
          <?php auth_flash($token_error, 'error'); ?>
          <a class="btn" href="forgotpassword.php?type=<?php echo urlencode($account_type); ?>">Minta pautan baharu</a>
        <?php } else { ?>
          <form action="prosesresetpassword.php" method="post" autocomplete="off"><?php echo csrf_field(); ?>
            <input type="hidden" name="token" value="<?php echo eh($token); ?>">
            <input type="hidden" name="account_type" value="<?php echo eh($account_type); ?>">
<?php auth_password('password', 'password', 'Kata laluan baharu', 'new-password', 'minlength="6"'); ?>
<?php auth_password('password_confirm', 'password_confirm', 'Sahkan kata laluan', 'new-password', 'minlength="6"'); ?>
            <button type="submit" class="btn">Simpan kata laluan</button>
          </form>
        <?php } ?>
        <div class="links"><a href="<?php echo eh($login_back); ?>">← Kembali ke login</a></div>
<?php auth_end(); ?>
