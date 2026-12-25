<?php
require_once __DIR__ . '/auth.php';
/**
 * Forgot password page — UI matches admin/user login screens.
 * User enters registered email; system emails a one-time reset link.
 */
if (session_status() === PHP_SESSION_NONE) session_start();

$flash_message = isset($_SESSION['reset_flash']) ? $_SESSION['reset_flash'] : '';
$flash_type = isset($_SESSION['reset_flash_type']) ? $_SESSION['reset_flash_type'] : 'info';
unset($_SESSION['reset_flash'], $_SESSION['reset_flash_type']);

require_once __DIR__ . '/auth_layout.php';
?>
<?php auth_start('Reset Kata Laluan', 'Lupa kata laluan?', 'Masukkan e-mel berdaftar. Kami akan hantar pautan untuk set semula kata laluan.', 'Bantuan akaun'); ?>
        <?php auth_flash($flash_message, $flash_type); ?>
        <form action="prosesforgotpassword.php" method="post" autocomplete="on"><?php echo csrf_field(); ?>
          <label for="email">Alamat e-mel</label>
          <input id="email" type="email" name="email" autocomplete="email" required value="<?php echo isset($_SESSION['reset_email_prefill']) ? eh($_SESSION['reset_email_prefill']) : ''; ?>">
          <button type="submit" class="btn">Hantar pautan reset</button>
        </form>
        <div class="links"><a href="userlogin.php">← Kembali ke login</a><a href="index.php">Laman utama</a></div>
<?php auth_end(); ?>
<?php
unset($_SESSION['reset_email_prefill']);
